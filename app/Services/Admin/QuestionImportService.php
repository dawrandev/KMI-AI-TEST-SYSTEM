<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuestionImportService
{
    protected $repository;
    protected $errors = [];
    protected $uploadedCount = 0;
    protected $currentLanguageId;
    protected $currentSubjectId;
    protected $currentTopicId;

    public function __construct(QuestionRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Import questions from DOCX file
     */
    public function importFromDocx(string $filePath, array $data): array
    {
        $this->currentLanguageId = $data['language_id'];
        $this->currentSubjectId = $data['subject_id'];
        $this->currentTopicId = $data['topic_id'];

        $this->errors = [];
        $this->uploadedCount = 0;

        try {
            $phpWord = IOFactory::load($filePath);
            $text = $this->extractTextFromDocx($phpWord);
            $images = $this->extractImagesFromDocx($phpWord);

            $questions = $this->parseQuestions($text, $images);
            $this->saveQuestions($questions);
        } catch (\Exception $e) {
            $this->errors[] = [
                'line' => 'File',
                'message' => 'Faylni o\'qishda xatolik: ' . $e->getMessage()
            ];
        }

        return [
            'success' => empty($this->errors) || $this->uploadedCount > 0,
            'uploaded_count' => $this->uploadedCount,
            'error_count' => count($this->errors),
            'errors' => $this->errors,
        ];
    }

    /**
     * Extract text from DOCX
     */
    protected function extractTextFromDocx($phpWord): string
    {
        $text = '';

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                } elseif (method_exists($element, 'getElements')) {
                    foreach ($element->getElements() as $childElement) {
                        if (method_exists($childElement, 'getText')) {
                            $text .= $childElement->getText() . "\n";
                        }
                    }
                }
            }
        }

        return $text;
    }

    /**
     * Extract images from DOCX
     */
    protected function extractImagesFromDocx($phpWord): array
    {
        $images = [];
        $imageIndex = 0;

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $this->extractImagesFromElement($element, $images, $imageIndex);
            }
        }

        return $images;
    }

    /**
     * Recursively extract images from elements
     */
    protected function extractImagesFromElement($element, &$images, &$imageIndex): void
    {
        if (get_class($element) === 'PhpOffice\PhpWord\Element\Image') {
            try {
                $imageSource = $element->getSource();

                if (file_exists($imageSource)) {
                    $extension = pathinfo($imageSource, PATHINFO_EXTENSION);
                    $fileName = 'question_' . time() . '_' . $imageIndex . '.' . $extension;
                    $destinationPath = public_path('storage/questions/' . $fileName);

                    // Create directory if not exists
                    if (!file_exists(public_path('storage/questions'))) {
                        mkdir(public_path('storage/questions'), 0755, true);
                    }

                    copy($imageSource, $destinationPath);
                    $images[$imageIndex] = $fileName;
                    $imageIndex++;
                }
            } catch (\Exception $e) {
                // Skip image if error
            }
        }

        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $childElement) {
                $this->extractImagesFromElement($childElement, $images, $imageIndex);
            }
        }
    }

    /**
     * Parse questions from text
     */
    protected function parseQuestions(string $text, array $images): array
    {
        $questions = [];
        $lines = explode("\n", $text);
        $currentQuestion = null;
        $currentImageIndex = 0;
        $questionNumber = null;

        foreach ($lines as $lineIndex => $line) {
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Check if line starts with question number (e.g., "63. Question text")
            if (preg_match('/^(\d+)\.\s*(.+)/', $line, $matches)) {
                // Save previous question
                if ($currentQuestion) {
                    $questions[] = $currentQuestion;
                }

                $questionNumber = $matches[1];
                $questionText = trim($matches[2]);

                $currentQuestion = [
                    'number' => $questionNumber,
                    'text' => $questionText,
                    'answers' => [],
                    'image' => $images[$currentImageIndex] ?? null,
                ];

                if (isset($images[$currentImageIndex])) {
                    $currentImageIndex++;
                }
            }
            // Check if line is an answer - YANGILANGAN REGEX
            // Endi * ni har joydan qidiradi, faqat qator boshidan emas
            elseif (preg_match('/^([A-Z])\.\s*(.+)/', $line, $matches)) {
                if ($currentQuestion) {
                    $answerLetter = $matches[1];
                    $answerText = trim($matches[2]);

                    // * belgisini matndan qidirish
                    $isCorrect = false;
                    if (strpos($answerText, '*') !== false) {
                        $isCorrect = true;
                        // * belgisini olib tashlash
                        $answerText = str_replace('*', '', $answerText);
                        $answerText = trim($answerText);
                    }

                    $currentQuestion['answers'][] = [
                        'text' => $answerText,
                        'is_correct' => $isCorrect,
                    ];
                }
            }
            // Agar * qator boshida kelsa ham tutish
            elseif (preg_match('/^\*([A-Z])\.\s*(.+)/', $line, $matches)) {
                if ($currentQuestion) {
                    $answerText = trim($matches[2]);

                    $currentQuestion['answers'][] = [
                        'text' => $answerText,
                        'is_correct' => true,
                    ];
                }
            }
            // Continue previous question or answer text
            else {
                if ($currentQuestion) {
                    if (empty($currentQuestion['answers'])) {
                        // Add to question text
                        $currentQuestion['text'] .= ' ' . $line;
                    } else {
                        // Add to last answer text
                        $lastIndex = count($currentQuestion['answers']) - 1;
                        $currentQuestion['answers'][$lastIndex]['text'] .= ' ' . $line;
                    }
                }
            }
        }

        // Save last question
        if ($currentQuestion) {
            $questions[] = $currentQuestion;
        }

        return $questions;
    }

    /**
     * Validate and save questions
     */
    protected function saveQuestions(array $questions): void
    {
        foreach ($questions as $question) {
            $validation = $this->validateQuestion($question);

            if (!$validation['valid']) {
                $this->errors[] = [
                    'line' => $question['number'] ?? 'Unknown',
                    'message' => $validation['message']
                ];
                continue;
            }

            try {
                // Textlarni tozalash va HTML entities dan qutulish
                $cleanedAnswers = array_map(function ($answer) {
                    return [
                        'text' => $this->cleanText($answer['text']),
                        'is_correct' => $answer['is_correct']
                    ];
                }, $question['answers']);

                $this->repository->createQuestion([
                    'subject_id' => $this->currentSubjectId,
                    'topic_id' => $this->currentTopicId,
                    'language_id' => $this->currentLanguageId,
                    'question_text' => $this->cleanText($question['text']),
                    'image' => $question['image'] ?? null,
                    'answers' => $cleanedAnswers,
                ]);

                $this->uploadedCount++;
            } catch (\Exception $e) {
                $this->errors[] = [
                    'line' => $question['number'] ?? 'Unknown',
                    'message' => 'Saqlashda xatolik: ' . $e->getMessage()
                ];
            }
        }
    }

    /**
     * Clean text from HTML entities and extra spaces
     */
    protected function cleanText(string $text): string
    {
        // HTML entities ni oddiy belgilarga aylantirish
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Qo'shimcha bo'shliqlarni tozalash
        $text = preg_replace('/\s+/', ' ', $text);

        // Bosh va oxiridagi bo'shliqlarni olib tashlash
        $text = trim($text);

        return $text;
    }

    /**
     * Validate question data
     */
    protected function validateQuestion(array $question): array
    {
        if (empty($question['text'])) {
            return ['valid' => false, 'message' => 'Savol matni topilmadi'];
        }

        if (empty($question['answers']) || count($question['answers']) < 2) {
            return ['valid' => false, 'message' => 'Kamida 2 ta javob varianti bo\'lishi kerak'];
        }

        $hasCorrectAnswer = false;
        foreach ($question['answers'] as $answer) {
            if ($answer['is_correct']) {
                $hasCorrectAnswer = true;
                break;
            }
        }

        if (!$hasCorrectAnswer) {
            return ['valid' => false, 'message' => 'To\'g\'ri javob (*) belgisi topilmadi'];
        }

        return ['valid' => true, 'message' => ''];
    }
}

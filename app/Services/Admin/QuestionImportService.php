<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Facades\Storage;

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
            // Set custom temp directory for PHPWord
            $customTempDir = storage_path('app/temp');

            if (!file_exists($customTempDir)) {
                mkdir($customTempDir, 0755, true);
            }

            putenv('TMPDIR=' . $customTempDir);
            putenv('TEMP=' . $customTempDir);
            putenv('TMP=' . $customTempDir);

            Log::info('Custom temp dir set to: ' . $customTempDir);

            $phpWord = IOFactory::load($filePath);
            Log::info('PHPWord loaded successfully');

            $questions = $this->parseQuestionsWithImages($phpWord, $filePath);
            Log::info('Questions parsed: ' . count($questions));

            // BIRINCHI: BARCHA savollarni validatsiya qilish (saqlashdan OLDIN)
            $this->validateAllQuestions($questions);

            // Agar xatolar bo'lsa - to'xtat
            if (!empty($this->errors)) {
                Log::warning('Validation failed, found ' . count($this->errors) . ' errors');
                return [
                    'success' => false,
                    'uploaded_count' => 0,
                    'error_count' => count($this->errors),
                    'errors' => $this->errors,
                ];
            }

            // IKKINCHI: Agar hamma narsa to'g'ri bo'lsa - saqlash
            DB::beginTransaction();

            try {
                $this->saveQuestions($questions);
                DB::commit();
                Log::info('All questions saved successfully');
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Save error, rolled back: ' . $e->getMessage());

                $this->errors[] = [
                    'line' => 'Database',
                    'message' => 'Saqlashda xatolik: ' . $e->getMessage()
                ];
            }
        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            $this->errors[] = [
                'line' => 'File',
                'message' => 'Faylni o\'qishda xatolik: ' . $e->getMessage()
            ];
        }

        return [
            'success' => empty($this->errors) && $this->uploadedCount > 0,
            'uploaded_count' => $this->uploadedCount,
            'error_count' => count($this->errors),
            'errors' => $this->errors,
        ];
    }

    /**
     * Parse questions with images in correct order
     */
    protected function parseQuestionsWithImages($phpWord, string $docxPath): array
    {
        $questions = [];
        $currentQuestion = null;
        $imageCounter = 0;

        // Extract images from DOCX first
        $extractedImages = $this->extractImagesFromDocx($docxPath);
        Log::info('Extracted images count: ' . count($extractedImages));

        $imageIndex = 0;

        foreach ($phpWord->getSections() as $sectionIndex => $section) {
            Log::info("Processing section {$sectionIndex}");

            foreach ($section->getElements() as $elementIndex => $element) {
                $elementType = get_class($element);
                Log::info("Element {$elementIndex}: {$elementType}");

                // Process text elements
                if (method_exists($element, 'getText')) {
                    $this->processTextElement($element, $currentQuestion, $questions);
                }
                // Process image elements
                elseif ($elementType === 'PhpOffice\PhpWord\Element\Image') {
                    Log::info("Found image element, current question: " . ($currentQuestion ? $currentQuestion['number'] : 'none'));
                    $this->processImageElement($element, $currentQuestion, $imageCounter, $extractedImages, $imageIndex);
                }
                // Process table elements
                elseif (method_exists($element, 'getRows')) {
                    $this->processTableElement($element, $currentQuestion, $extractedImages, $imageIndex);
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
     * Extract images from DOCX file
     */
    protected function extractImagesFromDocx(string $docxPath): array
    {
        $images = [];

        try {
            $zip = new \ZipArchive();

            if ($zip->open($docxPath) === true) {
                // Get all files in word/media/ folder
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);

                    // Check if file is in media folder
                    if (strpos($filename, 'word/media/') === 0) {
                        $imageData = $zip->getFromIndex($i);

                        if ($imageData !== false) {
                            $extension = pathinfo($filename, PATHINFO_EXTENSION);
                            $images[] = [
                                'data' => $imageData,
                                'extension' => $extension,
                                'original_name' => basename($filename)
                            ];
                        }
                    }
                }

                $zip->close();
            }
        } catch (\Exception $e) {
            Log::error('Error extracting images: ' . $e->getMessage());
        }

        return $images;
    }

    /**
     * Check if element is an image
     */
    protected function isImageElement($element): bool
    {
        $isImage = get_class($element) === 'PhpOffice\PhpWord\Element\Image';
        if ($isImage) {
            Log::info("Detected image element!");
        }
        return $isImage;
    }

    /**
     * Process text element
     */
    protected function processTextElement($element, &$currentQuestion, &$questions): void
    {
        if (!method_exists($element, 'getText')) {
            return;
        }

        $text = $this->cleanText($element->getText());

        if (empty($text)) {
            return;
        }

        // Check if this is a new question (e.g., "1. Question text")
        if (preg_match('/^(\d+)\.\s*(.+)/', $text, $matches)) {
            // Save previous question
            if ($currentQuestion) {
                $questions[] = $currentQuestion;
            }

            $currentQuestion = [
                'number' => $matches[1],
                'text' => trim($matches[2]),
                'answers' => [],
                'image' => null,
            ];
            return;
        }

        // Check if this is an answer with * at the beginning (e.g., "*A. Answer")
        if (preg_match('/^\*([A-Z])\.\s*(.+)/', $text, $matches)) {
            if ($currentQuestion) {
                $currentQuestion['answers'][] = [
                    'text' => trim($matches[2]),
                    'is_correct' => true,
                    'original_text' => $text, // Save full original text
                ];
            }
            return;
        }

        // Check if this is a regular answer (e.g., "A. Answer")
        if (preg_match('/^([A-Z])\.\s*(.+)/', $text, $matches)) {
            if ($currentQuestion) {
                $answerText = trim($matches[2]);
                $isCorrect = false;
                if (strpos($answerText, '*') !== false) {
                    $isCorrect = true;
                    $answerText = str_replace('*', '', $answerText);
                    $answerText = trim($answerText);
                }

                $currentQuestion['answers'][] = [
                    'text' => $answerText,
                    'is_correct' => $isCorrect,
                    'original_text' => $text, // Save full original text
                ];
            }
            return;
        }

        // Continue previous question or answer text
        if ($currentQuestion) {
            if (empty($currentQuestion['answers'])) {
                // Add to question text
                $currentQuestion['text'] .= ' ' . $text;
            } else {
                // Add to last answer text
                $lastIndex = count($currentQuestion['answers']) - 1;
                $currentQuestion['answers'][$lastIndex]['text'] .= ' ' . $text;
            }
        }
    }

    /**
     * Process image element
     */
    protected function processImageElement($element, &$currentQuestion, &$imageCounter, array $extractedImages, &$imageIndex): void
    {
        Log::info("Processing image element. Current question exists: " . ($currentQuestion ? 'yes' : 'no'));
        Log::info("Answers count: " . ($currentQuestion ? count($currentQuestion['answers']) : 0));
        Log::info("Already has image: " . ($currentQuestion && $currentQuestion['image'] ? 'yes' : 'no'));
        Log::info("Image index: {$imageIndex}, Total extracted: " . count($extractedImages));

        // Only attach image if:
        // 1. We have a current question
        // 2. No answers added yet (image comes after question, before answers)
        // 3. Question doesn't have an image yet
        // 4. We have images available
        if (!$currentQuestion) {
            Log::info("Skipping image: No current question");
            $imageIndex++; // Still increment to keep sync
            return;
        }

        if (!empty($currentQuestion['answers'])) {
            Log::info("Skipping image: Answers already added");
            $imageIndex++; // Still increment to keep sync
            return;
        }

        if ($currentQuestion['image']) {
            Log::info("Skipping image: Question already has image");
            $imageIndex++; // Still increment to keep sync
            return;
        }

        try {
            // Use pre-extracted image
            if (isset($extractedImages[$imageIndex])) {
                $imageData = $extractedImages[$imageIndex];

                $fileName = 'question_' . time() . '_' . $imageCounter . '.' . $imageData['extension'];
                $destinationPath = public_path('storage/questions/' . $fileName);

                // Create directory if not exists
                $directory = public_path('storage/questions');
                if (!file_exists($directory)) {
                    mkdir($directory, 0755, true);
                    Log::info("Created directory: {$directory}");
                }

                // Save image data to file
                $bytesWritten = file_put_contents($destinationPath, $imageData['data']);

                if ($bytesWritten !== false) {
                    $currentQuestion['image'] = $fileName;
                    $imageCounter++;
                    Log::info("✓ Image saved successfully: {$fileName} ({$bytesWritten} bytes)");
                } else {
                    Log::error("✗ Failed to save image: {$fileName}");
                }

                $imageIndex++;
            } else {
                Log::warning("No extracted image at index {$imageIndex}");
            }
        } catch (\Exception $e) {
            Log::error('Error processing image: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
        }
    }

    /**
     * Process table element
     */
    protected function processTableElement($element, &$currentQuestion): void
    {
        if (!method_exists($element, 'getRows')) {
            return;
        }

        foreach ($element->getRows() as $row) {
            foreach ($row->getCells() as $cell) {
                foreach ($cell->getElements() as $cellElement) {
                    if (method_exists($cellElement, 'getText')) {
                        $text = $this->cleanText($cellElement->getText());
                        if (!empty($text) && $currentQuestion && empty($currentQuestion['answers'])) {
                            $currentQuestion['text'] .= ' ' . $text;
                        }
                    }
                }
            }
        }
    }

    /**
     * Clean text from HTML entities and extra spaces
     */
    protected function cleanText(string $text): string
    {
        // HTML entities to normal characters
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove extra spaces
        $text = preg_replace('/\s+/', ' ', $text);

        // Trim
        return trim($text);
    }

    /**
     * Validate and save questions
     */
    protected function saveQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            // Default rasmni qo'shish
            if (empty($question['image'])) {
                $question['image'] = 'medicaltest.png';
            }

            $this->repository->createQuestion([
                'subject_id'    => $this->currentSubjectId,
                'topic_id'      => $this->currentTopicId,
                'language_id'   => $this->currentLanguageId,
                'question_text' => $question['text'],
                'image'         => $question['image'],
                'answers'       => $question['answers'],
            ]);

            $this->uploadedCount++;
        }
    }

    /**
     * Validate question data
     */
    protected function validateQuestion(array $question): array
    {
        if (empty($question['text'])) {
            return ['valid' => false, 'message' => 'Savol matni topilmadi'];
        }

        // Process formulas
        try {
            $this->processFormulas($question['text']);
        } catch (\Exception $e) {
            return ['valid' => false, 'message' => $e->getMessage()];
        }

        if (empty($question['answers']) || count($question['answers']) < 2) {
            return ['valid' => false, 'message' => 'Kamida 2 ta javob varianti bo\'lishi kerak'];
        }

        $hasCorrectAnswer = false;
        foreach ($question['answers'] as $answer) {
            if (!empty($answer['text']) && $answer['is_correct']) {
                $hasCorrectAnswer = true;
                break;
            }
        }

        if (!$hasCorrectAnswer) {
            return ['valid' => false, 'message' => 'To\'g\'ri javob (*) belgisi topilmadi'];
        }

        // Check for empty answers
        foreach ($question['answers'] as $answer) {
            if (empty(trim($answer['text']))) {
                return ['valid' => false, 'message' => 'Bo\'sh javob varianti mavjud'];
            }
        }

        return ['valid' => true, 'message' => ''];
    }

    /**
     * Validate answer format - must have dot after letter
     */
    protected function validateAnswerFormat(array $answers, $questionNumber): void
    {
        Log::info("=== Validating Question #{$questionNumber} ===");
        Log::info("Total answers: " . count($answers));

        foreach ($answers as $index => $answer) {
            $originalText = $answer['original_text'] ?? null;

            Log::info("Answer #{$index}:");
            Log::info("  text: " . ($answer['text'] ?? 'NULL'));
            Log::info("  original_text: " . ($originalText ?? 'NULL'));
            Log::info("  is_correct: " . ($answer['is_correct'] ? 'true' : 'false'));

            if (!$originalText) {
                // Agar original_text bo'lmasa, skip qilish
                Log::warning("  No original_text, skipping validation");
                continue;
            }

            // Remove * from start if present
            $textToCheck = ltrim($originalText, '*');
            $textToCheck = trim($textToCheck);

            $expectedLetter = chr(65 + $index); // A, B, C, D...

            // Check: Must have dot after letter
            if (!preg_match('/^' . preg_quote($expectedLetter, '/') . '\./', $textToCheck)) {
                throw new \Exception(
                    "Savol #{$questionNumber}, Variant: " .
                        "'{$expectedLetter}.' (harf va nuqta) topilmadi. " .
                        "Topilgan matn: '{$originalText}'"
                );
            }

            Log::info("  ✓ Format to'g'ri");
        }
    }

    /**
     * Process and validate formulas in text
     */
    protected function processFormulas(string $text): string
    {
        // Find all formulas in [[formula]] format
        preg_match_all('/\[\[(.+?)\]\]/', $text, $matches);

        if (!empty($matches[1])) {
            foreach ($matches[1] as $formula) {
                if (empty(trim($formula))) {
                    throw new \Exception("Bo'sh formula topildi: [[]]");
                }
                Log::info("Formula topildi: [[{$formula}]]");
            }
        }

        return $text;
    }

    protected function validateAllQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            $questionNumber = $question['number'] ?? ($index + 1);

            try {
                // Savol validatsiyasi
                $validation = $this->validateQuestion($question);
                if (!$validation['valid']) {
                    $this->errors[] = [
                        'line' => $questionNumber,
                        'message' => $validation['message']
                    ];
                    continue; // Keyingi savolni tekshirish uchun davom et
                }

                // Variant formatini tekshirish
                $this->validateAnswerFormat($question['answers'], $questionNumber);
            } catch (\Exception $e) {
                // Xatoni yig'ish, lekin to'xtatmaslik
                $this->errors[] = [
                    'line' => $questionNumber,
                    'message' => $e->getMessage()
                ];
            }
        }
    }
}

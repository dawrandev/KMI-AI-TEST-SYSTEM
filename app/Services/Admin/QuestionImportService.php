<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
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

            // Create directory if not exists
            if (!file_exists($customTempDir)) {
                mkdir($customTempDir, 0755, true);
            }

            // Override PHP temp directory for this process
            putenv('TMPDIR=' . $customTempDir);
            putenv('TEMP=' . $customTempDir);
            putenv('TMP=' . $customTempDir);

            Log::info('Custom temp dir set to: ' . $customTempDir);

            $phpWord = IOFactory::load($filePath);
            Log::info('PHPWord loaded successfully');

            $questions = $this->parseQuestionsWithImages($phpWord, $filePath);
            Log::info('Questions parsed: ' . count($questions));

            $this->saveQuestions($questions);
        } catch (\Exception $e) {
            Log::error('Import error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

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
                    $this->processTableElement($element, $currentQuestion, $extractedImages, $imageIndex, $imageCounter);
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
                ];
            }
            return;
        }

        // Check if this is a regular answer (e.g., "A. Answer")
        if (preg_match('/^([A-Z])\.\s*(.+)/', $text, $matches)) {
            if ($currentQuestion) {
                $answerText = trim($matches[2]);

                // Check for * inside answer text
                $isCorrect = false;
                if (strpos($answerText, '*') !== false) {
                    $isCorrect = true;
                    $answerText = str_replace('*', '', $answerText);
                    $answerText = trim($answerText);
                }

                $currentQuestion['answers'][] = [
                    'text' => $answerText,
                    'is_correct' => $isCorrect,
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
    protected function processTableElement($element, &$currentQuestion, array $extractedImages, &$imageIndex, &$imageCounter): void
    {
        if (!method_exists($element, 'getRows')) {
            return;
        }

        foreach ($element->getRows() as $row) {
            foreach ($row->getCells() as $cell) {
                foreach ($cell->getElements() as $cellElement) {
                    $cellElementType = get_class($cellElement);

                    // Check for images inside table cells
                    if ($cellElementType === 'PhpOffice\PhpWord\Element\Image') {
                        Log::info("Found image inside table cell!");
                        $this->processImageInCell($cellElement, $currentQuestion, $extractedImages, $imageIndex, $imageCounter);
                    } elseif (method_exists($cellElement, 'getText')) {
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
     * Process image inside table cell
     */
    protected function processImageInCell($element, &$currentQuestion, array $extractedImages, &$imageIndex, &$imageCounter): void
    {
        if (!$currentQuestion) {
            Log::info("Skipping table image: No current question");
            $imageIndex++;
            return;
        }

        if (!empty($currentQuestion['answers'])) {
            Log::info("Skipping table image: Answers already added");
            $imageIndex++;
            return;
        }

        if ($currentQuestion['image']) {
            Log::info("Skipping table image: Question already has image");
            $imageIndex++;
            return;
        }

        try {
            if (isset($extractedImages[$imageIndex])) {
                $imageData = $extractedImages[$imageIndex];

                $fileName = 'question_' . time() . '_' . $imageCounter . '.' . $imageData['extension'];
                $destinationPath = public_path('storage/questions/' . $fileName);

                $directory = public_path('storage/questions');
                if (!file_exists($directory)) {
                    mkdir($directory, 0755, true);
                }

                $bytesWritten = file_put_contents($destinationPath, $imageData['data']);

                if ($bytesWritten !== false) {
                    $currentQuestion['image'] = $fileName;
                    $imageCounter++;
                    Log::info("✓ Table image saved: {$fileName} ({$bytesWritten} bytes) for question #{$currentQuestion['number']}");
                } else {
                    Log::error("✗ Failed to save table image");
                }

                $imageIndex++;
            }
        } catch (\Exception $e) {
            Log::error('Error processing table image: ' . $e->getMessage());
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
                $this->repository->createQuestion([
                    'subject_id'   => $this->currentSubjectId,
                    'topic_id'     => $this->currentTopicId,
                    'language_id'  => $this->currentLanguageId,
                    'question_text' => $question['text'],
                    'image'        => $question['image'],
                    'answers'      => $question['answers'],
                ]);

                $this->uploadedCount++;
            } catch (\Exception $e) {
                Log::error('Error saving question: ' . $e->getMessage());
                $this->errors[] = [
                    'line' => $question['number'] ?? 'Unknown',
                    'message' => 'Saqlashda xatolik: ' . $e->getMessage()
                ];
            }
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
}

<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class QuestionImportService
{
    protected $repository;
    protected $errors = [];
    protected $uploadedCount = 0;
    protected $currentLanguageId;
    protected $currentSubjectId;
    protected $currentTopicId;
    protected $documentText = '';
    protected $extractedImages = []; // Rasmlar uchun

    public function __construct(QuestionRepository $repository)
    {
        $this->repository = $repository;
    }

    protected function getPandocPath(): string
    {
        $path = env('PANDOC_PATH', 'pandoc');
        return '"' . str_replace('"', '""', $path) . '"';
    }

    public function importFromDocx(string $filePath, array $data): array
    {
        $this->currentLanguageId = $data['language_id'];
        $this->currentSubjectId = $data['subject_id'];
        $this->currentTopicId = $data['topic_id'];

        $this->errors = [];
        $this->uploadedCount = 0;
        $this->documentText = '';
        $this->extractedImages = [];

        try {
            $customTempDir = storage_path('app/temp');

            if (!file_exists($customTempDir)) {
                mkdir($customTempDir, 0755, true);
            }

            putenv('TMPDIR=' . $customTempDir);
            putenv('TEMP=' . $customTempDir);
            putenv('TMP=' . $customTempDir);

            if (!str_ends_with(strtolower($filePath), '.docx')) {
                throw new \Exception('Faqat .docx formatdagi fayllar qabul qilinadi');
            }

            // Avval rasmlarni extract qilamiz
            $this->extractedImages = $this->extractImagesFromDocx($filePath);

            // Pandoc bilan HTML + rasmlar yo'lini olish
            $this->extractContentAsHtml($filePath, $customTempDir);

            $questions = $this->parseQuestionsFromHtml($this->documentText);

            if (empty($questions)) {
                throw new \Exception('Hech qanday savol topilmadi. Fayl formatini tekshiring.');
            }

            $this->validateAllQuestions($questions);

            if (!empty($this->errors)) {
                return [
                    'success' => false,
                    'uploaded_count' => 0,
                    'error_count' => count($this->errors),
                    'errors' => $this->errors,
                ];
            }

            DB::beginTransaction();

            try {
                $this->saveQuestions($questions);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();

                $this->errors[] = [
                    'line' => 'Database',
                    'message' => 'Saqlashda xatolik: ' . $e->getMessage()
                ];
            }
        } catch (\Exception $e) {
            $this->errors[] = [
                'line' => 'File',
                'message' => $e->getMessage()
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
     * Pandoc bilan HTML + rasmlarni extract qilish
     */
    protected function extractContentAsHtml(string $docxPath, string $tempDir): void
    {
        $pandocCheck = shell_exec('pandoc --version 2>&1');
        if (empty($pandocCheck) || stripos($pandocCheck, 'pandoc') === false) {
            throw new \Exception('Pandoc o\'rnatilmagan. Matematik formulalar bilan ishlash uchun Pandoc kerak.');
        }

        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $mediaDir = $tempDir . '/media_' . uniqid();
        if (!file_exists($mediaDir)) {
            mkdir($mediaDir, 0755, true);
        }

        $tempHtml = $tempDir . '/content_' . uniqid() . '.html';

        $docxPathEscaped = '"' . str_replace('"', '""', $docxPath) . '"';
        $htmlPathEscaped = '"' . str_replace('"', '""', $tempHtml) . '"';

        $pandoc = $this->getPandocPath();

        // --extract-media flag bilan rasmlarni chiqarish
        $command = "{$pandoc} {$docxPathEscaped} -t html --mathml --wrap=none --extract-media=\"{$mediaDir}\" -o {$htmlPathEscaped} 2>&1";

        $output = shell_exec($command);

        if (!file_exists($tempHtml)) {
            $errorMsg = 'Pandoc HTML fayl yaratishda xatolik.';
            if (!empty($output)) {
                $errorMsg .= ' Output: ' . $output;
            }

            if (!file_exists($docxPath)) {
                $errorMsg .= ' DOCX fayl topilmadi: ' . $docxPath;
            }

            throw new \Exception($errorMsg);
        }

        $this->documentText = file_get_contents($tempHtml);

        if (empty($this->documentText)) {
            throw new \Exception('HTML fayl bo\'sh. Pandoc konvertatsiya qilolmadi.');
        }

        // Rasmlarni yangi joylarga ko'chirish va HTML'dagi yo'llarni almashtirish
        $this->processExtractedMedia($mediaDir);

        @unlink($tempHtml);
        $this->deleteDirectory($mediaDir);
    }

    /**
     * Extract qilingan rasmlarni ishlov berish
     */
    protected function processExtractedMedia(string $mediaDir): void
    {
        $mediaPath = $mediaDir . '/media';

        if (!file_exists($mediaPath) || !is_dir($mediaPath)) {
            return;
        }

        $files = scandir($mediaPath);

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $sourcePath = $mediaPath . '/' . $file;

            if (!is_file($sourcePath)) {
                continue;
            }

            // Rasmni saqlash
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $fileName = 'question_' . time() . '_' . uniqid() . '.' . $extension;
            $destinationPath = public_path('storage/questions/' . $fileName);

            $directory = public_path('storage/questions');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            if (copy($sourcePath, $destinationPath)) {
                // HTML'dagi barcha img teglarini data-image attributiga almashtirish
                // src ichida media/ yoki to'liq yo'l bo'lishi mumkin
                $this->documentText = preg_replace(
                    '/<img[^>]*src="[^"]*' . preg_quote($file, '/') . '"[^>]*>/i',
                    '<img data-image="' . $fileName . '">',
                    $this->documentText
                );
            }
        }
    }

    /**
     * HTML'dan savollarni parse qilish (rasmlar bilan)
     */
    protected function parseQuestionsFromHtml(string $html): array
    {
        $questions = [];

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            $lines = explode("\n", strip_tags($html, '<span><sup><sub><math><mrow><mi><mo><mn><mfrac><msup><msub><img>'));
        } else {
            $lines = $this->extractLinesFromDom($body);
        }

        $currentQuestion = null;

        foreach ($lines as $lineNum => $line) {
            $originalLine = $line;
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Rasm borligini tekshirish va ajratish
            $imageFile = null;
            if (preg_match('/data-image="([^"]+)"/', $line, $imgMatch)) {
                $imageFile = $imgMatch[1];
            }

            // Barcha <img> teglarini olib tashlash
            $line = preg_replace('/<img[^>]*>/i', '', $line);
            $line = trim($line);

            // Agar faqat rasm bo'lsa va matn bo'sh bo'lsa
            if (empty($line) && $imageFile && $currentQuestion) {
                $currentQuestion['image'] = $imageFile;
                continue;
            }

            // Yangi savol
            if (preg_match('/^(\d+)\.\s*(.+)$/u', $line, $matches)) {
                if ($currentQuestion && !empty($currentQuestion['text'])) {
                    $questions[] = $currentQuestion;
                }

                $questionText = trim($matches[2]);

                $currentQuestion = [
                    'number' => $matches[1],
                    'text' => $questionText,
                    'answers' => [],
                    'image' => $imageFile, // Agar savol qatori bilan birga rasm bo'lsa
                ];

                continue;
            }

            // Javob variantlari
            if (preg_match('/^\*?([a-zA-Z])[\.\)]\s*(.*)$/u', $line, $matches)) {
                if ($currentQuestion) {
                    $letter = $matches[1];
                    $answerText = trim($matches[2]);
                    $isCorrect = str_starts_with(trim($originalLine), '*');

                    $currentQuestion['answers'][] = [
                        'text' => $answerText,
                        'is_correct' => $isCorrect,
                        'original_text' => $line,
                    ];

                    continue;
                }
            }

            // Davomiy matn
            if ($currentQuestion && !empty($line)) {
                if (empty($currentQuestion['answers'])) {
                    $currentQuestion['text'] .= ' ' . $line;
                } else {
                    $lastIndex = count($currentQuestion['answers']) - 1;
                    $currentQuestion['answers'][$lastIndex]['text'] .= ' ' . $line;
                }
            }
        }

        if ($currentQuestion && !empty($currentQuestion['text'])) {
            $questions[] = $currentQuestion;
        }

        return $questions;
    }

    /**
     * DOM'dan qatorlarni ajratib olish (math va img teglarni saqlab)
     */
    protected function extractLinesFromDom(\DOMNode $node): array
    {
        $lines = [];
        $currentLine = '';

        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = $child->textContent;
                $textLines = explode("\n", $text);

                foreach ($textLines as $i => $textLine) {
                    if ($i > 0 && !empty($currentLine)) {
                        $lines[] = $currentLine;
                        $currentLine = '';
                    }
                    $currentLine .= $textLine;
                }
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                // Rasmlarni saqlash
                if ($child->nodeName === 'img') {
                    $imgHtml = $child->ownerDocument->saveHTML($child);
                    $currentLine .= $imgHtml;
                }
                // Math elementlarni saqlash
                elseif (
                    $child->nodeName === 'math' ||
                    $child->nodeName === 'span' &&
                    ($child->getAttribute('class') === 'math display' ||
                        $child->getAttribute('class') === 'math inline')
                ) {
                    $mathHtml = $child->ownerDocument->saveHTML($child);
                    $currentLine .= $mathHtml;
                } elseif (in_array($child->nodeName, ['p', 'div', 'br'])) {
                    if (!empty($currentLine)) {
                        $lines[] = $currentLine;
                        $currentLine = '';
                    }

                    $childLines = $this->extractLinesFromDom($child);
                    $lines = array_merge($lines, $childLines);
                } else {
                    $inlineHtml = $child->ownerDocument->saveHTML($child);
                    $currentLine .= $inlineHtml;
                }
            }
        }

        if (!empty($currentLine)) {
            $lines[] = $currentLine;
        }

        return $lines;
    }

    /**
     * Extract images from DOCX (backup usul)
     */
    protected function extractImagesFromDocx(string $docxPath): array
    {
        $images = [];

        try {
            $zip = new \ZipArchive();

            if ($zip->open($docxPath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $filename = $zip->getNameIndex($i);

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
        }

        return $images;
    }

    protected function saveQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            // Agar rasm yo'q bo'lsa, default rasm
            $imageName = !empty($question['image']) ? $question['image'] : 'medicaltest.png';

            // Savol matnidan barcha <img> teglarini tozalash
            $questionText = preg_replace('/<img[^>]*>/i', '', $question['text']);
            $questionText = trim($questionText);

            // Javoblar matnidan ham rasmlarni tozalash
            $cleanedAnswers = [];
            foreach ($question['answers'] as $answer) {
                $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
                $answerText = trim($answerText);

                $cleanedAnswers[] = [
                    'text' => $answerText,
                    'is_correct' => $answer['is_correct'],
                ];
            }

            $this->repository->createQuestion([
                'subject_id'    => $this->currentSubjectId,
                'topic_id'      => $this->currentTopicId,
                'language_id'   => $this->currentLanguageId,
                'question_text' => $questionText,
                'image'         => $imageName,
                'answers'       => $cleanedAnswers,
            ]);

            $this->uploadedCount++;
        }
    }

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

        foreach ($question['answers'] as $answer) {
            $cleanText = strip_tags($answer['text']);
            if (empty(trim($cleanText))) {
                return ['valid' => false, 'message' => 'Bo\'sh javob varianti mavjud'];
            }
        }

        return ['valid' => true, 'message' => ''];
    }

    protected function validateAnswerFormat(array $answers, $questionNumber): void
    {
        foreach ($answers as $index => $answer) {
            $originalText = $answer['original_text'] ?? null;

            if (!$originalText) {
                continue;
            }

            $textToCheck = strip_tags($originalText, '<span><math>');
            $textToCheck = ltrim($textToCheck, '*');
            $textToCheck = trim($textToCheck);

            $expectedLetterLower = chr(97 + $index);
            $expectedLetterUpper = chr(65 + $index);

            $pattern = '/^[' . $expectedLetterLower . $expectedLetterUpper . '][\.\)]/u';

            if (!preg_match($pattern, $textToCheck)) {
                throw new \Exception(
                    "Savol #{$questionNumber}, Variant: " .
                        "'{$expectedLetterLower})' yoki '{$expectedLetterUpper}.' formatida bo'lishi kerak. " .
                        "Topilgan: '{$textToCheck}'"
                );
            }
        }
    }

    protected function validateAllQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            $questionNumber = $question['number'] ?? ($index + 1);

            try {
                $validation = $this->validateQuestion($question);
                if (!$validation['valid']) {
                    $this->errors[] = [
                        'line' => $questionNumber,
                        'message' => $validation['message']
                    ];
                    continue;
                }

                $this->validateAnswerFormat($question['answers'], $questionNumber);
            } catch (\Exception $e) {
                $this->errors[] = [
                    'line' => $questionNumber,
                    'message' => $e->getMessage()
                ];
            }
        }
    }

    /**
     * Papkani to'liq o'chirish
     */
    protected function deleteDirectory(string $dir): void
    {
        if (!file_exists($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);

        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }
}

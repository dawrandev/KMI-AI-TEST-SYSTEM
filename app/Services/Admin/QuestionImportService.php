<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
    protected $extractedImages = [];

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

            $this->extractedImages = $this->extractImagesFromDocx($filePath);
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

        $this->processExtractedMedia($mediaDir);

        // DEBUG: HTML ni ko'rish
        Log::info('=== EXTRACTED HTML ===');
        Log::info($this->documentText);
        Log::info('=== END HTML ===');

        @unlink($tempHtml);
        $this->deleteDirectory($mediaDir);
    }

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

            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $fileName = 'question_' . time() . '_' . uniqid() . '.' . $extension;
            $destinationPath = public_path('storage/questions/' . $fileName);

            $directory = public_path('storage/questions');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            if (copy($sourcePath, $destinationPath)) {
                $this->documentText = preg_replace(
                    '/<img[^>]*src="[^"]*' . preg_quote($file, '/') . '"[^>]*>/i',
                    '<img data-image="' . $fileName . '">',
                    $this->documentText
                );
            }
        }
    }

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
        $matchingMode = false;
        $sequenceMode = false; // YANGI
        $leftItems = [];
        $rightItems = [];
        $sequenceItems = []; // YANGI
        $answerVariantsStarted = false;

        Log::info('=== PARSING QUESTIONS ===');
        Log::info('Total lines: ' . count($lines));

        foreach ($lines as $lineNum => $line) {
            $originalLine = $line;
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Check for [MATCHING] marker
            if (preg_match('/^\[MATCHING\]\s*$/i', $line)) {
                Log::info("Line $lineNum: Found [MATCHING] marker");
                $matchingMode = true;
                $sequenceMode = false; // YANGI
                continue;
            }

            // Check for [SEQUENCE] marker - YANGI
            if (preg_match('/^\[SEQUENCE\]\s*$/i', $line)) {
                Log::info("Line $lineNum: Found [SEQUENCE] marker");
                $sequenceMode = true;
                $matchingMode = false;
                continue;
            }

            // Image handling
            $imageFile = null;
            if (preg_match('/data-image="([^"]+)"/', $line, $imgMatch)) {
                $imageFile = $imgMatch[1];
            }

            $line = preg_replace('/<img[^>]*>/i', '', $line);
            $line = trim($line);

            if (empty($line) && $imageFile && $currentQuestion) {
                $currentQuestion['image'] = $imageFile;
                continue;
            }

            // SEQUENCE MODE: Parse sequence answer - YANGI BLOK
            if ($sequenceMode && $currentQuestion && $currentQuestion['type'] === 'sequence' && !$answerVariantsStarted) {
                // Javobni topish: Ответ: [1, 2, 3] yoki Javob: [1, 2, 3]
                if ($sequenceMode && $currentQuestion && $currentQuestion['type'] === 'sequence' && !$answerVariantsStarted) {
                    if (preg_match('/(ответ|javob|answer)\s*:\s*\[([^\]]+)\]/ui', $line, $matches)) {
                        $orderString = trim($matches[2]);
                        $orderArray = array_map(function ($v) {
                            return (int)trim($v);
                        }, explode(',', $orderString));

                        Log::info("Line $lineNum: Sequence answer - [" . implode(', ', $orderArray) . "]");

                        // Har bir sequence item ga order berish
                        foreach ($sequenceItems as $index => $item) {
                            if (isset($orderArray[$index])) {
                                $currentQuestion['answers'][] = [
                                    'text' => $item['text'],
                                    'is_correct' => true,
                                    'order' => $orderArray[$index],
                                    'original_text' => $item['original_text'],
                                ];
                            }
                        }

                        $answerVariantsStarted = true;
                        continue;
                    }
                }
            }

            // SEQUENCE MODE: Parse sequence items (1) variant, 2) variant) - YANGI BLOK
            if ($sequenceMode && $currentQuestion && $currentQuestion['type'] === 'sequence' && !$answerVariantsStarted) {
                if (preg_match('/^(\d+)\)\s*(.+)$/u', $line, $matches)) {
                    $key = trim($matches[1]);
                    $text = trim($matches[2]);

                    // Agar bu javob emas
                    if (!preg_match('/(ответ|javob|juwap):/ui', $text)) {
                        $sequenceItems[] = [
                            'key' => $key,
                            'text' => $text,
                            'original_text' => $line,
                        ];
                        Log::info("Line $lineNum: Sequence item #{$key} - {$text}");
                        continue;
                    }
                }
            }

            // MATCHING MODE: Parse left items (А., Б., В., Г.)
            if ($matchingMode && $currentQuestion && $currentQuestion['type'] === 'matching' && !$answerVariantsStarted) {
                if (preg_match('/^([А-ЯA-Z]+)\.\s*(.+)$/u', $line, $matches)) {
                    $key = trim($matches[1]);
                    $text = trim($matches[2]);
                    $text = rtrim($text, ';');

                    if (preg_match('/^[А-ЯA-Z]+$/u', $key) && mb_strlen($key) <= 2) {
                        $leftItems[] = ['key' => $key, 'text' => $text];
                        Log::info("Line $lineNum: Left item - {$key}: {$text}");
                        continue;
                    }
                }
            }

            // MATCHING MODE: Parse right items (1), 2), 3), 4))
            if ($matchingMode && $currentQuestion && $currentQuestion['type'] === 'matching' && !$answerVariantsStarted) {
                if (preg_match('/^\*?(\d+)\)\s*(.+)$/u', $line, $matches)) {
                    $key = trim($matches[1]);
                    $text = trim($matches[2]);
                    $text = rtrim($text, ';');

                    if (!preg_match('/[А-ЯA-Z]+-\d+/', $text)) {
                        $rightItems[] = ['key' => $key, 'text' => $text];
                        Log::info("Line $lineNum: Right item - {$key}: {$text}");
                        continue;
                    }
                }
            }

            // Parse matching answer variants
            if (preg_match('/^\*?(\d+)\)\s*(.+)$/u', $line, $matches)) {
                if ($currentQuestion && $currentQuestion['type'] === 'matching') {
                    $answerText = trim($matches[2]);

                    if (preg_match('/[А-ЯA-Z]+-\d+/', $answerText)) {
                        $answerVariantsStarted = true;
                        $isCorrect = str_starts_with(trim($originalLine), '*');

                        $currentQuestion['answers'][] = [
                            'text' => $answerText,
                            'is_correct' => $isCorrect,
                            'original_text' => $line,
                        ];
                        Log::info("Line $lineNum: Matching answer - {$answerText}");
                        continue;
                    }
                }
            }

            // Detect NEW QUESTION - O'ZGARGAN
            if (preg_match('/^(\d+)\.\s*(.+)$/u', $line, $matches)) {
                Log::info("Line $lineNum: New question detected - #{$matches[1]}");

                // Save previous question
                if ($currentQuestion) {
                    if ($currentQuestion['type'] === 'matching') {
                        $currentQuestion['left_items'] = $leftItems;
                        $currentQuestion['right_items'] = $rightItems;
                    }
                    $questions[] = $currentQuestion;

                    if ($currentQuestion['type'] === 'matching' && !empty($currentQuestion['answers'])) {
                        $matchingMode = false;
                    }
                    // YANGI: Sequence mode ham o'chadi
                    if ($currentQuestion['type'] === 'sequence' && !empty($currentQuestion['answers'])) {
                        $sequenceMode = false;
                    }
                }

                $questionText = trim($matches[2]);
                $questionType = 'single_choice'; // default

                // YANGI: Type aniqlash
                if ($matchingMode) {
                    $questionType = 'matching';
                } elseif ($sequenceMode) {
                    $questionType = 'sequence';
                }

                $currentQuestion = [
                    'number' => $matches[1],
                    'text' => $questionText,
                    'type' => $questionType,
                    'answers' => [],
                    'image' => $imageFile,
                ];

                $leftItems = [];
                $rightItems = [];
                $sequenceItems = []; // YANGI
                $answerVariantsStarted = false;

                Log::info("Question #{$matches[1]} type: {$questionType}");

                continue;
            }

            // MATCHING MODE: section markers
            if ($matchingMode && $currentQuestion && $currentQuestion['type'] === 'matching') {
                if (preg_match('/:\s*$/u', $line) && !preg_match('/^\d+\)/', $line)) {
                    $currentQuestion['text'] .= "\n" . $line;
                    continue;
                }

                if (!$answerVariantsStarted && !empty($line)) {
                    if (!preg_match('/^[А-ЯA-Z]+\.\s/', $line) && !preg_match('/^\d+\)\s/', $line)) {
                        $currentQuestion['text'] .= ' ' . $line;
                    }
                }
                continue;
            }

            // SEQUENCE MODE: continue text - YANGI BLOK
            if ($sequenceMode && $currentQuestion && $currentQuestion['type'] === 'sequence') {
                if (!$answerVariantsStarted && !empty($line)) {
                    if (!preg_match('/^\d+\)/', $line) && !preg_match('/(ответ|javob|juwap):/ui', $line)) {
                        $currentQuestion['text'] .= ' ' . $line;
                    }
                }
                continue;
            }

            // SINGLE CHOICE MODE
            if ($currentQuestion && $currentQuestion['type'] === 'single_choice') {
                if (preg_match('/^\*?([a-zA-Z])[\.\)]\s*(.*)$/u', $line, $matches)) {
                    $letter = $matches[1];
                    $answerText = trim($matches[2]);
                    $isCorrect = str_starts_with(trim($originalLine), '*');

                    $currentQuestion['answers'][] = [
                        'text' => $answerText,
                        'is_correct' => $isCorrect,
                        'original_text' => $line,
                    ];

                    Log::info("Line $lineNum: Single choice answer - {$letter})");
                    continue;
                }

                if (!empty($line)) {
                    if (empty($currentQuestion['answers'])) {
                        $currentQuestion['text'] .= ' ' . $line;
                    } else {
                        $lastIndex = count($currentQuestion['answers']) - 1;
                        $currentQuestion['answers'][$lastIndex]['text'] .= ' ' . $line;
                    }
                }
            }
        }

        // Save last question
        if ($currentQuestion) {
            if ($currentQuestion['type'] === 'matching') {
                $currentQuestion['left_items'] = $leftItems;
                $currentQuestion['right_items'] = $rightItems;
            }
            $questions[] = $currentQuestion;
        }

        Log::info('=== PARSING COMPLETE ===');
        Log::info('Total questions parsed: ' . count($questions));

        return $questions;
    }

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
                if ($child->nodeName === 'img') {
                    $imgHtml = $child->ownerDocument->saveHTML($child);
                    $currentLine .= $imgHtml;
                } elseif (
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
            $imageName = !empty($question['image']) ? $question['image'] : 'medicaltest.png';
            $questionText = preg_replace('/<img[^>]*>/i', '', $question['text']);
            $questionText = trim($questionText);

            if ($question['type'] === 'matching') {
                // Save matching question
                $cleanedAnswers = [];
                foreach ($question['answers'] as $answer) {
                    $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
                    $answerText = trim($answerText);

                    $cleanedAnswers[] = [
                        'text' => $answerText,
                        'is_correct' => $answer['is_correct'],
                    ];
                }

                $this->repository->createMatchingQuestion([
                    'subject_id'    => $this->currentSubjectId,
                    'topic_id'      => $this->currentTopicId,
                    'language_id'   => $this->currentLanguageId,
                    'question_text' => $questionText,
                    'image'         => $imageName,
                    'left_items'    => $question['left_items'] ?? [],
                    'right_items'   => $question['right_items'] ?? [],
                    'answers'       => $cleanedAnswers,
                ]);
            } elseif ($question['type'] === 'sequence') {
                // YANGI: Save sequence question
                $cleanedAnswers = [];
                foreach ($question['answers'] as $answer) {
                    $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
                    $answerText = trim($answerText);

                    $cleanedAnswers[] = [
                        'text' => $answerText,
                        'is_correct' => true, // Barcha variantlar to'g'ri
                        'order' => $answer['order'], // To'g'ri ketma-ketlik
                    ];
                }

                $this->repository->createSequenceQuestion([
                    'subject_id'    => $this->currentSubjectId,
                    'topic_id'      => $this->currentTopicId,
                    'language_id'   => $this->currentLanguageId,
                    'question_text' => $questionText,
                    'image'         => $imageName,
                    'answers'       => $cleanedAnswers,
                ]);
            } else {
                // Save regular single choice question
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
                    'type'          => Question::TYPE_SINGLE_CHOICE,
                    'question_text' => $questionText,
                    'image'         => $imageName,
                    'answers'       => $cleanedAnswers,
                ]);
            }

            $this->uploadedCount++;
        }
    }

    protected function validateQuestion(array $question): array
    {
        if (empty($question['text'])) {
            return ['valid' => false, 'message' => 'Savol matni topilmadi'];
        }

        if ($question['type'] === 'matching') {
            return $this->validateMatchingQuestion($question);
        }

        // Single choice validation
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

    protected function validateMatchingQuestion(array $question): array
    {
        if (empty($question['left_items'])) {
            return ['valid' => false, 'message' => 'Matching savol: Chap tomon elementlari topilmadi'];
        }

        if (empty($question['right_items'])) {
            return ['valid' => false, 'message' => 'Matching savol: O\'ng tomon elementlari topilmadi'];
        }

        if (empty($question['answers']) || count($question['answers']) < 2) {
            return ['valid' => false, 'message' => 'Matching savol: Kamida 2 ta javob varianti bo\'lishi kerak'];
        }

        $hasCorrectAnswer = false;
        foreach ($question['answers'] as $answer) {
            if (!empty($answer['text']) && $answer['is_correct']) {
                $hasCorrectAnswer = true;
                break;
            }
        }

        if (!$hasCorrectAnswer) {
            return ['valid' => false, 'message' => 'Matching savol: To\'g\'ri javob (*) belgisi topilmadi'];
        }

        // Validate matching format (А-2, Б-1, В-4)
        foreach ($question['answers'] as $answer) {
            $text = $answer['text'];
            // Allow comma or space separated, e.g.: "А-2, Б-1, В-4" or "А-2 Б-1 В-4"
            if (!preg_match('/[А-ЯA-Z\d]+-[А-ЯA-Z\d]+/', $text)) {
                return ['valid' => false, 'message' => 'Matching savol: Noto\'g\'ri javob formati. Masalan: А-2, Б-1, В-4'];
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
                // YANGI: Sequence validation qo'shildi
                if ($question['type'] === 'sequence') {
                    $validation = $this->validateSequenceQuestion($question);
                } elseif ($question['type'] === 'matching') {
                    $validation = $this->validateMatchingQuestion($question);
                } else {
                    $validation = $this->validateQuestion($question);
                }

                if (!$validation['valid']) {
                    $this->errors[] = [
                        'line' => $questionNumber,
                        'message' => $validation['message']
                    ];
                    continue;
                }

                // Only validate answer format for single choice questions
                if ($question['type'] === 'single_choice') {
                    $this->validateAnswerFormat($question['answers'], $questionNumber);
                }
            } catch (\Exception $e) {
                $this->errors[] = [
                    'line' => $questionNumber,
                    'message' => $e->getMessage()
                ];
            }
        }
    }

    // YANGI METOD - QuestionImportService klasiga qo'shing
    protected function validateSequenceQuestion(array $question): array
    {
        if (empty($question['text'])) {
            return ['valid' => false, 'message' => 'Sequence savol: Savol matni topilmadi'];
        }

        if (empty($question['answers']) || count($question['answers']) < 2) {
            return ['valid' => false, 'message' => 'Sequence savol: Kamida 2 ta element bo\'lishi kerak'];
        }

        $orders = array_column($question['answers'], 'order');
        sort($orders);

        $expectedCount = count($orders);

        for ($i = 1; $i <= $expectedCount; $i++) {
            if (!in_array($i, $orders)) {
                return ['valid' => false, 'message' => "Sequence savol: {$i} raqami javobda yo'q. Javob: [" . implode(', ', $orders) . "]"];
            }
        }

        // Tekshirish: dublikat order yo'qligini
        if (count($orders) !== count(array_unique($orders))) {
            return ['valid' => false, 'message' => 'Sequence savol: Takrorlanuvchi raqamlar mavjud'];
        }

        return ['valid' => true, 'message' => ''];
    }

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

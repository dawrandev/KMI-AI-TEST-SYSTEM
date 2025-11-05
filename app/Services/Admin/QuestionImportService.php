<?php

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use App\Models\Question;
use App\Services\Admin\QuestionImport\DocumentProcessor;
use App\Services\Admin\QuestionImport\Parsers\SingleChoiceParser;
use App\Services\Admin\QuestionImport\Parsers\MatchingParser;
use App\Services\Admin\QuestionImport\Parsers\SequenceParser;
use App\Services\Admin\QuestionImport\Validators\SingleChoiceValidator;
use App\Services\Admin\QuestionImport\Validators\MatchingValidator;
use App\Services\Admin\QuestionImport\Validators\SequenceValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuestionImportService
{
    protected $repository;
    protected $documentProcessor;
    protected $parsers = [];
    protected $validators = [];

    protected $errors = [];
    protected $uploadedCount = 0;
    protected $currentLanguageId;
    protected $currentSubjectId;
    protected $currentTopicId;

    public function __construct(QuestionRepository $repository)
    {
        $this->repository = $repository;
        $this->documentProcessor = new DocumentProcessor();

        // Initialize parsers
        $this->parsers = [
            'single_choice' => new SingleChoiceParser(),
            'matching' => new MatchingParser(),
            'sequence' => new SequenceParser(),
        ];

        // Initialize validators
        $this->validators = [
            'single_choice' => new SingleChoiceValidator(),
            'matching' => new MatchingValidator(),
            'sequence' => new SequenceValidator(),
        ];
    }

    public function importFromDocx(string $filePath, array $data): array
    {
        $this->currentLanguageId = $data['language_id'];
        $this->currentSubjectId = $data['subject_id'];
        $this->currentTopicId = $data['topic_id'];

        $this->errors = [];
        $this->uploadedCount = 0;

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

            // Extract content
            $html = $this->documentProcessor->extractContentAsHtml($filePath, $customTempDir);

            // Parse questions
            $questions = $this->parseQuestionsFromHtml($html);

            if (empty($questions)) {
                throw new \Exception('Hech qanday savol topilmadi. Fayl formatini tekshiring.');
            }

            // Validate all questions
            $this->validateAllQuestions($questions);

            if (!empty($this->errors)) {
                return [
                    'success' => false,
                    'uploaded_count' => 0,
                    'error_count' => count($this->errors),
                    'errors' => $this->errors,
                ];
            }

            // Save questions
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

    protected function parseQuestionsFromHtml(string $html): array
    {
        // STEP 1: HTML ni tekshirish
        Log::info('========================================');
        Log::info('STEP 1: INITIAL HTML CHECK');
        Log::info('========================================');
        Log::info('HTML length: ' . strlen($html));
        Log::info('Math tags count: ' . substr_count($html, '<math'));
        Log::info('Annotation tags: ' . substr_count($html, '<annotation'));
        Log::info('HTML Preview (first 1000 chars):');
        Log::info(substr($html, 0, 1000));

        // STEP 2: LaTeX cleaning
        if (substr_count($html, '<math') > 0) {
            Log::info('========================================');
            Log::info('STEP 2: CLEANING LATEX FROM HTML');
            Log::info('========================================');

            // 1. O'chirish: <annotation> taglar (LaTeX kod ichida)
            $beforeAnnotation = substr_count($html, '<annotation');
            $html = preg_replace('/<annotation[^>]*>.*?<\/annotation>/s', '', $html);
            $afterAnnotation = substr_count($html, '<annotation');
            Log::info("Removed annotation tags: {$beforeAnnotation} -> {$afterAnnotation}");

            // 2. O'chirish: <semantics> wrapper (kerak emas)
            $html = preg_replace('/<semantics>(.*?)<\/semantics>/s', '$1', $html);
            Log::info("Removed semantics wrapper");

            // 3. O'chirish: LaTeX inline format \(...\)
            $beforeInline = substr_count($html, '\\(');
            $html = preg_replace('/\\\\\(.*?\\\\\)/s', '', $html);
            $afterInline = substr_count($html, '\\(');
            Log::info("Removed inline LaTeX: {$beforeInline} -> {$afterInline}");

            // 4. O'chirish: LaTeX display format \[...\]
            $beforeDisplay = substr_count($html, '\\[');
            $html = preg_replace('/\\\\\[.*?\\\\\]/s', '', $html);
            $afterDisplay = substr_count($html, '\\[');
            Log::info("Removed display LaTeX: {$beforeDisplay} -> {$afterDisplay}");

            // 5. O'chirish: LaTeX commands
            $html = preg_replace('/\\\\[a-zA-Z]+[\\_\\^]?\{[^}]*\}/s', '', $html);
            $html = preg_replace('/\\\\[a-zA-Z]+(?![a-zA-Z])/s', '', $html);

            // 6. O'chirish: Orphaned tags
            $html = preg_replace('/<mrow>|<\/mrow>/i', '', $html);

            Log::info('After cleaning HTML (first 1000 chars):');
            Log::info(substr($html, 0, 1000));
        }

        $questions = [];

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            $lines = explode("\n", strip_tags($html, '<span><sup><sub><math><mi><mo><mn><mfrac><msup><msub><img>'));
        } else {
            $lines = $this->documentProcessor->extractLinesFromDom($body);
        }

        $currentQuestion = null;
        $context = [
            'next_question_type' => null,
            'current_question_type' => null,
            'answer_variants_started' => false,
            'left_items' => [],
            'right_items' => [],
            'sequence_items' => [],
            'left_items_title' => null,
            'right_items_title' => null,
        ];

        Log::info('========================================');
        Log::info('STEP 3: PARSING QUESTIONS');
        Log::info('========================================');
        Log::info('Total lines: ' . count($lines));

        foreach ($lines as $lineNum => $line) {
            $originalLine = $line;
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            $context['line_num'] = $lineNum;
            $context['original_line'] = $originalLine;

            // Check for format markers
            if (preg_match('/^\[MATCHING\]\s*$/i', $line)) {
                $context['next_question_type'] = 'matching';
                continue;
            }

            if (preg_match('/^\[SEQUENCE\]\s*$/i', $line)) {
                $context['next_question_type'] = 'sequence';
                continue;
            }

            // Handle images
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

            // Detect NEW QUESTION
            if (preg_match('/^(.+\?)\s+(\*?[A-Z]\..+)$/u', $line, $inlineMatch)) {
                $questionPart = trim($inlineMatch[1]);
                $answersPart = trim($inlineMatch[2]);
                $answersArray = preg_split('/(?=\*?[A-Z]\.)/u', $answersPart, -1, PREG_SPLIT_NO_EMPTY);
                $line = $questionPart;
                foreach (array_reverse($answersArray) as $ans) {
                    $ans = trim($ans);
                    if (!empty($ans)) {
                        array_splice($lines, $lineNum + 1, 0, [$ans]);
                    }
                }
            }

            if (preg_match('/^(\d+)\.\s*(.+)$/u', $line, $matches)) {
                $questionNumber = $matches[1];
                $questionText = trim($matches[2]);
            } elseif (preg_match('/^([^*\dA-Z].+\?)$/u', $line, $matches) && !$currentQuestion) {
                $questionNumber = count($questions) + 1;
                $questionText = trim($matches[1]);
            } else {
                $matches = null;
            }

            if (isset($matches) && $matches) {
                if ($currentQuestion) {
                    $parser = $this->parsers[$currentQuestion['type']] ?? null;
                    if ($parser) {
                        $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
                    }
                    $questions[] = $currentQuestion;
                }

                $questionType = $context['next_question_type'] ?? 'single_choice';
                if (isset($context['next_question_type'])) {
                    unset($context['next_question_type']);
                }

                Log::info("Question #{$questionNumber}: {$questionType}");

                $currentQuestion = [
                    'number' => $questionNumber,
                    'text' => $questionText,
                    'type' => $questionType,
                    'answers' => [],
                    'image' => $imageFile,
                ];
                $context['current_question_type'] = $questionType;
                $context['left_items'] = [];
                $context['right_items'] = [];
                $context['sequence_items'] = [];
                $context['answer_variants_started'] = false;
                $context['left_items_title'] = null;
                $context['right_items_title'] = null;

                continue;
            }

            if ($currentQuestion) {
                foreach ($this->parsers as $parser) {
                    if ($parser->canParse($line, $context)) {
                        $parser->parse($line, $currentQuestion, $context);
                        break;
                    }
                }
            }
        }

        if ($currentQuestion) {
            $parser = $this->parsers[$currentQuestion['type']] ?? null;
            if ($parser) {
                $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
            }
            $questions[] = $currentQuestion;
        }

        Log::info('========================================');
        Log::info('STEP 4: POST-PROCESSING');
        Log::info('========================================');

        // Post-processing: Har bir text dan annotation qoldiqlarini tozalash
        foreach ($questions as $index => &$question) {
            $question['text'] = $this->cleanLatexFromText($question['text']);

            if (isset($question['answers']) && is_array($question['answers'])) {
                foreach ($question['answers'] as &$answer) {
                    if (isset($answer['text'])) {
                        $answer['text'] = $this->cleanLatexFromText($answer['text']);
                    }
                }
            }

            if (isset($question['left_items'])) {
                foreach ($question['left_items'] as &$item) {
                    $item['text'] = $this->cleanLatexFromText($item['text']);
                }
            }

            if (isset($question['right_items'])) {
                foreach ($question['right_items'] as &$item) {
                    $item['text'] = $this->cleanLatexFromText($item['text']);
                }
            }
        }

        Log::info('Total questions: ' . count($questions));
        Log::info('Question 0 final text (first 300 chars): ' . substr($questions[0]['text'] ?? '', 0, 300));

        return $questions;
    }

    protected function validateAllQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            $questionNumber = $question['number'] ?? ($index + 1);

            try {
                $validator = $this->validators[$question['type']] ?? null;

                if (!$validator) {
                    $this->errors[] = [
                        'line' => $questionNumber,
                        'message' => 'Noma\'lum savol turi: ' . $question['type']
                    ];
                    continue;
                }

                $validation = $validator->validate($question);

                if (!$validation['valid']) {
                    $this->errors[] = [
                        'line' => $questionNumber,
                        'message' => $validation['message']
                    ];
                    continue;
                }

                // Additional validation for single choice
                if ($question['type'] === 'single_choice' && $validator instanceof SingleChoiceValidator) {
                    $validator->validateAnswerFormat($question['answers'], $questionNumber);
                }
            } catch (\Exception $e) {
                $this->errors[] = [
                    'line' => $questionNumber,
                    'message' => $e->getMessage()
                ];
            }
        }
    }

    protected function saveQuestions(array $questions): void
    {
        foreach ($questions as $question) {
            $imageName = !empty($question['image']) ? $question['image'] : 'medicaltest.png';

            // FAQAT custom img taglarni o'chirish, math ni saqlash
            $questionText = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $question['text']);
            $questionText = trim($questionText);

            $baseData = [
                'subject_id' => $this->currentSubjectId,
                'topic_id' => $this->currentTopicId,
                'language_id' => $this->currentLanguageId,
                'question_text' => $questionText,
                'image' => $imageName,
            ];

            switch ($question['type']) {
                case 'matching':
                    $this->saveMatchingQuestion($question, $baseData);
                    break;

                case 'sequence':
                    $this->saveSequenceQuestion($question, $baseData);
                    break;

                default:
                    $this->saveSingleChoiceQuestion($question, $baseData);
                    break;
            }

            $this->uploadedCount++;
        }
    }

    protected function saveSingleChoiceQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question['answers'] as $answer) {
            // FAQAT custom img taglarni o'chirish, math formulalarni saqlash
            $answerText = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $answer['text']);
            $answerText = trim($answerText);

            $cleanedAnswers[] = [
                'text' => $answerText,
                'is_correct' => $answer['is_correct'],
            ];
        }

        $baseData['type'] = Question::TYPE_SINGLE_CHOICE;
        $baseData['answers'] = $cleanedAnswers;

        $this->repository->createQuestion($baseData);
    }

    protected function saveMatchingQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question['answers'] as $answer) {
            // FAQAT custom img taglarni o'chirish
            $answerText = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $answer['text']);
            $answerText = trim($answerText);

            $cleanedAnswers[] = [
                'text' => $answerText,
                'is_correct' => $answer['is_correct'],
            ];
        }

        $baseData['left_items'] = $question['left_items'] ?? [];
        $baseData['right_items'] = $question['right_items'] ?? [];
        $baseData['left_items_title'] = $question['left_items_title'] ?? null;
        $baseData['right_items_title'] = $question['right_items_title'] ?? null;
        $baseData['answers'] = $cleanedAnswers;

        $this->repository->createMatchingQuestion($baseData);
    }

    protected function saveSequenceQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question['answers'] as $answer) {
            // FAQAT custom img taglarni o'chirish
            $answerText = preg_replace('/<img[^>]*data-image="[^"]*"[^>]*>/i', '', $answer['text']);
            $answerText = trim($answerText);

            $cleanedAnswers[] = [
                'text' => $answerText,
                'is_correct' => true,
                'order' => $answer['order'],
            ];
        }

        $baseData['answers'] = $cleanedAnswers;

        $this->repository->createSequenceQuestion($baseData);
    }

    public function parseHtmlContent(string $html): array
    {
        return $this->parseQuestionsFromHtml($html);
    }

    public function extractDocxContent(string $filePath): string
    {
        $customTempDir = storage_path('app/temp');

        if (!file_exists($customTempDir)) {
            mkdir($customTempDir, 0755, true);
        }

        putenv('TMPDIR=' . $customTempDir);
        putenv('TEMP=' . $customTempDir);
        putenv('TMP=' . $customTempDir);

        return $this->documentProcessor->extractContentAsHtml($filePath, $customTempDir);
    }


    public function parseSingleQuestionFromDocx(string $filePath, array $metadata): array
    {
        try {
            Log::info('=== PARSE SINGLE QUESTION FROM DOCX ===');
            Log::info('File path: ' . $filePath);
            Log::info('Metadata: ', $metadata);

            // Extract HTML
            Log::info('Extracting HTML content...');
            $html = $this->extractDocxContent($filePath);
            Log::info('HTML extracted, length: ' . strlen($html));

            // Parse questions
            Log::info('Parsing HTML to questions...');
            $questions = $this->parseHtmlContent($html);
            Log::info('Total questions parsed: ' . count($questions));

            // Validate: exactly one question
            if (count($questions) !== 1) {
                throw new \Exception('File must contain exactly ONE question. Found: ' . count($questions));
            }

            $question = $questions[0];
            Log::info('Parsed question type: ' . $question['type']);
            Log::info('Parsed question text preview: ' . substr($question['text'], 0, 100));

            // Validate: same type if type is specified
            if (isset($metadata['type']) && $question['type'] !== $metadata['type']) {
                throw new \Exception("Question type mismatch. Expected: {$metadata['type']}, Found: {$question['type']}");
            }

            // Log full question data for debugging
            Log::info('Full parsed question data: ', $question);

            // Ensure all required fields exist
            if (!isset($question['text']) || empty($question['text'])) {
                throw new \Exception('Question text is empty or missing');
            }

            if (!isset($question['answers']) || empty($question['answers'])) {
                throw new \Exception('No answers found in the question');
            }

            // For matching questions, ensure required fields
            if ($question['type'] === 'matching') {
                if (!isset($question['left_items']) || empty($question['left_items'])) {
                    throw new \Exception('Matching question missing left items');
                }
                if (!isset($question['right_items']) || empty($question['right_items'])) {
                    throw new \Exception('Matching question missing right items');
                }
            }

            // For sequence questions, ensure order field exists
            if ($question['type'] === 'sequence') {
                foreach ($question['answers'] as $answer) {
                    if (!isset($answer['order'])) {
                        throw new \Exception('Sequence answer missing order field');
                    }
                }
            }

            Log::info('=== PARSE SINGLE QUESTION COMPLETED ===');
            return $question;
        } catch (\Exception $e) {
            Log::error('Parse single question error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }

    protected function cleanLatexFromText(string $text): string
    {
        if (substr_count($text, '<math') > 0 || substr_count($text, 'annotation') > 0) {
            // 1. Remove <annotation> tags completely
            $text = preg_replace('/<annotation[^>]*>.*?<\/annotation>/s', '', $text);

            // 2. Remove <semantics> wrapper
            $text = preg_replace('/<semantics>(.*?)<\/semantics>/s', '$1', $text);

            // 3. Remove LaTeX inline: \(...\)
            $text = preg_replace('/\\\\\(.*?\\\\\)/s', '', $text);

            // 4. Remove LaTeX display: \[...\]
            $text = preg_replace('/\\\\\[.*?\\\\\]/s', '', $text);

            // 5. Remove LaTeX commands: \lim_{...}, etc
            $text = preg_replace('/\\\\[a-zA-Z]+[\\_\\^]?\{[^}]*\}/s', '', $text);
            $text = preg_replace('/\\\\[a-zA-Z]+(?![a-zA-Z])/s', '', $text);

            // 6. Remove orphaned MathML tags
            $text = preg_replace('/<mrow>|<\/mrow>/i', '', $text);

            // 7. Clean extra spaces
            $text = preg_replace('/\s+/', ' ', $text);
            $text = trim($text);
        }

        return $text;
    }
}

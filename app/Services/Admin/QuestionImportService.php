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
        $questions = [];

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            $lines = explode("\n", strip_tags($html, '<span><sup><sub><math><mrow><mi><mo><mn><mfrac><msup><msub><img>'));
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
        ];
        Log::info('=== PARSING QUESTIONS ===');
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
                Log::info("Line $lineNum: Found [MATCHING] marker - next question will be MATCHING");
                $context['next_question_type'] = 'matching';
                continue;
            }

            if (preg_match('/^\[SEQUENCE\]\s*$/i', $line)) {
                Log::info("Line $lineNum: Found [SEQUENCE] marker - next question will be SEQUENCE");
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
            if (preg_match('/^(\d+)\.\s*(.+)$/u', $line, $matches)) {
                // Save previous question
                if ($currentQuestion) {
                    // Finalize based on type
                    $parser = $this->parsers[$currentQuestion['type']] ?? null;
                    if ($parser) {
                        $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
                    }
                    $questions[] = $currentQuestion;
                }

                // Determine question type
                $questionType = $context['next_question_type'] ?? 'single_choice';

                if (isset($context['next_question_type'])) {
                    unset($context['next_question_type']);
                }

                $questionText = trim($matches[2]);

                $currentQuestion = [
                    'number' => $matches[1],
                    'text' => $questionText,
                    'type' => $questionType,
                    'answers' => [],
                    'image' => $imageFile,
                ];
                $context['current_question_type'] = $questionType;
                // Reset context for new question (lekin mode'larni emas!)
                $context['left_items'] = [];
                $context['right_items'] = [];
                $context['sequence_items'] = [];
                $context['answer_variants_started'] = false;

                Log::info("Line $lineNum: New question #{$matches[1]} type: {$questionType}");

                continue;
            }

            // Parse using appropriate parser
            if ($currentQuestion) {
                foreach ($this->parsers as $parser) {
                    if ($parser->canParse($line, $context)) {
                        $parser->parse($line, $currentQuestion, $context);
                        break; // Only one parser should handle the line
                    }
                }
            }
        }

        // Save last question
        if ($currentQuestion) {
            $parser = $this->parsers[$currentQuestion['type']] ?? null;
            if ($parser) {
                $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
            }
            $questions[] = $currentQuestion;
        }

        Log::info('=== PARSING COMPLETE ===');
        Log::info('Total questions parsed: ' . count($questions));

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
            $questionText = preg_replace('/<img[^>]*>/i', '', $question['text']);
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
            $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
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
            $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
            $answerText = trim($answerText);

            $cleanedAnswers[] = [
                'text' => $answerText,
                'is_correct' => $answer['is_correct'],
            ];
        }

        $baseData['left_items'] = $question['left_items'] ?? [];
        $baseData['right_items'] = $question['right_items'] ?? [];
        $baseData['answers'] = $cleanedAnswers;

        $this->repository->createMatchingQuestion($baseData);
    }

    protected function saveSequenceQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question['answers'] as $answer) {
            $answerText = preg_replace('/<img[^>]*>/i', '', $answer['text']);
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
}

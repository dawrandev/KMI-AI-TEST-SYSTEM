<?php

namespace App\Services\Admin\QuestionImport\Parsers;

use Illuminate\Support\Facades\Log;

class MatchingParser implements ParserInterface
{
    public function canParse(string $line, array $context): bool
    {
        return ($context['current_question_type'] ?? null) === 'matching';
    }

    public function parse(string $line, array &$currentQuestion, array &$context): void
    {
        $originalLine = $context['original_line'] ?? $line;
        $lineNum = $context['line_num'] ?? 0;
        $answerVariantsStarted = $context['answer_variants_started'] ?? false;

        // Parse left items (А., Б., В., Г.)
        if (!$answerVariantsStarted && preg_match('/^([А-ЯA-Z]+)\.\s*(.+)$/u', $line, $matches)) {
            $key = trim($matches[1]);
            $text = trim($matches[2]);
            $text = rtrim($text, ';');

            if (preg_match('/^[А-ЯA-Z]+$/u', $key) && mb_strlen($key) <= 2) {
                $context['left_items'][] = ['key' => $key, 'text' => $text];
                Log::info("Line $lineNum: Left item - {$key}: {$text}");
                return;
            }
        }

        // Parse right items (1), 2), 3), 4))
        if (!$answerVariantsStarted && preg_match('/^\*?(\d+)\)\s*(.+)$/u', $line, $matches)) {
            $key = trim($matches[1]);
            $text = trim($matches[2]);
            $text = rtrim($text, ';');

            // Agar matnda matching pattern YO'Q bo'lsa (А-1, Б-2 formatida emas)
            if (!preg_match('/[А-ЯA-Z]+-\d+/', $text)) {
                $context['right_items'][] = ['key' => $key, 'text' => $text];
                Log::info("Line $lineNum: Right item - {$key}: {$text}");
                return;
            }
        }

        // Parse matching answer variants (1) А-2, Б-1, В-4)
        if (preg_match('/^\*?(\d+)\)\s*(.+)$/u', $line, $matches)) {
            $answerText = trim($matches[2]);

            // Agar matching pattern bor bo'lsa (А-1, Б-2)
            if (preg_match('/[А-ЯA-Z]+-\d+/', $answerText)) {
                $context['answer_variants_started'] = true;
                $isCorrect = str_starts_with(trim($originalLine), '*');

                $currentQuestion['answers'][] = [
                    'text' => $answerText,
                    'is_correct' => $isCorrect,
                    'original_text' => $line,
                ];
                Log::info("Line $lineNum: Matching answer - {$answerText} (correct: " . ($isCorrect ? 'YES' : 'NO') . ")");
                return;
            }
        }

        // Section markers ending with colon
        if (preg_match('/:\s*$/u', $line) && !preg_match('/^\d+\)/', $line)) {
            $currentQuestion['text'] .= "\n" . $line;
            Log::info("Line $lineNum: Section header - {$line}");
            return;
        }

        // Continue question text
        if (!$answerVariantsStarted && !empty($line)) {
            if (!preg_match('/^[А-ЯA-Z]+\.\s/', $line) && !preg_match('/^\d+\)\s/', $line)) {
                $currentQuestion['text'] .= ' ' . $line;
                Log::info("Line $lineNum: Continuing question text");
            }
        }
    }

    public function getType(): string
    {
        return 'matching';
    }

    public function finalizeQuestion(array $question, array $context): array
    {
        $question['left_items'] = $context['left_items'] ?? [];
        $question['right_items'] = $context['right_items'] ?? [];
        return $question;
    }
}

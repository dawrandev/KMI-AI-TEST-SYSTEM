<?php

namespace App\Services\Admin\QuestionImport\Parsers;

use Illuminate\Support\Facades\Log;

class SingleChoiceParser implements ParserInterface
{
    public function canParse(string $line, array $context): bool
    {
        $currentType = $context['current_question_type'] ?? 'single_choice';
        return $currentType === 'single_choice';
    }

    public function parse(string $line, array &$currentQuestion, array &$context): void
    {
        $originalLine = $context['original_line'] ?? $line;
        $lineNum = $context['line_num'] ?? 0;

        // Parse answer options (a), b), c), d) yoki A., B., C.
        if (preg_match('/^\*?([a-zA-Z])[\.\)]\s*(.*)$/u', $line, $matches)) {
            $letter = $matches[1];
            $answerText = trim($matches[2]);
            $isCorrect = str_starts_with(trim($originalLine), '*');

            $currentQuestion['answers'][] = [
                'text' => $answerText,
                'is_correct' => $isCorrect,
                'original_text' => $line,
            ];

            Log::info("Line $lineNum: Single choice answer - {$letter}) {$answerText} (correct: " . ($isCorrect ? 'YES' : 'NO') . ")");
            return;
        }

        // Continue text
        if (!empty($line)) {
            if (empty($currentQuestion['answers'])) {
                $currentQuestion['text'] .= ' ' . $line;
            } else {
                $lastIndex = count($currentQuestion['answers']) - 1;
                $currentQuestion['answers'][$lastIndex]['text'] .= ' ' . $line;
            }
        }
    }

    public function getType(): string
    {
        return 'single_choice';
    }

    public function finalizeQuestion(array $question, array $context): array
    {
        // Single choice uchun maxsus finalization kerak emas
        return $question;
    }
}

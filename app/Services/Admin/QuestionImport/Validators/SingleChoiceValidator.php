<?php

namespace App\Services\Admin\QuestionImport\Validators;

class SingleChoiceValidator implements ValidatorInterface
{
    public function validate(array $question): array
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

    public function getType(): string
    {
        return 'single_choice';
    }

    /**
     * Validate answer format (a), b), c) or A., B., C.)
     */
    public function validateAnswerFormat(array $answers, $questionNumber): void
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
}

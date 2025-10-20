<?php

namespace App\Services\Admin\QuestionImport\Validators;

class MatchingValidator implements ValidatorInterface
{
    public function validate(array $question): array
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
            if (!preg_match('/[А-ЯA-Z\d]+-[А-ЯA-Z\d]+/', $text)) {
                return ['valid' => false, 'message' => 'Matching savol: Noto\'g\'ri javob formati. Masalan: А-2, Б-1, В-4'];
            }
        }

        return ['valid' => true, 'message' => ''];
    }

    public function getType(): string
    {
        return 'matching';
    }
}

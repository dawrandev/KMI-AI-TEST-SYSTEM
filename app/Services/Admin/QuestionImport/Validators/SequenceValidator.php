<?php

namespace App\Services\Admin\QuestionImport\Validators;

class SequenceValidator implements ValidatorInterface
{
    public function validate(array $question): array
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

        // Tekshirish: 1 dan N gacha barcha raqamlar mavjudmi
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

    public function getType(): string
    {
        return 'sequence';
    }
}

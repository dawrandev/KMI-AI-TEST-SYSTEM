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

        // ==========================================
        // 1. SARLAVHALARNI ANIQLASH
        // ==========================================

        // Agar satr ":" bilan tugasa va bu sarlavha bo'lishi mumkin
        if (!$answerVariantsStarted && preg_match('/^(.+):\s*$/u', $line, $matches)) {
            $titleText = trim($matches[1]);

            // Left items sarlavhasi (left items hali boshlanmagan)
            if (empty($context['left_items']) && empty($context['left_items_title'])) {
                $context['left_items_title'] = $titleText . ':';
                Log::info("Line $lineNum: Left items title - {$titleText}:");
                return;
            }

            // Right items sarlavhasi (left items bor, lekin right items yo'q)
            if (!empty($context['left_items']) && empty($context['right_items']) && empty($context['right_items_title'])) {
                $context['right_items_title'] = $titleText . ':';
                Log::info("Line $lineNum: Right items title - {$titleText}:");
                return;
            }
        }

        // ==========================================
        // 2. LEFT ITEMS (А, Б, В, Г)
        // ==========================================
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

        // ==========================================
        // 3. JAVOB VARIANTLARI yoki RIGHT ITEMS
        // ==========================================
        if (preg_match('/^\*?(\d+)\)\s*(.+)$/u', $line, $matches)) {
            $key = trim($matches[1]);
            $text = trim($matches[2]);
            $text = rtrim($text, ';');
            $isCorrect = str_starts_with(trim($originalLine), '*');

            // MUHIM: Matching pattern tekshiruvi
            // Agar matnda А-1, Б-2 yoki 1-А, 2-Б formatida pattern bor bo'lsa - bu JAVOB VARIANTI
            $hasMatchingPattern = preg_match('/[А-ЯA-Z0-9]+-[А-ЯA-Z0-9]+/', $text);

            // Agar javob variantlari boshlangan yoki pattern bor bo'lsa - bu javob varianti
            if ($hasMatchingPattern || $answerVariantsStarted) {
                $context['answer_variants_started'] = true;

                $currentQuestion['answers'][] = [
                    'text' => $text,
                    'is_correct' => $isCorrect,
                    'original_text' => $line,
                ];

                Log::info("Line $lineNum: Matching answer - {$text} (correct: " . ($isCorrect ? 'YES' : 'NO') . ")");
                return;
            }

            // Aks holda - bu right item (faqat javob variantlari boshlanmagan bo'lsa)
            $context['right_items'][] = ['key' => $key, 'text' => $text];
            Log::info("Line $lineNum: Right item - {$key}: {$text}");
            return;
        }

        // ==========================================
        // 4. SAVOL MATNI DAVOMI
        // ==========================================
        if (!$answerVariantsStarted && !empty($line)) {
            // Agar bu sarlavha yoki variant emas, savolga qo'shamiz
            if (
                !preg_match('/^[А-ЯA-Z]+\.\s/', $line) &&
                !preg_match('/^\*?\d+\)\s/', $line) &&
                !preg_match('/:\s*$/', $line)
            ) {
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
        $question['left_items_title'] = $context['left_items_title'] ?? null;
        $question['right_items_title'] = $context['right_items_title'] ?? null;

        return $question;
    }
}

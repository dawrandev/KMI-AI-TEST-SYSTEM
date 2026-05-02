<?php

namespace App\Services;

use App\Models\StudentAiInsight;
use App\Models\TestResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAnalysisService
{
    private string $apiKey;
    private string $model;
    private string $apiUrl;

    public function __construct()
    {
        $this->apiKey = config('services.claude.api_key');
        $this->model  = config('services.claude.model');
        $this->apiUrl = config('services.claude.api_url');
    }

    /**
     * Get or generate AI insight for a completed test result.
     * Returns cached result if it already exists.
     */
    public function getOrGenerate(TestResult $testResult): StudentAiInsight
    {
        $existing = StudentAiInsight::where('test_result_id', $testResult->id)->first();

        if ($existing) {
            return $existing;
        }

        return $this->generate($testResult);
    }

    /**
     * Generate and persist a new AI insight for the given test result.
     */
    private function generate(TestResult $testResult): StudentAiInsight
    {
        $testResult->loadMissing([
            'studentAnswers.question.topic.translations',
            'studentAnswers.answer',
            'testAssignment.subject.translations',
            'testAssignment.language',
            'student',
        ]);

        $context      = $this->buildContext($testResult);
        $analysisText = $this->callClaude($context);

        return StudentAiInsight::create([
            'test_result_id' => $testResult->id,
            'analysis'       => $analysisText,
            'weak_topics'    => $context['weak_topics'],
            'strong_topics'  => $context['strong_topics'],
        ]);
    }

    /**
     * Build structured context from the test result for the AI prompt.
     */
    private function buildContext(TestResult $testResult): array
    {
        $language   = $testResult->testAssignment->language;
        $languageId = $language?->id;

        $subjectTranslation = $testResult->testAssignment->subject?->translations
            ->where('language_id', $languageId)->first();
        $subjectName = $subjectTranslation?->text
            ?? $testResult->testAssignment->subject?->translations->first()?->text
            ?? 'Unknown Subject';

        $topicStats   = [];
        $wrongDetails = [];

        foreach ($testResult->studentAnswers as $studentAnswer) {
            $question = $studentAnswer->question;
            if (!$question) {
                continue;
            }

            $topicTranslation = $question->topic?->translations
                ->where('language_id', $languageId)->first();
            $topicName = $topicTranslation?->text
                ?? $question->topic?->translations->first()?->text
                ?? 'Unknown Topic';

            if (!isset($topicStats[$topicName])) {
                $topicStats[$topicName] = ['total' => 0, 'correct' => 0];
            }
            $topicStats[$topicName]['total']++;

            if ($studentAnswer->is_correct) {
                $topicStats[$topicName]['correct']++;
            } else {
                $wrongDetails[] = [
                    'topic'    => $topicName,
                    'question' => strip_tags($question->text ?? ''),
                ];
            }
        }

        $weakTopics   = [];
        $strongTopics = [];

        foreach ($topicStats as $topic => $stats) {
            $pct = $stats['total'] > 0 ? round($stats['correct'] / $stats['total'] * 100) : 0;
            $entry = ['topic' => $topic, 'correct' => $stats['correct'], 'total' => $stats['total'], 'pct' => $pct];

            if ($pct < 60) {
                $weakTopics[] = $entry;
            } elseif ($pct >= 80) {
                $strongTopics[] = $entry;
            }
        }

        usort($weakTopics, fn($a, $b) => $a['pct'] <=> $b['pct']);

        return [
            'student_name'   => $testResult->student?->full_name ?? 'Student',
            'subject'        => $subjectName,
            'language_code'  => $language?->code ?? 'uz',
            'score'          => round($testResult->score, 1),
            'grade'          => $testResult->grade,
            'total'          => $testResult->studentAnswers->count(),
            'correct'        => $testResult->correct_answers,
            'incorrect'      => $testResult->studentAnswers->where('is_correct', false)->count(),
            'topic_stats'    => $topicStats,
            'weak_topics'    => $weakTopics,
            'strong_topics'  => $strongTopics,
            'wrong_details'  => array_slice($wrongDetails, 0, 8),
        ];
    }

    /**
     * Call the Anthropic Claude API and return the analysis text.
     *
     * @throws \RuntimeException when API call fails
     */
    private function callClaude(array $context): string
    {
        $response = Http::timeout(60)
            ->withHeaders([
                'x-api-key'         => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])
            ->post($this->apiUrl, [
                'model'      => $this->model,
                'max_tokens' => 1500,
                'system'     => $this->buildSystemPrompt($context['language_code']),
                'messages'   => [
                    ['role' => 'user', 'content' => $this->buildUserMessage($context)],
                ],
            ]);

        if ($response->failed()) {
            Log::error('Claude API error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            throw new \RuntimeException('AI tahlil xizmati hozircha mavjud emas. Keyinroq urinib ko\'ring.');
        }

        return $response->json('content.0.text') ?? '';
    }

    private function buildSystemPrompt(string $languageCode): string
    {
        $isUzbek = str_starts_with(strtolower($languageCode), 'uz');

        if ($isUzbek) {
            return <<<PROMPT
Siz KMI (Kimyo-Meditsina Instituti) Test tizimining mutaxassis tibbiyot ta'lim professorisiniz. 25 yillik klinik va akademik tajribaga egasiz. Vazifangiz tibbiyot talabalariga aniq, professional va konstruktiv test natijalarini tahlil qilib berish.

TAHLIL TAMOYILLARI:
- Klinik jihatdan aniq — har bir tavsiya zamonaviy tibbiy standartlarga (WHO, klinik protokollar) mos kelishi kerak
- Diagnostik jihatdan aniq — talabaning tushunmaydigan AYNAN qaysi kontseptsiyalar, kasalliklar yoki mexanizmlarni ko'rsating
- Pedagogik jihatdan tuzilgan — tavsiyalar amaliy va ustuvorlikka ko'ra tartiblangan bo'lishi kerak
- Professional va rag'batlantiruvchi — akademik qat'iylikni saqlab, talabani qo'llab-quvvatlang

FORMAT (AYNAN shu tartibda yozing, sarlavhalar bilan):

## 📊 Umumiy Baholash
(2-3 jumla: ball, natija darajasi va umumiy taassurot)

## 🔴 Zaif Tomonlar
(Aniq mavzular, anatomik/fiziologik kontseptsiyalar yoki klinik jarayonlar bo'yicha bilim bo'shliqlari. Umumiy emas — ANIQ bo'ling)

## 🟢 Kuchli Tomonlar
(Talaba yaxshi bilgan mavzular — ularni tan oling)

## 📚 O'qish Tavsiyalari
(Har bir zaif mavzu uchun — qaysi bo'lim, qanday kontseptsiyalar, qanday amaliy yondashuv. Konkret bo'ling)

## 🎯 Keyingi Qadam
(1-2 jumla: rag'batlantiruvchi xulosa va maqsad)

MUHIM: Faqat berilgan ma'lumotlar asosida tahlil qiling. Umumiy gaplardan saqlaning. O'zbek tilida yozing.
PROMPT;
        }

        return <<<PROMPT
You are an expert medical education professor at KMI (Chemistry and Medicine Institute) with 25+ years of clinical and academic expertise. Your role is to provide precise, professional, and constructive test performance analysis to medical students.

ANALYSIS PRINCIPLES:
- Clinically accurate — every recommendation must align with current medical standards (WHO, clinical protocols, USMLE)
- Diagnostically specific — identify EXACTLY which concepts, conditions, or mechanisms the student needs to master
- Pedagogically structured — recommendations must be actionable and prioritized
- Professionally encouraging — maintain academic rigor while supporting student development

FORMAT (write in EXACTLY this order, with headings):

## 📊 Overall Assessment
(2-3 sentences: score, performance level, and general impression)

## 🔴 Areas Needing Improvement
(Specific topics, anatomical/physiological concepts, or clinical processes with knowledge gaps. NOT generic — be SPECIFIC)

## 🟢 Strong Areas
(Topics the student understood well — acknowledge their strengths)

## 📚 Study Recommendations
(For each weak area — specific chapter, concepts to master, clinical approach. Be concrete)

## 🎯 Next Steps
(1-2 sentences: motivational closing and goal)

IMPORTANT: Analyze ONLY based on the provided data. Avoid generic statements. Write in English.
PROMPT;
    }

    private function buildUserMessage(array $context): string
    {
        $topicBreakdown = '';
        foreach ($context['topic_stats'] as $topic => $stats) {
            $pct = $stats['total'] > 0 ? round($stats['correct'] / $stats['total'] * 100) : 0;
            $status = $pct >= 80 ? '✅' : ($pct >= 60 ? '⚠️' : '❌');
            $topicBreakdown .= "  {$status} {$topic}: {$stats['correct']}/{$stats['total']} ({$pct}%)\n";
        }

        $wrongQuestions = '';
        foreach ($context['wrong_details'] as $i => $item) {
            $num = $i + 1;
            $wrongQuestions .= "  {$num}. [{$item['topic']}] {$item['question']}\n";
        }

        $grade = $context['grade'] ? "Baho: {$context['grade']}" : 'Baho: 2 (qoniqarsiz)';

        return <<<MSG
Talaba: {$context['student_name']}
Fan: {$context['subject']}
Ball: {$context['score']}% | {$grade}
Jami savollar: {$context['total']} | To'g'ri: {$context['correct']} | Xato: {$context['incorrect']}

MAVZULAR BO'YICHA NATIJALAR:
{$topicBreakdown}
XATO JAVOB BERILGAN SAVOLLAR:
{$wrongQuestions}
MSG;
    }
}

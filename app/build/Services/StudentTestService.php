<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services;

use App\Models\Student;
use App\Models\StudentAnswer;
use App\Models\TestAssignment;
use App\Models\TestResult;
use App\Repositories\StudentTestRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class StudentTestService
{
    protected StudentTestRepository $repository;
    public function __construct(StudentTestRepository $repository)
    {
        $this->repository = $repository;
    }
    public function getAvailableTestsWithStatus(Student $student): Collection
    {
        $availableTests = $this->repository->getAvailableTests($student->group_id);
        return $availableTests->map(function ($test) use ($student) {
            $testResult = $this->repository->findTestResult($test->id, $student->id);
            $test->student_status = $testResult ? $testResult->status : "\x6e\157\x74\137\163\x74\141\162\x74\145\144";
            $test->test_result = $testResult;
            return $test;
        });
    }
    public function validateTestAccess(TestAssignment $testAssignment, Student $student): array
    {
        if (!($testAssignment->group_id != $student->group_id)) {
            goto YXXnz;
        }
        return ["\163\165\143\143\x65\163\x73" => false, "\x6d\x65\163\x73\x61\147\145" => __("\131\x6f\x75\40\x61\x72\x65\x20\156\157\164\40\x61\154\154\157\167\145\x64\x20\164\157\40\x74\141\x6b\x65\40\x74\150\x69\163\x20\164\145\x73\164")];
        YXXnz:
        if ($testAssignment->is_active) {
            goto OtfGw;
        }
        return ["\x73\165\x63\143\145\x73\x73" => false, "\x6d\145\x73\x73\141\147\x65" => __("\124\150\x65\x20\164\145\163\x74\40\x69\163\40\x6e\x6f\164\40\x61\x63\164\x69\x76\145")];
        OtfGw:
        if (!($testAssignment->start_time > now())) {
            goto Zsd54;
        }
        return ["\163\x75\143\x63\145\163\163" => false, "\x6d\145\163\x73\x61\147\145" => __("\x54\x68\x65\x20\x74\145\x73\164\40\x68\x61\x73\40\x6e\157\164\40\x73\164\x61\x72\x74\x65\x64\x20\171\x65\x74")];
        Zsd54:
        if (!($testAssignment->end_time < now())) {
            goto g_osR;
        }
        return ["\x73\x75\143\x63\145\163\163" => false, "\155\145\x73\x73\141\147\x65" => __("\x54\x68\145\40\x74\x65\163\x74\x20\164\151\155\145\40\150\x61\163\x20\145\x78\x70\x69\162\145\144")];
        g_osR:
        return ["\163\x75\x63\143\145\163\x73" => true];
    }
    public function validateTestResult(TestResult $testResult): array
    {
        if (!($testResult->status == "\x63\x6f\x6d\x70\x6c\x65\x74\x65\144")) {
            goto W7kSU;
        }
        return ["\163\x75\143\x63\145\x73\x73" => false, "\x6d\x65\x73\163\141\147\145" => __("\x59\x6f\x75\40\x68\141\166\x65\40\141\154\x72\145\141\x64\171\40\x63\x6f\x6d\160\154\x65\x74\145\144\x20\x74\x68\151\x73\x20\x74\x65\x73\x74")];
        W7kSU:
        if (!($testResult->status == "\151\x6e\x5f\x70\162\157\x67\x72\x65\163\163")) {
            goto jHHEn;
        }
        return ["\163\165\x63\143\x65\163\x73" => true, "\x72\x65\x64\x69\x72\145\x63\164" => true, "\x6d\145\x73\163\x61\147\145" => __("\x54\145\163\x74\40\141\154\162\145\x61\144\x79\x20\151\x6e\40\x70\162\157\x67\x72\145\x73\x73")];
        jHHEn:
        return ["\163\x75\x63\x63\145\163\x73" => true];
    }
    public function startTest(TestAssignment $testAssignment, TestResult $testResult): void
    {
        DB::beginTransaction();
        try {
            $selectedQuestions = $this->selectQuestions($testAssignment);
            if (!($selectedQuestions->count() < $testAssignment->question_count)) {
                goto Q_Nid;
            }
            throw new \Exception(__("\116\157\x74\x20\145\x6e\157\165\147\x68\40\161\x75\x65\163\x74\151\157\156\163\40\141\x76\141\x69\154\141\142\x6c\x65"));
            Q_Nid:
            $this->repository->updateTestResultStatus($testResult, ["\x73\164\x61\164\165\x73" => "\x69\156\137\x70\x72\x6f\147\162\x65\163\x73", "\x73\x74\141\162\x74\x65\144\137\141\x74" => now()]);
            foreach ($selectedQuestions->shuffle() as $order => $question) {
                $this->repository->createStudentAnswer(["\x74\145\x73\164\137\162\145\163\x75\154\164\x5f\x69\144" => $testResult->id, "\161\x75\x65\x73\164\x69\157\x6e\x5f\x69\x64" => $question->id, "\141\x6e\x73\x77\x65\162\x5f\151\144" => null, "\x69\x73\x5f\143\x6f\162\162\145\x63\164" => false, "\x6f\162\144\145\162" => $order + 1]);
                m5Umt:
            }
            qESiL:
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    protected function selectQuestions(TestAssignment $testAssignment): Collection
    {
        $topics = $this->repository->getTopicsWithQuestions($testAssignment->subject_id);
        $totalQuestions = $testAssignment->question_count;
        $topicCount = $topics->count();
        $questionsPerTopic = floor($totalQuestions / $topicCount);
        $remainingQuestions = $totalQuestions % $topicCount;
        $selectedQuestions = collect();
        foreach ($topics as $index => $topic) {
            $count = $questionsPerTopic + ($index < $remainingQuestions ? 1 : 0);
            $topicQuestions = $this->repository->getRandomQuestionsByTopic($testAssignment->subject_id, $testAssignment->language_id, $topic->id, $count);
            $selectedQuestions = $selectedQuestions->merge($topicQuestions);
            elF0w:
        }
        Ltp9S:
        if (!($selectedQuestions->count() < $totalQuestions)) {
            goto S6XY0;
        }
        $usedQuestionIds = $selectedQuestions->pluck("\151\144")->toArray();
        $needed = $totalQuestions - $selectedQuestions->count();
        $additionalQuestions = $this->repository->getAdditionalRandomQuestions($testAssignment->subject_id, $testAssignment->language_id, $usedQuestionIds, $needed);
        $selectedQuestions = $selectedQuestions->merge($additionalQuestions);
        S6XY0:
        return $selectedQuestions;
    }
    public function prepareTestData(TestAssignment $testAssignment, TestResult $testResult, Student $student): array
    {
        if (!($testAssignment->language && $testAssignment->language->code)) {
            goto s1To8;
        }
        App::setLocale($testAssignment->language->code);
        session()->put("\x6c\x6f\143\141\x6c\x65", $testAssignment->language->code);
        s1To8:
        $studentAnswers = $this->repository->getStudentAnswersWithRelations($testResult->id, $testAssignment->language_id);
        $questions = $this->processQuestions($studentAnswers, $testAssignment, $student);
        $totalSeconds = $testAssignment->duration * 60;
        $elapsedSeconds = now()->diffInSeconds($testResult->started_at);
        $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);
        return ["\x74\145\163\x74\101\163\x73\x69\x67\156\155\x65\x6e\164" => $testAssignment, "\164\145\x73\164\x52\145\163\x75\154\x74" => $testResult, "\161\165\145\163\164\151\x6f\156\x73" => $questions, "\x73\164\x75\144\x65\156\x74\x41\156\x73\167\x65\162\x73" => $studentAnswers, "\154\141\x6e\x67\x75\141\147\x65" => $testAssignment->language, "\x72\x65\155\x61\151\156\151\156\147\123\x65\x63\157\x6e\x64\163" => $remainingSeconds, "\x74\x6f\x74\x61\x6c\x53\145\143\157\x6e\x64\163" => $totalSeconds, "\x73\x74\141\x72\164\145\x64\x41\x74" => $testResult->started_at->timestamp, "\x74\162\141\x6e\x73\x6c\141\164\x69\157\156\x73" => $this->getTranslations()];
    }
    protected function processQuestions(Collection $studentAnswers, TestAssignment $testAssignment, Student $student): Collection
    {
        return $studentAnswers->map(function ($studentAnswer) use ($testAssignment, $student) {
            $question = $studentAnswer->question;
            if ($question) {
                goto P09BV;
            }
            return null;
            P09BV:
            if (!$question->text) {
                goto D734G;
            }
            $question->text = html_entity_decode($question->text, ENT_QUOTES | ENT_XML1, "\x55\124\x46\x2d\x38");
            D734G:
            if (!($question->answers && $question->answers->isNotEmpty())) {
                goto egjJ1;
            }
            if ($question->type === "\x73\x65\161\x75\x65\x6e\143\145") {
                goto sL3Ho;
            }
            $question->answers = $this->shuffleAnswers($question->answers, $testAssignment, $question, $student);
            if ($question->type === "\163\x69\x6e\x67\x6c\145\137\143\x68\x6f\151\x63\x65") {
                goto Z8Nw9;
            }
            $question->is_multiple = false;
            goto hAzVg;
            Z8Nw9:
            $correctCount = $question->answers->where("\x69\x73\x5f\143\157\162\x72\145\143\164", true)->count();
            $question->is_multiple = $correctCount > 1;
            hAzVg:
            goto PGY2C;
            sL3Ho:
            $question->answers = $question->answers->map(function ($answer) {
                if (!isset($answer->text)) {
                    goto kY3X3;
                }
                $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, "\125\124\x46\x2d\x38");
                kY3X3:
                return $answer;
            });
            $question->is_multiple = false;
            PGY2C:
            egjJ1:
            if (!method_exists($question, "\x6d\141\x74\x63\x68\151\x6e\x67\x50\x61\x69\162\x73")) {
                goto qBS63;
            }
            $pairs = $question->matchingPairs()->get();
            $pairs->each(function ($pair) {
                if (!$pair->text) {
                    goto W8T15;
                }
                $pair->text = html_entity_decode($pair->text, ENT_QUOTES | ENT_XML1, "\x55\x54\x46\x2d\70");
                W8T15:
            });
            qBS63:
            $question->is_answered = !is_null($studentAnswer->answer_id) || !is_null($studentAnswer->answer_text);
            $question->student_answer_id = $studentAnswer->id;
            if ($studentAnswer->answer_id) {
                goto b4M97;
            }
            if ($studentAnswer->answer_text) {
                goto mwvA8;
            }
            goto MUFLc;
            b4M97:
            $question->selected_answer_id = $studentAnswer->answer_id;
            goto MUFLc;
            mwvA8:
            $question->selected_answer_text = $studentAnswer->answer_text;
            MUFLc:
            return $question;
        })->filter()->values();
    }
    protected function shuffleAnswers(Collection $answers, TestAssignment $testAssignment, $question, Student $student): Collection
    {
        $seed = crc32($testAssignment->id . "\55" . $question->id . "\x2d" . $student->id);
        $answersArray = $answers->toArray();
        mt_srand($seed);
        shuffle($answersArray);
        mt_srand();
        return collect($answersArray)->map(function ($answer) {
            if (is_array($answer)) {
                goto YobQ1;
            }
            if (!isset($answer->text)) {
                goto YmKlE;
            }
            $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, "\x55\x54\x46\x2d\70");
            YmKlE:
            return $answer;
            goto aqC1T;
            YobQ1:
            if (!isset($answer["\164\145\x78\x74"])) {
                goto eW3dG;
            }
            $answer["\x74\x65\x78\164"] = html_entity_decode($answer["\164\x65\170\x74"], ENT_QUOTES | ENT_XML1, "\x55\x54\106\55\x38");
            eW3dG:
            return (object) $answer;
            aqC1T:
        });
    }
    protected function getTranslations(): array
    {
        return ["\x74\x69\x6d\145\125\x70\x54\151\164\x6c\x65" => __("\124\x69\x6d\145\40\x69\163\40\165\x70\x21"), "\164\x69\155\x65\x55\x70\x54\x65\170\x74" => __("\124\145\163\164\x20\151\163\x20\142\x65\x69\x6e\147\40\x63\x6f\x6d\x70\x6c\145\164\x65\144\x20\141\x75\x74\157\x6d\141\x74\151\143\x61\154\x6c\171\56\56\x2e"), "\x77\141\162\x6e\x69\x6e\147\124\x69\164\x6c\145" => __("\x57\x61\162\156\151\156\x67\x21"), "\163\145\x6c\x65\x63\164\101\x6e\x73\x77\x65\x72" => __("\x50\154\x65\141\163\x65\40\x73\x65\154\x65\x63\x74\x20\141\x6e\x20\141\x6e\163\x77\x65\162\41"), "\145\x6e\x74\x65\162\x53\x65\x71\165\145\x6e\x63\x65" => __("\x50\154\x65\141\163\x65\x20\145\x6e\x74\x65\162\40\164\x68\145\x20\143\157\x72\162\145\143\x74\40\x73\145\161\165\x65\x6e\143\145\x21"), "\x65\x6e\164\x65\162\x4d\141\x74\x63\150\151\156\147" => __("\x50\x6c\145\141\163\145\x20\x63\157\x6d\x70\x6c\145\164\x65\x20\x61\x6c\x6c\x20\155\x61\x74\x63\x68\151\156\147\40\160\141\x69\x72\163\41"), "\x69\156\166\x61\x6c\151\x64\123\x65\161\165\x65\x6e\x63\145" => __("\111\x6e\x76\x61\x6c\x69\x64\40\x73\x65\x71\165\145\x6e\x63\145\x21\40\x55\163\x65\40\x6e\x75\x6d\x62\145\162\163\40\x66\x72\x6f\x6d\40\x31\x20\164\157\40\x4e\40\x77\151\x74\150\157\x75\164\40\162\145\x70\145\x74\151\x74\151\157\x6e\x2e"), "\145\162\x72\x6f\x72\124\x69\164\154\145" => __("\x45\x72\162\157\162\41"), "\x65\162\x72\157\x72\117\143\143\x75\162\x72\145\x64" => __("\x41\156\x20\145\162\x72\157\162\x20\157\x63\x63\x75\x72\162\145\144"), "\x73\145\162\166\x65\162\105\x72\162\157\x72" => __("\x43\157\165\154\144\40\x6e\x6f\x74\40\x63\x6f\x6e\x6e\145\x63\x74\40\164\x6f\x20\x73\145\x72\x76\x65\162"), "\x66\151\156\x69\163\x68\124\x69\x74\154\145" => __("\106\151\x6e\151\x73\150\40\x54\145\163\164"), "\x66\x69\156\151\x73\x68\x54\x65\x78\164" => __("\101\x72\x65\40\x79\157\x75\x20\163\x75\x72\145\40\171\x6f\165\x20\x77\x61\156\164\40\164\x6f\40\x66\151\x6e\x69\163\x68\x20\x74\x68\145\x20\164\145\x73\164\77"), "\171\145\x73\x46\x69\x6e\151\163\150" => __("\x59\x65\163\54\x20\146\x69\x6e\x69\x73\150"), "\x63\141\156\x63\145\x6c" => __("\103\x61\x6e\143\145\154"), "\164\x65\163\164\106\151\156\151\x73\x68\145\x64" => __("\x54\x65\x73\164\40\106\151\156\x69\x73\x68\x65\x64\41"), "\141\x6e\163\167\x65\x72\145\x64\121\165\145\x73\x74\x69\157\x6e\163" => __("\101\156\x73\x77\x65\162\x65\144\40\121\165\x65\163\164\151\x6f\156\163"), "\x63\157\162\162\145\143\x74\x41\156\163\x77\x65\x72\x73" => __("\103\x6f\x72\162\145\143\164\40\101\x6e\163\x77\x65\162\x73"), "\163\x63\157\x72\145" => __("\x53\143\157\x72\x65"), "\x74\151\155\x65\125\163\145\144" => __("\x54\x69\155\145\x20\125\163\x65\144"), "\154\157\147\157\x75\x74" => __("\x4c\x6f\x67\157\x75\164"), "\x63\x61\x6e\156\x6f\x74\x53\145\x6c\145\x63\164\x41\x6c\x6c" => __("\131\x6f\165\40\143\x61\x6e\156\x6f\x74\x20\163\x65\x6c\145\x63\x74\40\141\x6c\154\40\x76\x61\x72\x69\x61\x6e\x74\163\x21"), "\141\156\x73\x77\x65\x72\123\165\x62\155\151\x74\164\145\144" => __("\x41\156\163\167\145\162\40\163\x75\142\x6d\x69\x74\x74\x65\144")];
    }
    public function submitAnswer(array $data): array
    {
        $studentAnswer = $this->repository->findStudentAnswer($data["\163\x74\165\x64\x65\156\x74\137\x61\156\163\x77\x65\x72\x5f\x69\144"]);
        $question = $studentAnswer->question;
        $isCorrect = false;
        $partialScore = 0;
        if ($data["\161\165\145\163\164\x69\157\x6e\x5f\x74\171\x70\145"] === "\x73\x69\x6e\x67\x6c\x65\137\143\150\x6f\x69\x63\x65") {
            goto xpThv;
        }
        if ($data["\161\x75\145\x73\x74\151\x6f\156\137\164\x79\160\145"] === "\155\x61\x74\143\150\x69\156\147") {
            goto wA0zy;
        }
        if ($data["\161\x75\145\163\164\151\157\x6e\x5f\x74\171\x70\145"] === "\x73\x65\161\x75\145\156\x63\x65") {
            goto iS1pz;
        }
        goto tMIdQ;
        xpThv:
        [$isCorrect, $partialScore] = $this->processSingleChoiceAnswer($data, $question, $studentAnswer);
        goto tMIdQ;
        wA0zy:
        [$isCorrect, $partialScore] = $this->processMatchingAnswer($data, $question, $studentAnswer);
        goto tMIdQ;
        iS1pz:
        [$isCorrect, $partialScore] = $this->processSequenceAnswer($data, $question, $studentAnswer);
        tMIdQ:
        return ["\163\x75\143\143\145\x73\x73" => true, "\x69\163\137\143\x6f\x72\162\145\x63\164" => $isCorrect, "\x70\141\162\x74\x69\x61\154\x5f\x73\143\x6f\x72\x65" => $partialScore];
    }
    protected function processSingleChoiceAnswer(array $data, $question, StudentAnswer $studentAnswer): array
    {
        if (!empty($data["\x61\x6e\x73\x77\145\162\137\151\144\x73"])) {
            goto hgEEP;
        }
        $answer = \App\Models\Answer::find($data["\141\156\163\x77\x65\162\137\x69\144"]);
        $isCorrect = $answer && $answer->is_correct;
        $partialScore = $isCorrect ? 100 : 0;
        $this->repository->updateStudentAnswer($studentAnswer, ["\x61\156\163\x77\145\x72\137\x69\144" => $data["\x61\x6e\x73\167\145\x72\137\151\x64"], "\x61\x6e\163\x77\x65\x72\137\x74\x65\x78\x74" => null, "\151\x73\137\x63\157\162\162\145\143\164" => $isCorrect, "\160\141\162\x74\x69\x61\154\137\163\x63\157\x72\x65" => $partialScore]);
        return [$isCorrect, $partialScore];
        goto bMV2j;
        hgEEP:
        $selectedAnswerIds = array_map("\x69\x6e\x74\166\141\x6c", explode("\54", $data["\141\x6e\x73\167\x65\162\137\x69\x64\163"]));
        $correctAnswerIds = $question->answers()->where("\x69\163\137\x63\x6f\162\x72\x65\143\164", true)->pluck("\x69\x64")->toArray();
        $totalCorrectAnswers = count($correctAnswerIds);
        $correctSelectedCount = count(array_intersect($selectedAnswerIds, $correctAnswerIds));
        $incorrectSelectedCount = count(array_diff($selectedAnswerIds, $correctAnswerIds));
        $partialScore = 0;
        if (!($totalCorrectAnswers > 0)) {
            goto PEuGC;
        }
        $partialScore = max(0, ($correctSelectedCount - $incorrectSelectedCount) / $totalCorrectAnswers);
        $partialScore = round($partialScore * 100, 2);
        PEuGC:
        sort($selectedAnswerIds);
        sort($correctAnswerIds);
        $isCorrect = $selectedAnswerIds === $correctAnswerIds;
        $this->repository->updateStudentAnswer($studentAnswer, ["\141\156\163\167\x65\162\x5f\x69\x64" => null, "\141\x6e\x73\x77\145\x72\137\164\145\x78\164" => $data["\141\156\163\167\x65\162\137\151\144\x73"], "\151\163\137\143\x6f\162\x72\145\143\x74" => $isCorrect, "\x70\141\162\x74\151\x61\x6c\137\163\x63\157\162\145" => $partialScore]);
        return [$isCorrect, $partialScore];
        bMV2j:
    }
    protected function processMatchingAnswer(array $data, $question, StudentAnswer $studentAnswer): array
    {
        $userAnswer = $data["\x61\x6e\163\x77\145\162\137\164\145\x78\x74"];
        $correctAnswer = $question->answers()->where("\151\163\137\x63\157\x72\162\145\x63\x74", true)->first();
        $isCorrect = false;
        if (!$correctAnswer) {
            goto OBgy9;
        }
        $normalizedUser = $this->normalizeMatchingAnswer($userAnswer);
        $normalizedCorrect = $this->normalizeMatchingAnswer($correctAnswer->text);
        $isCorrect = $normalizedUser === $normalizedCorrect;
        OBgy9:
        $partialScore = $isCorrect ? 100 : 0;
        $this->repository->updateStudentAnswer($studentAnswer, ["\x61\x6e\x73\167\145\162\x5f\x69\x64" => null, "\141\x6e\x73\x77\145\x72\137\x74\x65\170\x74" => $userAnswer, "\x69\163\137\x63\x6f\162\162\145\143\x74" => $isCorrect, "\x70\141\162\164\151\x61\x6c\x5f\163\143\157\x72\x65" => $partialScore]);
        return [$isCorrect, $partialScore];
    }
    protected function processSequenceAnswer(array $data, $question, StudentAnswer $studentAnswer): array
    {
        $userSequence = $data["\141\x6e\x73\167\145\162\x5f\164\145\170\164"];
        $userOrderNumbers = array_map("\151\x6e\x74\166\x61\154", array_filter(explode("\54", $userSequence)));
        $correctOrderSequence = $question->answers()->orderBy("\x69\x64")->pluck("\157\162\144\x65\162")->toArray();
        $isCorrect = count($userOrderNumbers) === count($correctOrderSequence) && $userOrderNumbers === $correctOrderSequence;
        $partialScore = $isCorrect ? 100 : 0;
        $this->repository->updateStudentAnswer($studentAnswer, ["\141\156\x73\x77\145\x72\137\151\144" => null, "\141\x6e\x73\x77\145\162\x5f\x74\x65\170\x74" => $userSequence, "\151\163\x5f\x63\157\162\x72\x65\143\164" => $isCorrect, "\160\141\x72\164\x69\141\x6c\137\x73\143\x6f\x72\x65" => $partialScore]);
        return [$isCorrect, $partialScore];
    }
    protected function normalizeMatchingAnswer(string $text): string
    {
        $text = str_replace(["\x20", "\73"], ['', "\x2c"], $text);
        $text = trim($text, "\x2c");
        $pairs = explode("\54", $text);
        sort($pairs);
        return implode("\54", $pairs);
    }
    public function finishTest(TestResult $testResult): TestResult
    {
        $studentAnswers = $this->repository->getStudentAnswers($testResult->id);
        $studentAnswers->each->fresh();
        $totalQuestions = $studentAnswers->count();
        $totalScore = 0;
        $correctAnswers = 0;
        if (!($totalQuestions == 0)) {
            goto niZc3;
        }
        $this->repository->updateTestResult($testResult, ["\x73\164\141\164\165\163" => "\x63\x6f\155\160\154\x65\164\145\144", "\x63\x6f\155\x70\154\x65\164\145\x64\x5f\x61\x74" => now(), "\143\x6f\162\162\145\143\x74\x5f\141\156\163\167\145\162\x73" => 0, "\x73\x63\157\x72\x65" => 0, "\147\162\141\x64\145" => null]);
        return $testResult;
        niZc3:
        foreach ($studentAnswers as $studentAnswer) {
            $studentAnswer->refresh();
            $partialScore = $studentAnswer->partial_score;
            if (!($partialScore === null || $partialScore == 0)) {
                goto RxapR;
            }
            if ($studentAnswer->is_correct) {
                goto Mo4NN;
            }
            if ($studentAnswer->answer_text && strpos($studentAnswer->answer_text, "\54") !== false) {
                goto RbkR7;
            }
            goto kmwHg;
            Mo4NN:
            $partialScore = 100;
            goto kmwHg;
            RbkR7:
            $partialScore = $this->recalculatePartialScore($studentAnswer);
            kmwHg:
            RxapR:
            $partialScoreFloat = floatval($partialScore);
            $totalScore += $partialScoreFloat;
            if (!$studentAnswer->is_correct) {
                goto OTzWM;
            }
            $correctAnswers++;
            OTzWM:
            m6Fe7:
        }
        nG3XV:
        $finalScore = round($totalScore / $totalQuestions, 2);
        $grade = $this->calculateGrade($finalScore);
        $this->repository->updateTestResult($testResult, ["\x73\x74\141\164\x75\163" => "\x63\x6f\155\160\154\145\164\x65\x64", "\x63\x6f\x6d\x70\154\x65\164\x65\x64\x5f\141\x74" => now(), "\x63\x6f\x72\x72\x65\143\x74\137\x61\156\163\167\x65\162\x73" => $correctAnswers, "\x73\x63\157\x72\x65" => $finalScore, "\147\x72\x61\x64\145" => $grade]);
        return $testResult;
    }
    protected function recalculatePartialScore(StudentAnswer $studentAnswer): float
    {
        $question = $studentAnswer->question()->with("\x61\x6e\163\167\x65\x72\x73")->first();
        if (!($question && $question->type === "\x73\151\156\147\x6c\x65\x5f\x63\150\157\x69\x63\x65")) {
            goto JkgNF;
        }
        $selectedAnswerIds = array_map("\151\x6e\164\166\x61\154", explode("\x2c", $studentAnswer->answer_text));
        $correctAnswerIds = $question->answers()->where("\x69\x73\137\x63\x6f\x72\x72\x65\143\164", true)->pluck("\151\144")->toArray();
        $totalCorrectAnswers = count($correctAnswerIds);
        if (!($totalCorrectAnswers > 1)) {
            goto ipIdb;
        }
        $correctSelectedCount = count(array_intersect($selectedAnswerIds, $correctAnswerIds));
        $incorrectSelectedCount = count(array_diff($selectedAnswerIds, $correctAnswerIds));
        $partialScore = max(0, ($correctSelectedCount - $incorrectSelectedCount) / $totalCorrectAnswers);
        $partialScore = round($partialScore * 100, 2);
        $this->repository->updateStudentAnswer($studentAnswer, ["\x70\141\162\x74\151\141\x6c\137\x73\x63\157\162\145" => $partialScore]);
        return $partialScore;
        ipIdb:
        JkgNF:
        return 0;
    }
    protected function calculateGrade(float $score): ?int
    {
        if ($score >= 90) {
            goto F0o3H;
        }
        if ($score >= 70) {
            goto qXwFF;
        }
        if ($score >= 60) {
            goto ZEbnl;
        }
        goto QL2Kp;

        F0o3H:
        return 5;
        goto CsDAz;

        qXwFF:
        return 4;
        goto CsDAz;

        ZEbnl:
        return 3;
        goto CsDAz;

        QL2Kp:
        return 2;
        CsDAz:
        return null;
    }

    public function updateScore(TestResult $testResult, array $data): void
    {
        $this->repository->updateTestResult($testResult, $data);
    }
    public function handleStartTest(int $testAssignmentId, Student $student): array
    {
        $testAssignment = $this->repository->findTestAssignment($testAssignmentId);
        $accessValidation = $this->validateTestAccess($testAssignment, $student);
        if ($accessValidation["\163\x75\x63\x63\145\163\163"]) {
            goto YUjqM;
        }
        return $accessValidation;
        YUjqM:
        $testResult = $this->repository->findTestResult($testAssignment->id, $student->id);
        if ($testResult) {
            goto izzZE;
        }
        return ["\163\165\x63\143\145\x73\x73" => false, "\155\x65\x73\x73\141\147\145" => __("\131\x6f\165\x20\141\162\x65\x20\x6e\157\x74\40\141\x73\163\151\x67\156\x65\144\x20\x74\x6f\40\x74\x68\151\x73\40\164\x65\163\164")];
        izzZE:
        $resultValidation = $this->validateTestResult($testResult);
        if ($resultValidation["\x73\x75\143\143\145\163\163"]) {
            goto uf52o;
        }
        return $resultValidation;
        uf52o:
        if (!isset($resultValidation["\x72\x65\x64\151\162\x65\143\x74"])) {
            goto F8D1G;
        }
        return ["\x73\x75\143\143\x65\x73\163" => true, "\162\x65\144\x69\162\x65\x63\164\137\x75\162\x6c" => route("\x73\164\165\x64\145\x6e\164\x2e\164\145\x73\164\56\x74\x61\153\145", $testAssignment->id)];
        F8D1G:
        $this->startTest($testAssignment, $testResult);
        return ["\x73\165\x63\x63\145\163\163" => true, "\162\x65\144\x69\x72\x65\x63\x74\x5f\x75\162\x6c" => route("\x73\164\x75\x64\x65\156\x74\56\164\145\163\x74\x2e\164\x61\x6b\145", $testAssignment->id)];
    }
    public function handleTakeTest(int $testAssignmentId, Student $student): array
    {
        $testAssignment = $this->repository->findTestAssignmentWithLanguage($testAssignmentId);
        $testResult = $this->repository->findInProgressTestResult($testAssignment->id, $student->id);
        $testData = $this->prepareTestData($testAssignment, $testResult, $student);
        if (!($testData["\x72\145\155\x61\151\156\x69\x6e\147\x53\145\143\x6f\x6e\x64\x73"] == 0)) {
            goto o7giB;
        }
        $this->finishTest($testResult);
        return ["\162\x65\x64\x69\x72\145\143\x74" => true];
        o7giB:
        return $testData;
    }
    public function handleSubmitTest(int $testAssignmentId, Student $student): array
    {
        $testAssignment = $this->repository->findTestAssignment($testAssignmentId);
        $testResult = $this->repository->findTestResult($testAssignment->id, $student->id);
        if ($testResult) {
            goto tncdY;
        }
        return ["\163\x75\143\x63\x65\x73\163" => false, "\155\x65\163\163\x61\x67\145" => __("\x54\145\163\164\x20\x6e\x6f\164\x20\x66\x6f\165\x6e\x64")];
        tncdY:
        if (!($testResult->status === "\143\157\155\160\x6c\145\x74\x65\x64")) {
            goto RKiJX;
        }
        return ["\163\165\x63\143\145\x73\x73" => false, "\155\x65\x73\163\x61\x67\x65" => __("\124\150\145\x20\164\145\163\164\40\x68\141\163\40\x61\154\162\x65\141\144\171\40\x62\x65\x65\156\x20\143\x6f\155\x70\x6c\x65\164\145\x64"), "\x72\x65\144\x69\162\x65\143\x74\137\x75\162\154" => route("\163\x74\x75\144\145\156\164\x2e\150\x6f\x6d\145")];
        RKiJX:
        $testResult = $this->finishTest($testResult);
        return ["\x73\x75\143\143\145\163\x73" => true, "\143\x6f\x72\x72\145\x63\x74\137\141\x6e\163\x77\145\x72\163" => $testResult->correct_answers, "\x73\143\157\162\145" => $testResult->score, "\x72\x65\144\x69\x72\145\143\x74\137\x75\x72\x6c" => route("\163\164\165\144\x65\x6e\x74\x2e\x68\x6f\155\145")];
    }
    public function getTestResult(TestAssignment $testAssignment, Student $student): array
    {
        $testResult = $this->repository->findCompletedTestResult($testAssignment->id, $student->id);
        if (!($testAssignment->language && $testAssignment->language->code)) {
            goto Dg6q0;
        }
        app()->setLocale($testAssignment->language->code);
        session()->put("\x6c\x6f\143\x61\154\145", $testAssignment->language->code);
        Dg6q0:
        return ["\164\x65\x73\164\101\163\163\x69\147\156\155\145\156\x74" => $testAssignment, "\164\145\x73\x74\x52\x65\x73\165\154\x74" => $testResult];
    }
}

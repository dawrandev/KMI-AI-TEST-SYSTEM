<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories;

use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\TestAssignment;
use App\Models\TestResult;
use App\Models\Topic;
use Illuminate\Support\Collection;

class StudentTestRepository
{
    public function findTestAssignment(int $id): TestAssignment
    {
        return TestAssignment::findOrFail($id);
    }
    public function findTestAssignmentWithLanguage(int $id): TestAssignment
    {
        return TestAssignment::with("\x6c\x61\x6e\147\x75\141\147\x65")->findOrFail($id);
    }
    public function getAvailableTests(int $groupId): Collection
    {
        $tests = TestAssignment::where("\x67\x72\157\x75\160\x5f\151\144", $groupId)->where("\151\163\137\141\x63\x74\x69\166\145", true)->where("\x73\x74\x61\162\164\137\164\x69\x6d\145", "\74\x3d", now())->where("\x65\x6e\x64\137\x74\x69\x6d\145", "\x3e\75", now())->with(["\163\165\142\152\145\143\164", "\154\141\156\147\165\141\147\x65"])->orderBy("\143\162\x65\141\x74\145\x64\x5f\141\x74", "\144\145\163\x63")->get();
        return $tests->filter(function ($test) {
            if (!$test->is_retake) {
                goto hMR58;
            }
            return true;
            hMR58:
            $hasActiveRetake = TestAssignment::where("\160\141\162\145\x6e\164\x5f\141\x73\163\x69\x67\156\x6d\x65\156\x74\x5f\151\144", $test->id)->where("\x69\x73\x5f\141\143\164\x69\166\145", true)->where("\163\x74\141\162\164\137\x74\151\x6d\145", "\x3c\x3d", now())->where("\x65\156\x64\137\164\x69\155\145", "\76\75", now())->exists();
            return !$hasActiveRetake;
        });
    }
    public function findTestResult(int $testAssignmentId, int $studentId): ?TestResult
    {
        return TestResult::where("\x74\x65\x73\x74\137\x61\163\x73\151\147\x6e\x6d\x65\x6e\x74\137\x69\x64", $testAssignmentId)->where("\163\164\165\x64\145\x6e\x74\137\151\x64", $studentId)->first();
    }
    public function findInProgressTestResult(int $testAssignmentId, int $studentId): TestResult
    {
        return TestResult::where("\164\145\163\164\x5f\141\163\163\151\x67\156\155\x65\156\164\137\x69\144", $testAssignmentId)->where("\x73\164\165\x64\145\156\x74\137\151\x64", $studentId)->where("\x73\164\141\x74\165\163", "\151\x6e\137\160\162\157\147\162\x65\x73\163")->firstOrFail();
    }
    public function findCompletedTestResult(int $testAssignmentId, int $studentId): TestResult
    {
        return TestResult::where("\x74\x65\x73\164\137\x61\163\163\x69\147\x6e\x6d\145\156\x74\137\x69\x64", $testAssignmentId)->where("\x73\164\x75\x64\x65\156\164\x5f\151\144", $studentId)->where("\x73\x74\x61\x74\165\163", "\x63\x6f\155\x70\x6c\x65\x74\x65\144")->with(["\163\x74\165\144\145\156\x74\x41\x6e\163\x77\145\x72\x73\x2e\161\165\x65\163\x74\151\x6f\156", "\163\164\165\144\x65\156\x74\101\156\x73\x77\x65\x72\163\x2e\x61\156\x73\167\145\x72"])->firstOrFail();
    }
    public function updateTestResultStatus(TestResult $testResult, array $data): void
    {
        $testResult->update($data);
    }
    public function getTopicsWithQuestions(int $subjectId): Collection
    {
        return Topic::where("\163\165\142\152\145\143\164\137\151\x64", $subjectId)->has("\x71\x75\145\x73\164\151\x6f\x6e\163")->get();
    }
    public function getRandomQuestionsByTopic(int $subjectId, int $languageId, int $topicId, int $count): Collection
    {
        return Question::where("\x73\x75\x62\152\x65\143\x74\137\x69\144", $subjectId)->where("\154\x61\156\147\x75\141\147\145\x5f\x69\144", $languageId)->where("\164\x6f\160\151\x63\x5f\x69\x64", $topicId)->whereHas("\x61\x6e\163\x77\x65\x72\163", function ($query) use ($languageId) {
            $query->where("\x6c\x61\156\x67\165\141\x67\145\x5f\x69\x64", $languageId);
        })->inRandomOrder()->limit($count)->get();
    }
    public function getAdditionalRandomQuestions(int $subjectId, int $languageId, array $excludeIds, int $count): Collection
    {
        return Question::where("\x73\x75\x62\152\145\143\164\137\x69\x64", $subjectId)->where("\x6c\x61\x6e\147\x75\x61\x67\145\x5f\x69\x64", $languageId)->whereNotIn("\151\x64", $excludeIds)->whereHas("\x61\x6e\x73\x77\145\162\163", function ($query) use ($languageId) {
            $query->where("\x6c\x61\156\147\x75\141\x67\145\137\151\144", $languageId);
        })->inRandomOrder()->limit($count)->get();
    }
    public function createStudentAnswer(array $data): StudentAnswer
    {
        return StudentAnswer::create($data);
    }
    public function getStudentAnswersWithRelations(int $testResultId, int $languageId): Collection
    {
        return StudentAnswer::where("\x74\x65\x73\x74\x5f\162\145\163\x75\x6c\164\137\x69\144", $testResultId)->with(["\161\165\x65\163\164\151\157\156" => function ($query) use ($languageId) {
            $query->where("\x6c\x61\156\x67\165\141\x67\x65\137\x69\144", $languageId);
        }, "\x71\165\x65\x73\x74\x69\x6f\x6e\56\141\x6e\163\x77\x65\x72\x73" => function ($query) use ($languageId) {
            $query->where("\x6c\141\x6e\147\x75\141\147\x65\x5f\x69\144", $languageId)->orderBy("\x69\x64", "\x61\x73\143");
        }, "\x71\165\145\x73\x74\x69\x6f\x6e\x2e\x6d\141\x74\143\x68\x69\156\147\x50\x61\151\162\x73" => function ($query) {
            $query->orderBy("\x6f\x72\x64\145\162", "\141\163\143");
        }])->orderBy("\x6f\162\x64\145\162", "\141\x73\143")->get();
    }
    public function getStudentAnswers(int $testResultId): Collection
    {
        return StudentAnswer::where("\164\145\163\x74\137\x72\x65\x73\165\x6c\x74\x5f\x69\144", $testResultId)->get();
    }
    public function findStudentAnswer(int $id): StudentAnswer
    {
        return StudentAnswer::with("\161\x75\145\163\164\151\157\156\56\141\x6e\x73\x77\x65\x72\x73")->findOrFail($id);
    }
    public function updateStudentAnswer(StudentAnswer $studentAnswer, array $data): void
    {
        $studentAnswer->update($data);
    }
    public function updateTestResult(TestResult $testResult, array $data): void
    {
        $testResult->update($data);
    }
}

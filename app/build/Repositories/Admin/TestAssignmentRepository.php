<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\TestAssignment;
use App\Models\TestResult;
use App\Models\StudentAnswer;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class TestAssignmentRepository
{
    public function getFilteredAssignments($filters)
    {
        $query = TestAssignment::query()->with(["\x67\x72\x6f\165\160\x2e\146\x61\143\x75\154\x74\171", "\x73\165\x62\x6a\x65\x63\164", "\x6c\141\x6e\147\165\141\147\x65"]);
        if (!isset($filters["\146\141\143\x75\x6c\x74\171\x5f\x69\144"])) {
            goto a0NrO;
        }
        $query->where("\146\x61\x63\165\x6c\x74\171\x5f\151\x64", $filters["\146\x61\x63\x75\154\x74\171\137\x69\x64"]);
        a0NrO:
        if (!isset($filters["\x67\162\157\165\160\137\x69\144"])) {
            goto mMN9X;
        }
        $query->where("\x67\x72\x6f\165\x70\137\x69\144", $filters["\x67\x72\157\165\160\x5f\151\144"]);
        mMN9X:
        if (!isset($filters["\163\x75\x62\x6a\145\x63\164\x5f\151\144"])) {
            goto XPckF;
        }
        $query->where("\x73\165\142\152\x65\143\164\x5f\x69\x64", $filters["\x73\x75\x62\x6a\145\143\164\137\151\x64"]);
        XPckF:
        if (!isset($filters["\163\x74\141\x74\x75\163"])) {
            goto us1Yt;
        }
        $query->where("\151\163\x5f\141\143\164\x69\166\x65", $filters["\163\x74\x61\164\165\x73"] === "\141\143\x74\x69\x76\x65");
        us1Yt:
        if (!isset($filters["\x64\x61\x74\145\x5f\x66\x72\157\x6d"])) {
            goto QsUD5;
        }
        $query->whereDate("\143\162\x65\x61\164\145\144\x5f\141\x74", "\76\x3d", $filters["\x64\141\x74\x65\x5f\x66\x72\157\x6d"]);
        QsUD5:
        if (!isset($filters["\144\x61\164\145\x5f\x74\157"])) {
            goto f0XBQ;
        }
        $query->whereDate("\x63\x72\145\x61\164\145\144\137\x61\x74", "\74\x3d", $filters["\144\141\x74\x65\137\x74\157"]);
        f0XBQ:
        return $query->latest()->paginate(15);
    }
    public function findById($id): TestAssignment
    {
        return TestAssignment::findOrFail($id);
    }
    public function findByIdWithRelations($id): TestAssignment
    {
        return TestAssignment::with(["\147\162\157\165\x70\56\x66\141\x63\x75\x6c\164\x79", "\163\165\142\152\145\143\x74", "\x6c\x61\x6e\147\165\x61\x67\x65", "\x74\x65\163\164\x52\145\x73\x75\154\164\x73\x2e\x73\164\165\144\x65\156\x74"])->findOrFail($id);
    }
    public function create(array $data): TestAssignment
    {
        return TestAssignment::create($data);
    }
    public function update(TestAssignment $assignment, array $data): bool
    {
        return $assignment->update($data);
    }
    public function delete($id): bool
    {
        $assignment = $this->findById($id);
        return $assignment->delete();
    }
    public function toggleStatus($id): string
    {
        $assignment = $this->findById($id);
        $assignment->is_active = !$assignment->is_active;
        $assignment->save();
        return $assignment->is_active ? "\x61\x63\x74\151\166\141\164\145\x64" : "\x64\x65\141\143\x74\151\x76\x61\164\x65\x64";
    }
    public function checkConflict($groupId, $startTime, $endTime, $excludeId = null): bool
    {
        $query = TestAssignment::where("\147\x72\157\165\160\x5f\151\144", $groupId)->where("\x69\x73\x5f\x61\143\164\151\x76\145", true)->where(function ($query) use ($startTime, $endTime) {
            $query->whereBetween("\x73\x74\x61\x72\x74\x5f\x74\x69\155\145", [$startTime, $endTime])->orWhereBetween("\145\156\x64\137\164\x69\x6d\x65", [$startTime, $endTime])->orWhere(function ($q) use ($startTime, $endTime) {
                $q->where("\163\164\141\162\164\x5f\x74\x69\x6d\x65", "\x3c\x3d", $startTime)->where("\145\x6e\144\137\x74\151\155\x65", "\76\75", $endTime);
            });
        });
        if (!$excludeId) {
            goto wYz7H;
        }
        $query->where("\151\x64", "\x21\x3d", $excludeId);
        wYz7H:
        return $query->exists();
    }
    public function countAvailableQuestions($subjectId, $languageId): int
    {
        return Question::where("\x73\x75\x62\152\145\143\164\137\x69\x64", $subjectId)->where("\x6c\141\x6e\x67\x75\141\x67\145\x5f\151\x64", $languageId)->count();
    }
    public function getStudentsByGroupId($groupId)
    {
        return DB::table("\163\x74\x75\144\145\x6e\164\x73")->where("\147\162\x6f\165\x70\137\151\x64", $groupId)->get();
    }
    public function createTestResult(array $data)
    {
        return DB::table("\164\x65\x73\164\x5f\162\x65\163\x75\154\x74\x73")->insert($data);
    }
    public function getTestResults($assignmentId)
    {
        return TestResult::where("\x74\145\x73\x74\137\141\x73\x73\151\147\x6e\x6d\x65\156\164\137\x69\x64", $assignmentId)->with("\163\x74\165\x64\145\x6e\x74")->orderByDesc("\163\143\x6f\x72\x65")->get();
    }
    public function hasStartedTests(TestAssignment $assignment): bool
    {
        return $assignment->testResults()->where("\163\164\x61\x74\x75\x73", "\41\x3d", "\x6e\x6f\164\x5f\163\164\141\x72\164\145\144")->exists();
    }
    public function updateNotStartedTestResults(TestAssignment $assignment, $questionCount)
    {
        return $assignment->testResults()->where("\x73\164\141\164\x75\163", "\x6e\157\164\137\163\x74\x61\x72\x74\145\x64")->update(["\164\x6f\x74\141\154\x5f\x71\165\145\x73\x74\151\x6f\156\163" => $questionCount]);
    }
    public function getTestResult($testResultId, $testAssignmentId)
    {
        return TestResult::where("\151\x64", $testResultId)->where("\x74\145\x73\164\x5f\141\163\x73\151\147\156\155\145\156\x74\137\151\x64", $testAssignmentId)->with("\x73\164\165\144\145\x6e\x74\56\165\163\145\x72")->firstOrFail();
    }
    public function getStudentAnswers($testResultId, $languageId): Collection
    {
        return StudentAnswer::where("\164\145\163\164\137\x72\x65\163\165\x6c\164\x5f\151\x64", $testResultId)->with(["\161\x75\x65\x73\x74\x69\157\x6e" => function ($query) use ($languageId) {
            $query->where("\154\x61\156\x67\165\x61\x67\x65\137\x69\x64", $languageId);
        }, "\x71\x75\145\x73\x74\151\157\156\x2e\x61\156\x73\x77\x65\162\x73" => function ($query) use ($languageId) {
            $query->where("\x6c\141\x6e\147\165\x61\147\145\137\x69\144", $languageId)->orderBy("\x6f\x72\144\145\x72", "\141\x73\143");
        }, "\161\165\145\x73\x74\x69\157\x6e\56\155\141\164\143\150\x69\x6e\x67\120\141\151\162\x73" => function ($query) {
            $query->orderBy("\x6f\162\x64\x65\x72", "\141\x73\143");
        }, "\x61\x6e\163\167\145\162"])->get();
    }
    public function getFailedStudents(TestAssignment $assignment)
    {
        return DB::table("\x73\164\x75\x64\145\x6e\164\x73")->join("\x74\145\x73\x74\x5f\x72\145\163\x75\x6c\x74\163", "\x73\164\x75\144\145\x6e\x74\x73\56\151\144", "\75", "\x74\x65\x73\164\137\162\x65\x73\x75\x6c\x74\163\56\x73\164\x75\x64\x65\156\x74\x5f\x69\x64")->where("\x74\145\163\x74\137\x72\145\x73\x75\x6c\x74\x73\x2e\164\145\x73\x74\x5f\x61\163\x73\151\x67\x6e\155\145\x6e\164\137\x69\144", $assignment->id)->where("\x74\145\x73\x74\137\162\x65\x73\x75\x6c\164\x73\56\x73\164\x61\164\165\163", "\x63\x6f\x6d\160\154\x65\x74\145\x64")->whereRaw("\50\164\145\163\x74\137\162\145\163\x75\154\x74\x73\56\143\x6f\162\162\145\143\x74\x5f\141\x6e\163\x77\145\162\x73\x20\x2a\40\x31\x30\60\40\57\40\164\145\x73\164\x5f\x72\x65\x73\165\154\x74\163\56\x74\157\x74\x61\154\x5f\x71\x75\x65\163\164\151\x6f\156\163\51\40\74\x20\66\x30")->select("\x73\x74\x75\144\145\x6e\164\x73\x2e\x2a", "\x74\x65\x73\x74\x5f\x72\145\163\165\x6c\164\163\x2e\163\x63\157\x72\145", "\164\145\x73\x74\x5f\162\x65\163\x75\x6c\164\x73\56\143\157\x72\x72\x65\143\164\x5f\x61\x6e\163\167\145\x72\163", "\164\145\x73\164\x5f\x72\145\163\165\x6c\164\x73\56\164\157\x74\x61\x6c\x5f\x71\165\145\x73\x74\x69\157\x6e\163")->get();
    }
    public function createRetakeAssignment(array $data): TestAssignment
    {
        return TestAssignment::create($data);
    }
    public function createRetakeTestResult(array $data)
    {
        return TestResult::create($data);
    }
    public function updateTestResult(TestResult $testResult, array $data): bool
    {
        return $testResult->update($data);
    }
    public function getStatistics(TestAssignment $assignment): array
    {
        $results = $assignment->testResults;
        return ["\164\x6f\164\x61\154\137\x73\x74\165\x64\145\x6e\164\x73" => $results->count(), "\143\157\x6d\160\x6c\145\164\145\x64" => $results->where("\163\164\141\x74\x75\x73", "\x63\x6f\155\x70\x6c\145\x74\x65\144")->count(), "\151\156\x5f\x70\162\157\x67\162\145\163\163" => $results->where("\163\164\141\x74\165\163", "\x69\x6e\137\x70\162\157\x67\x72\145\x73\x73")->count(), "\x6e\157\164\137\163\164\141\162\x74\145\144" => $results->where("\163\164\141\x74\165\163", "\156\x6f\x74\x5f\x73\x74\x61\162\164\x65\x64")->count(), "\141\166\145\162\x61\x67\145\137\163\x63\x6f\162\x65" => $results->where("\x73\x74\141\x74\x75\x73", "\x63\x6f\x6d\x70\154\x65\164\145\144")->avg("\x73\143\x6f\x72\145") ?? 0];
    }
}

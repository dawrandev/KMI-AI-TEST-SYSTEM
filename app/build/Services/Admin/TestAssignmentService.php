<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin;

use App\Models\TestAssignment;
use App\Models\TestResult;
use App\Repositories\Admin\TestAssignmentRepository;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class TestAssignmentService
{
    public function __construct(protected TestAssignmentRepository $repository) {}
    public function getFilteredAssignments(Request $request)
    {
        $filters = $request->only(["\146\141\x63\165\154\164\x79\x5f\x69\144", "\x67\162\x6f\165\x70\137\x69\x64", "\x73\165\142\x6a\x65\143\x74\137\151\144", "\x73\x74\141\x74\165\x73", "\144\x61\x74\x65\x5f\x66\x72\157\155", "\144\x61\x74\145\137\x74\157"]);
        return $this->repository->getFilteredAssignments($filters);
    }
    public function create(array $validated): TestAssignment
    {
        DB::beginTransaction();
        try {
            $assignment = $this->repository->create($validated);
            $students = $this->repository->getStudentsByGroupId($validated["\x67\x72\x6f\x75\x70\137\151\144"]);
            foreach ($students as $student) {
                $this->repository->createTestResult(["\164\145\x73\x74\137\x61\x73\x73\151\x67\x6e\x6d\145\156\164\137\x69\144" => $assignment->id, "\x73\x74\x75\144\145\156\x74\137\151\144" => $student->id, "\164\157\164\x61\x6c\x5f\161\x75\x65\x73\x74\151\x6f\156\163" => $validated["\x71\x75\145\x73\x74\151\157\156\x5f\x63\x6f\x75\156\x74"], "\163\x74\141\x74\x75\163" => "\x6e\157\x74\x5f\x73\x74\141\162\164\145\144", "\143\162\145\141\164\145\x64\137\141\x74" => now(), "\165\160\144\x61\164\x65\144\x5f\141\x74" => now()]);
                H69rw:
            }
            iJREA:
            DB::commit();
            return $assignment;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function update(TestAssignment $assignment, array $validated): bool
    {
        $result = $this->repository->update($assignment, $validated);
        if (!($assignment->question_count != $validated["\161\x75\145\163\164\x69\157\156\137\143\157\x75\156\x74"])) {
            goto jztTS;
        }
        $this->repository->updateNotStartedTestResults($assignment, $validated["\161\165\145\x73\x74\x69\x6f\156\x5f\x63\x6f\x75\156\164"]);
        jztTS:
        return $result;
    }
    public function delete($id): bool
    {
        return $this->repository->delete($id);
    }
    public function toggleStatus($id): string
    {
        return $this->repository->toggleStatus($id);
    }
    public function validateAvailableQuestions($subjectId, $languageId, $questionCount): array
    {
        $availableQuestions = $this->repository->countAvailableQuestions($subjectId, $languageId);
        if (!($availableQuestions < $questionCount)) {
            goto q1t4Y;
        }
        return ["\x76\141\154\151\x64" => false, "\x6d\145\x73\163\x61\x67\145" => __("\x4f\156\154\x79\40\x3a\143\x6f\165\156\164\x20\x71\165\x65\x73\164\x69\157\x6e\x73\40\141\x76\x61\151\x6c\x61\142\x6c\x65\x20\146\157\162\x20\164\x68\x69\x73\x20\163\165\x62\x6a\x65\x63\x74\x20\141\156\144\x20\x6c\x61\x6e\147\x75\x61\x67\x65\56\x20\x50\154\145\x61\163\x65\40\145\x6e\x74\x65\x72\x20\x66\x65\167\145\162\x20\161\165\145\x73\164\x69\x6f\x6e\163\56", ["\x63\x6f\165\156\164" => $availableQuestions])];
        q1t4Y:
        return ["\166\x61\154\151\x64" => true];
    }
    public function checkTimeConflict($groupId, $startTime, $endTime, $excludeId = null): bool
    {
        return $this->repository->checkConflict($groupId, $startTime, $endTime, $excludeId);
    }
    public function canEdit(TestAssignment $assignment): bool
    {
        if (!($assignment->start_time <= now() && $this->repository->hasStartedTests($assignment))) {
            goto gOUgz;
        }
        return false;
        gOUgz:
        return true;
    }
    public function canUpdate(TestAssignment $assignment): bool
    {
        return !$this->repository->hasStartedTests($assignment);
    }
    public function getAssignmentWithStatistics($id): array
    {
        $assignment = $this->repository->findByIdWithRelations($id);
        $statistics = $this->repository->getStatistics($assignment);
        return compact("\141\x73\163\x69\147\x6e\155\x65\156\x74", "\x73\164\141\164\x69\163\x74\x69\143\163");
    }
    public function getResults($assignmentId)
    {
        return $this->repository->getTestResults($assignmentId);
    }
    public function getStudentDetail($testAssignmentId, $testResultId): array
    {
        $testAssignment = $this->repository->findById($testAssignmentId);
        $testResult = $this->repository->getTestResult($testResultId, $testAssignmentId);
        $studentAnswers = $this->repository->getStudentAnswers($testResult->id, $testAssignment->language_id);
        $studentAnswers = $this->processStudentAnswers($studentAnswers, $testAssignment);
        return compact("\164\x65\x73\164\101\163\163\x69\147\x6e\x6d\x65\156\164", "\164\145\163\x74\122\x65\163\x75\x6c\x74", "\163\164\165\x64\145\x6e\164\101\156\163\167\145\162\163");
    }
    public function processStudentAnswers($studentAnswers, $testAssignment)
    {
        return $studentAnswers->map(function ($studentAnswer) use ($testAssignment) {
            $question = $studentAnswer->question;
            if ($question) {
                goto kkI_l;
            }
            return $studentAnswer;
            kkI_l:
            if (!$question->text) {
                goto crvn3;
            }
            $question->text = $this->decodePreservingMath($question->text);
            crvn3:
            if (!$question->answers) {
                goto rSBzz;
            }
            $question->answers = $question->answers->map(function ($answer) {
                if (!$answer->text) {
                    goto sq7G5;
                }
                $answer->text = $this->decodePreservingMath($answer->text);
                sq7G5:
                return $answer;
            });
            rSBzz:
            if (!$question->matchingPairs) {
                goto onrOE;
            }
            $question->matchingPairs = $question->matchingPairs->map(function ($pair) {
                if (!$pair->text) {
                    goto SIOWV;
                }
                $pair->text = $this->decodePreservingMath($pair->text);
                SIOWV:
                return $pair;
            });
            onrOE:
            if (!($question->type === "\x6d\141\x74\x63\150\x69\156\x67" && $studentAnswer->answer_text)) {
                goto fIVYw;
            }
            $studentAnswer->parsed_matching = $this->parseMatchingAnswer($studentAnswer->answer_text);
            $correctAnswer = $question->answers->where("\x69\x73\137\x63\157\162\162\145\x63\x74", true)->first();
            if (!$correctAnswer) {
                goto txK1n;
            }
            $studentAnswer->correct_matching = $this->parseMatchingAnswer($correctAnswer->text);
            txK1n:
            fIVYw:
            if (!($question->type === "\163\x65\161\x75\x65\156\x63\145" && $studentAnswer->answer_text)) {
                goto d_gHY;
            }
            $studentAnswer->parsed_sequence_orders = array_map("\151\x6e\164\166\141\x6c", explode("\54", $studentAnswer->answer_text));
            $studentAnswer->correct_sequence = $question->answers->sortBy("\151\x64")->pluck("\157\162\x64\145\162")->values()->toArray();
            d_gHY:
            return $studentAnswer;
        });
    }
    public function processStudentAnswersForPdf($studentAnswers, $testAssignment)
    {
        return $studentAnswers->map(function ($studentAnswer) use ($testAssignment) {
            $question = $studentAnswer->question;
            if ($question) {
                goto pIXro;
            }
            return $studentAnswer;
            pIXro:
            if (!$question->text) {
                goto FuNnF;
            }
            $question->text = $this->decodePreservingMath($question->text);
            $question->text = $this->convertLatexToText($question->text);
            FuNnF:
            if (!$question->answers) {
                goto Y7w80;
            }
            $question->answers = $question->answers->map(function ($answer) {
                if (!$answer->text) {
                    goto elVsj;
                }
                $answer->text = $this->decodePreservingMath($answer->text);
                $answer->text = $this->convertLatexToText($answer->text);
                elVsj:
                return $answer;
            });
            Y7w80:
            if (!$question->matchingPairs) {
                goto fDhHJ;
            }
            $question->matchingPairs = $question->matchingPairs->map(function ($pair) {
                if (!$pair->text) {
                    goto v_ESN;
                }
                $pair->text = $this->decodePreservingMath($pair->text);
                $pair->text = $this->convertLatexToText($pair->text);
                v_ESN:
                return $pair;
            });
            fDhHJ:
            if (!($question->type === "\x6d\141\x74\x63\x68\151\156\x67" && $studentAnswer->answer_text)) {
                goto xvvzn;
            }
            $studentAnswer->student_matching = $this->parseMatchingAnswer($studentAnswer->answer_text);
            $correctAnswer = $question->answers->where("\x69\x73\x5f\143\157\x72\x72\145\x63\x74", true)->first();
            if (!$correctAnswer) {
                goto pCnss;
            }
            $studentAnswer->correct_matching = $this->parseMatchingAnswer($correctAnswer->text);
            pCnss:
            xvvzn:
            if (!($question->type === "\163\x65\161\x75\x65\x6e\x63\x65" && $studentAnswer->answer_text)) {
                goto A1G9l;
            }
            $studentAnswer->parsed_sequence_orders = array_map("\x69\156\164\166\x61\154", explode("\x2c", $studentAnswer->answer_text));
            $studentAnswer->correct_sequence = $question->answers->sortBy("\151\x64")->pluck("\157\x72\144\145\162")->values()->toArray();
            A1G9l:
            return $studentAnswer;
        });
    }
    public function setLocaleForPdf($languageId)
    {
        if ($languageId == 1) {
            goto kxEgq;
        }
        if ($languageId == 2) {
            goto JmR31;
        }
        if ($languageId == 3) {
            goto BqbDS;
        }
        goto qBawv;
        kxEgq:
        app()->setLocale("\x6b\x6b");
        goto qBawv;
        JmR31:
        app()->setLocale("\x75\x7a");
        goto qBawv;
        BqbDS:
        app()->setLocale("\162\x75");
        qBawv:
    }
    public function validateRetake(TestAssignment $assignment, array $studentIds): array
    {
        if (!$assignment->is_retake) {
            goto NNlN9;
        }
        return ["\166\x61\x6c\151\144" => false, "\155\x65\x73\x73\141\147\x65" => __("\x43\141\x6e\x6e\x6f\x74\40\x63\162\145\x61\164\145\x20\162\x65\x74\141\x6b\x65\x20\146\157\162\x20\x61\40\x72\x65\164\x61\153\145\x20\x61\x73\x73\151\147\x6e\155\x65\156\164")];
        NNlN9:
        $failedStudentIds = $this->repository->getFailedStudents($assignment)->pluck("\151\144")->toArray();
        $invalidStudents = array_diff($studentIds, $failedStudentIds);
        if (empty($invalidStudents)) {
            goto uaFy_;
        }
        return ["\x76\141\x6c\x69\144" => false, "\x6d\x65\x73\163\x61\x67\x65" => __("\x53\157\x6d\x65\40\x73\x65\154\x65\143\x74\x65\x64\x20\x73\164\x75\x64\x65\156\x74\x73\40\x68\141\166\x65\x20\156\x6f\164\40\x66\141\151\154\145\144\40\164\x68\151\163\40\164\x65\163\164")];
        uaFy_:
        return ["\166\x61\x6c\151\x64" => true];
    }
    public function createRetake(TestAssignment $assignment, array $validated): TestAssignment
    {
        DB::beginTransaction();
        try {
            $retakeAssignment = $this->repository->createRetakeAssignment(["\160\x61\x72\x65\156\x74\x5f\141\x73\163\151\x67\156\x6d\x65\x6e\x74\137\x69\144" => $assignment->id, "\x69\x73\137\x72\145\x74\141\x6b\145" => true, "\x6c\x61\156\147\165\141\147\145\x5f\x69\144" => $assignment->language_id, "\x66\141\143\x75\154\x74\x79\x5f\151\x64" => $assignment->faculty_id, "\147\x72\x6f\x75\x70\x5f\x69\144" => $assignment->group_id, "\x73\x75\x62\152\145\x63\164\x5f\x69\x64" => $assignment->subject_id, "\x71\165\145\163\164\x69\157\x6e\137\143\x6f\x75\156\164" => $validated["\161\x75\145\163\164\x69\157\x6e\137\x63\x6f\x75\x6e\x74"], "\x64\165\x72\x61\164\x69\x6f\x6e" => $validated["\144\165\162\x61\x74\x69\x6f\156"], "\x73\x74\x61\162\164\137\164\151\155\x65" => $validated["\163\x74\x61\162\x74\x5f\x74\151\x6d\145"], "\x65\x6e\x64\x5f\164\151\155\x65" => $validated["\x65\156\x64\137\x74\x69\155\145"], "\x64\x65\163\143\162\x69\x70\x74\x69\157\156" => $validated["\x64\145\x73\x63\x72\x69\x70\x74\x69\x6f\x6e"] ?? $assignment->description, "\151\163\137\141\143\x74\x69\x76\x65" => $validated["\151\163\x5f\x61\143\164\x69\x76\x65"] ?? false]);
            foreach ($validated["\x73\164\x75\144\x65\156\164\137\151\144\x73"] as $studentId) {
                $this->repository->createRetakeTestResult(["\x74\145\x73\164\x5f\x61\163\163\x69\147\156\x6d\145\x6e\164\x5f\x69\144" => $retakeAssignment->id, "\163\x74\165\144\145\156\164\137\x69\144" => $studentId, "\x73\x74\141\x74\x75\163" => "\x6e\157\x74\x5f\163\x74\141\162\164\145\144", "\164\x6f\164\141\154\x5f\161\x75\x65\x73\x74\x69\x6f\x6e\x73" => $validated["\161\165\145\163\164\151\157\156\137\x63\x6f\x75\x6e\x74"], "\163\x63\x6f\162\x65" => 0, "\x63\x6f\162\x72\x65\x63\164\137\x61\x6e\163\x77\145\162\163" => 0]);
                GuyST:
            }
            IIbKe:
            DB::commit();
            return $retakeAssignment;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function getFailedStudents(TestAssignment $assignment)
    {
        return $this->repository->getFailedStudents($assignment);
    }
    public function updateScore(TestResult $testResult, array $data): bool
    {
        return $this->repository->updateTestResult($testResult, $data);
    }
    private function decodePreservingMath(string $text): string
    {
        $mathPlaceholders = [];
        $placeholderIndex = 0;
        $text = preg_replace_callback("\57\134\134\x5c\133\56\x2a\77\134\x5c\134\x5d\x7c\134\x5c\134\50\x2e\52\77\x5c\134\x5c\51\x2f\163", function ($matches) use (&$mathPlaceholders, &$placeholderIndex) {
            $placeholder = "\x5f\x5f\137\115\x41\124\110\137\x50\114\101\103\105\x48\117\x4c\104\105\122\x5f{$placeholderIndex}\x5f\x5f\x5f";
            $mathPlaceholders[$placeholder] = $matches[0];
            $placeholderIndex++;
            return $placeholder;
        }, $text);
        $text = preg_replace_callback("\x2f\x5c\44\x5c\x24\x2e\52\x3f\x5c\x24\x5c\x24\x7c\134\x24\x2e\52\77\134\x24\57\x73", function ($matches) use (&$mathPlaceholders, &$placeholderIndex) {
            $placeholder = "\137\x5f\137\115\x41\124\x48\x5f\x50\114\101\103\x45\110\117\114\104\105\x52\137{$placeholderIndex}\x5f\x5f\137";
            $mathPlaceholders[$placeholder] = $matches[0];
            $placeholderIndex++;
            return $placeholder;
        }, $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, "\x55\124\106\x2d\x38");
        foreach ($mathPlaceholders as $placeholder => $mathContent) {
            $text = str_replace($placeholder, $mathContent, $text);
            hiE16:
        }
        F7Yng:
        return $text;
    }
    private function parseMatchingAnswer(string $text): array
    {
        $result = [];
        $text = str_replace(["\x20", "\73"], ['', "\54"], $text);
        $text = trim($text, "\x2c");
        $pairs = explode("\x2c", $text);
        foreach ($pairs as $pair) {
            if (!(strpos($pair, "\x2d") !== false)) {
                goto ftaA9;
            }
            list($left, $right) = explode("\x2d", $pair, 2);
            $result[$left] = $right;
            ftaA9:
            yipky:
        }
        EsoQU:
        return $result;
    }
    private function convertLatexToText($text)
    {
        $text = preg_replace("\57\134\134\154\x69\x6d\137\x5c\x7b\50\133\136\x7d\135\53\51\x5c\163\x2b\134\x5c\162\x69\x67\x68\164\141\x72\162\157\x77\134\x73\53\x28\133\136\x7d\135\x2b\51\134\175\x2f", "\154\151\155\x28\x24\x31\xe2\206\222\44\62\x29", $text);
        $text = preg_replace("\x2f\x28\133\141\55\x7a\x41\x2d\x5a\60\55\71\x5d\53\x29\x5c\136\134\173\62\x5c\175\57", "\x24\61\xc2\262", $text);
        $text = preg_replace("\57\50\133\141\x2d\172\101\x2d\132\60\55\x39\135\53\x29\x5c\x5e\134\x7b\x33\x5c\x7d\57", "\x24\x31\xc2\xb3", $text);
        $text = preg_replace("\x2f\50\133\x61\x2d\172\101\x2d\132\60\x2d\x39\x5d\x2b\51\134\x5e\x5c\x7b\50\x5b\x30\55\71\135\51\x5c\x7d\57", "\x24\x31\x5e\x24\x32", $text);
        $text = preg_replace("\x2f\x28\x5b\141\x2d\x7a\x41\55\x5a\60\x2d\x39\135\x2b\x29\x5f\134\x7b\x28\x5b\x30\55\x39\x5d\51\134\175\x2f", "\x24\61\342\x82\202", $text);
        $text = str_replace(["\134\154\145\x66\x74\50", "\134\x72\x69\x67\150\164\51", "\134\154\x65\x66\164\133", "\x5c\x72\151\147\150\x74\135", "\134\154\x65\x66\164\x5c\173", "\x5c\162\151\x67\150\164\x5c\x7d"], ["\50", "\x29", "\x5b", "\135", "\173", "\x7d"], $text);
        $text = preg_replace("\57\134\134\146\162\141\x63\134\173\x28\x5b\x5e\x7d\135\x2b\x29\134\x7d\134\173\x28\133\x5e\175\x5d\53\x29\x5c\175\57", "\x28\x24\61\51\x2f\x28\x24\62\x29", $text);
        $text = preg_replace("\57\134\x5c\163\x71\x72\x74\134\x7b\x28\133\x5e\x7d\x5d\53\51\x5c\175\57", "\342\210\232\50\44\x31\x29", $text);
        $text = preg_replace("\x2f\x5c\134\151\x6e\x74\137\134\173\50\133\x5e\175\x5d\53\51\x5c\175\x5c\x5e\x5c\x7b\50\x5b\x5e\175\135\x2b\x29\134\175\57", "\342\210\253\x28\44\61\xe2\206\222\44\x32\x29", $text);
        $text = str_replace("\x5c\151\x6e\164", "\xe2\210\xab", $text);
        $text = preg_replace("\57\134\x5c\163\x75\155\137\x5c\173\50\x5b\x5e\175\x5d\x2b\51\134\175\134\x5e\134\173\x28\133\x5e\175\135\x2b\51\x5c\175\57", "\316\243\50\x24\x31\342\206\222\x24\x32\51", $text);
        $text = str_replace("\x5c\x73\x75\155", "\316\243", $text);
        $text = str_replace(["\x5c\x63\x64\x6f\x74", "\134\x74\151\155\x65\163", "\x5c\x64\151\x76"], ["\xc2\xb7", "\xc3\x97", "\xc3\xb7"], $text);
        $text = str_replace(["\x5c\154\x65\x71", "\x5c\147\145\x71", "\134\156\145\161"], ["\342\211\xa4", "\xe2\211\245", "\342\x89\240"], $text);
        $text = str_replace(["\134\x61\160\x70\162\157\x78", "\134\145\161\x75\x69\x76", "\x5c\x73\151\155"], ["\342\211\210", "\342\x89\241", "\342\210\274"], $text);
        $text = str_replace(["\134\141\x6c\x70\150\141", "\134\x62\x65\164\141", "\x5c\147\141\155\155\x61", "\x5c\144\x65\x6c\164\x61", "\x5c\x70\151", "\134\164\x68\x65\x74\141"], ["\xce\xb1", "\316\262", "\316\263", "\316\264", "\317\x80", "\xce\xb8"], $text);
        $text = preg_replace("\57\134\x5c\x5c\133\x7c\x5c\134\x5c\135\x7c\x5c\x5c\134\x28\174\134\x5c\x5c\x29\x2f", '', $text);
        $text = str_replace("\44", '', $text);
        $text = str_replace("\134", "\x20", $text);
        $text = preg_replace("\x2f\x5c\163\x2b\57", "\40", $text);
        return trim($text);
    }
}

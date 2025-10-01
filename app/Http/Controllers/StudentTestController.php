<?php

namespace App\Http\Controllers;

use App\Models\StudentAnswer;
use App\Models\TestAssignment;
use App\Models\TestResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentTestController extends Controller
{
    public function home()
    {
        $student = auth()->user();

        // Студентнинг гуруҳига берилган фаол тестларни олиш
        $availableTests = TestAssignment::where('group_id', $student->group_id)
            ->where('is_active', true)
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->with(['subject', 'language'])
            ->get();

        // Ҳар бир тест учун студентнинг статусини текшириш
        $testsWithStatus = $availableTests->map(function ($test) use ($student) {
            $testResult = TestResult::where('test_assignment_id', $test->id)
                ->where('student_id', $student->id)
                ->first();

            $test->student_status = $testResult ? $testResult->status : 'not_started';
            $test->test_result = $testResult;

            return $test;
        });

        return view('pages.student.home', [
            'tests' => $testsWithStatus
        ]);
    }

    public function startTest(Request $request, TestAssignment $testAssignment)
    {
        $student = auth()->user();

        // Текширишлар
        if ($testAssignment->group_id != $student->group_id) {
            return response()->json([
                'success' => false,
                'message' => 'Сиз бу тестга рухсат йўқ!'
            ], 403);
        }

        if (!$testAssignment->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Тест фаол эмас!'
            ], 403);
        }

        if ($testAssignment->start_time > now()) {
            return response()->json([
                'success' => false,
                'message' => 'Тест ҳали бошланмаган!'
            ], 403);
        }

        if ($testAssignment->end_time < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Тест вақти тугаган!'
            ], 403);
        }

        // TestResult мавжудми текшириш
        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$testResult) {
            return response()->json([
                'success' => false,
                'message' => 'Тест топилмади!'
            ], 404);
        }

        // Аллақачон топширилганми?
        if ($testResult->status == 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Сиз аллақачон бу тестни топшириб бўлгансиз!'
            ], 403);
        }

        // Агар in_progress бўлса, давом эттириш
        if ($testResult->status == 'in_progress') {
            return response()->json([
                'success' => true,
                'redirect_url' => route('student.test.take', $testAssignment)
            ]);
        }

        // Янги тестни бошлаш
        DB::beginTransaction();
        try {
            // Саволларни танлаш (рандом)
            $questions = Question::where('subject_id', $testAssignment->subject_id)
                ->where('language_id', $testAssignment->language_id)
                ->inRandomOrder()
                ->limit($testAssignment->question_count)
                ->get();

            if ($questions->count() < $testAssignment->question_count) {
                throw new \Exception('Етарли савол топилмади!');
            }

            // TestResult ни янгилаш
            $testResult->update([
                'status' => 'in_progress',
                'started_at' => now()
            ]);

            // StudentAnswer ларни яратиш
            foreach ($questions as $question) {
                StudentAnswer::create([
                    'test_result_id' => $testResult->id,
                    'question_id' => $question->id,
                    'answer_id' => null,
                    'is_correct' => false
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'redirect_url' => route('student.test.take', $testAssignment)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function takeTest(TestAssignment $testAssignment)
    {
        $student = auth()->user();

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->firstOrFail();

        // Саволлар ва жавобларни олиш
        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->with(['question.answers'])
            ->get();

        // Қолган вақтни ҳисоблаш
        $elapsedMinutes = now()->diffInMinutes($testResult->started_at);
        $remainingMinutes = max(0, $testAssignment->duration - $elapsedMinutes);

        if ($remainingMinutes == 0) {
            // Вақт тугаган - автоматик тугатиш
            $this->finishTest($testResult);
            return redirect()->route('student.test.result', $testAssignment)
                ->with('warning', 'Вақт тугади! Тест автоматик тугатилди.');
        }

        return view('student.test.take', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'studentAnswers' => $studentAnswers,
            'remainingMinutes' => $remainingMinutes
        ]);
    }

    public function submitAnswer(Request $request, TestAssignment $testAssignment)
    {
        $validated = $request->validate([
            'student_answer_id' => 'required|exists:student_answers,id',
            'answer_id' => 'required|exists:answers,id'
        ]);

        $studentAnswer = StudentAnswer::findOrFail($validated['student_answer_id']);

        // Жавобнинг тўғрилигини текшириш
        $answer = \App\Models\Answer::findOrFail($validated['answer_id']);

        $studentAnswer->update([
            'answer_id' => $validated['answer_id'],
            'is_correct' => $answer->is_correct
        ]);

        return response()->json([
            'success' => true
        ]);
    }

    public function finishTest(TestResult $testResult)
    {
        // Натижани ҳисоблаш
        $correctAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->where('is_correct', true)
            ->count();

        $totalQuestions = StudentAnswer::where('test_result_id', $testResult->id)->count();

        $score = round(($correctAnswers / $totalQuestions) * 100, 2);

        $testResult->update([
            'status' => 'completed',
            'completed_at' => now(),
            'correct_answers' => $correctAnswers,
            'score' => $score
        ]);

        return $testResult;
    }

    public function submitTest(Request $request, TestAssignment $testAssignment)
    {
        $student = auth()->user();

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->firstOrFail();

        $this->finishTest($testResult);

        return response()->json([
            'success' => true,
            'redirect_url' => route('student.test.result', $testAssignment)
        ]);
    }

    public function result(TestAssignment $testAssignment)
    {
        $student = auth()->user();

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->with(['studentAnswers.question', 'studentAnswers.answer'])
            ->firstOrFail();

        return view('student.test.result', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\TestAssignment;
use App\Models\TestResult;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentTestController extends Controller
{
    public function home()
    {
        $user = auth()->user();
        $student = $user->student;

        if (!$student) {
            return view('student.home', [
                'tests' => collect()
            ])->with('error', 'Студент маълумотлари топилмади');
        }

        $availableTests = TestAssignment::where('group_id', $student->group_id)
            ->where('is_active', true)
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->with(['subject', 'language'])
            ->get();

        $testsWithStatus = $availableTests->map(function ($test) use ($student) {
            $testResult = TestResult::where('test_assignment_id', $test->id)
                ->where('student_id', $student->user_id)
                ->first();

            $test->student_status = $testResult ? $testResult->status : 'not_started';
            $test->test_result = $testResult;

            return $test;
        });

        return view('pages.student.home', [
            'tests' => $testsWithStatus
        ]);
    }

    public function startTest(Request $request, $id)
    {
        $testAssignment = TestAssignment::findOrFail($id);
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Студент маълумотлари топилмади!'
            ], 403);
        }

        if ($testAssignment->group_id != $student->group_id) {
            return response()->json([
                'success' => false,
                'message' => "Сиз бу тестга рухсат йўқ!"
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

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$testResult) {
            return response()->json([
                'success' => false,
                'message' => 'Тест топилмади!'
            ], 404);
        }

        if ($testResult->status == 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Сиз аллақачон бу тестни топшириб бўлгансиз!'
            ], 403);
        }

        if ($testResult->status == 'in_progress') {
            return response()->json([
                'success' => true,
                'redirect_url' => route('student.test.take', $testAssignment->id)
            ]);
        }

        DB::beginTransaction();
        try {
            $topics = Topic::where('subject_id', $testAssignment->subject_id)
                ->has('questions')
                ->get();

            if ($topics->isEmpty()) {
                throw new \Exception('Бу фан учун мавзулар топилмади!');
            }

            $totalQuestions = $testAssignment->question_count;
            $topicCount = $topics->count();
            $questionsPerTopic = floor($totalQuestions / $topicCount);
            $remainingQuestions = $totalQuestions % $topicCount;

            $selectedQuestions = collect();

            foreach ($topics as $index => $topic) {
                $count = $questionsPerTopic + ($index < $remainingQuestions ? 1 : 0);

                $topicQuestions = Question::where('subject_id', $testAssignment->subject_id)
                    ->where('language_id', $testAssignment->language_id)
                    ->where('topic_id', $topic->id)
                    ->whereHas('answers', function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id);
                    })
                    ->inRandomOrder()
                    ->limit($count)
                    ->get();

                $selectedQuestions = $selectedQuestions->merge($topicQuestions);
            }

            if ($selectedQuestions->count() < $totalQuestions) {
                $usedQuestionIds = $selectedQuestions->pluck('id')->toArray();
                $needed = $totalQuestions - $selectedQuestions->count();

                $additionalQuestions = Question::where('subject_id', $testAssignment->subject_id)
                    ->where('language_id', $testAssignment->language_id)
                    ->whereNotIn('id', $usedQuestionIds)
                    ->whereHas('answers', function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id);
                    })
                    ->inRandomOrder()
                    ->limit($needed)
                    ->get();

                $selectedQuestions = $selectedQuestions->merge($additionalQuestions);
            }

            if ($selectedQuestions->count() < $totalQuestions) {
                throw new \Exception(
                    "Етарли савол йўқ! Керак: {$totalQuestions}, Мавжуд: {$selectedQuestions->count()}"
                );
            }

            $testResult->update([
                'status' => 'in_progress',
                'started_at' => now()
            ]);

            foreach ($selectedQuestions->shuffle() as $question) {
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
                'redirect_url' => route('student.test.take', $testAssignment->id)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Start test error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function takeTest($id)
    {
        $user = auth()->user();
        $student = $user->student;
        $testAssignment = TestAssignment::findOrFail($id);

        if (!$student) {
            return redirect()->route('student.home')->with('error', 'Студент маълумотлари топилмади');
        }

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->firstOrFail();

        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->with([
                'question' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                },
                'question.answers' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id)
                        ->inRandomOrder(); // ✅ Har safar random tartib
                }
            ])
            ->get();

        $questions = $studentAnswers->pluck('question')->unique('id');

        // ✅ To'g'ri vaqt hisoblash (sekundlarda)
        $elapsedSeconds = now()->diffInSeconds($testResult->started_at);
        $totalSeconds = $testAssignment->duration * 60; // daqiqadan sekundga
        $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);

        if ($remainingSeconds == 0) {
            $this->finishTest($testResult);
            return redirect()->route('student.test.result', $testAssignment)
                ->with('warning', 'Вақт тугади!');
        }

        return view('pages.student.test', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'questions' => $questions,
            'studentAnswers' => $studentAnswers,
            'language' => $testAssignment->language,
            'remainingSeconds' => $remainingSeconds // ✅ Sekundda yuboramiz
        ]);
    }

    public function submitAnswer(Request $request, TestAssignment $testAssignment)
    {
        $validated = $request->validate([
            'student_answer_id' => 'required|exists:student_answers,id',
            'answer_id' => 'required|exists:answers,id'
        ]);

        $studentAnswer = StudentAnswer::findOrFail($validated['student_answer_id']);
        $testResult = $studentAnswer->testResult;
        $elapsedMinutes = now()->diffInMinutes($testResult->started_at);

        // if ($elapsedMinutes >= $testAssignment->duration) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Вақт тугади!'
        //     ], 400);
        // }

        $answer = \App\Models\Answer::findOrFail($validated['answer_id']);

        $studentAnswer->update([
            'answer_id' => $validated['answer_id'],
            'is_correct' => $answer->is_correct
        ]);

        return response()->json([
            'success' => true
        ]);
    }

    public function finishTest($testResult)
    {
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

    public function submitTest(Request $request, $id)
    {
        try {
            $testAssignment = TestAssignment::findOrFail($id);
            $student = auth()->user()->student;

            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => 'Студент маълумотлари топилмади!'
                ], 403);
            }

            Log::info('Submit test - Student ID: ' . $student->id);
            Log::info('Submit test - Test Assignment ID: ' . $testAssignment->id);

            $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
                ->where('student_id', $student->id)
                ->first();

            if (!$testResult) {
                return response()->json([
                    'success' => false,
                    'message' => 'Test topilmadi!'
                ], 404);
            }

            if ($testResult->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Test allaqachon yakunlangan!',
                    'redirect_url' => route('student.home')
                ], 400);
            }

            if ($testResult->status === 'not_started') {
                return response()->json([
                    'success' => false,
                    'message' => 'Test boshlanmagan!'
                ], 400);
            }

            $this->finishTest($testResult);

            return response()->json([
                'success' => true,
                'correct_answers' => $testResult->correct_answers,
                'score' => $testResult->score,
                'redirect_url' => route('student.home')
            ]);
        } catch (\Exception $e) {
            Log::error('Submit test error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Xatolik yuz berdi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function result(TestAssignment $testAssignment)
    {
        $student = auth()->user()->student;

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

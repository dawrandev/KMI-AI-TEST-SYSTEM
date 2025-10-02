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

        // User дан Student га ўтиш
        $student = $user->student; // Relationship керак

        if (!$student) {
            return view('student.home', [
                'tests' => collect()
            ])->with('error', 'Студент маълумотлари топилмади');
        }

        // Энди student->group_id ишлайди
        $availableTests = TestAssignment::where('group_id', $student->group_id)
            ->where('is_active', true)
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->with(['subject', 'language'])
            ->get();

        $testsWithStatus = $availableTests->map(function ($test) use ($student) {
            $testResult = TestResult::where('test_assignment_id', $test->id)
                ->where('student_id', $student->user_id) // ёки $student->user_id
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
        // Manual ravishda topish
        $testAssignment = TestAssignment::findOrFail($id);

        $user = Auth::user();
        $student = $user->student;

        // DEBUG
        Log::info('Start Test Debug', [
            'test_assignment_id' => $testAssignment->id,
            'test_group_id' => $testAssignment->group_id,
            'user_id' => $user->id,
            'student' => $student ? 'exists' : 'null',
            'student_group_id' => $student ? $student->group_id : 'no student'
        ]);

        // 1. Асосий текширишлар
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Студент маълумотлари топилмади!'
            ], 403);
        }

        if ($testAssignment->group_id != $student->group_id) {
            return response()->json([
                'success' => false,
                'message' => "Сиз бу тестга рухсат йўқ! Test group: {$testAssignment->group_id}, Student group: {$student->group_id}"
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

        // 2. TestResult текшириш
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

        // 3. Саволларни танлаш ва тестни бошлаш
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
        // Саволларни олиш (StudentAnswer дан)
        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->with([
                'question' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                },
                'question.answers' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                }
            ])
            ->get();

        // Саволлар коллекцияси
        $questions = $studentAnswers->pluck('question')->unique('id');

        // Қолган вақт
        $elapsedMinutes = now()->diffInMinutes($testResult->started_at);
        $remainingMinutes = max(0, $testAssignment->duration - $elapsedMinutes);

        if ($remainingMinutes == 0) {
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

        // Тестнинг вақти ўтмаган-ўтганини текшириш
        $testResult = $studentAnswer->testResult;
        $elapsedMinutes = now()->diffInMinutes($testResult->started_at);

        if ($elapsedMinutes >= $testAssignment->duration) {
            return response()->json([
                'success' => false,
                'message' => 'Вақт тугади!'
            ], 400);
        }

        // Жавобнинг тўғрилигини текшириш
        $answer = \App\Models\Answer::findOrFail($validated['answer_id']);

        $studentAnswer->update([
            'answer_id' => $validated['answer_id'],
            'is_correct' => $answer->is_correct
        ]);

        return response()->json([
            'success' => true,
            'is_correct' => $answer->is_correct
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

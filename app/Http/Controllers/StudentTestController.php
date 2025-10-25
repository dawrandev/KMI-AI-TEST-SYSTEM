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
            ])->with('error', __('Student information not found'));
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
                'message' => __('Student information not found')
            ], 403);
        }

        if ($testAssignment->group_id != $student->group_id) {
            return response()->json([
                'success' => false,
                'message' => __('You are not allowed to take this test')
            ], 403);
        }

        if (!$testAssignment->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('The test is not active')
            ], 403);
        }

        if ($testAssignment->start_time > now()) {
            return response()->json([
                'success' => false,
                'message' => __('The test has not started yet')
            ], 403);
        }

        if ($testAssignment->end_time < now()) {
            return response()->json([
                'success' => false,
                'message' => __('The test time has expired')
            ], 403);
        }

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$testResult) {
            return response()->json([
                'success' => false,
                'message' => __('Test not found')
            ], 404);
        }

        if ($testResult->status == 'completed') {
            return response()->json([
                'success' => false,
                'message' => __('You have already completed this test')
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
                throw new \Exception(__('No topics found for this subject'));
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
                    __("Not enough questions available") . " ({$selectedQuestions->count()} / {$totalQuestions})"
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
        try {
            $user = auth()->user();
            $student = $user->student;
            $testAssignment = TestAssignment::findOrFail($id);

            if (!$student) {
                return redirect()->route('student.home')->with('error', __('Student information not found'));
            }

            $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
                ->where('student_id', $student->id)
                ->where('status', 'in_progress')
                ->firstOrFail();

            // ✅ StudentAnswer bilan relationship - savollar tartibini saqlash uchun
            Log::info('Loading student answers...', [
                'test_result_id' => $testResult->id
            ]);

            $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
                ->with([
                    'question' => function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id);
                    },
                    'question.answers' => function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id)
                            ->orderBy('order', 'asc');
                    },
                    'question.matchingPairs' => function ($query) {
                        $query->orderBy('order', 'asc');
                    }
                ])
                ->get();

            Log::info('Student answers loaded:', [
                'count' => $studentAnswers->count()
            ]);

            // ✅ Savollarni studentAnswers tartibida olish
            $questions = $studentAnswers->pluck('question')->unique('id')->values();

            Log::info('Questions extracted:', [
                'count' => $questions->count(),
                'question_ids' => $questions->pluck('id')->toArray()
            ]);

            // ✅ HTML decode qilish
            $questions = $questions->map(function ($question) {
                // Savol matnini decode qilish
                if ($question->text) {
                    $question->text = html_entity_decode($question->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }

                // Javoblarni decode qilish
                if ($question->answers) {
                    $question->answers = $question->answers->map(function ($answer) {
                        if ($answer->text) {
                            $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                        return $answer;
                    });
                }

                // Matching pairs uchun
                if (method_exists($question, 'matchingPairs')) {
                    $pairs = $question->matchingPairs()->get();
                    $pairs->each(function ($pair) {
                        if ($pair->text) {
                            $pair->text = html_entity_decode($pair->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                    });
                }

                return $question;
            });

            Log::info('Questions decoded successfully');

            // ✅ Vaqtni hisoblash
            $elapsedSeconds = now()->diffInSeconds($testResult->started_at);
            $totalSeconds = $testAssignment->duration * 60;
            $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);

            Log::info('Time calculated:', [
                'elapsed' => $elapsedSeconds,
                'total' => $totalSeconds,
                'remaining' => $remainingSeconds
            ]);

            if ($remainingSeconds == 0) {
                $this->finishTest($testResult);
                return redirect()->route('student.test.result', $testAssignment)
                    ->with('warning', __('Time is over'));
            }

            // ✅ Tarjimalar
            $translations = [
                'timeUpTitle' => __('Time is up!'),
                'timeUpText' => __('Test is being completed automatically...'),
                'warningTitle' => __('Warning!'),
                'selectAnswer' => __('Please select an answer!'),
                'enterSequence' => __('Please enter the correct sequence!'),
                'enterMatching' => __('Please complete all matching pairs!'),
                'invalidSequence' => __('Invalid sequence! Use numbers from 1 to N without repetition.'),
                'errorTitle' => __('Error!'),
                'errorOccurred' => __('An error occurred'),
                'serverError' => __('Could not connect to server'),
                'finishTitle' => __('Finish Test'),
                'finishText' => __('Are you sure you want to finish the test?'),
                'yesFinish' => __('Yes, finish'),
                'cancel' => __('Cancel'),
                'testFinished' => __('Test Finished!'),
                'answeredQuestions' => __('Answered Questions'),
                'correctAnswers' => __('Correct Answers'),
                'score' => __('Score'),
                'timeUsed' => __('Time Used'),
                'logout' => __('Logout')
            ];

            $viewData = [
                'testAssignment' => $testAssignment,
                'testResult' => $testResult,
                'questions' => $questions,
                'studentAnswers' => $studentAnswers,
                'language' => $testAssignment->language,
                'remainingSeconds' => $remainingSeconds,
                'translations' => $translations
            ];

            Log::info('View data prepared:', [
                'test_id' => $testAssignment->id,
                'questions_count' => $questions->count(),
                'remaining_seconds' => $remainingSeconds
            ]);

            return view('pages.student.test', $viewData);
        } catch (\Exception $e) {
            Log::error('takeTest error:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('student.home')
                ->with('error', 'Test ochilmadi: ' . $e->getMessage());
        }
    }

    public function submitAnswer(Request $request, TestAssignment $testAssignment)
    {
        try {
            $validated = $request->validate([
                'student_answer_id' => 'required|exists:student_answers,id',
                'answer_id' => 'nullable|exists:answers,id',
                'answer_text' => 'nullable|string',
                'question_type' => 'required|in:single_choice,matching,sequence'
            ]);

            $studentAnswer = StudentAnswer::with('question.answers')->findOrFail($validated['student_answer_id']);
            $question = $studentAnswer->question;

            $isCorrect = false;

            // SINGLE CHOICE tekshirish
            if ($validated['question_type'] === 'single_choice') {
                if (!isset($validated['answer_id'])) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Answer not selected')
                    ], 400);
                }

                $answer = \App\Models\Answer::findOrFail($validated['answer_id']);
                $isCorrect = $answer->is_correct;

                $studentAnswer->update([
                    'answer_id' => $validated['answer_id'],
                    'answer_text' => null,
                    'is_correct' => $isCorrect
                ]);
            }
            // MATCHING tekshirish
            elseif ($validated['question_type'] === 'matching') {
                if (!isset($validated['answer_text']) || empty($validated['answer_text'])) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Matching pairs not completed')
                    ], 400);
                }

                // Javobni format: "A-1,B-2,C-3,D-4"
                $userAnswer = $validated['answer_text'];

                // To'g'ri javobni answers jadvalidan olish
                $correctAnswer = $question->answers()->where('is_correct', true)->first();

                if ($correctAnswer) {
                    // Formatni normalize qilish (bo'shliqlarni olib tashlash, ; ni , ga o'zgartirish)
                    $normalizedUser = $this->normalizeMatchingAnswer($userAnswer);
                    $normalizedCorrect = $this->normalizeMatchingAnswer($correctAnswer->text);

                    $isCorrect = ($normalizedUser === $normalizedCorrect);

                    Log::info('Matching comparison:', [
                        'user' => $normalizedUser,
                        'correct' => $normalizedCorrect,
                        'is_correct' => $isCorrect
                    ]);
                }

                $studentAnswer->update([
                    'answer_id' => null,
                    'answer_text' => $userAnswer,
                    'is_correct' => $isCorrect
                ]);
            }
            // SEQUENCE tekshirish
            elseif ($validated['question_type'] === 'sequence') {
                if (!isset($validated['answer_text']) || empty($validated['answer_text'])) {
                    return response()->json([
                        'success' => false,
                        'message' => __('Sequence not entered')
                    ], 400);
                }

                // Javobni format: "13,10,12,9,11" (answer IDs)
                $userSequence = $validated['answer_text'];

                // User javobini array ga o'girish
                $userAnswerIds = array_map('intval', array_filter(explode(',', $userSequence)));

                // To'g'ri ketma-ketlikni answers jadvalidagi order bo'yicha olish
                $correctSequence = $question->answers()
                    ->where('is_correct', true)
                    ->orderBy('order')
                    ->pluck('id')
                    ->toArray();

                // Tekshirish: Har ikkala array uzunligi va elementlari bir xil bo'lishi kerak
                $isCorrect = (count($userAnswerIds) === count($correctSequence))
                    && ($userAnswerIds === $correctSequence);

                Log::info('Sequence comparison:', [
                    'user' => $userAnswerIds,
                    'correct' => $correctSequence,
                    'is_correct' => $isCorrect
                ]);

                $studentAnswer->update([
                    'answer_id' => null,
                    'answer_text' => $userSequence,
                    'is_correct' => $isCorrect
                ]);
            }

            return response()->json([
                'success' => true,
                'is_correct' => $isCorrect
            ]);
        } catch (\Exception $e) {
            Log::error('Submit answer error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => __('An error occurred')
            ], 500);
        }
    }

    /**
     * Matching javobni normalize qilish
     */
    private function normalizeMatchingAnswer(string $text): string
    {
        // Bo'shliqlarni olib tashlash
        $text = str_replace(' ', '', $text);

        // ; ni , ga o'zgartirish
        $text = str_replace(';', ',', $text);

        // Oxiridagi , yoki ; ni olib tashlash
        $text = trim($text, ',;');

        // Juftliklarni tartiblash (A-1,B-2 -> masalan alfabetik)
        $pairs = explode(',', $text);
        sort($pairs);

        return implode(',', $pairs);
    }

    public function finishTest($testResult)
    {
        $correctAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->where('is_correct', true)
            ->count();

        $totalQuestions = StudentAnswer::where('test_result_id', $testResult->id)->count();
        $score = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;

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
                    'message' => __('Student information not found')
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
                    'message' => __('Test not found')
                ], 404);
            }

            if ($testResult->status === 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => __('The test has already been completed'),
                    'redirect_url' => route('student.home')
                ], 400);
            }

            if ($testResult->status === 'not_started') {
                return response()->json([
                    'success' => false,
                    'message' => __('The test has not started yet')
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
                'message' => __('An error occurred') . ': ' . $e->getMessage()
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

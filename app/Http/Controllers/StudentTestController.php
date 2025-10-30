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
use Illuminate\Support\Facades\App;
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
                'message' => __('You are not assigned to this test')
            ], 403);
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
                throw new \Exception(__('Not enough questions available'));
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
            $testAssignment = TestAssignment::with('language')->findOrFail($id);

            if (!$student) {
                return redirect()->route('student.home')->with('error', __('Student information not found'));
            }

            // 🟢 Test tilini o'rnatish
            if ($testAssignment->language && $testAssignment->language->code) {
                App::setLocale($testAssignment->language->code);
                session()->put('locale', $testAssignment->language->code);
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
                            ->orderBy('order', 'asc');
                    },
                    'question.matchingPairs' => function ($query) {
                        $query->orderBy('order', 'asc');
                    }
                ])
                ->get();

            $questions = $studentAnswers->pluck('question')->unique('id')->values();

            $questions = $questions->map(function ($question) {
                if ($question->text) {
                    $question->text = html_entity_decode($question->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }

                if ($question->answers) {
                    $question->answers = $question->answers->map(function ($answer) {
                        if ($answer->text) {
                            $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                        return $answer;
                    });

                    // ✅ Determine if question is multiple choice based on correct answers count
                    if ($question->type === 'single_choice') {
                        $correctAnswersCount = $question->answers->where('is_correct', true)->count();
                        $question->is_multiple = $correctAnswersCount > 1;
                    } else {
                        $question->is_multiple = false;
                    }
                }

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

            $elapsedSeconds = now()->diffInSeconds($testResult->started_at);
            $totalSeconds = $testAssignment->duration * 60;
            $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);

            if ($remainingSeconds == 0) {
                $this->finishTest($testResult);
                return redirect()->route('student.test.result', $testAssignment)
                    ->with('warning', __('Time is over'));
            }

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

            return view('pages.student.test', [
                'testAssignment' => $testAssignment,
                'testResult' => $testResult,
                'questions' => $questions,
                'studentAnswers' => $studentAnswers,
                'language' => $testAssignment->language,
                'remainingSeconds' => $remainingSeconds,
                'translations' => $translations
            ]);
        } catch (\Exception $e) {
            return redirect()->route('student.home')
                ->with('error', 'Test could not be opened.');
        }
    }

    public function submitAnswer(Request $request, TestAssignment $testAssignment)
    {
        $validated = $request->validate([
            'student_answer_id' => 'required|exists:student_answers,id',
            'answer_id' => 'nullable|exists:answers,id',
            'answer_ids' => 'nullable|string',
            'answer_text' => 'nullable|string',
            'question_type' => 'required|in:single_choice,matching,sequence'
        ]);

        $studentAnswer = StudentAnswer::with('question.answers')->findOrFail($validated['student_answer_id']);
        $question = $studentAnswer->question;
        $isCorrect = false;
        $partialScore = 0;

        Log::info('=== SUBMIT ANSWER DEBUG ===');
        Log::info('Student Answer ID: ' . $validated['student_answer_id']);
        Log::info('Question Type: ' . $validated['question_type']);

        if ($validated['question_type'] === 'single_choice') {
            if (!empty($validated['answer_ids'])) {
                // Multiple choice
                $selectedAnswerIds = array_map('intval', explode(',', $validated['answer_ids']));
                $correctAnswerIds = $question->answers()->where('is_correct', true)->pluck('id')->toArray();
                $totalCorrectAnswers = count($correctAnswerIds);

                Log::info('Multiple Choice Question');
                Log::info('Selected IDs: ' . json_encode($selectedAnswerIds));
                Log::info('Correct IDs: ' . json_encode($correctAnswerIds));
                Log::info('Total Correct Answers: ' . $totalCorrectAnswers);

                $correctSelectedCount = count(array_intersect($selectedAnswerIds, $correctAnswerIds));
                $incorrectSelectedCount = count(array_diff($selectedAnswerIds, $correctAnswerIds));

                Log::info('Correct Selected: ' . $correctSelectedCount);
                Log::info('Incorrect Selected: ' . $incorrectSelectedCount);

                if ($totalCorrectAnswers > 0) {
                    $partialScore = max(0, ($correctSelectedCount - $incorrectSelectedCount) / $totalCorrectAnswers);
                    $partialScore = round($partialScore * 100, 2);
                }

                Log::info('Partial Score: ' . $partialScore);

                sort($selectedAnswerIds);
                sort($correctAnswerIds);
                $isCorrect = ($selectedAnswerIds === $correctAnswerIds);

                Log::info('Is Fully Correct: ' . ($isCorrect ? 'YES' : 'NO'));

                $studentAnswer->update([
                    'answer_id' => null,
                    'answer_text' => $validated['answer_ids'],
                    'is_correct' => $isCorrect,
                    'partial_score' => $partialScore
                ]);
            } else {
                // Single choice
                $answer = \App\Models\Answer::find($validated['answer_id']);
                $isCorrect = $answer && $answer->is_correct;
                $partialScore = $isCorrect ? 100 : 0;

                Log::info('Single Choice Question');
                Log::info('Answer ID: ' . $validated['answer_id']);
                Log::info('Is Correct: ' . ($isCorrect ? 'YES' : 'NO'));
                Log::info('Partial Score: ' . $partialScore);

                $studentAnswer->update([
                    'answer_id' => $validated['answer_id'],
                    'answer_text' => null,
                    'is_correct' => $isCorrect,
                    'partial_score' => $partialScore
                ]);
            }
        } elseif ($validated['question_type'] === 'matching') {
            $userAnswer = $validated['answer_text'];
            $correctAnswer = $question->answers()->where('is_correct', true)->first();

            if ($correctAnswer) {
                $normalizedUser = $this->normalizeMatchingAnswer($userAnswer);
                $normalizedCorrect = $this->normalizeMatchingAnswer($correctAnswer->text);
                $isCorrect = ($normalizedUser === $normalizedCorrect);
            }

            $partialScore = $isCorrect ? 100 : 0;

            $studentAnswer->update([
                'answer_id' => null,
                'answer_text' => $userAnswer,
                'is_correct' => $isCorrect,
                'partial_score' => $partialScore
            ]);
        } elseif ($validated['question_type'] === 'sequence') {
            $userSequence = $validated['answer_text'];
            $userAnswerIds = array_map('intval', array_filter(explode(',', $userSequence)));

            $correctSequence = $question->answers()
                ->orderBy('id')
                ->pluck('id')
                ->toArray();

            $isCorrect = (count($userAnswerIds) === count($correctSequence))
                && ($userAnswerIds === $correctSequence);

            $partialScore = $isCorrect ? 100 : 0;

            $studentAnswer->update([
                'answer_id' => null,
                'answer_text' => $userSequence,
                'is_correct' => $isCorrect,
                'partial_score' => $partialScore
            ]);
        }

        Log::info('=========================');

        return response()->json([
            'success' => true,
            'is_correct' => $isCorrect,
            'partial_score' => $partialScore
        ]);
    }

    private function normalizeMatchingAnswer(string $text): string
    {
        $text = str_replace([' ', ';'], ['', ','], $text);
        $text = trim($text, ',');
        $pairs = explode(',', $text);
        sort($pairs);
        return implode(',', $pairs);
    }

    public function finishTest($testResult)
    {
        // ✅ Force fresh query to get latest data from database
        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->get()
            ->fresh(); // Force reload from database

        $totalQuestions = $studentAnswers->count();
        $totalScore = 0;
        $correctAnswers = 0;

        Log::info('=== FINISH TEST DEBUG ===');
        Log::info('Test Result ID: ' . $testResult->id);
        Log::info('Total Questions: ' . $totalQuestions);

        if ($totalQuestions == 0) {
            Log::warning('No questions found!');
            $testResult->update([
                'status' => 'completed',
                'completed_at' => now(),
                'correct_answers' => 0,
                'score' => 0,
                'grade' => null
            ]);
            return $testResult;
        }

        foreach ($studentAnswers as $index => $studentAnswer) {
            // ✅ Reload this specific record to ensure we have latest data
            $studentAnswer->refresh();

            $partialScore = $studentAnswer->partial_score;

            Log::info('Question #' . ($index + 1) . ': ID=' . $studentAnswer->question_id);

            Log::info("  is_correct: " . ($studentAnswer->is_correct ? 'true' : 'false'));
            Log::info("  partial_score (DB): " . ($partialScore === null ? 'NULL' : $partialScore));
            Log::info("  answer_id: " . ($studentAnswer->answer_id ?? 'NULL'));
            Log::info("  answer_text: " . ($studentAnswer->answer_text ?? 'NULL'));

            if ($partialScore === null || $partialScore == 0) {
                // Recalculate if needed
                if ($studentAnswer->is_correct) {
                    $partialScore = 100;
                } else if ($studentAnswer->answer_text && strpos($studentAnswer->answer_text, ',') !== false) {
                    // It's a multiple choice with comma-separated answers
                    // Try to recalculate
                    $question = $studentAnswer->question()->with('answers')->first();
                    if ($question && $question->type === 'single_choice') {
                        $selectedAnswerIds = array_map('intval', explode(',', $studentAnswer->answer_text));
                        $correctAnswerIds = $question->answers()->where('is_correct', true)->pluck('id')->toArray();
                        $totalCorrectAnswers = count($correctAnswerIds);

                        if ($totalCorrectAnswers > 1) {
                            $correctSelectedCount = count(array_intersect($selectedAnswerIds, $correctAnswerIds));
                            $incorrectSelectedCount = count(array_diff($selectedAnswerIds, $correctAnswerIds));

                            $partialScore = max(0, ($correctSelectedCount - $incorrectSelectedCount) / $totalCorrectAnswers);
                            $partialScore = round($partialScore * 100, 2);

                            // Update the database
                            $studentAnswer->update(['partial_score' => $partialScore]);

                            Log::info("  partial_score (RECALCULATED): {$partialScore}");
                        }
                    }
                }

                Log::info("  partial_score (final): {$partialScore}");
            }

            $partialScoreFloat = floatval($partialScore);
            $totalScore += $partialScoreFloat;

            Log::info("  partial_score (float): {$partialScoreFloat}");
            Log::info("  running total: {$totalScore}");

            if ($studentAnswer->is_correct) {
                $correctAnswers++;
            }
        }

        $finalScore = round($totalScore / $totalQuestions, 2);

        // ✅ Calculate grade based on score
        $grade = $this->calculateGrade($finalScore);

        Log::info('--- FINAL CALCULATION ---');
        Log::info('Total Score Sum: ' . $totalScore);
        Log::info('Total Questions: ' . $totalQuestions);
        Log::info('Final Score: ' . $finalScore . '%');
        Log::info('Grade: ' . ($grade ?? 'N/A'));
        Log::info('Correct Answers: ' . $correctAnswers);
        Log::info('=========================');

        $testResult->update([
            'status' => 'completed',
            'completed_at' => now(),
            'correct_answers' => $correctAnswers,
            'score' => $finalScore,
            'grade' => $grade
        ]);

        return $testResult;
    }

    /**
     * Calculate grade based on score
     * 
     * @param float $score
     * @return int|null
     */
    private function calculateGrade($score)
    {
        if ($score >= 90) {
            return 5;
        } elseif ($score >= 70) {
            return 4;
        } elseif ($score >= 60) {
            return 3;
        }

        return null; // Failed - no grade
    }

    public function submitTest(Request $request, $id)
    {
        $testAssignment = TestAssignment::findOrFail($id);
        $student = auth()->user()->student;

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => __('Student information not found')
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

        if ($testResult->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => __('The test has already been completed'),
                'redirect_url' => route('student.home')
            ], 400);
        }

        $this->finishTest($testResult);

        return response()->json([
            'success' => true,
            'correct_answers' => $testResult->correct_answers,
            'score' => $testResult->score,
            'redirect_url' => route('student.home')
        ]);
    }

    public function result(TestAssignment $testAssignment)
    {
        $student = auth()->user()->student;

        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->with(['studentAnswers.question', 'studentAnswers.answer'])
            ->firstOrFail();

        if ($testAssignment->language && $testAssignment->language->code) {
            App::setLocale($testAssignment->language->code);
            session()->put('locale', $testAssignment->language->code);
        }

        return view('student.test.result', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult
        ]);
    }
}

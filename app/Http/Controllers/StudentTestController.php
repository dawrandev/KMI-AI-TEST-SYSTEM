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

        // ✅ Hozirgi test uchun TestResult ni topish
        $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$testResult) {
            return response()->json([
                'success' => false,
                'message' => __('You are not assigned to this test')
            ], 403);
        }

        // ✅ ASOSIY LOGIKA: completed bo'lsa - har qanday testni qayta boshlashga ruxsat yo'q
        if ($testResult->status == 'completed') {
            return response()->json([
                'success' => false,
                'message' => __('You have already completed this test')
            ], 403);
        }

        // ✅ Agar test "in_progress" bo'lsa, davom ettirish
        if ($testResult->status == 'in_progress') {
            return response()->json([
                'success' => true,
                'redirect_url' => route('student.test.take', $testAssignment->id)
            ]);
        }

        // ✅ Testni boshlash - status "not_started" bo'lsa
        // Retake bo'lsin, asl test bo'lsin - status 'not_started' bo'lsa boshlaydi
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

            foreach ($selectedQuestions->shuffle() as $order => $question) {
                StudentAnswer::create([
                    'test_result_id' => $testResult->id,
                    'question_id' => $question->id,
                    'answer_id' => null,
                    'is_correct' => false,
                    'order' => $order + 1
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

            if ($testAssignment->language && $testAssignment->language->code) {
                App::setLocale($testAssignment->language->code);
                session()->put('locale', $testAssignment->language->code);
            }

            $testResult = TestResult::where('test_assignment_id', $testAssignment->id)
                ->where('student_id', $student->id)
                ->where('status', 'in_progress')
                ->firstOrFail();

            // ✅ Savollarni order bo'yicha olish
            $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
                ->with([
                    'question' => function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id);
                    },
                    'question.answers' => function ($query) use ($testAssignment) {
                        $query->where('language_id', $testAssignment->language_id)
                            ->orderBy('order', 'asc'); // ✅ ORDER bo'yicha, ID emas!
                    },
                    'question.matchingPairs' => function ($query) {
                        $query->orderBy('order', 'asc');
                    }
                ])
                ->orderBy('order', 'asc')
                ->get();

            $questions = $studentAnswers->map(function ($studentAnswer) use ($testAssignment, $student) {
                $question = $studentAnswer->question;

                if (!$question) {
                    return null;
                }

                // Question text decode
                if ($question->text) {
                    $question->text = html_entity_decode($question->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }

                // Javob variantlari
                if ($question->answers && $question->answers->isNotEmpty()) {

                    // ✅ DEBUG START
                    Log::info("==================== QUESTION DEBUG ====================");
                    Log::info("Question ID: {$question->id}");
                    Log::info("Question Type: {$question->type}");
                    Log::info("Question Text: " . strip_tags($question->text));

                    // Javob variantlari ID larini olish (decode qilishdan oldin)
                    $originalAnswerIds = $question->answers->pluck('id')->toArray();
                    Log::info("Original Answer IDs (before processing): " . implode(',', $originalAnswerIds));
                    // ✅ DEBUG END

                    // ✅ SEQUENCE UCHUN - HECH QANDAY O'ZGARTIRISH YO'Q
                    if ($question->type === 'sequence') {
                        Log::info(">>> This is SEQUENCE - NO SHUFFLE");

                        // Faqat HTML decode - SHUFFLE YO'Q!
                        $question->answers = $question->answers->map(function ($answer) {
                            if (isset($answer->text)) {
                                $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                            }
                            return $answer;
                        });

                        // DEBUG: Decode qilingandan keyin ID larni tekshirish
                        $afterDecodeIds = $question->answers->pluck('id')->toArray();
                        Log::info("Answer IDs after decode: " . implode(',', $afterDecodeIds));

                        // DEBUG: Har bir javobni ko'rish
                        foreach ($question->answers as $idx => $ans) {
                            Log::info("  [{$idx}] ID: {$ans->id} - Text: " . strip_tags($ans->text));
                        }

                        $question->is_multiple = false;
                    } else {
                        Log::info(">>> This is NOT SEQUENCE - Shuffling...");

                        // ✅ SEQUENCE BO'LMAGAN - SHUFFLE QILINADI
                        $seed = crc32($testAssignment->id . '-' . $question->id . '-' . $student->id);
                        $answersArray = $question->answers->toArray();

                        Log::info("Shuffle seed: {$seed}");

                        mt_srand($seed);
                        shuffle($answersArray);
                        mt_srand();

                        $shuffledAnswers = collect($answersArray)->map(function ($answer) {
                            if (is_array($answer)) {
                                if (isset($answer['text'])) {
                                    $answer['text'] = html_entity_decode($answer['text'], ENT_QUOTES | ENT_XML1, 'UTF-8');
                                }
                                return (object) $answer;
                            } else {
                                if (isset($answer->text)) {
                                    $answer->text = html_entity_decode($answer->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                                }
                                return $answer;
                            }
                        });

                        $question->answers = $shuffledAnswers;

                        // DEBUG: Shuffle qilingandan keyin ID lar
                        $afterShuffleIds = $question->answers->pluck('id')->toArray();
                        Log::info("Answer IDs after shuffle: " . implode(',', $afterShuffleIds));

                        if ($question->type === 'single_choice') {
                            $correctCount = $question->answers->where('is_correct', true)->count();
                            $question->is_multiple = $correctCount > 1;
                        } else {
                            $question->is_multiple = false;
                        }
                    }

                    Log::info("======================================================");
                }

                // Matching pairs
                if (method_exists($question, 'matchingPairs')) {
                    $pairs = $question->matchingPairs()->get();
                    $pairs->each(function ($pair) {
                        if ($pair->text) {
                            $pair->text = html_entity_decode($pair->text, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                    });
                }

                // Javob berilganini belgilash
                $question->is_answered = !is_null($studentAnswer->answer_id) || !is_null($studentAnswer->answer_text);
                $question->student_answer_id = $studentAnswer->id;

                if ($studentAnswer->answer_id) {
                    $question->selected_answer_id = $studentAnswer->answer_id;
                } elseif ($studentAnswer->answer_text) {
                    $question->selected_answer_text = $studentAnswer->answer_text;
                }

                return $question;
            })->filter()->values();

            // ✅ Vaqtni hisoblash
            $totalSeconds = $testAssignment->duration * 60; // Test uchun berilgan jami vaqt
            $elapsedSeconds = now()->diffInSeconds($testResult->started_at); // O'tgan vaqt
            $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);

            if ($remainingSeconds == 0) {
                $this->finishTest($testResult);
                return redirect()->route('student.home')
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
                'logout' => __('Logout'),
                'cannotSelectAll' => __('You cannot select all variants!'),
                'answerSubmitted' => __('Answer submitted'),
            ];

            return view('pages.student.test', [
                'testAssignment' => $testAssignment,
                'testResult' => $testResult,
                'questions' => $questions,
                'studentAnswers' => $studentAnswers,
                'language' => $testAssignment->language,
                'remainingSeconds' => $remainingSeconds, // Hozirgi qolgan vaqt
                'totalSeconds' => $totalSeconds, // ✅ YANGI: Jami vaqt
                'startedAt' => $testResult->started_at->timestamp,
                'translations' => $translations
            ]);
        } catch (\Exception $e) {
            Log::error('Take test error: ' . $e->getMessage());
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

        // ✅ DEBUG START
        Log::info("==================== SUBMIT ANSWER DEBUG ====================");
        Log::info("Question ID: {$question->id}");
        Log::info("Question Type: {$validated['question_type']}");
        // ✅ DEBUG END

        if ($validated['question_type'] === 'single_choice') {
            if (!empty($validated['answer_ids'])) {
                $selectedAnswerIds = array_map('intval', explode(',', $validated['answer_ids']));
                $correctAnswerIds = $question->answers()->where('is_correct', true)->pluck('id')->toArray();
                $totalCorrectAnswers = count($correctAnswerIds);

                $correctSelectedCount = count(array_intersect($selectedAnswerIds, $correctAnswerIds));
                $incorrectSelectedCount = count(array_diff($selectedAnswerIds, $correctAnswerIds));

                if ($totalCorrectAnswers > 0) {
                    $partialScore = max(0, ($correctSelectedCount - $incorrectSelectedCount) / $totalCorrectAnswers);
                    $partialScore = round($partialScore * 100, 2);
                }

                sort($selectedAnswerIds);
                sort($correctAnswerIds);
                $isCorrect = ($selectedAnswerIds === $correctAnswerIds);

                $studentAnswer->update([
                    'answer_id' => null,
                    'answer_text' => $validated['answer_ids'],
                    'is_correct' => $isCorrect,
                    'partial_score' => $partialScore
                ]);
            } else {
                $answer = \App\Models\Answer::find($validated['answer_id']);
                $isCorrect = $answer && $answer->is_correct;
                $partialScore = $isCorrect ? 100 : 0;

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
            Log::info(">>> SEQUENCE ANSWER SUBMISSION");

            $userSequence = $validated['answer_text'];
            $userAnswerIds = array_map('intval', array_filter(explode(',', $userSequence)));

            Log::info("User submitted sequence: " . implode(',', $userAnswerIds));

            // ✅ To'g'ri tartib - ID bo'yicha
            $correctSequence = $question->answers()
                ->orderBy('id')
                ->pluck('id')
                ->toArray();

            Log::info("Correct sequence (from DB): " . implode(',', $correctSequence));

            // DEBUG: Har bir javobni ko'rish
            $allAnswers = $question->answers()->orderBy('id')->get(['id', 'text']);
            foreach ($allAnswers as $idx => $ans) {
                Log::info("  Correct answer [{$idx}] ID: {$ans->id} - Text: " . strip_tags($ans->text));
            }

            $isCorrect = (count($userAnswerIds) === count($correctSequence))
                && ($userAnswerIds === $correctSequence);

            Log::info("Count match: " . (count($userAnswerIds) === count($correctSequence) ? 'YES' : 'NO'));
            Log::info("Sequence match: " . ($userAnswerIds === $correctSequence ? 'YES' : 'NO'));
            Log::info("Final result: " . ($isCorrect ? 'CORRECT ✅' : 'INCORRECT ❌'));

            $partialScore = $isCorrect ? 100 : 0;

            $studentAnswer->update([
                'answer_id' => null,
                'answer_text' => $userSequence,
                'is_correct' => $isCorrect,
                'partial_score' => $partialScore
            ]);

            Log::info("Saved to DB - is_correct: " . ($isCorrect ? 'true' : 'false') . ", partial_score: {$partialScore}");
        }

        Log::info("==============================================================");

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
        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->get()
            ->fresh();

        $totalQuestions = $studentAnswers->count();
        $totalScore = 0;
        $correctAnswers = 0;

        if ($totalQuestions == 0) {
            $testResult->update([
                'status' => 'completed',
                'completed_at' => now(),
                'correct_answers' => 0,
                'score' => 0,
                'grade' => null
            ]);
            return $testResult;
        }

        foreach ($studentAnswers as $studentAnswer) {
            $studentAnswer->refresh();

            $partialScore = $studentAnswer->partial_score;

            if ($partialScore === null || $partialScore == 0) {
                if ($studentAnswer->is_correct) {
                    $partialScore = 100;
                } else if ($studentAnswer->answer_text && strpos($studentAnswer->answer_text, ',') !== false) {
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

                            $studentAnswer->update(['partial_score' => $partialScore]);
                        }
                    }
                }
            }

            $partialScoreFloat = floatval($partialScore);
            $totalScore += $partialScoreFloat;

            if ($studentAnswer->is_correct) {
                $correctAnswers++;
            }
        }

        $finalScore = round($totalScore / $totalQuestions, 2);
        $grade = $this->calculateGrade($finalScore);

        $testResult->update([
            'status' => 'completed',
            'completed_at' => now(),
            'correct_answers' => $correctAnswers,
            'score' => $finalScore,
            'grade' => $grade
        ]);

        return $testResult;
    }

    private function calculateGrade($score)
    {
        if ($score >= 90) {
            return 5;
        } elseif ($score >= 70) {
            return 4;
        } elseif ($score >= 60) {
            return 3;
        }

        return null;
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

    public function updateScore(Request $request, TestResult $testResult)
    {
        $request->validate([
            'score' => 'required|integer|min:0|max:100',
            'grade' => 'nullable|integer|min:2|max:5'
        ]);

        $testResult->update([
            'score' => $request->score,
            'grade' => $request->grade
        ]);

        return redirect()->back()->with('success', 'Score updated successfully');
    }
}

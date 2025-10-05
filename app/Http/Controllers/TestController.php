<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Language;
use App\Models\TestSession;
use App\Models\TestSessionAnswer;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TestController extends Controller
{

    public function index()
    {
        $languages = Language::all();

        return view('pages.student.home', compact('languages'));
    }

    public function startTest(Request $request)
    {
        try {
            $request->validate([
                'language_id' => 'required|exists:languages,id'
            ]);

            $languageId = $request->language_id;
            $language = Language::findOrFail($languageId);

            $activeSession = TestSession::where('student_id', Auth::user()->student->id)
                ->whereNull('finished_at')
                ->first();

            if ($activeSession) {
                return response()->json([
                    'success' => false,
                    'message' => __('You have an active test session. Please finish it first.')
                ], 400);
            }

            $questions = $this->getRandomQuestions($languageId, 20);

            if ($questions->count() < 1) {
                return response()->json([
                    'success' => false,
                    'message' => __('Not enough questions available for this language.')
                ], 400);
            }

            $student = Auth::user()->student;

            if (!$student) {
                return response()->json([
                    'success' => false,
                    'message' => __('Student profile not found.')
                ], 400);
            }

            $testSession = TestSession::create([
                'student_id' => $student->id,
                'language_id' => $languageId,
                'started_at' => Carbon::now(),
                'total_questions' => 10,
                'correct_answers' => 0,
                'incorrect_answers' => 0
            ]);

            foreach ($questions as $question) {
                TestSessionAnswer::create([
                    'test_session_id' => $testSession->id,
                    'question_id' => $question->id,
                    'answer_id' => null,
                    'is_correct' => null
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => __('Test started successfully'),
                'redirect_url' => route('student.test.show', $testSession->id)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    public function showTest($sessionId)
    {
        $student = Auth::user()->student;
        $testSession = TestSession::where('id', $sessionId)
            ->where('student_id', $student->id)
            ->whereNull('finished_at')
            ->firstOrFail();

        $timeLimit = 25 * 60;
        $timeElapsed = Carbon::now()->diffInSeconds($testSession->started_at);

        if ($timeElapsed > $timeLimit) {
            $this->autoFinishTest($testSession);
            return redirect()->route('student.test.result', $sessionId)
                ->with('warning', __('Test time has expired.'));
        }

        $language = Language::findOrFail($testSession->language_id);

        $sessionAnswers = $testSession->sessionAnswers()
            ->with([
                'question.translations' => function ($query) use ($language) {
                    $query->where('language_id', $language->id);
                },
                'question.answers.translations' => function ($query) use ($language) {
                    $query->where('language_id', $language->id);
                }
            ])
            ->orderBy('id')
            ->get();

        $questions = collect();
        foreach ($sessionAnswers as $sessionAnswer) {
            if ($sessionAnswer->question) {
                $questions->push($sessionAnswer->question);
            }
        }

        $answeredQuestions = $sessionAnswers->whereNotNull('answer_id')->pluck('question_id')->toArray();

        return view('pages.student.test', compact('testSession', 'language', 'questions', 'answeredQuestions'));
    }

    public function submitAnswer(Request $request)
    {
        try {
            $request->validate([
                'session_id' => 'required|exists:test_sessions,id',
                'question_id' => 'required|exists:questions,id',
                'answer_id' => 'required|exists:answers,id'
            ]);

            $testSession = TestSession::where('id', $request->session_id)
                ->where('student_id', Auth::user()->student->id)
                ->whereNull('finished_at')
                ->firstOrFail();

            $timeLimit = 25 * 60;
            $timeElapsed = Carbon::now()->diffInSeconds($testSession->started_at);

            if ($timeElapsed > $timeLimit) {
                return response()->json([
                    'success' => false,
                    'message' => __('Test time has expired.')
                ], 400);
            }

            $answer = Answer::findOrFail($request->answer_id);
            $isCorrect = $answer->is_correct;

            $sessionAnswer = TestSessionAnswer::where('test_session_id', $testSession->id)
                ->where('question_id', $request->question_id)
                ->firstOrFail();

            $sessionAnswer->update([
                'answer_id' => $request->answer_id,
                'is_correct' => $isCorrect
            ]);

            $this->updateTestSessionStats($testSession);

            return response()->json([
                'success' => true,
                'is_correct' => $isCorrect,
                'message' => $isCorrect ? __('Correct answer!') : __('Incorrect answer!')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('An error occurred while submitting the answer.')
            ], 500);
        }
    }

    public function finishTest($sessionId)
    {
        try {
            $testSession = TestSession::where('id', $sessionId)
                ->where('student_id', Auth::user()->student->id)
                ->whereNull('finished_at')
                ->first();

            if (!$testSession) {
                return response()->json([
                    'success' => false,
                    'message' => __('Test session not found or already finished')
                ], 404);
            }

            $testSession->update([
                'finished_at' => Carbon::now()
            ]);

            $this->updateTestSessionStats($testSession);

            $testSession->refresh();

            return response()->json([
                'success' => true,
                'message' => __('Test finished successfully'),
                'redirect_url' => route('student.test.result', $sessionId)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('An error occurred while finishing the test: ') . $e->getMessage()
            ], 500);
        }
    }

    public function showResult($sessionId)
    {
        $student = Auth::user()->student;

        $testSession = TestSession::where('id', $sessionId)
            ->where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->with([
                'sessionAnswers.question.translations',
                'sessionAnswers.answer.translations',
                'language'
            ])
            ->firstOrFail();

        $language = $testSession->language;

        $totalQuestions = $testSession->total_questions;
        $correctAnswers = $testSession->correct_answers;
        $incorrectAnswers = $testSession->incorrect_answers;
        $unansweredQuestions = $totalQuestions - ($correctAnswers + $incorrectAnswers);

        $percentage = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;

        $level = $this->determineLevel($percentage);

        $duration = Carbon::parse($testSession->started_at)->diffInSeconds($testSession->finished_at);
        $durationFormatted = gmdate('H:i:s', $duration);

        return view('pages.student.result', compact(
            'testSession',
            'language',
            'totalQuestions',
            'correctAnswers',
            'incorrectAnswers',
            'unansweredQuestions',
            'percentage',
            'level',
            'durationFormatted'
        ));
    }

    public function downloadResultPdf($sessionId)
    {
        $student = Auth::user()->student;

        $testSession = TestSession::where('id', $sessionId)
            ->where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->with([
                'sessionAnswers.question.translations',
                'sessionAnswers.answer.translations',
                'language'
            ])
            ->firstOrFail();

        $language = $testSession->language;

        $totalQuestions = $testSession->total_questions;
        $correctAnswers = $testSession->correct_answers;
        $incorrectAnswers = $testSession->incorrect_answers;
        $unansweredQuestions = $totalQuestions - ($correctAnswers + $incorrectAnswers);

        $percentage = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;
        $level = $this->determineLevel($percentage);

        $duration = Carbon::parse($testSession->started_at)->diffInSeconds($testSession->finished_at);
        $durationFormatted = gmdate('H:i:s', $duration);

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pages.student.result-pdf', compact(
            'testSession',
            'language',
            'totalQuestions',
            'correctAnswers',
            'incorrectAnswers',
            'unansweredQuestions',
            'percentage',
            'level',
            'durationFormatted'
        ));

        $fileName = 'test_result_' . $testSession->id . '_' . date('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }

    private function getRandomQuestions($languageId, $count = 20)
    {
        return Question::whereHas('translations', function ($query) use ($languageId) {
            $query->where('language_id', $languageId);
        })
            ->whereHas('answers.translations', function ($query) use ($languageId) {
                $query->where('language_id', $languageId);
            })
            ->with([
                'translations' => function ($query) use ($languageId) {
                    $query->where('language_id', $languageId);
                },
                'answers.translations' => function ($query) use ($languageId) {
                    $query->where('language_id', $languageId);
                }
            ])
            ->inRandomOrder()
            ->limit($count)
            ->get();
    }

    private function updateTestSessionStats(TestSession $testSession)
    {
        try {
            $correctCount = TestSessionAnswer::where('test_session_id', $testSession->id)
                ->where('is_correct', true)
                ->count();

            $incorrectCount = TestSessionAnswer::where('test_session_id', $testSession->id)
                ->where('is_correct', false)
                ->count();

            $testSession->update([
                'correct_answers' => $correctCount,
                'incorrect_answers' => $incorrectCount
            ]);
        } catch (\Exception $e) {
            // Error handling
        }
    }

    private function autoFinishTest(TestSession $testSession)
    {
        $testSession->update([
            'finished_at' => Carbon::now()
        ]);

        $this->updateTestSessionStats($testSession);
    }

    private function determineLevel($percentage)
    {
        if ($percentage >= 90) {
            return ['name' => __('Excellent'), 'class' => 'success', 'icon' => 'award'];
        } elseif ($percentage >= 75) {
            return ['name' => __('Good'), 'class' => 'primary', 'icon' => 'thumbs-up'];
        } elseif ($percentage >= 60) {
            return ['name' => __('Average'), 'class' => 'warning', 'icon' => 'meh'];
        } else {
            return ['name' => __('Needs Improvement'), 'class' => 'danger', 'icon' => 'thumbs-down'];
        }
    }

    public function results(Request $request)
    {
        $student = Auth::user()->student;

        if (!$student) {
            return redirect()->route('student.home')->with('error', __('Student profile not found.'));
        }

        $languageId = $request->get('language_id');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = TestSession::where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->with(['language']);

        if ($languageId) {
            $query->where('language_id', $languageId);
        }

        if ($dateFrom) {
            $query->whereDate('finished_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('finished_at', '<=', $dateTo);
        }

        $testSessions = $query->orderBy('finished_at', 'desc')->paginate(10);

        $testSessions->getCollection()->transform(function ($session) {
            $percentage = $session->total_questions > 0
                ? round(($session->correct_answers / $session->total_questions) * 100, 2)
                : 0;

            $session->percentage = $percentage;
            $session->level = $this->determineLevel($percentage);

            $duration = Carbon::parse($session->started_at)->diffInSeconds($session->finished_at);
            $session->duration_formatted = gmdate('H:i:s', $duration);

            return $session;
        });

        $allSessions = TestSession::where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->get();

        $averageScore = 0;
        $bestScore = 0;
        $languageCount = 0;

        if ($allSessions->count() > 0) {
            $totalPercentage = 0;
            $scores = [];

            foreach ($allSessions as $session) {
                $percentage = $session->total_questions > 0
                    ? ($session->correct_answers / $session->total_questions) * 100
                    : 0;
                $totalPercentage += $percentage;
                $scores[] = $percentage;
            }

            $averageScore = $totalPercentage / $allSessions->count();
            $bestScore = max($scores);

            $languageCount = $allSessions->pluck('language_id')->unique()->count();
        }

        $languages = Language::all();

        return view('pages.student.results', compact(
            'testSessions',
            'languages',
            'averageScore',
            'bestScore',
            'languageCount'
        ));
    }

    public function deleteResult($sessionId)
    {
        try {
            $student = Auth::user()->student;

            $testSession = TestSession::where('id', $sessionId)
                ->where('student_id', $student->id)
                ->firstOrFail();

            TestSessionAnswer::where('test_session_id', $testSession->id)->delete();

            $testSession->delete();

            return response()->json([
                'success' => true,
                'message' => __('Test result deleted successfully.')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('An error occurred while deleting the test result.')
            ], 500);
        }
    }

    public function getTestStatistics()
    {
        $student = Auth::user()->student;

        if (!$student) {
            return response()->json(['error' => __('Student not found')], 404);
        }

        $testSessions = TestSession::where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->with(['language'])
            ->get();

        $stats = [
            'total_tests' => $testSessions->count(),
            'average_score' => 0,
            'best_score' => 0,
            'languages_count' => 0,
            'recent_tests' => [],
            'score_distribution' => [
                'excellent' => 0,
                'good' => 0,
                'average' => 0,
                'poor' => 0
            ]
        ];

        if ($testSessions->count() > 0) {
            $totalPercentage = 0;
            $scores = [];

            foreach ($testSessions as $session) {
                $percentage = $session->total_questions > 0
                    ? ($session->correct_answers / $session->total_questions) * 100
                    : 0;
                $totalPercentage += $percentage;
                $scores[] = $percentage;

                if ($percentage >= 90) {
                    $stats['score_distribution']['excellent']++;
                } elseif ($percentage >= 75) {
                    $stats['score_distribution']['good']++;
                } elseif ($percentage >= 60) {
                    $stats['score_distribution']['average']++;
                } else {
                    $stats['score_distribution']['poor']++;
                }
            }

            $stats['average_score'] = round($totalPercentage / $testSessions->count(), 2);
            $stats['best_score'] = round(max($scores), 2);
            $stats['languages_count'] = $testSessions->pluck('language_id')->unique()->count();

            $stats['recent_tests'] = $testSessions->sortByDesc('finished_at')
                ->take(5)
                ->map(function ($session) {
                    $percentage = $session->total_questions > 0
                        ? round(($session->correct_answers / $session->total_questions) * 100, 2)
                        : 0;
                    return [
                        'id' => $session->id,
                        'language' => $session->language->name,
                        'score' => $percentage,
                        'date' => $session->finished_at->format('d.m.Y H:i')
                    ];
                })
                ->values();
        }

        return response()->json($stats);
    }
}

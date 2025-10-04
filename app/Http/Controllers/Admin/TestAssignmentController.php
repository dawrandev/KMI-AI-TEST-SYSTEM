<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TestAssignment;
use App\Models\Group;
use App\Models\Subject;
use App\Models\Language;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\TestResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestAssignmentController extends Controller
{
    public function index()
    {
        $assignments = TestAssignment::with(['group.faculty', 'subject', 'language'])
            ->withCount(['testResults', 'testResults as completed_count' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->latest()
            ->paginate(15);
        return view('pages.admin.test-assignments.index', compact('assignments'));
    }

    public function create()
    {
        $faculties = getFaculties();
        $groups = getGroups();
        $subjects = Subject::all();
        $languages = Language::all();

        return view('pages.admin.test-assignments.create', compact('faculties', 'groups', 'subjects', 'languages'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'language_id' => 'required|exists:languages,id',
            'faculty_id' => 'required|exists:faculties,id',
            'group_id' => 'required|exists:groups,id',
            'subject_id' => 'required|exists:subjects,id',
            'duration' => 'required|integer|min:5|max:180',
            'question_count' => 'required|integer|min:5|max:100',
            'start_time' => 'required|date|after_or_equal:now',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean'
        ]);

        // Проверяем наличие достаточного количества вопросов
        $availableQuestions = Question::where('subject_id', $validated['subject_id'])
            ->where('language_id', $validated['language_id'])
            ->count();

        if ($availableQuestions < $validated['question_count']) {
            return back()->withErrors([
                'question_count' => "Бу фан ва тил учун фақат {$availableQuestions} та савол мавжуд. Камроқ савол сони киритинг."
            ])->withInput();
        }

        // Проверяем, нет ли уже активного теста для этой группы в это время
        $conflictExists = TestAssignment::where('group_id', $validated['group_id'])
            ->where('is_active', true)
            ->where(function ($query) use ($validated) {
                $query->whereBetween('start_time', [$validated['start_time'], $validated['end_time']])
                    ->orWhereBetween('end_time', [$validated['start_time'], $validated['end_time']])
                    ->orWhere(function ($q) use ($validated) {
                        $q->where('start_time', '<=', $validated['start_time'])
                            ->where('end_time', '>=', $validated['end_time']);
                    });
            })
            ->exists();

        if ($conflictExists) {
            return back()->withErrors([
                'start_time' => 'Бу гуруҳ учун шу вақтда бошқа фаол тест мавжуд.'
            ])->withInput();
        }

        $validated['is_active'] = $request->has('is_active') ? true : false;

        $assignment = TestAssignment::create($validated);

        // Создаем записи test_results для всех студентов группы
        $students = DB::table('students')
            ->where('group_id', $validated['group_id'])
            ->get();

        foreach ($students as $student) {
            DB::table('test_results')->insert([
                'test_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'total_questions' => $validated['question_count'],
                'status' => 'not_started',
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        return redirect()->route('admin.test-assignments.index')
            ->with('success', 'Тест топшириқ муваффақиятли яратилди!');
    }

    public function show($id)
    {
        $testAssignment = TestAssignment::findOrFail($id);

        $testAssignment->load([
            'group.faculty',
            'subject',
            'language',
            'testResults.student'
        ]);

        $statistics = [
            'total_students' => $testAssignment->testResults->count(),
            'completed' => $testAssignment->testResults->where('status', 'completed')->count(),
            'in_progress' => $testAssignment->testResults->where('status', 'in_progress')->count(),
            'not_started' => $testAssignment->testResults->where('status', 'not_started')->count(),
            'average_score' => $testAssignment->testResults->where('status', 'completed')->avg('score') ?? 0,
        ];

        return view('pages.admin.test-assignments.show', compact('testAssignment', 'statistics'));
    }

    public function edit($testAssignment)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignment);
        if ($testAssignment->start_time <= now() && $testAssignment->testResults()->where('status', '!=', 'not_started')->exists()) {
            return back()->with('error', 'Бошланган ёки тугалланган тестни таҳрирлаб бўлмайди.');
        }
        return view('pages.admin.test-assignments.edit', compact('testAssignment'));
    }

    public function update(Request $request, TestAssignment $testAssignment)
    {
        // Проверяем, не начался ли тест
        if ($testAssignment->testResults()->where('status', '!=', 'not_started')->exists()) {
            return back()->with('error', 'Бошланган тестни таҳрирлаб бўлмайди.');
        }

        $validated = $request->validate([
            'group_id' => 'required|exists:groups,id',
            'subject_id' => 'required|exists:subjects,id',
            'language_id' => 'required|exists:languages,id',
            'duration' => 'required|integer|min:5|max:180',
            'question_count' => 'required|integer|min:5|max:100',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean'
        ]);

        // Проверяем наличие вопросов
        $availableQuestions = Question::where('subject_id', $validated['subject_id'])
            ->where('language_id', $validated['language_id'])
            ->count();

        if ($availableQuestions < $validated['question_count']) {
            return back()->withErrors([
                'question_count' => "Бу фан ва тил учун фақат {$availableQuestions} та савол мавжуд."
            ])->withInput();
        }

        $validated['is_active'] = $request->has('is_active') ? true : false;

        $testAssignment->update($validated);

        // Обновляем total_questions для всех результатов
        $testAssignment->testResults()->update([
            'total_questions' => $validated['question_count']
        ]);

        return redirect()->route('admin.test-assignments.index')
            ->with('success', 'Тест топшириқ муваффақиятли янгиланди!');
    }

    public function destroy(TestAssignment $testAssignment)
    {
        // Проверяем, есть ли завершенные тесты
        if ($testAssignment->testResults()->where('status', 'completed')->exists()) {
            return back()->with('error', 'Тугалланган натижалари бўлган тестни ўчириб бўлмайди.');
        }

        $testAssignment->delete();

        return redirect()->route('admin.test-assignments.index')
            ->with('success', 'Тест топшириқ ўчирилди.');
    }

    public function toggleStatus(TestAssignment $testAssignment)
    {
        $testAssignment->update([
            'is_active' => !$testAssignment->is_active
        ]);

        $status = $testAssignment->is_active ? 'фаоллаштирилди' : 'нофаол қилинди';

        return back()->with('success', "Тест {$status}.");
    }

    public function results($testAssignment)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignment);

        $results = $testAssignment->testResults()
            ->with('student')
            ->orderByDesc('score')
            ->get();

        return view('pages.admin.test-assignments.results', compact('testAssignment', 'results'));
    }

    // AJAX методы для динамической загрузки
    public function getGroupsByFaculty(Request $request)
    {
        $groups = Group::where('faculty_id', $request->faculty_id)
            ->with('students')
            ->get()
            ->map(function ($group) {
                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'students_count' => $group->students->count()
                ];
            });

        return response()->json($groups);
    }

    public function getAvailableQuestions(Request $request)
    {
        $count = Question::where('subject_id', $request->subject_id)
            ->where('language_id', $request->language_id)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function studentDetail($testAssignmentId, $testResultId)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignmentId);
        $testResult = TestResult::where('id', $testResultId)
            ->where('test_assignment_id', $testAssignmentId)
            ->firstOrFail();
        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->with([
                'question' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                },
                'question.answers' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                },
                'answer' => function ($query) use ($testAssignment) {
                    $query->where('language_id', $testAssignment->language_id);
                }
            ])
            ->get();
        return view('pages.admin.test-assignments.student-detail', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'studentAnswers' => $studentAnswers
        ]);
    }

    public function downloadPdf(TestAssignment $testAssignment, TestResult $testResult)
    {
        if ($testResult->test_assignment_id != $testAssignment->id) {
            abort(404);
        }

        $studentAnswers = StudentAnswer::where('test_result_id', $testResult->id)
            ->with([
                'question.translations',
                'question.answers.translations',
                'answer.translations'
            ])
            ->get();

        $pdf = Pdf::loadView('admin.test-assignments.student-pdf', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'studentAnswers' => $studentAnswers
        ]);

        $filename = "test_result_{$testResult->student->full_name}_{$testAssignment->id}.pdf";

        return $pdf->download($filename);
    }
}

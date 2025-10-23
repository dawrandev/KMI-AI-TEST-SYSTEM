<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentStoreRequest;
use App\Http\Requests\Admin\StudentUpdateRequest;
use App\Models\Faculty;
use App\Models\Group;
use App\Models\Student;
use App\Models\TestResult;
use App\Models\User;
use App\Services\Admin\StudentsService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function __construct(protected StudentsService $studentService) {}

    public function index(Request $request, $faculty = null)
    {
        if ($faculty) {
            $faculty = Faculty::findOrFail($faculty);
            $students = $faculty->students()->paginate($request->get('per_page', 10));
        } else {
            $filters = $request->only(['search', 'faculty_id', 'group_id', 'per_page']);
            $students = $this->studentService->getAllStudents($filters);
        }

        return view('pages.admin.students.index', compact('students', 'faculty'));
    }

    public function create()
    {
        return view('pages.admin.students.create');
    }

    public function store(StudentStoreRequest $request)
    {
        $this->studentService->createStudent($request->validated());

        return redirect()->route('admin.students.index')->with('success', __('Student created successfully'));
    }

    public function show($student)
    {
        $student = Student::with('user')->findOrFail($student)->load('group.faculty');
        $testResults = TestResult::where('student_id', $student->id)
            ->with(['testAssignment.subject.translations', 'testAssignment.language'])
            ->orderBy('completed_at', 'desc')
            ->get();
        // return $student;
        return view('pages.admin.students.show', compact('student', 'testResults'));
    }

    public function edit(int $id)
    {
        $student = Student::with('user')->findOrFail($id);

        return view('pages.admin.students.edit', compact('student'));
    }

    public function update(StudentUpdateRequest $request, int $id)
    {
        $student = $this->studentService->updateStudent($request->validated(), $id);

        return redirect()->route('admin.students.index')->with('success', __('Student updated successfully'));
    }

    public function destroy(int $id)
    {
        $student = User::where('id', $id)->delete();

        return redirect()->route('admin.students.index')->with('success', __('Student deleted successfully'));
    }
}

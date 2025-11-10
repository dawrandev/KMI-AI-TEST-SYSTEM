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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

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

    public function show($id)
    {
        $data = $this->studentService->getStudentDetails($id);

        return view('pages.admin.students.show', $data);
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

    public function uploadForm()
    {
        return view('pages.admin.students.upload-students');
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['full_name', 'login', 'password'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];

        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        $sampleData = [
            ['Oralbaev Jandos Kamal uli', 'student001', 'password123'],
            ['Tursinbaeva Nazima Alisher qizi', 'student002', 'password456'],
        ];
        $sheet->fromArray($sampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);

        $dataStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC']
                ]
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];
        $sheet->getStyle('A2:C3')->applyFromArray($dataStyle);

        $sheet->getRowDimension(1)->setRowHeight(25);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'students_template_' . date('Y-m-d_His') . '.xlsx';
        $tempFile = storage_path('app/temp/' . $fileName);

        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $writer->save($tempFile);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
    }

    public function uploadExcel(Request $request)
    {
        $request->validate([
            'faculty_id' => 'required|exists:faculties,id',
            'group_id' => 'required|exists:groups,id',
            'file' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        try {
            $result = $this->studentService->processExcelUpload(
                $request->file('file'),
                $request->faculty_id,
                $request->group_id
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'uploaded_count' => 0,
                'error_count' => 1,
                'errors' => [
                    ['row' => 0, 'message' => $e->getMessage()]
                ]
            ], 422);
        }
    }
}

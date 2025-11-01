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
use App\Services\Admin\TestAssignmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class TestAssignmentController extends Controller
{
    public function __construct(protected TestAssignmentService $testAssignmentService)
    {
        // 
    }
    public function index(Request $request)
    {
        $assignments = $this->testAssignmentService->getFilteredAssignments($request);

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

        $availableQuestions = Question::where('subject_id', $validated['subject_id'])
            ->where('language_id', $validated['language_id'])
            ->count();

        if ($availableQuestions < $validated['question_count']) {
            return back()->withErrors([
                'question_count' => __('Only :count questions available for this subject and language. Please enter fewer questions.', ['count' => $availableQuestions])
            ])->withInput();
        }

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
                'start_time' => __('Another active test exists for this group at this time.')
            ])->withInput();
        }

        $validated['is_active'] = $request->has('is_active') ? true : false;

        $assignment = TestAssignment::create($validated);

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
            ->with('success', __('Test assignment created successfully!'));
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
            return back()->with('error', __('Cannot edit a test that has started or completed.'));
        }
        return view('pages.admin.test-assignments.edit', compact('testAssignment'));
    }

    public function update(Request $request, TestAssignment $testAssignment)
    {
        if ($testAssignment->testResults()->where('status', '!=', 'not_started')->exists()) {
            return back()->with('error', __('Cannot edit a started test.'));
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

        $availableQuestions = Question::where('subject_id', $validated['subject_id'])
            ->where('language_id', $validated['language_id'])
            ->count();

        if ($availableQuestions < $validated['question_count']) {
            return back()->withErrors([
                'question_count' => __('Only :count questions available for this subject and language.', ['count' => $availableQuestions])
            ])->withInput();
        }

        $validated['is_active'] = $request->has('is_active') ? true : false;

        $testAssignment->update($validated);

        $testAssignment->testResults()->update([
            'total_questions' => $validated['question_count']
        ]);

        return redirect()->route('admin.test-assignments.index')
            ->with('success', __('Test assignment updated successfully!'));
    }

    public function destroy($id)
    {
        try {
            $testAssignment = $this->testAssignmentService->delete($id);

            return redirect()->route('admin.test-assignments.index')->with('success', __('Test assignment deleted.'));
        } catch (\Exception $e) {
            Log::error('Delete error: ' . $e->getMessage(), ['id' => $id]);

            return back()->with('error', __('An error occurred while deleting the test assignment.'));
        }
    }

    public function toggleStatus($id)
    {
        $status = $this->testAssignmentService->toggleStatus($id);

        return back()->with('success', __('Test :status.', ['status' => __($status)]));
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

    public function studentDetail($testAssignmentId, $testResultId)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignmentId);
        $testResult = TestResult::where('id', $testResultId)
            ->where('test_assignment_id', $testAssignmentId)
            ->with('student.user')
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
                },
                'answer'
            ])
            ->get();

        $studentAnswers = $studentAnswers->map(function ($studentAnswer) use ($testAssignment) {
            $question = $studentAnswer->question;

            if (!$question) {
                return $studentAnswer;
            }

            if ($question->text) {
                $question->text = $this->decodePreservingMath($question->text);
            }

            if ($question->answers) {
                $question->answers = $question->answers->map(function ($answer) {
                    if ($answer->text) {
                        $answer->text = $this->decodePreservingMath($answer->text);
                    }
                    return $answer;
                });
            }

            if ($question->matchingPairs) {
                $question->matchingPairs = $question->matchingPairs->map(function ($pair) {
                    if ($pair->text) {
                        $pair->text = $this->decodePreservingMath($pair->text);
                    }
                    return $pair;
                });
            }

            if ($question->type === 'matching' && $studentAnswer->answer_text) {
                $studentAnswer->parsed_matching = $this->parseMatchingAnswer($studentAnswer->answer_text);

                $correctAnswer = $question->answers->where('is_correct', true)->first();
                if ($correctAnswer) {
                    $studentAnswer->correct_matching = $this->parseMatchingAnswer($correctAnswer->text);
                }
            }

            if ($question->type === 'sequence' && $studentAnswer->answer_text) {
                // Talabaning javobi (ID lar ketma-ketligi)
                $studentAnswer->parsed_sequence = array_map('intval', explode(',', $studentAnswer->answer_text));

                // To'g'ri ketma-ketlik: ID bo'yicha sortlab, order larni olish (show methoddagi kabi)
                $studentAnswer->correct_sequence = $question->answers
                    ->sortBy('id')
                    ->pluck('order')
                    ->values()
                    ->toArray();

                // Talabaning javobini order larga aylantirish (blade da ko'rsatish uchun)
                $answerIdToOrder = $question->answers->pluck('order', 'id')->toArray();
                $studentAnswer->id_to_order_map = $answerIdToOrder;

                // Talabaning javobini order larda ko'rsatish uchun
                $studentAnswer->parsed_sequence_orders = array_map(function ($id) use ($answerIdToOrder) {
                    return $answerIdToOrder[$id] ?? '?';
                }, $studentAnswer->parsed_sequence);
            }
            return $studentAnswer;
        });
        // return $studentAnswers;
        return view('pages.admin.test-assignments.student-detail', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'studentAnswers' => $studentAnswers
        ]);
    }

    private function decodePreservingMath(string $text): string
    {
        // Matematik formulalarni vaqtinchalik placeholder bilan almashtirish
        $mathPlaceholders = [];
        $placeholderIndex = 0;

        // \( \) va \[ \] orasidagi formulalarni saqlash
        $text = preg_replace_callback('/\\\\\[.*?\\\\\]|\\\\\(.*?\\\\\)/s', function ($matches) use (&$mathPlaceholders, &$placeholderIndex) {
            $placeholder = "___MATH_PLACEHOLDER_{$placeholderIndex}___";
            $mathPlaceholders[$placeholder] = $matches[0];
            $placeholderIndex++;
            return $placeholder;
        }, $text);

        // $$ $$ va $ $ orasidagi formulalarni saqlash
        $text = preg_replace_callback('/\$\$.*?\$\$|\$.*?\$/s', function ($matches) use (&$mathPlaceholders, &$placeholderIndex) {
            $placeholder = "___MATH_PLACEHOLDER_{$placeholderIndex}___";
            $mathPlaceholders[$placeholder] = $matches[0];
            $placeholderIndex++;
            return $placeholder;
        }, $text);

        // HTML entities ni decode qilish
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

        // Matematik formulalarni qaytarish
        foreach ($mathPlaceholders as $placeholder => $mathContent) {
            $text = str_replace($placeholder, $mathContent, $text);
        }

        return $text;
    }

    private function parseMatchingAnswer(string $text): array
    {
        $result = [];
        $text = str_replace([' ', ';'], ['', ','], $text);
        $text = trim($text, ',');
        $pairs = explode(',', $text);

        foreach ($pairs as $pair) {
            if (strpos($pair, '-') !== false) {
                list($left, $right) = explode('-', $pair, 2);
                $result[$left] = $right;
            }
        }

        return $result;
    }

    public function downloadPdf($testAssignmentId, $testResultId)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignmentId);
        $testResult = TestResult::where('id', $testResultId)
            ->where('test_assignment_id', $testAssignmentId)
            ->with('student.user')
            ->firstOrFail();

        // Set locale based on test language
        if ($testAssignment->language_id == 1) {
            app()->setLocale('kk');
        } elseif ($testAssignment->language_id == 2) {
            app()->setLocale('uz');
        } elseif ($testAssignment->language_id == 3) {
            app()->setLocale('ru');
        }

        // Get student answers with all relationships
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
                },
                'answer'
            ])
            ->get();

        // Process answers for different question types
        $studentAnswers = $studentAnswers->map(function ($studentAnswer) use ($testAssignment) {
            $question = $studentAnswer->question;

            if (!$question) {
                return $studentAnswer;
            }

            // Decode text and convert LaTeX to readable format
            if ($question->text) {
                $question->text = $this->decodePreservingMath($question->text);
                $question->text = $this->convertLatexToText($question->text);
            }

            if ($question->answers) {
                $question->answers = $question->answers->map(function ($answer) {
                    if ($answer->text) {
                        $answer->text = $this->decodePreservingMath($answer->text);
                        $answer->text = $this->convertLatexToText($answer->text);
                    }
                    return $answer;
                });
            }

            if ($question->matchingPairs) {
                $question->matchingPairs = $question->matchingPairs->map(function ($pair) {
                    if ($pair->text) {
                        $pair->text = $this->decodePreservingMath($pair->text);
                        $pair->text = $this->convertLatexToText($pair->text);
                    }
                    return $pair;
                });
            }

            // Process matching type
            if ($question->type === 'matching' && $studentAnswer->answer_text) {
                $studentAnswer->parsed_matching = $this->parseMatchingAnswer($studentAnswer->answer_text);

                $correctAnswer = $question->answers->where('is_correct', true)->first();
                if ($correctAnswer) {
                    $studentAnswer->correct_matching = $this->parseMatchingAnswer($correctAnswer->text);
                }
            }

            // Process sequence type
            if ($question->type === 'sequence' && $studentAnswer->answer_text) {
                // Student's answer (sequence of IDs)
                $studentAnswer->parsed_sequence = array_map('intval', explode(',', $studentAnswer->answer_text));

                // Correct sequence: sort by ID, get orders
                $studentAnswer->correct_sequence = $question->answers
                    ->sortBy('id')
                    ->pluck('order')
                    ->values()
                    ->toArray();

                // Map IDs to orders for display
                $answerIdToOrder = $question->answers->pluck('order', 'id')->toArray();
                $studentAnswer->id_to_order_map = $answerIdToOrder;

                // Convert student's answer to display numbers
                $studentAnswer->parsed_sequence_orders = array_map(function ($id) use ($answerIdToOrder) {
                    return $answerIdToOrder[$id] ?? '?';
                }, $studentAnswer->parsed_sequence);
            }

            return $studentAnswer;
        });

        // Generate PDF
        $pdf = Pdf::loadView('pages.admin.test-assignments.student-pdf', [
            'testAssignment' => $testAssignment,
            'testResult' => $testResult,
            'studentAnswers' => $studentAnswers
        ]);

        // Configure PDF options
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('enable-local-file-access', true);

        // Generate filename
        $studentName = str_replace(' ', '_', $testResult->student->full_name);
        $date = now()->format('Y-m-d');
        $filename = "test_result_{$studentName}_{$date}.pdf";

        return $pdf->download($filename);
    }

    private function convertLatexToText($text)
    {
        // Save original text for debugging
        $original = $text;

        // \lim_{x \rightarrow a} ni lim(x→a) ga
        $text = preg_replace('/\\\\lim_\{([^}]+)\s+\\\\rightarrow\s+([^}]+)\}/', 'lim($1→$2)', $text);

        // x^{2} ni x² ga (superscript)
        $text = preg_replace('/([a-zA-Z0-9]+)\\^\{2\}/', '$1²', $text);
        $text = preg_replace('/([a-zA-Z0-9]+)\\^\{3\}/', '$1³', $text);
        $text = preg_replace('/([a-zA-Z0-9]+)\\^\{([0-9])\}/', '$1^$2', $text);

        // x_{2} ni x₂ ga (subscript)
        $text = preg_replace('/([a-zA-Z0-9]+)_\{([0-9])\}/', '$1₂', $text);

        // \left( \right) ni oddiy qavslarga
        $text = str_replace(
            ['\left(', '\right)', '\left[', '\right]', '\left\{', '\right\}'],
            ['(', ')', '[', ']', '{', '}'],
            $text
        );

        // \frac{a}{b} ni (a)/(b) ga
        $text = preg_replace('/\\\\frac\{([^}]+)\}\{([^}]+)\}/', '($1)/($2)', $text);

        // \sqrt{x} ni √(x) ga
        $text = preg_replace('/\\\\sqrt\{([^}]+)\}/', '√($1)', $text);

        // Integral
        $text = preg_replace('/\\\\int_\{([^}]+)\}\\^\{([^}]+)\}/', '∫($1→$2)', $text);
        $text = str_replace('\\int', '∫', $text);

        // Sum
        $text = preg_replace('/\\\\sum_\{([^}]+)\}\\^\{([^}]+)\}/', 'Σ($1→$2)', $text);
        $text = str_replace('\\sum', 'Σ', $text);

        // Matematik operatorlar
        $text = str_replace(['\cdot', '\times', '\div'], ['·', '×', '÷'], $text);
        $text = str_replace(['\leq', '\geq', '\neq'], ['≤', '≥', '≠'], $text);
        $text = str_replace(['\approx', '\equiv', '\sim'], ['≈', '≡', '∼'], $text);

        // Yunon harflari
        $text = str_replace(
            ['\alpha', '\beta', '\gamma', '\delta', '\pi', '\theta'],
            ['α', 'β', 'γ', 'δ', 'π', 'θ'],
            $text
        );

        // \( \) va \[ \] ni olib tashlash
        $text = preg_replace('/\\\\\[|\\\\\]|\\\\\(|\\\\\)/', '', $text);

        // $ belgisini olib tashlash
        $text = str_replace('$', '', $text);

        // Qolgan \ belgisini probel bilan almashtirish
        $text = str_replace('\\', ' ', $text);

        // Ko'p probellarni bitta probelga
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    public function exportExcel($testAssignment)
    {
        $testAssignment = TestAssignment::findOrFail($testAssignment);
        $results = $testAssignment->testResults()
            ->with('student')
            ->orderByDesc('score')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $date = $testAssignment->start_time->format('d.m.Y');
        $groupName = $testAssignment->group->name;
        $subjectName = optional($testAssignment->subject->translations->firstWhere('language_id', currentLanguageId()))->name;
        $retakeStatus = $testAssignment->is_retake ? __('Retake') : __('Regular');

        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', __("Group: :group - Subject: :subject (:status) - :date", [
            'group' => $groupName,
            'subject' => $subjectName,
            'status' => $retakeStatus,
            'date' => $date,
        ]));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = [
            '#',
            __('Student Name'),
            __('Status'),
            __('Correct Answers'),
            __('Score (%)'),
            __('Grade'),
        ];
        $sheet->fromArray($headers, null, 'A3');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A3:F3')->applyFromArray($headerStyle);

        $row = 4;
        foreach ($results as $index => $result) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $result->student->full_name);
            $sheet->setCellValue('C' . $row, __(ucfirst($result->status)));

            $correctAnswers = $result->status == 'completed'
                ? "{$result->correct_answers}/{$result->total_questions}"
                : __('-');
            $score = $result->status == 'completed' ? $result->score : __('-');
            $grade = $result->grade ?? __('-');

            $sheet->setCellValue('D' . $row, $correctAnswers);
            $sheet->setCellValue('E' . $row, $score);
            $sheet->setCellValue('F' . $row, $grade);

            $row++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $styleArray = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ];
        $sheet->getStyle('A3:F' . ($row - 1))->applyFromArray($styleArray);

        $retakePrefix = $testAssignment->is_retake ? __('Retake_') : '';
        $filename = "{$retakePrefix}{$groupName}_{$date}_" . __('test_results') . ".xlsx";

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }



    public function retakeCreate($id)
    {
        $assignment = TestAssignment::findOrFail($id);

        // Parent assignment emasligini tekshirish
        if ($assignment->is_retake) {
            return redirect()
                ->route('admin.test-assignments.index')
                ->with('error', __('Cannot create retake for a retake assignment'));
        }

        // Yiqilgan studentlarni olish (60% dan past)
        $failedStudents = $this->getFailedStudents($assignment);

        if ($failedStudents->isEmpty()) {
            return redirect()
                ->route('admin.test-assignments.index')
                ->with('info', __('No failed students found for this assignment'));
        }

        return view('pages.admin.test-assignments.retake', compact('assignment', 'failedStudents'));
    }

    public function retakeStore(Request $request, $id)
    {
        $assignment = TestAssignment::findOrFail($id);

        // Validatsiya
        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'required|exists:students,id',
            'question_count' => 'required|integer|min:5|max:100',
            'duration' => 'required|integer|min:5|max:180',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        // Parent assignment retake emasligini tekshirish
        if ($assignment->is_retake) {
            return back()
                ->withErrors(['error' => __('Cannot create retake for a retake assignment')])
                ->withInput();
        }

        // Tanlangan studentlar haqiqatdan yiqilganligini tekshirish
        $failedStudentIds = $this->getFailedStudents($assignment)->pluck('id')->toArray();
        $invalidStudents = array_diff($validated['student_ids'], $failedStudentIds);

        if (!empty($invalidStudents)) {
            return back()
                ->withErrors(['student_ids' => __('Some selected students have not failed this test')])
                ->withInput();
        }

        // Subject va language bo'yicha savol borligini tekshirish
        $availableQuestions = Question::where('subject_id', $assignment->subject_id)
            ->where('language_id', $assignment->language_id)
            ->count();

        if ($availableQuestions < $validated['question_count']) {
            return back()->withErrors([
                'question_count' => __('Only :count questions available for this subject and language.', ['count' => $availableQuestions])
            ])->withInput();
        }

        // Transaction ichida retake assignment yaratish
        DB::beginTransaction();
        try {
            // Retake assignment yaratish
            $retakeAssignment = TestAssignment::create([
                'parent_assignment_id' => $assignment->id,
                'is_retake' => true,
                'language_id' => $assignment->language_id,
                'faculty_id' => $assignment->faculty_id,
                'group_id' => $assignment->group_id,
                'subject_id' => $assignment->subject_id,
                'question_count' => $validated['question_count'],
                'duration' => $validated['duration'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'description' => $validated['description'] ?? $assignment->description,
                'is_active' => $request->has('is_active'),
            ]);

            // Tanlangan studentlar uchun test_results yaratish
            foreach ($validated['student_ids'] as $studentId) {
                TestResult::create([
                    'test_assignment_id' => $retakeAssignment->id,
                    'student_id' => $studentId,
                    'status' => 'not_started',
                    'total_questions' => $validated['question_count'],
                    'score' => 0,
                    'correct_answers' => 0,
                ]);
            }

            DB::commit();

            return redirect()
                ->route('admin.test-assignments.index')
                ->with('success', __('Retake assignment created successfully for :count student(s)', [
                    'count' => count($validated['student_ids'])
                ]));
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Retake creation error: ' . $e->getMessage(), ['assignment_id' => $id]);

            return back()
                ->withErrors(['error' => __('Failed to create retake assignment. Please try again.')])
                ->withInput();
        }
    }

    private function getFailedStudents(TestAssignment $assignment)
    {
        return DB::table('students')
            ->join('test_results', 'students.id', '=', 'test_results.student_id')
            ->where('test_results.test_assignment_id', $assignment->id)
            ->where('test_results.status', 'completed')
            ->whereRaw('(test_results.correct_answers * 100 / test_results.total_questions) < 60')
            ->select('students.*', 'test_results.score', 'test_results.correct_answers', 'test_results.total_questions')
            ->get();
    }
}

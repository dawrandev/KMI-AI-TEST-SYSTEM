<?php

namespace App\Services\admin;

use App\Models\Student;
use App\Repositories\Admin\StudentRepository;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StudentsService
{
    public function __construct(protected StudentRepository $studentRepository)
    {
        // 
    }

    public function getAllStudents(array $filters)
    {
        return $this->studentRepository->getFilteredStudents($filters);
    }

    public function createStudent($data)
    {
        return $this->studentRepository->create($data);
    }

    public function updateStudent($data, int $id)
    {
        return $this->studentRepository->update($data, $id);
    }

    public function getStudentDetails($studentId)
    {
        $student = $this->studentRepository->findWithRelations($studentId);
        $allResults = $this->studentRepository->getAllResultsByStudent($studentId);
        $testResults = $this->studentRepository->getPaginatedResultsByStudent($studentId);

        return compact('student', 'allResults', 'testResults');
    }

    /**
     * Process Excel file upload for students
     */
    public function processExcelUpload(UploadedFile $file, int $facultyId, int $groupId): array
    {
        $filePath = $file->getPathname();

        try {
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            // Remove header row
            $header = array_shift($rows);

            // Validate header
            $expectedHeaders = ['full_name', 'login', 'password'];
            if ($header !== $expectedHeaders) {
                throw new \Exception(__('Invalid Excel format. Expected columns: full_name, login, password'));
            }

            $uploadedCount = 0;
            $errorCount = 0;
            $errors = [];
            $existingLogins = $this->studentRepository->getAllLogins();

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // +2 because: +1 for header, +1 for Excel row numbering

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                $data = [
                    'full_name' => $row[0] ?? null,
                    'login' => $row[1] ?? null,
                    'password' => $row[2] ?? null,
                    'group_id' => $groupId,
                ];

                // Validate row data
                $validation = $this->validateStudentData($data, $existingLogins, $rowNumber);

                if ($validation['valid']) {
                    try {
                        // Create student (repository will handle User creation and password hashing)
                        $this->studentRepository->create($data);

                        // Add to existing logins to prevent duplicates in same file
                        $existingLogins[] = $data['login'];

                        $uploadedCount++;
                    } catch (\Exception $e) {
                        $errorCount++;
                        $errors[] = [
                            'row' => $rowNumber,
                            'message' => __('Database error: :error', ['error' => $e->getMessage()])
                        ];
                    }
                } else {
                    $errorCount++;
                    $errors = array_merge($errors, $validation['errors']);
                }
            }

            return [
                'success' => $errorCount === 0,
                'uploaded_count' => $uploadedCount,
                'error_count' => $errorCount,
                'errors' => $errors
            ];
        } finally {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            if (isset($spreadsheet)) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
        }
    }

    /**
     * Validate student data from Excel
     */
    protected function validateStudentData(array $data, array $existingLogins, int $rowNumber): array
    {
        $errors = [];

        if (empty($data['full_name'])) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Full name is required')
            ];
        } elseif (strlen($data['full_name']) < 3) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Full name must be at least 3 characters')
            ];
        }

        if (empty($data['login'])) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Login is required')
            ];
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['login'])) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Login can only contain letters, numbers, and underscores')
            ];
        } elseif (in_array($data['login'], $existingLogins)) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Login ":login" already exists', ['login' => $data['login']])
            ];
        }

        if (empty($data['password'])) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Password is required')
            ];
        } elseif (strlen($data['password']) < 6) {
            $errors[] = [
                'row' => $rowNumber,
                'message' => __('Password must be at least 6 characters')
            ];
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}

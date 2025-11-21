<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\admin;

use App\Models\Student;
use App\Repositories\Admin\StudentRepository;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StudentsService
{
    public function __construct(protected StudentRepository $studentRepository) {}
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
        return compact("\163\164\165\144\x65\x6e\164", "\141\154\x6c\122\x65\163\165\154\x74\x73", "\164\x65\x73\x74\122\x65\163\165\x6c\164\163");
    }
    public function processExcelUpload(UploadedFile $file, int $facultyId, int $groupId): array
    {
        $filePath = $file->getPathname();
        try {
            $spreadsheet = IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            $header = array_shift($rows);
            $expectedHeaders = ["\146\165\x6c\x6c\137\156\141\x6d\145", "\x6c\x6f\147\151\156", "\160\141\163\x73\x77\x6f\x72\x64"];
            if (!($header !== $expectedHeaders)) {
                goto e3fC1;
            }
            throw new \Exception(__("\111\x6e\x76\x61\154\151\144\x20\x45\x78\x63\x65\x6c\x20\x66\x6f\162\x6d\141\164\x2e\40\105\170\160\145\x63\x74\145\x64\40\x63\x6f\154\x75\x6d\x6e\163\72\40\146\x75\x6c\x6c\137\x6e\x61\x6d\x65\x2c\x20\x6c\x6f\147\x69\x6e\x2c\x20\160\141\163\163\x77\x6f\162\x64"));
            e3fC1:
            $uploadedCount = 0;
            $errorCount = 0;
            $errors = [];
            $existingLogins = $this->studentRepository->getAllLogins();
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;
                if (!empty(array_filter($row))) {
                    goto i_BWD;
                }
                goto HYBLg;
                i_BWD:
                $data = ["\146\x75\154\x6c\137\156\141\155\145" => $row[0] ?? null, "\x6c\x6f\x67\x69\x6e" => $row[1] ?? null, "\x70\141\x73\x73\x77\157\x72\144" => $row[2] ?? null, "\147\x72\157\165\x70\137\151\144" => $groupId];
                $validation = $this->validateStudentData($data, $existingLogins, $rowNumber);
                if ($validation["\166\x61\x6c\151\x64"]) {
                    goto JNm1s;
                }
                $errorCount++;
                $errors = array_merge($errors, $validation["\x65\162\162\x6f\x72\163"]);
                goto iwSPQ;
                JNm1s:
                try {
                    $this->studentRepository->create($data);
                    $existingLogins[] = $data["\x6c\x6f\x67\151\x6e"];
                    $uploadedCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = ["\x72\157\167" => $rowNumber, "\155\145\163\163\x61\x67\x65" => __("\104\141\x74\x61\142\141\x73\x65\40\x65\x72\162\x6f\162\72\40\x3a\x65\162\x72\x6f\x72", ["\x65\162\162\157\x72" => $e->getMessage()])];
                }
                iwSPQ:
                HYBLg:
            }
            GSOBK:
            return ["\x73\x75\x63\x63\x65\163\x73" => $errorCount === 0, "\165\x70\154\157\141\144\x65\x64\137\x63\x6f\165\156\164" => $uploadedCount, "\145\162\x72\157\x72\137\143\157\165\156\164" => $errorCount, "\x65\162\162\157\x72\163" => $errors];
        } finally {
            if (!file_exists($filePath)) {
                goto s9T86;
            }
            @unlink($filePath);
            s9T86:
            if (!isset($spreadsheet)) {
                goto PFBOY;
            }
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            PFBOY:
        }
    }
    protected function validateStudentData(array $data, array $existingLogins, int $rowNumber): array
    {
        $errors = [];
        if (empty($data["\x66\165\x6c\x6c\137\x6e\141\155\x65"])) {
            goto EPifa;
        }
        if (strlen($data["\146\x75\x6c\x6c\137\156\x61\155\x65"]) < 3) {
            goto Wp1wg;
        }
        goto aEkwY;
        EPifa:
        $errors[] = ["\x72\x6f\167" => $rowNumber, "\155\x65\x73\163\x61\147\x65" => __("\x46\165\x6c\154\x20\156\x61\155\x65\40\x69\163\x20\x72\x65\161\x75\151\x72\x65\x64")];
        goto aEkwY;
        Wp1wg:
        $errors[] = ["\x72\157\x77" => $rowNumber, "\155\x65\163\163\141\147\x65" => __("\106\165\154\x6c\40\x6e\141\x6d\x65\40\155\x75\163\x74\40\142\x65\40\141\164\x20\x6c\145\141\x73\164\40\x33\40\x63\150\x61\x72\x61\x63\164\x65\x72\x73")];
        aEkwY:
        if (empty($data["\x6c\157\147\x69\156"])) {
            goto BmrYY;
        }
        if (!preg_match("\x2f\x5e\x5b\x61\x2d\172\x41\55\x5a\x30\x2d\x39\x5f\135\x2b\x24\x2f", $data["\154\157\147\x69\156"])) {
            goto qsxZP;
        }
        if (in_array($data["\x6c\157\147\x69\x6e"], $existingLogins)) {
            goto tgUHU;
        }
        goto es8E5;
        BmrYY:
        $errors[] = ["\162\157\x77" => $rowNumber, "\x6d\x65\x73\x73\x61\147\145" => __("\x4c\157\x67\151\156\40\x69\163\40\x72\145\161\x75\x69\x72\x65\x64")];
        goto es8E5;
        qsxZP:
        $errors[] = ["\162\x6f\167" => $rowNumber, "\155\145\x73\x73\x61\147\145" => __("\x4c\x6f\x67\151\156\x20\143\x61\x6e\x20\157\156\x6c\171\40\143\x6f\156\x74\141\x69\156\x20\154\x65\164\x74\145\162\163\54\40\156\165\155\x62\x65\x72\x73\54\x20\141\x6e\x64\40\x75\x6e\144\x65\162\163\143\x6f\162\145\x73")];
        goto es8E5;
        tgUHU:
        $errors[] = ["\x72\x6f\167" => $rowNumber, "\155\x65\x73\163\141\147\x65" => __("\114\x6f\147\151\156\x20\42\72\x6c\x6f\x67\151\156\42\40\141\154\162\x65\x61\x64\171\x20\145\170\151\x73\x74\163", ["\x6c\x6f\x67\151\156" => $data["\154\157\x67\151\x6e"]])];
        es8E5:
        if (empty($data["\x70\x61\x73\163\167\x6f\x72\x64"])) {
            goto rn7BJ;
        }
        if (strlen($data["\160\x61\163\163\x77\x6f\162\144"]) < 6) {
            goto YEfic;
        }
        goto RosiG;
        rn7BJ:
        $errors[] = ["\162\157\x77" => $rowNumber, "\155\145\x73\163\141\147\145" => __("\120\141\x73\163\167\x6f\x72\144\40\x69\163\40\162\145\x71\165\151\x72\145\x64")];
        goto RosiG;
        YEfic:
        $errors[] = ["\162\x6f\x77" => $rowNumber, "\155\145\163\x73\x61\x67\145" => __("\120\141\x73\163\x77\x6f\x72\144\x20\x6d\x75\163\x74\40\142\x65\x20\x61\x74\40\x6c\145\141\x73\164\40\66\40\143\x68\141\x72\141\x63\164\145\x72\x73")];
        RosiG:
        return ["\x76\141\x6c\x69\144" => empty($errors), "\145\162\162\x6f\162\163" => $errors];
    }
}

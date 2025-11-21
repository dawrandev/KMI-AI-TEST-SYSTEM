<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Student;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class StudentRepository
{
    public function __construct(protected Student $model) {}
    public function getFilteredStudents(array $filters)
    {
        $query = Student::with(["\147\162\x6f\165\160\56\x66\141\x63\x75\x6c\164\x79\x2e\164\162\x61\x6e\x73\x6c\141\x74\151\157\156\163"]);
        if (empty($filters["\x73\145\141\162\143\150"])) {
            goto AJeQt;
        }
        $query->where(function ($q) use ($filters) {
            $q->where("\x66\165\x6c\x6c\x5f\x6e\141\x6d\x65", "\154\151\153\145", "\45{$filters["\x73\x65\141\x72\x63\150"]}\45");
        });
        AJeQt:
        if (empty($filters["\x66\x61\x63\x75\x6c\164\171\137\151\x64"])) {
            goto N3vKk;
        }
        $query->whereHas("\x67\x72\x6f\165\x70\x2e\x66\141\x63\165\x6c\x74\x79", function ($q) use ($filters) {
            $q->where("\151\144", $filters["\146\x61\143\x75\x6c\x74\171\137\151\144"]);
        });
        N3vKk:
        if (empty($filters["\x67\162\157\x75\160\x5f\x69\x64"])) {
            goto pvcK5;
        }
        $query->where("\x67\x72\x6f\165\160\137\x69\x64", $filters["\x67\162\157\165\x70\x5f\151\144"]);
        pvcK5:
        $perPage = $filters["\160\x65\x72\137\x70\x61\147\145"] ?? 10;
        return $query->paginate($perPage)->withQueryString();
    }
    public function create($data)
    {
        $user = User::create(["\162\x6f\x6c\145" => "\163\x74\x75\144\x65\156\164", "\x6c\x6f\x67\151\156" => $data["\x6c\157\147\x69\x6e"], "\x70\141\163\x73\x77\157\162\144" => Hash::make($data["\160\141\x73\x73\x77\x6f\162\x64"])]);
        $student = Student::create(["\x75\163\x65\162\137\x69\x64" => $user->id, "\x67\162\x6f\x75\x70\x5f\151\x64" => $data["\147\162\157\x75\160\x5f\x69\x64"], "\146\x75\154\154\137\x6e\141\x6d\x65" => $data["\x66\165\154\x6c\137\x6e\141\x6d\x65"]]);
        return $student;
    }
    public function update($data, int $id)
    {
        $student = Student::findOrFail($id);
        $userUpdateData = [];
        if (empty($data["\x6c\x6f\x67\x69\x6e"])) {
            goto kKssd;
        }
        $userUpdateData["\154\x6f\x67\151\156"] = $data["\x6c\x6f\147\151\x6e"];
        kKssd:
        if (empty($data["\160\141\163\x73\167\x6f\x72\x64"])) {
            goto zxsWg;
        }
        $userUpdateData["\x70\x61\163\x73\167\157\x72\144"] = bcrypt($data["\160\x61\x73\163\167\x6f\x72\x64"]);
        zxsWg:
        if (empty($userUpdateData)) {
            goto G5cDv;
        }
        $student->user->update($userUpdateData);
        G5cDv:
        $studentUpdateData = [];
        if (empty($data["\146\165\x6c\154\x5f\156\141\155\x65"])) {
            goto aoETW;
        }
        $studentUpdateData["\x66\165\154\154\x5f\x6e\141\155\145"] = $data["\146\x75\154\x6c\x5f\156\x61\x6d\x65"];
        aoETW:
        if (empty($data["\x67\162\x6f\165\160\137\151\144"])) {
            goto GxqFx;
        }
        $studentUpdateData["\147\162\157\x75\160\x5f\151\x64"] = $data["\x67\x72\x6f\165\160\x5f\x69\x64"];
        GxqFx:
        if (empty($studentUpdateData)) {
            goto dTJ21;
        }
        $student->update($studentUpdateData);
        dTJ21:
        return $student;
    }
    public function findWithRelations($id)
    {
        return Student::with(["\165\163\145\x72", "\147\162\x6f\165\x70\56\146\141\x63\x75\x6c\x74\171"])->findOrFail($id);
    }
    public function getAllResultsByStudent($studentId)
    {
        return TestResult::where("\x73\x74\165\144\x65\156\164\137\151\x64", $studentId)->get();
    }
    public function getPaginatedResultsByStudent($studentId, $perPage = 10)
    {
        return TestResult::where("\163\164\x75\144\x65\x6e\x74\x5f\151\144", $studentId)->with(["\164\145\x73\x74\101\163\163\x69\147\156\155\145\x6e\164\x2e\x73\165\142\x6a\x65\x63\x74\56\x74\162\141\156\163\x6c\x61\164\151\x6f\x6e\x73", "\164\x65\163\x74\101\x73\163\x69\147\156\155\x65\x6e\x74\56\x6c\141\156\147\x75\141\x67\x65"])->orderBy("\x63\157\155\160\x6c\x65\x74\x65\x64\x5f\141\164", "\144\145\163\143")->paginate($perPage);
    }
    public function getAllLogins(): array
    {
        return User::where("\162\157\154\145", "\163\x74\x75\x64\145\156\x74")->pluck("\154\x6f\x67\151\x6e")->toArray();
    }
    public function loginExists(string $login): bool
    {
        return User::where("\162\x6f\154\145", "\163\164\x75\144\145\x6e\164")->where("\x6c\x6f\147\151\x6e", $login)->exists();
    }
    public function getByGroupId(int $groupId)
    {
        return $this->model->where("\x67\162\x6f\x75\160\x5f\151\144", $groupId)->get();
    }
    public function getByFacultyId(int $facultyId)
    {
        return $this->model->whereHas("\147\x72\157\x75\x70", function ($q) use ($facultyId) {
            $q->where("\146\x61\x63\x75\154\x74\x79\137\x69\144", $facultyId);
        })->get();
    }
    public function bulkCreateStudents(array $studentsData): array
    {
        $createdStudents = [];
        foreach ($studentsData as $data) {
            $createdStudents[] = $this->create($data);
            K8A4a:
        }
        lsUa4:
        return $createdStudents;
    }
}

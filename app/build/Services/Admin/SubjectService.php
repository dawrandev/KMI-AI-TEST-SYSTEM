<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin;

use App\Repositories\Admin\SubjectRepository;
use Illuminate\Http\Request;

class SubjectService
{
    public function __construct(protected SubjectRepository $subjectRepository) {}
    public function getAllSubjects(Request $request)
    {
        $perPage = $request->get("\160\x65\x72\x5f\x70\x61\x67\x65", 10);
        $search = $request->get("\x73\145\141\x72\x63\x68");
        return $this->subjectRepository->getAll($perPage, $search);
    }
    public function createSubject($data)
    {
        return $this->subjectRepository->create($data);
    }
    public function updateSubject($data, string $id)
    {
        return $this->subjectRepository->update($data, $id);
    }
}

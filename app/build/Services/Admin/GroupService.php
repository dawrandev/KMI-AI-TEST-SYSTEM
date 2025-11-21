<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin;

use App\Repositories\Admin\GroupRepository;
use Illuminate\Support\Facades\Log;

class GroupService
{
    public function __construct(protected GroupRepository $groupRepository) {}
    public function createGroup($data)
    {
        return $this->groupRepository->create($data);
    }
    public function updateGroup($data, int $id)
    {
        return $this->groupRepository->update($data, $id);
    }
    public function getGroups($facultyId = null, $perPage = 10)
    {
        try {
            return $this->groupRepository->getAllWithFaculty($facultyId, $perPage);
        } catch (\Exception $e) {
            throw new \Exception(__("\x55\156\x61\x62\154\x65\x20\164\157\x20\x6c\x6f\x61\144\x20\147\x72\157\165\160\x73\x20\x61\164\40\x74\x68\x69\x73\x20\x74\x69\x6d\145\56"));
        }
    }
}

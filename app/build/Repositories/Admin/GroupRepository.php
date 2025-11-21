<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Group;

class GroupRepository
{
    public function create($data)
    {
        return Group::create($data);
    }
    public function update($data, int $id)
    {
        $group = Group::findOrFail($id);
        $group->update($data);
        return $group;
    }
    public function getAllWithFaculty($facultyId = null, $perPage = 10)
    {
        $query = Group::with(["\146\x61\143\x75\154\x74\171\56\x74\x72\x61\156\163\154\141\164\x69\157\x6e\163"]);
        if (!$facultyId) {
            goto ADCLO;
        }
        $query->where("\146\x61\x63\165\154\164\171\137\x69\144", $facultyId);
        ADCLO:
        return $query->paginate($perPage)->withQueryString();
    }
}

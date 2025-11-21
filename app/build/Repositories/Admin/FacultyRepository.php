<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:11              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Faculty;
use Illuminate\Support\Facades\DB;

class FacultyRepository
{
    public function getAll()
    {
        return \App\Models\Faculty::with("\164\x72\141\x6e\163\154\x61\164\x69\157\156\163")->paginate(10);
    }
    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $faculty = Faculty::create([]);
            foreach ($data["\156\x61\155\x65"] as $languageId => $name) {
                $faculty->translations()->create(["\154\x61\156\x67\165\141\147\145\137\x69\144" => $languageId, "\x6e\x61\155\x65" => $name]);
                rCiku:
            }
            VxR7Q:
            return $faculty;
        });
    }
    public function getFaculty()
    {
        return Faculty::with("\164\162\141\156\163\x6c\141\164\151\x6f\x6e\163")->findOrFail(request()->route("\x66\x61\143\165\154\164\x79"));
    }
    public function update($data, $id)
    {
        return DB::transaction(function () use ($data, $id) {
            $faculty = Faculty::findOrFail($id);
            foreach ($data["\x74\162\141\x6e\163\x6c\x61\x74\151\x6f\156\x73"] as $languageId => $translationData) {
                $name = $translationData["\x6e\x61\155\145"];
                $translation = $faculty->translations()->where("\154\x61\x6e\x67\165\141\x67\x65\137\151\144", $languageId)->first();
                if ($translation) {
                    goto fV2ja;
                }
                $faculty->translations()->create(["\x6c\x61\156\x67\x75\x61\x67\145\x5f\x69\144" => $languageId, "\156\x61\155\x65" => $name]);
                goto fkmVt;
                fV2ja:
                $translation->update(["\156\x61\x6d\145" => $name]);
                fkmVt:
                rSiwH:
            }
            CxWGv:
            return $faculty;
        });
    }
}

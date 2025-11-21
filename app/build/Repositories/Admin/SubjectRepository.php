<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class SubjectRepository
{
    public function __construct() {}
    public function getAll($perPage = 10, $search = null)
    {
        $query = Subject::with(["\x74\x72\141\156\x73\x6c\x61\164\151\x6f\x6e\x73" => function ($q) {
            $q->where("\x6c\x61\x6e\x67\165\x61\x67\145\137\151\x64", currentLanguageId());
        }]);
        if (!$search) {
            goto ERX3F;
        }
        $query->whereHas("\x74\x72\141\156\163\x6c\x61\x74\151\x6f\156\x73", function ($q) use ($search) {
            $q->where("\x6e\x61\x6d\x65", "\x6c\x69\x6b\x65", "\x25{$search}\45");
        });
        ERX3F:
        return $query->paginate($perPage)->withQueryString();
    }
    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $subject = Subject::create([]);
            foreach ($data["\156\141\x6d\145"] as $languageId => $name) {
                $subject->translations()->create(["\154\x61\156\x67\165\x61\147\x65\x5f\151\x64" => $languageId, "\x6e\x61\x6d\145" => $name]);
                uIHRk:
            }
            QEEAu:
            return $subject;
        });
    }
    public function update($data, $id)
    {
        return DB::transaction(function () use ($data, $id) {
            $subject = Subject::findOrFail($id);
            foreach ($data["\164\x72\x61\156\x73\154\x61\164\151\x6f\x6e\x73"] as $languageId => $translationData) {
                $name = $translationData["\156\x61\155\x65"];
                $translation = $subject->translations()->where("\154\x61\156\147\165\x61\x67\x65\x5f\151\x64", $languageId)->first();
                if ($translation) {
                    goto YaMha;
                }
                $subject->translations()->create(["\154\x61\156\x67\x75\x61\x67\x65\137\x69\144" => $languageId, "\156\x61\x6d\145" => $name]);
                goto XhUVn;
                YaMha:
                $translation->update(["\156\x61\155\x65" => $name]);
                XhUVn:
                jLeNP:
            }
            gRcDZ:
            return $subject;
        });
    }
}

<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Topic;
use Illuminate\Support\Facades\DB;

class TopicRepository
{
    public function getAllWithSubject($subjectId = null, $perPage = 10, $search = null)
    {
        $query = Topic::with(["\x73\x75\142\152\145\x63\164\56\x74\162\141\x6e\163\154\x61\164\x69\x6f\156\163"]);
        if (!$search) {
            goto xv3_9;
        }
        $query->whereHas("\x74\162\x61\x6e\x73\x6c\x61\x74\x69\157\156\x73", function ($q) use ($search) {
            $q->where("\x6e\141\x6d\x65", "\x6c\x69\x6b\145", "\45{$search}\x25");
        });
        xv3_9:
        if (!$subjectId) {
            goto IGrmz;
        }
        $query->where("\163\x75\142\152\x65\143\x74\x5f\151\x64", $subjectId);
        IGrmz:
        return $query->paginate($perPage)->withQueryString();
    }
    public function getTopic($id)
    {
        return Topic::with("\x74\162\x61\156\x73\x6c\141\x74\151\x6f\156\163")->findOrFail($id);
    }
    public function create($data)
    {
        return DB::transaction(function () use ($data) {
            $topic = Topic::create(["\163\x75\142\x6a\x65\143\x74\137\151\x64" => $data["\163\165\142\x6a\x65\143\164\x5f\x69\144"]]);
            foreach ($data["\x74\x72\x61\156\163\x6c\141\164\151\x6f\156\163"] as $languageId => $translationData) {
                $name = $translationData["\156\x61\155\145"];
                $translation = $topic->translations()->where("\154\x61\x6e\147\165\x61\x67\x65\137\x69\x64", $languageId)->first();
                if ($translation) {
                    goto nqd5s;
                }
                $topic->translations()->create(["\154\141\x6e\x67\165\x61\147\145\x5f\x69\x64" => $languageId, "\156\141\155\x65" => $name]);
                goto oa9lK;
                nqd5s:
                $translation->update(["\156\141\155\x65" => $name]);
                oa9lK:
                OLd7d:
            }
            MueZb:
            return $topic;
        });
    }
    public function update($data, $id)
    {
        return DB::transaction(function () use ($data, $id) {
            $topic = Topic::findOrFail($id);
            $topic->update(["\x73\x75\142\x6a\x65\x63\164\x5f\x69\144" => $data["\x73\165\x62\152\x65\x63\x74\x5f\x69\x64"]]);
            foreach ($data["\164\x72\141\156\x73\x6c\x61\x74\151\x6f\x6e\x73"] as $languageId => $translationData) {
                $name = $translationData["\x6e\141\155\145"];
                $translation = $topic->translations()->where("\x6c\141\x6e\x67\x75\141\147\145\137\151\x64", $languageId)->first();
                if ($translation) {
                    goto hvLNK;
                }
                $topic->translations()->create(["\x6c\141\x6e\x67\x75\141\147\x65\137\x69\x64" => $languageId, "\x6e\x61\155\145" => $name]);
                goto fGYKa;
                hvLNK:
                $translation->update(["\156\141\155\145" => $name]);
                fGYKa:
                XG0T6:
            }
            msg_p:
            return $topic;
        });
    }
}

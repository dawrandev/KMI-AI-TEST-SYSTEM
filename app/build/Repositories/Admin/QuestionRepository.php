<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:12              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Question;
use App\Models\Answer;
use App\Models\Language;
use App\Models\QuestionMatchingPair;
use Illuminate\Support\Facades\DB;

class QuestionRepository
{
    public function createQuestion(array $data): Question
    {
        $question = Question::create(["\163\165\x62\x6a\x65\143\164\137\x69\x64" => $data["\163\165\142\152\x65\143\164\x5f\x69\x64"], "\164\x6f\160\x69\143\x5f\x69\144" => $data["\164\x6f\160\151\143\137\x69\x64"], "\154\141\x6e\147\165\141\147\x65\x5f\x69\x64" => $data["\x6c\141\x6e\147\x75\141\147\x65\x5f\151\144"], "\164\x79\160\x65" => $data["\x74\x79\160\x65"], "\164\145\x78\164" => $data["\x71\x75\x65\x73\164\x69\x6f\x6e\x5f\164\x65\170\x74"], "\151\155\x61\147\x65" => $data["\x69\x6d\141\147\145"] ?? "\155\145\x64\x69\x63\x61\154\164\145\163\164\56\160\x6e\x67"]);
        if (empty($data["\x61\x6e\x73\x77\x65\162\x73"])) {
            goto ROZwV;
        }
        foreach ($data["\141\156\163\x77\x65\162\x73"] as $answerData) {
            Answer::create(["\154\x61\156\x67\165\141\x67\145\x5f\151\144" => $question->language_id, "\161\x75\x65\x73\x74\151\157\x6e\x5f\151\x64" => $question->id, "\x74\145\x78\x74" => $answerData["\164\x65\x78\x74"], "\151\x73\x5f\x63\157\162\162\145\x63\x74" => $answerData["\x69\163\137\x63\x6f\x72\x72\x65\x63\164"] ?? false, "\x6f\x72\144\145\162" => $answerData["\157\x72\x64\x65\162"] ?? 0]);
            mC54D:
        }
        xK21_:
        ROZwV:
        return $question;
    }
    public function createMatchingQuestion(array $data): Question
    {
        DB::beginTransaction();
        try {
            $question = Question::create(["\163\165\x62\x6a\145\143\164\x5f\x69\x64" => $data["\163\x75\142\x6a\x65\143\164\x5f\151\x64"], "\164\157\x70\x69\143\x5f\151\144" => $data["\164\157\160\151\143\137\x69\x64"], "\154\x61\156\147\x75\141\x67\145\x5f\151\144" => $data["\x6c\141\x6e\x67\165\141\x67\x65\x5f\151\x64"], "\x74\x79\160\145" => Question::TYPE_MATCHING, "\164\x65\170\164" => $data["\161\165\x65\x73\164\151\157\x6e\x5f\x74\x65\x78\x74"], "\151\x6d\x61\x67\x65" => $data["\x69\x6d\x61\147\x65"] ?? null, "\x6c\145\146\164\x5f\151\164\x65\155\163\x5f\164\151\x74\x6c\x65" => $data["\x6c\145\x66\164\137\151\164\145\x6d\163\x5f\164\x69\164\x6c\145"] ?? null, "\x72\151\x67\150\x74\x5f\151\164\x65\155\163\137\164\151\164\154\145" => $data["\162\x69\147\150\x74\x5f\151\164\145\x6d\163\x5f\x74\x69\x74\x6c\145"] ?? null]);
            if (empty($data["\x6c\145\x66\x74\137\151\164\x65\155\x73"])) {
                goto zdDFp;
            }
            foreach ($data["\154\x65\x66\x74\x5f\x69\x74\x65\x6d\x73"] as $order => $item) {
                QuestionMatchingPair::create(["\161\165\145\x73\x74\x69\157\x6e\137\x69\x64" => $question->id, "\x73\x69\144\x65" => "\154\x65\146\164", "\x6b\145\171" => $item["\153\145\x79"], "\x74\145\170\164" => $item["\164\x65\170\x74"], "\x6f\x72\144\x65\x72" => $order]);
                LrCKW:
            }
            Lp5w1:
            zdDFp:
            if (empty($data["\162\151\147\x68\x74\x5f\x69\x74\x65\x6d\163"])) {
                goto qpIW2;
            }
            foreach ($data["\x72\x69\147\x68\x74\137\x69\x74\145\155\x73"] as $order => $item) {
                QuestionMatchingPair::create(["\x71\165\145\163\164\151\157\x6e\x5f\x69\x64" => $question->id, "\163\x69\x64\145" => "\x72\151\x67\x68\164", "\153\145\x79" => $item["\153\x65\x79"], "\x74\x65\170\164" => $item["\164\x65\x78\x74"], "\x6f\162\x64\x65\162" => $order]);
                qtq3O:
            }
            jTZjR:
            qpIW2:
            if (empty($data["\141\x6e\x73\167\145\162\x73"])) {
                goto da7qs;
            }
            foreach ($data["\141\156\x73\x77\145\x72\x73"] as $answerData) {
                $question->answers()->create(["\154\x61\x6e\x67\165\141\x67\x65\137\151\144" => $data["\x6c\141\156\x67\165\x61\147\x65\x5f\151\144"], "\164\145\170\164" => $answerData["\164\x65\x78\x74"], "\151\163\x5f\x63\x6f\x72\162\145\x63\164" => $answerData["\151\163\x5f\143\x6f\162\x72\145\x63\164"]]);
                nFpy3:
            }
            h3LAO:
            da7qs:
            DB::commit();
            return $question->load(["\141\156\x73\x77\x65\162\163", "\155\x61\164\143\150\x69\x6e\147\x50\x61\151\162\163"]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function findWithRelations(int $id): ?Question
    {
        return Question::with(["\141\156\x73\167\145\x72\163", "\x73\165\142\152\x65\143\164", "\164\157\x70\x69\x63", "\x6c\141\156\x67\165\x61\x67\145", "\155\141\164\x63\x68\151\x6e\147\120\x61\151\x72\x73"])->find($id);
    }
    public function delete(int $id): bool
    {
        $question = Question::find($id);
        if ($question) {
            goto EXu3p;
        }
        return false;
        EXu3p:
        if (!($question->image && $question->image !== "\x6d\x65\x64\x69\x63\141\154\164\145\x73\x74\x2e\x70\x6e\x67")) {
            goto tBNRi;
        }
        $imagePath = public_path("\163\x74\157\162\x61\147\145\57\161\x75\145\x73\164\x69\157\156\163\57" . $question->image);
        if (!file_exists($imagePath)) {
            goto oYTN1;
        }
        @unlink($imagePath);
        oYTN1:
        tBNRi:
        return $question->delete();
    }
    public function getPaginated($perPage = 20, $filters = [])
    {
        $query = Question::query()->with(["\141\156\163\x77\145\x72\x73", "\x73\x75\x62\152\x65\143\x74", "\x74\157\160\151\143", "\154\x61\x6e\x67\165\x61\x67\145", "\155\141\164\143\150\x69\156\x67\120\141\151\x72\x73"]);
        if (empty($filters["\154\x61\x6e\147\165\141\147\145\x5f\151\144"])) {
            goto vhEa9;
        }
        $query->where("\154\x61\156\x67\x75\x61\x67\145\x5f\151\144", $filters["\154\x61\156\x67\165\141\x67\x65\137\151\144"]);
        vhEa9:
        if (empty($filters["\x73\x75\142\x6a\145\143\x74\137\151\144"])) {
            goto DvaH6;
        }
        $query->where("\x73\165\142\152\145\x63\164\x5f\x69\144", $filters["\x73\x75\x62\152\x65\x63\164\137\x69\x64"]);
        DvaH6:
        if (empty($filters["\164\157\160\x69\143\137\151\x64"])) {
            goto kq6df;
        }
        $query->where("\164\157\160\x69\x63\x5f\x69\144", $filters["\x74\157\x70\x69\143\137\151\144"]);
        kq6df:
        if (empty($filters["\x74\171\x70\x65"])) {
            goto a_kYW;
        }
        $query->where("\164\171\160\x65", $filters["\164\x79\x70\x65"]);
        a_kYW:
        if (empty($filters["\163\x65\x61\x72\x63\150"])) {
            goto LDXtr;
        }
        $search = $filters["\x73\x65\x61\162\143\150"];
        $query->where("\x74\x65\170\164", "\x4c\x49\113\x45", "\45{$search}\45");
        LDXtr:
        return $query->latest()->paginate($perPage);
    }
    public function getAllLanguages()
    {
        return Language::all();
    }
    public function getStatsByType(array $filters = []): array
    {
        $query = Question::query();
        if (empty($filters["\154\x61\156\147\x75\141\147\145\x5f\151\x64"])) {
            goto aizuw;
        }
        $query->where("\x6c\141\156\147\165\x61\x67\x65\137\151\144", $filters["\154\x61\x6e\x67\x75\x61\x67\x65\137\151\144"]);
        aizuw:
        if (empty($filters["\163\x75\x62\x6a\x65\x63\164\137\x69\144"])) {
            goto TCvIO;
        }
        $query->where("\163\165\x62\x6a\x65\x63\164\137\151\144", $filters["\x73\x75\142\152\x65\143\164\137\151\144"]);
        TCvIO:
        if (empty($filters["\x74\157\x70\x69\143\x5f\151\x64"])) {
            goto hsyeb;
        }
        $query->where("\x74\x6f\x70\x69\143\x5f\151\x64", $filters["\164\157\x70\151\x63\137\x69\144"]);
        hsyeb:
        $stats = $query->select("\x74\171\x70\145", DB::raw("\x63\x6f\x75\156\164\50\x2a\x29\40\141\163\x20\143\157\165\156\x74"))->groupBy("\x74\171\160\145")->get()->pluck("\143\x6f\x75\x6e\164", "\x74\171\x70\145")->toArray();
        return ["\163\151\156\147\154\x65\137\143\150\157\x69\x63\x65" => $stats[Question::TYPE_SINGLE_CHOICE] ?? 0, "\155\x61\x74\x63\x68\x69\156\147" => $stats[Question::TYPE_MATCHING] ?? 0, "\x73\145\161\165\x65\x6e\x63\x65" => $stats[Question::TYPE_SEQUENCE] ?? 0, "\164\x6f\x74\141\x6c" => array_sum($stats)];
    }
    public function update(int $id, array $data): ?Question
    {
        $question = Question::find($id);
        if ($question) {
            goto Y8vdT;
        }
        return null;
        Y8vdT:
        DB::beginTransaction();
        try {
            $question->update(["\164\x65\x78\164" => $data["\x71\x75\145\x73\x74\x69\157\156\x5f\164\x65\x78\x74"] ?? $question->text, "\x69\x6d\141\147\145" => $data["\151\x6d\141\x67\x65"] ?? $question->image]);
            if (empty($data["\x61\156\163\167\145\x72\x73"])) {
                goto A_wHT;
            }
            $question->answers()->delete();
            foreach ($data["\x61\x6e\x73\x77\x65\162\x73"] as $answerData) {
                $question->answers()->create(["\154\x61\x6e\147\165\x61\147\145\137\151\x64" => $question->language_id, "\164\145\170\164" => $answerData["\x74\145\170\164"], "\x69\x73\137\143\x6f\x72\162\x65\x63\x74" => $answerData["\151\x73\137\x63\x6f\x72\162\145\x63\164"]]);
                XkQ7t:
            }
            pFouE:
            A_wHT:
            if (!($question->isMatching() && !empty($data["\x6c\145\x66\x74\x5f\x69\164\145\155\163"]) && !empty($data["\x72\151\x67\x68\x74\x5f\151\x74\x65\155\163"]))) {
                goto THN5K;
            }
            $question->matchingPairs()->delete();
            foreach ($data["\x6c\x65\x66\164\137\x69\164\145\155\163"] as $order => $item) {
                QuestionMatchingPair::create(["\161\x75\145\x73\164\x69\157\156\137\x69\144" => $question->id, "\x73\x69\144\x65" => "\154\x65\146\x74", "\153\x65\x79" => $item["\153\x65\x79"], "\164\x65\170\164" => $item["\x74\x65\170\164"], "\x6f\x72\x64\145\x72" => $order]);
                rSvEi:
            }
            UnSm0:
            foreach ($data["\x72\x69\147\150\164\137\151\164\145\155\x73"] as $order => $item) {
                QuestionMatchingPair::create(["\x71\165\x65\163\164\151\x6f\x6e\137\151\144" => $question->id, "\163\x69\144\x65" => "\162\x69\x67\x68\x74", "\153\x65\171" => $item["\x6b\x65\171"], "\164\145\x78\164" => $item["\x74\145\170\x74"], "\157\162\144\x65\x72" => $order]);
                P9Hvx:
            }
            RiFVD:
            THN5K:
            DB::commit();
            return $question->fresh(["\x61\156\163\167\x65\162\x73", "\155\x61\x74\x63\150\x69\156\x67\x50\141\151\162\163"]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function getMatchingPairs(int $questionId): array
    {
        $question = Question::with("\x6d\141\x74\x63\150\x69\156\x67\x50\141\151\162\x73")->find($questionId);
        if (!(!$question || !$question->isMatching())) {
            goto RO_6E;
        }
        return ["\154\x65\x66\164" => [], "\x72\151\147\150\x74" => []];
        RO_6E:
        $left = $question->matchingPairs()->where("\x73\151\144\x65", "\154\x65\146\164")->orderBy("\157\162\x64\145\162")->get()->toArray();
        $right = $question->matchingPairs()->where("\163\151\x64\145", "\162\x69\x67\150\164")->orderBy("\157\162\144\145\x72")->get()->toArray();
        return ["\154\145\x66\x74" => $left, "\162\151\147\x68\x74" => $right];
    }
    public function bulkDelete(array $ids): int
    {
        $questions = Question::whereIn("\x69\x64", $ids)->get();
        $deletedCount = 0;
        foreach ($questions as $question) {
            if (!$this->delete($question->id)) {
                goto Rpudy;
            }
            $deletedCount++;
            Rpudy:
            EfxVc:
        }
        kzdsx:
        return $deletedCount;
    }
    public function createSequenceQuestion(array $data): Question
    {
        $question = Question::create(["\163\x75\x62\x6a\x65\143\x74\x5f\151\x64" => $data["\x73\165\142\x6a\x65\x63\164\x5f\x69\x64"], "\x74\157\x70\151\143\137\x69\x64" => $data["\x74\x6f\160\x69\x63\137\x69\x64"], "\154\x61\156\x67\165\141\x67\x65\x5f\151\x64" => $data["\x6c\x61\156\x67\165\141\147\145\137\x69\144"], "\164\x79\160\145" => Question::TYPE_SEQUENCE, "\x74\145\170\x74" => $data["\x71\165\145\x73\x74\x69\157\156\x5f\x74\x65\170\x74"], "\x69\x6d\141\147\145" => $data["\151\x6d\141\147\x65"] ?? "\x6d\145\144\151\x63\x61\x6c\x74\145\163\x74\x2e\x70\x6e\147"]);
        if (empty($data["\141\x6e\163\x77\x65\162\x73"])) {
            goto PBpuS;
        }
        foreach ($data["\x61\156\x73\x77\145\x72\163"] as $answerData) {
            Answer::create(["\x6c\x61\156\x67\165\141\147\145\137\x69\x64" => $question->language_id, "\x71\x75\145\163\x74\x69\157\x6e\x5f\x69\x64" => $question->id, "\164\x65\170\164" => $answerData["\164\x65\170\x74"], "\151\163\x5f\x63\157\162\x72\145\143\x74" => true, "\157\162\144\x65\162" => $answerData["\x6f\162\144\x65\162"]]);
            V9FTI:
        }
        tPBxZ:
        PBpuS:
        return $question;
    }
    protected function formatMatchingItems(array $leftItems, array $rightItems): string
    {
        $formatted = "\103\x68\141\x70\x20\x74\x6f\155\157\156\72\xa";
        foreach ($leftItems as $item) {
            $formatted .= "{$item["\153\145\x79"]}\x2e\x20{$item["\x74\x65\170\164"]}\12";
            VcSUT:
        }
        UbuKB:
        $formatted .= "\12\x4f\x27\156\147\x20\164\157\x6d\x6f\x6e\72\xa";
        foreach ($rightItems as $item) {
            $formatted .= "{$item["\x6b\x65\171"]}\56\40{$item["\164\x65\x78\164"]}\12";
            BtxjR:
        }
        NDoV_:
        return $formatted;
    }
    public function findById(int $id): ?Question
    {
        return Question::with("\x61\x6e\163\x77\x65\162\163")->find($id);
    }
    public function getAll(array $filters = [])
    {
        $query = Question::with(["\163\x75\142\152\145\143\x74", "\x74\x6f\160\151\x63", "\x6c\x61\156\147\165\x61\x67\145", "\x61\x6e\163\x77\x65\162\163"]);
        if (empty($filters["\x73\x75\142\152\x65\x63\164\137\x69\144"])) {
            goto I3mXF;
        }
        $query->where("\163\165\x62\152\145\x63\164\137\151\144", $filters["\x73\x75\x62\152\x65\143\164\137\x69\x64"]);
        I3mXF:
        if (empty($filters["\x74\157\160\151\143\x5f\x69\144"])) {
            goto pc4xW;
        }
        $query->where("\x74\x6f\160\x69\143\137\x69\144", $filters["\164\x6f\x70\151\x63\137\151\144"]);
        pc4xW:
        if (empty($filters["\x74\171\160\145"])) {
            goto I3TgW;
        }
        $query->where("\x74\171\160\x65", $filters["\164\x79\x70\x65"]);
        I3TgW:
        return $query->paginate(20);
    }
}

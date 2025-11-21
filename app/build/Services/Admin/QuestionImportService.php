<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin;

use App\Repositories\Admin\QuestionRepository;
use App\Models\Question;
use App\Services\Admin\QuestionImport\DocumentProcessor;
use App\Services\Admin\QuestionImport\Parsers\SingleChoiceParser;
use App\Services\Admin\QuestionImport\Parsers\MatchingParser;
use App\Services\Admin\QuestionImport\Parsers\SequenceParser;
use App\Services\Admin\QuestionImport\Validators\SingleChoiceValidator;
use App\Services\Admin\QuestionImport\Validators\MatchingValidator;
use App\Services\Admin\QuestionImport\Validators\SequenceValidator;
use Illuminate\Support\Facades\DB;

class QuestionImportService
{
    protected $repository;
    protected $documentProcessor;
    protected $parsers = array();
    protected $validators = array();
    protected $errors = array();
    protected $uploadedCount = 0;
    protected $currentLanguageId;
    protected $currentSubjectId;
    protected $currentTopicId;
    public function __construct(QuestionRepository $repository)
    {
        $this->repository = $repository;
        $this->documentProcessor = new DocumentProcessor();
        $this->parsers = ["\x73\151\x6e\147\x6c\145\137\x63\x68\x6f\151\143\145" => new SingleChoiceParser(), "\155\141\x74\x63\x68\x69\156\x67" => new MatchingParser(), "\x73\145\x71\165\x65\156\x63\145" => new SequenceParser()];
        $this->validators = ["\163\151\156\147\154\145\137\143\x68\x6f\151\x63\145" => new SingleChoiceValidator(), "\155\141\x74\143\150\151\156\147" => new MatchingValidator(), "\x73\x65\x71\x75\145\x6e\x63\x65" => new SequenceValidator()];
    }
    public function importFromDocx(string $filePath, array $data): array
    {
        $this->currentLanguageId = $data["\x6c\141\x6e\x67\x75\141\147\x65\137\x69\144"];
        $this->currentSubjectId = $data["\163\165\142\152\145\x63\164\x5f\151\144"];
        $this->currentTopicId = $data["\164\157\x70\151\143\137\x69\144"];
        $this->errors = [];
        $this->uploadedCount = 0;
        try {
            $customTempDir = storage_path("\141\x70\x70\x2f\164\145\155\160");
            if (file_exists($customTempDir)) {
                goto tjwSJ;
            }
            mkdir($customTempDir, 0755, true);
            tjwSJ:
            putenv("\x54\x4d\x50\104\x49\122\75" . $customTempDir);
            putenv("\124\x45\115\120\75" . $customTempDir);
            putenv("\x54\x4d\120\x3d" . $customTempDir);
            if (str_ends_with(strtolower($filePath), "\x2e\x64\157\143\x78")) {
                goto oeR22;
            }
            throw new \Exception("\106\x61\161\x61\164\x20\x2e\x64\157\143\x78\40\146\157\162\155\x61\x74\x64\141\147\x69\x20\146\141\171\x6c\x6c\141\x72\40\x71\x61\x62\165\x6c\40\x71\151\x6c\x69\156\x61\x64\151");
            oeR22:
            $html = $this->documentProcessor->extractContentAsHtml($filePath, $customTempDir);
            $questions = $this->parseQuestionsFromHtml($html);
            if (!empty($questions)) {
                goto BX0MJ;
            }
            throw new \Exception("\x48\x65\x63\150\40\161\x61\156\144\141\171\40\163\x61\166\157\154\x20\164\157\x70\x69\154\x6d\141\144\151\56\40\106\141\x79\154\x20\x66\157\162\x6d\x61\x74\x69\x6e\x69\x20\164\145\x6b\x73\150\x69\x72\151\x6e\147\x2e");
            BX0MJ:
            $this->validateAllQuestions($questions);
            $this->checkDuplicateQuestions($questions);
            if (empty($this->errors)) {
                goto DQGyj;
            }
            return ["\163\165\x63\x63\145\x73\163" => false, "\x75\x70\154\x6f\141\144\x65\x64\137\143\157\165\156\x74" => 0, "\145\x72\x72\x6f\x72\137\x63\x6f\165\156\x74" => count($this->errors), "\145\x72\x72\157\162\x73" => $this->errors];
            DQGyj:
            DB::beginTransaction();
            try {
                $this->saveQuestions($questions);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $this->errors[] = ["\154\x69\156\x65" => "\104\x61\164\141\142\141\163\145", "\155\x65\163\163\141\x67\145" => "\123\141\161\x6c\141\163\x68\x64\x61\40\170\141\164\x6f\x6c\x69\153\72\x20" . $e->getMessage()];
            }
        } catch (\Exception $e) {
            $this->errors[] = ["\154\x69\156\145" => "\x46\x69\154\x65", "\155\145\163\x73\x61\x67\145" => $e->getMessage()];
        }
        return ["\163\x75\143\x63\145\x73\163" => empty($this->errors) && $this->uploadedCount > 0, "\x75\x70\x6c\157\141\x64\145\x64\137\143\157\x75\156\x74" => $this->uploadedCount, "\145\x72\x72\157\x72\x5f\x63\x6f\x75\156\164" => count($this->errors), "\145\x72\162\x6f\x72\x73" => $this->errors];
    }
    protected function checkDuplicateQuestions(array $questions): void
    {
        $seenQuestions = [];
        foreach ($questions as $index => $question) {
            $questionNumber = $question["\x6e\x75\x6d\142\x65\x72"] ?? $index + 1;
            $normalizedText = $this->normalizeText($question["\x74\145\x78\x74"]);
            if (!isset($seenQuestions[$normalizedText])) {
                goto Hezkx;
            }
            $this->errors[] = ["\x6c\x69\x6e\145" => $questionNumber, "\x6d\145\x73\163\x61\x67\x65" => "\xe2\235\x8c\40\124\x61\153\x72\x6f\x72\151\x79\x20\163\x61\166\157\x6c\40\164\x6f\160\151\154\x64\x69\41\xa\12" . "\123\141\166\x6f\154\40\x23{$questionNumber}\40\166\x61\x20\43{$seenQuestions[$normalizedText]}\x20\142\x69\x72\40\170\151\x6c\x3a\12" . "\x27{$question["\164\x65\x78\164"]}\47\xa\12" . "\131\105\x43\x48\x49\115\72\x20\124\x61\153\x72\x6f\162\x69\x79\40\163\x61\166\157\x6c\x6c\141\x72\144\x61\156\x20\142\151\x72\x69\156\151\x20\157\x27\143\x68\x69\x72\151\156\147"];
            goto ZXXel;
            Hezkx:
            $seenQuestions[$normalizedText] = $questionNumber;
            if (!($question["\x74\171\160\x65"] === "\163\151\156\x67\x6c\x65\137\x63\x68\157\151\143\145")) {
                goto obTG6;
            }
            $this->checkDuplicateAnswers($question, $questionNumber);
            obTG6:
            ZXXel:
        }
        aMt8T:
    }
    protected function checkDuplicateAnswers(array $question, $questionNumber): void
    {
        if (!empty($question["\x61\156\x73\167\x65\x72\x73"])) {
            goto J8MOr;
        }
        return;
        J8MOr:
        $seenAnswers = [];
        foreach ($question["\x61\x6e\163\x77\145\162\163"] as $index => $answer) {
            $normalizedAnswer = $this->normalizeText($answer["\164\x65\x78\164"]);
            if (!in_array($normalizedAnswer, $seenAnswers)) {
                goto OYHHL;
            }
            $this->errors[] = ["\x6c\x69\x6e\x65" => $questionNumber, "\155\x65\x73\163\x61\x67\145" => "\xe2\x9d\x8c\x20\123\141\x76\x6f\x6c\40\43{$questionNumber}\x3a\x20\x54\x61\153\162\x6f\162\x69\171\40\x6a\x61\166\157\x62\x20\x76\x61\x72\151\x61\x6e\x74\151\x20\x74\157\160\x69\154\144\x69\41\12\xa" . "\126\x61\162\151\141\x6e\x74\40" . chr(65 + $index) . "\x3a\40\47{$answer["\164\145\170\x74"]}\x27\xa\12" . "\x53\101\x42\x41\102\72\40\102\165\x20\152\x61\166\157\142\40\166\141\x72\x69\x61\x6e\x74\x69\x20\141\154\x6c\141\x71\141\x63\x68\157\x6e\x20\x6d\x61\166\x6a\165\144\12\12" . "\131\x45\x43\x48\x49\115\72\x20\x54\x61\153\x72\x6f\162\x69\171\40\x6a\x61\166\157\x62\x20\166\x61\162\151\141\156\164\154\141\162\x69\156\151\x20\x6f\47\x7a\x67\x61\x72\x74\151\162\151\x6e\x67\x20\171\x6f\x6b\x69\40\157\x27\x63\x68\x69\x72\x69\x6e\147"];
            return;
            OYHHL:
            $seenAnswers[] = $normalizedAnswer;
            SZetE:
        }
        RRvNP:
    }
    protected function normalizeText(string $text): string
    {
        $text = strip_tags($text);
        $text = mb_strtolower($text, "\x55\124\106\x2d\70");
        $text = preg_replace("\57\133\x5c\163\x5c\56\134\77\x5c\41\134\54\x5c\x3b\134\72\134\55\134\x28\134\x29\135\53\57\165", '', $text);
        $text = trim($text);
        return $text;
    }
    protected function parseQuestionsFromHtml(string $html): array
    {
        if (!(substr_count($html, "\74\x6d\141\x74\x68") > 0)) {
            goto Dp1F_;
        }
        $html = preg_replace("\x2f\x3c\141\x6e\156\x6f\x74\141\164\151\x6f\156\133\x5e\76\135\52\x3e\x2e\x2a\x3f\74\x5c\57\x61\156\x6e\x6f\164\141\164\x69\157\156\76\x2f\x73", '', $html);
        $html = preg_replace("\57\x3c\x73\145\x6d\x61\x6e\164\x69\143\163\x3e\x28\x2e\52\77\x29\74\134\x2f\x73\145\x6d\141\x6e\164\x69\143\x73\76\x2f\163", "\44\61", $html);
        $html = preg_replace("\57\134\x5c\134\x28\56\x2a\x3f\x5c\x5c\134\x29\57\163", '', $html);
        $html = preg_replace("\x2f\134\134\x5c\133\56\52\77\134\x5c\134\135\57\x73", '', $html);
        $html = preg_replace("\x2f\134\x5c\133\141\55\x7a\101\55\x5a\135\53\x5b\x5c\137\134\136\135\x3f\x5c\173\x5b\136\175\135\52\134\x7d\x2f\x73", '', $html);
        $html = preg_replace("\x2f\x5c\x5c\x5b\x61\55\x7a\101\x2d\132\135\53\x28\77\x21\x5b\x61\55\172\x41\55\x5a\x5d\51\x2f\x73", '', $html);
        $html = preg_replace("\57\74\155\x72\157\167\76\x7c\x3c\x5c\x2f\x6d\162\157\x77\x3e\57\x69", '', $html);
        Dp1F_:
        $questions = [];
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML("\x3c\x3f\170\x6d\x6c\x20\x65\156\x63\x6f\144\151\x6e\147\75\42\x55\124\x46\x2d\70\x22\x3e" . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $body = $dom->getElementsByTagName("\x62\157\x64\171")->item(0);
        if (!$body) {
            goto w0rSw;
        }
        $lines = $this->documentProcessor->extractLinesFromDom($body);
        goto RBe35;
        w0rSw:
        $lines = explode("\xa", strip_tags($html, "\x3c\x73\160\141\156\76\74\163\165\160\x3e\x3c\163\x75\142\76\x3c\x6d\x61\x74\150\x3e\x3c\155\x69\x3e\x3c\x6d\x6f\76\x3c\155\156\76\x3c\x6d\x66\x72\x61\143\76\x3c\x6d\163\165\x70\x3e\74\x6d\x73\165\x62\76\x3c\x69\155\x67\x3e"));
        RBe35:
        $currentQuestion = null;
        $context = ["\x6e\x65\170\164\x5f\x71\x75\x65\x73\164\151\x6f\x6e\137\164\171\x70\145" => null, "\x63\165\x72\162\145\x6e\164\x5f\x71\x75\x65\x73\164\x69\157\x6e\x5f\164\171\160\x65" => null, "\141\156\163\167\x65\162\x5f\x76\141\x72\151\141\156\x74\x73\137\163\164\x61\x72\164\145\x64" => false, "\x6c\x65\146\164\x5f\x69\164\x65\x6d\163" => [], "\x72\151\x67\150\x74\x5f\x69\164\x65\x6d\163" => [], "\163\x65\x71\x75\145\156\x63\x65\x5f\x69\x74\x65\x6d\163" => [], "\154\145\146\164\137\151\x74\145\155\163\x5f\164\151\x74\154\145" => null, "\x72\x69\x67\x68\164\x5f\151\x74\145\x6d\163\137\164\151\x74\x6c\x65" => null];
        foreach ($lines as $lineNum => $line) {
            $originalLine = $line;
            $line = trim($line);
            if (!empty($line)) {
                goto PbfdE;
            }
            goto DIj_W;
            PbfdE:
            $context["\154\x69\x6e\x65\x5f\156\x75\155"] = $lineNum;
            $context["\x6f\x72\151\x67\151\x6e\141\154\x5f\x6c\x69\x6e\145"] = $originalLine;
            if (!preg_match("\57\x5e\134\x5b\x4d\101\124\x43\110\x49\116\107\x5c\x5d\x5c\x73\52\x24\57\x69", $line)) {
                goto J8bO3;
            }
            $context["\x6e\145\170\164\x5f\161\x75\145\x73\164\x69\x6f\156\x5f\164\x79\x70\x65"] = "\155\x61\x74\x63\x68\x69\156\x67";
            goto DIj_W;
            J8bO3:
            if (!preg_match("\x2f\136\x5c\x5b\123\105\x51\125\105\116\103\x45\x5c\x5d\x5c\x73\x2a\44\x2f\151", $line)) {
                goto aq2K2;
            }
            $context["\x6e\x65\170\164\137\161\165\x65\163\164\x69\x6f\156\x5f\164\x79\x70\145"] = "\x73\145\161\x75\145\x6e\x63\145";
            goto DIj_W;
            aq2K2:
            $imageFile = null;
            if (!preg_match("\57\x64\141\x74\x61\55\x69\x6d\x61\147\145\75\x22\x28\x5b\136\42\x5d\x2b\x29\42\x2f", $line, $imgMatch)) {
                goto zm901;
            }
            $imageFile = $imgMatch[1];
            zm901:
            $line = preg_replace("\x2f\74\x69\x6d\147\133\136\76\x5d\x2a\76\57\x69", '', $line);
            $line = trim($line);
            if (!(empty($line) && $imageFile && $currentQuestion)) {
                goto cmS87;
            }
            $currentQuestion["\x69\x6d\141\147\x65"] = $imageFile;
            goto DIj_W;
            cmS87:
            if (!preg_match("\x2f\136\x28\56\53\134\x3f\51\x5c\163\53\50\x5c\52\77\133\101\55\x5a\x5d\134\x2e\56\x2b\x29\x24\x2f\x75", $line, $inlineMatch)) {
                goto NG6Am;
            }
            $questionPart = trim($inlineMatch[1]);
            $answersPart = trim($inlineMatch[2]);
            $answersArray = preg_split("\x2f\50\77\75\134\52\77\133\101\x2d\x5a\x5d\x5c\x2e\51\x2f\165", $answersPart, -1, PREG_SPLIT_NO_EMPTY);
            $line = $questionPart;
            foreach (array_reverse($answersArray) as $ans) {
                $ans = trim($ans);
                if (empty($ans)) {
                    goto FUvPb;
                }
                array_splice($lines, $lineNum + 1, 0, [$ans]);
                FUvPb:
                Mpy_G:
            }
            AXlFy:
            NG6Am:
            if (preg_match("\57\136\50\134\144\x2b\51\134\x2e\134\163\x2a\x28\x2e\53\51\44\57\x75", $line, $matches)) {
                goto lWe7t;
            }
            if (preg_match("\x2f\x5e\x28\x5b\x5e\x2a\x5c\x64\101\55\x5a\135\x2e\53\134\x3f\51\44\57\165", $line, $matches) && !$currentQuestion) {
                goto UyrCs;
            }
            $matches = null;
            goto uxoXT;
            lWe7t:
            $questionNumber = $matches[1];
            $questionText = trim($matches[2]);
            goto uxoXT;
            UyrCs:
            $questionNumber = count($questions) + 1;
            $questionText = trim($matches[1]);
            uxoXT:
            if (!(isset($matches) && $matches)) {
                goto AKTvO;
            }
            if (!$currentQuestion) {
                goto EMufN;
            }
            $parser = $this->parsers[$currentQuestion["\164\x79\x70\x65"]] ?? null;
            if (!$parser) {
                goto l1ksL;
            }
            $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
            l1ksL:
            $questions[] = $currentQuestion;
            EMufN:
            $questionType = $context["\156\145\170\164\x5f\161\165\145\x73\x74\151\157\x6e\x5f\x74\x79\x70\145"] ?? "\x73\151\156\x67\154\x65\x5f\143\150\x6f\151\x63\x65";
            if (!isset($context["\x6e\145\x78\164\x5f\161\x75\x65\163\164\151\x6f\156\x5f\x74\171\x70\145"])) {
                goto pO22x;
            }
            unset($context["\156\x65\x78\164\x5f\161\165\x65\x73\x74\x69\x6f\156\137\164\171\160\x65"]);
            pO22x:
            $currentQuestion = ["\156\x75\155\142\145\162" => $questionNumber, "\164\145\170\164" => $questionText, "\164\171\160\145" => $questionType, "\x61\x6e\163\x77\145\162\x73" => [], "\x69\155\x61\147\x65" => $imageFile];
            $context["\143\165\162\162\x65\156\x74\x5f\161\x75\x65\x73\164\x69\157\x6e\137\x74\x79\x70\x65"] = $questionType;
            $context["\154\145\146\x74\137\x69\x74\x65\155\163"] = [];
            $context["\162\x69\147\x68\164\137\151\164\145\155\163"] = [];
            $context["\163\x65\161\165\145\156\143\x65\x5f\x69\164\145\155\x73"] = [];
            $context["\x61\156\x73\x77\145\162\x5f\x76\x61\x72\151\141\x6e\x74\163\x5f\163\164\141\x72\164\145\144"] = false;
            $context["\x6c\x65\146\164\137\x69\164\145\155\x73\137\164\151\164\x6c\x65"] = null;
            $context["\162\151\x67\x68\x74\137\151\164\x65\x6d\163\137\x74\x69\x74\154\145"] = null;
            goto DIj_W;
            AKTvO:
            if (!$currentQuestion) {
                goto XYdHU;
            }
            foreach ($this->parsers as $parser) {
                if (!$parser->canParse($line, $context)) {
                    goto HM0mJ;
                }
                $parser->parse($line, $currentQuestion, $context);
                goto PuLNn;
                HM0mJ:
                mt1DZ:
            }
            PuLNn:
            XYdHU:
            DIj_W:
        }
        zO33X:
        if (!$currentQuestion) {
            goto pFUF5;
        }
        $parser = $this->parsers[$currentQuestion["\x74\x79\160\145"]] ?? null;
        if (!$parser) {
            goto p3n8n;
        }
        $currentQuestion = $parser->finalizeQuestion($currentQuestion, $context);
        p3n8n:
        $questions[] = $currentQuestion;
        pFUF5:
        foreach ($questions as $index => &$question) {
            $question["\x74\145\x78\164"] = $this->cleanLatexFromText($question["\x74\x65\170\x74"]);
            if (!(isset($question["\x61\156\x73\167\145\x72\163"]) && is_array($question["\141\156\x73\167\145\162\163"]))) {
                goto eatBg;
            }
            foreach ($question["\141\156\163\x77\145\x72\x73"] as &$answer) {
                if (!isset($answer["\x74\x65\170\164"])) {
                    goto U3f3i;
                }
                $answer["\164\145\x78\x74"] = $this->cleanLatexFromText($answer["\164\x65\x78\x74"]);
                U3f3i:
                PRbKd:
            }
            sSZCf:
            eatBg:
            if (!isset($question["\x6c\x65\146\x74\x5f\151\164\x65\155\x73"])) {
                goto bfTbb;
            }
            foreach ($question["\154\x65\x66\164\x5f\x69\x74\x65\155\163"] as &$item) {
                $item["\164\145\x78\164"] = $this->cleanLatexFromText($item["\164\145\x78\x74"]);
                lkz0M:
            }
            LvI3W:
            bfTbb:
            if (!isset($question["\162\x69\x67\x68\164\137\151\164\145\155\x73"])) {
                goto Xg4ga;
            }
            foreach ($question["\162\151\147\150\164\137\151\164\145\155\x73"] as &$item) {
                $item["\x74\145\170\x74"] = $this->cleanLatexFromText($item["\164\x65\170\164"]);
                IbE0X:
            }
            lKNEY:
            Xg4ga:
            VyI1Z:
        }
        LjilA:
        return $questions;
    }
    protected function validateAllQuestions(array $questions): void
    {
        foreach ($questions as $index => $question) {
            $questionNumber = $question["\156\165\x6d\142\145\162"] ?? $index + 1;
            try {
                $validator = $this->validators[$question["\x74\171\160\145"]] ?? null;
                if ($validator) {
                    goto iEyaw;
                }
                $this->errors[] = ["\154\x69\x6e\145" => $questionNumber, "\155\145\163\x73\x61\x67\x65" => "\116\x6f\x6d\x61\47\x6c\x75\155\x20\163\x61\x76\157\x6c\40\x74\165\162\x69\72\40" . $question["\x74\x79\160\x65"]];
                goto poKNt;
                iEyaw:
                $validation = $validator->validate($question);
                if ($validation["\x76\141\154\151\x64"]) {
                    goto bjfTl;
                }
                $this->errors[] = ["\154\151\x6e\145" => $questionNumber, "\155\145\163\x73\141\147\145" => $validation["\155\x65\x73\x73\x61\147\145"]];
                goto poKNt;
                bjfTl:
                if (!($question["\164\x79\160\145"] === "\163\x69\156\x67\154\x65\x5f\143\150\157\x69\143\x65" && $validator instanceof SingleChoiceValidator)) {
                    goto xSpBM;
                }
                $validator->validateAnswerFormat($question["\141\x6e\x73\x77\145\x72\163"], $questionNumber);
                xSpBM:
            } catch (\Exception $e) {
                $this->errors[] = ["\154\x69\156\x65" => $questionNumber, "\155\145\163\x73\x61\147\x65" => $e->getMessage()];
            }
            poKNt:
        }
        de85U:
    }
    protected function saveQuestions(array $questions): void
    {
        foreach ($questions as $question) {
            $imageName = !empty($question["\151\x6d\141\x67\x65"]) ? $question["\x69\x6d\141\147\x65"] : "\x6d\x65\144\151\x63\x61\x6c\164\x65\x73\164\x2e\160\156\x67";
            $questionText = preg_replace("\x2f\74\x69\155\147\x5b\136\76\x5d\x2a\144\141\164\x61\x2d\151\155\141\x67\x65\x3d\x22\x5b\x5e\x22\135\x2a\x22\x5b\x5e\76\x5d\x2a\x3e\x2f\151", '', $question["\x74\x65\170\164"]);
            $questionText = trim($questionText);
            $baseData = ["\x73\165\x62\x6a\x65\143\164\137\x69\x64" => $this->currentSubjectId, "\x74\x6f\160\151\x63\x5f\x69\144" => $this->currentTopicId, "\x6c\141\x6e\147\x75\x61\147\145\137\151\144" => $this->currentLanguageId, "\161\165\x65\163\164\151\x6f\156\137\164\145\170\x74" => $questionText, "\151\x6d\x61\147\x65" => $imageName];
            switch ($question["\x74\171\x70\x65"]) {
                case "\155\141\164\x63\150\x69\x6e\147":
                    $this->saveMatchingQuestion($question, $baseData);
                    goto WwN3O;
                case "\x73\x65\x71\x75\x65\x6e\x63\x65":
                    $this->saveSequenceQuestion($question, $baseData);
                    goto WwN3O;
                default:
                    $this->saveSingleChoiceQuestion($question, $baseData);
                    goto WwN3O;
            }
            onQU2:
            WwN3O:
            $this->uploadedCount++;
            B5_Ug:
        }
        y3BXN:
    }
    protected function saveSingleChoiceQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question["\x61\156\163\x77\x65\x72\163"] as $answer) {
            $answerText = preg_replace("\57\x3c\x69\x6d\x67\133\x5e\x3e\135\52\144\x61\x74\x61\55\x69\155\x61\147\145\75\x22\133\x5e\42\135\x2a\42\x5b\136\76\135\x2a\76\x2f\151", '', $answer["\164\x65\x78\164"]);
            $answerText = trim($answerText);
            $cleanedAnswers[] = ["\164\145\170\x74" => $answerText, "\x69\x73\137\x63\157\162\162\x65\x63\x74" => $answer["\x69\163\137\143\x6f\x72\162\x65\x63\x74"]];
            RQFIU:
        }
        EYEvS:
        $baseData["\x74\171\x70\x65"] = Question::TYPE_SINGLE_CHOICE;
        $baseData["\x61\156\163\167\145\162\163"] = $cleanedAnswers;
        $this->repository->createQuestion($baseData);
    }
    protected function saveMatchingQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question["\141\156\163\x77\145\162\x73"] as $answer) {
            $answerText = preg_replace("\x2f\x3c\151\155\147\x5b\136\76\x5d\x2a\x64\141\x74\141\55\x69\x6d\141\147\x65\75\x22\x5b\x5e\x22\135\x2a\42\x5b\x5e\76\135\52\76\x2f\x69", '', $answer["\x74\145\x78\164"]);
            $answerText = trim($answerText);
            $cleanedAnswers[] = ["\164\x65\170\x74" => $answerText, "\x69\x73\137\143\157\x72\162\145\x63\164" => $answer["\151\163\x5f\143\x6f\x72\162\x65\x63\x74"]];
            yJ7Fb:
        }
        m71IT:
        $baseData["\x6c\145\x66\x74\x5f\x69\x74\x65\155\163"] = $question["\154\145\146\x74\x5f\151\x74\145\155\163"] ?? [];
        $baseData["\162\151\x67\x68\164\137\x69\164\145\x6d\163"] = $question["\x72\151\147\x68\x74\137\151\x74\x65\x6d\163"] ?? [];
        $baseData["\x6c\145\x66\x74\x5f\x69\164\x65\x6d\163\x5f\164\151\x74\154\x65"] = $question["\154\x65\x66\x74\x5f\x69\164\145\155\x73\x5f\164\x69\x74\154\x65"] ?? null;
        $baseData["\162\x69\147\x68\164\x5f\x69\x74\x65\x6d\x73\137\164\x69\164\x6c\x65"] = $question["\x72\x69\x67\x68\x74\137\151\x74\x65\155\163\137\164\151\164\x6c\x65"] ?? null;
        $baseData["\141\156\163\167\145\x72\x73"] = $cleanedAnswers;
        $this->repository->createMatchingQuestion($baseData);
    }
    protected function saveSequenceQuestion(array $question, array $baseData): void
    {
        $cleanedAnswers = [];
        foreach ($question["\x61\156\163\167\x65\x72\x73"] as $answer) {
            $answerText = preg_replace("\57\74\x69\155\147\133\x5e\76\135\52\x64\x61\164\141\55\x69\155\x61\147\x65\75\42\x5b\x5e\42\x5d\x2a\x22\133\x5e\76\135\52\76\x2f\x69", '', $answer["\164\x65\170\164"]);
            $answerText = trim($answerText);
            $cleanedAnswers[] = ["\164\x65\x78\x74" => $answerText, "\x69\163\x5f\143\157\x72\x72\x65\x63\164" => true, "\x6f\x72\144\145\x72" => $answer["\157\x72\x64\x65\162"]];
            HZB6m:
        }
        gggSm:
        $baseData["\x61\156\x73\167\x65\x72\163"] = $cleanedAnswers;
        $this->repository->createSequenceQuestion($baseData);
    }
    public function parseHtmlContent(string $html): array
    {
        return $this->parseQuestionsFromHtml($html);
    }
    public function extractDocxContent(string $filePath): string
    {
        $customTempDir = storage_path("\141\x70\160\57\164\x65\x6d\160");
        if (file_exists($customTempDir)) {
            goto BaFVk;
        }
        mkdir($customTempDir, 0755, true);
        BaFVk:
        putenv("\x54\115\120\104\111\x52\75" . $customTempDir);
        putenv("\x54\x45\x4d\120\75" . $customTempDir);
        putenv("\x54\115\120\75" . $customTempDir);
        return $this->documentProcessor->extractContentAsHtml($filePath, $customTempDir);
    }
    public function parseSingleQuestionFromDocx(string $filePath, array $metadata): array
    {
        try {
            $html = $this->extractDocxContent($filePath);
            $questions = $this->parseHtmlContent($html);
            if (!(count($questions) !== 1)) {
                goto BOw2h;
            }
            throw new \Exception("\106\x69\x6c\145\x20\x6d\x75\163\164\x20\x63\x6f\156\x74\x61\151\x6e\x20\x65\170\141\143\x74\154\x79\40\117\x4e\x45\40\161\x75\x65\163\164\151\x6f\x6e\56\x20\106\x6f\x75\156\144\x3a\x20" . count($questions));
            BOw2h:
            $question = $questions[0];
            if (!(isset($metadata["\x74\x79\160\145"]) && $question["\164\x79\160\x65"] !== $metadata["\164\x79\160\x65"])) {
                goto r4SqA;
            }
            throw new \Exception("\121\x75\145\x73\x74\151\157\156\40\164\171\x70\x65\40\155\x69\163\x6d\141\x74\143\x68\x2e\40\105\170\160\145\143\164\x65\x64\x3a\40{$metadata["\164\171\160\x65"]}\54\40\106\x6f\x75\156\x64\72\40{$question["\164\171\160\145"]}");
            r4SqA:
            if (!(!isset($question["\164\145\170\x74"]) || empty($question["\x74\x65\x78\x74"]))) {
                goto s_TFw;
            }
            throw new \Exception("\121\x75\145\x73\164\x69\x6f\x6e\x20\164\145\170\164\x20\151\163\x20\x65\x6d\160\164\x79\x20\x6f\x72\40\x6d\151\163\163\151\x6e\x67");
            s_TFw:
            if (!(!isset($question["\141\x6e\x73\167\145\x72\x73"]) || empty($question["\x61\156\163\x77\145\x72\x73"]))) {
                goto MJZDP;
            }
            throw new \Exception("\x4e\x6f\40\141\156\x73\167\145\x72\x73\40\146\157\x75\156\x64\x20\x69\x6e\x20\x74\x68\x65\40\161\x75\145\x73\164\x69\x6f\x6e");
            MJZDP:
            if (!($question["\x74\x79\160\x65"] === "\155\141\164\x63\150\151\x6e\147")) {
                goto NLPms;
            }
            if (!(!isset($question["\154\145\146\x74\137\151\164\145\155\163"]) || empty($question["\154\145\146\x74\x5f\151\164\145\x6d\x73"]))) {
                goto PAJKz;
            }
            throw new \Exception("\x4d\x61\x74\x63\x68\151\156\147\x20\x71\x75\145\163\x74\151\157\x6e\x20\x6d\x69\163\x73\151\x6e\x67\40\x6c\x65\146\x74\40\x69\164\x65\155\x73");
            PAJKz:
            if (!(!isset($question["\162\x69\x67\150\164\137\151\164\145\x6d\x73"]) || empty($question["\x72\x69\147\150\x74\x5f\x69\164\145\x6d\x73"]))) {
                goto l2H0E;
            }
            throw new \Exception("\115\141\x74\143\x68\151\x6e\x67\x20\x71\165\145\x73\164\151\157\x6e\40\155\x69\x73\163\x69\156\x67\40\162\151\147\150\164\x20\151\164\x65\155\x73");
            l2H0E:
            NLPms:
            if (!($question["\164\x79\160\145"] === "\163\145\161\x75\x65\156\x63\145")) {
                goto XGV_Z;
            }
            foreach ($question["\141\x6e\163\167\145\162\x73"] as $answer) {
                if (isset($answer["\x6f\162\x64\x65\x72"])) {
                    goto DwxKT;
                }
                throw new \Exception("\123\145\161\165\x65\156\x63\145\x20\x61\156\163\167\x65\x72\40\x6d\x69\x73\x73\151\x6e\x67\40\x6f\162\144\x65\x72\40\x66\151\145\x6c\x64");
                DwxKT:
                G3Nzp:
            }
            oGeDb:
            XGV_Z:
            return $question;
        } catch (\Exception $e) {
            throw $e;
        }
    }
    protected function cleanLatexFromText(string $text): string
    {
        if (!(substr_count($text, "\74\155\x61\x74\150") > 0 || substr_count($text, "\x61\156\x6e\157\x74\x61\164\151\157\x6e") > 0)) {
            goto D891K;
        }
        $text = preg_replace("\57\x3c\141\x6e\x6e\x6f\164\x61\x74\x69\x6f\156\x5b\136\76\135\52\76\56\x2a\77\74\134\x2f\141\x6e\x6e\x6f\x74\141\x74\x69\157\156\76\57\163", '', $text);
        $text = preg_replace("\x2f\74\x73\x65\x6d\x61\156\164\151\143\x73\76\50\56\52\77\51\x3c\x5c\x2f\x73\145\x6d\x61\156\x74\151\x63\x73\76\57\x73", "\44\61", $text);
        $text = preg_replace("\x2f\134\x5c\x5c\x28\x2e\x2a\77\134\x5c\x5c\51\x2f\x73", '', $text);
        $text = preg_replace("\x2f\x5c\x5c\x5c\x5b\56\52\77\x5c\x5c\134\135\x2f\163", '', $text);
        $text = preg_replace("\57\x5c\134\133\141\x2d\x7a\101\55\x5a\x5d\x2b\x5b\x5c\137\x5c\x5e\x5d\x3f\x5c\173\x5b\136\175\135\x2a\x5c\175\57\163", '', $text);
        $text = preg_replace("\57\x5c\134\x5b\141\55\x7a\x41\x2d\132\x5d\x2b\50\77\x21\x5b\141\55\x7a\101\55\132\135\x29\57\163", '', $text);
        $text = preg_replace("\57\74\155\162\x6f\x77\76\174\x3c\134\57\x6d\162\x6f\167\76\57\151", '', $text);
        $text = preg_replace("\57\134\163\x2b\57", "\40", $text);
        $text = trim($text);
        D891K:
        return $text;
    }
}

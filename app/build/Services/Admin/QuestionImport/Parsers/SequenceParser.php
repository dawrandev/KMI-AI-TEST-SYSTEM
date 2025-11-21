<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Parsers;

use Illuminate\Support\Facades\Log;

class SequenceParser implements ParserInterface
{
    public function canParse(string $line, array $context): bool
    {
        return ($context["\x63\x75\x72\x72\145\156\164\137\x71\x75\x65\x73\164\x69\x6f\156\x5f\x74\x79\x70\x65"] ?? null) === "\x73\x65\161\165\x65\x6e\x63\145";
    }
    public function parse(string $line, array &$currentQuestion, array &$context): void
    {
        $lineNum = $context["\x6c\x69\x6e\x65\x5f\x6e\165\155"] ?? 0;
        $answerVariantsStarted = $context["\141\156\x73\167\x65\x72\x5f\166\141\x72\x69\x61\156\x74\x73\x5f\x73\x74\141\162\164\145\x64"] ?? false;
        $sequenceItems = $context["\x73\x65\161\165\145\x6e\x63\145\137\151\164\x65\155\163"] ?? [];
        if (!(!$answerVariantsStarted && preg_match("\57\x28\xd0\276\xd1\202\xd0\xb2\xd0\265\xd1\x82\174\152\x61\166\157\142\174\x61\156\163\167\x65\162\x29\134\163\52\72\134\163\52\134\133\x28\x5b\136\134\x5d\135\x2b\x29\x5c\x5d\57\x75\151", $line, $matches))) {
            goto PFslP;
        }
        $orderString = trim($matches[2]);
        $orderArray = array_map(function ($v) {
            return (int) trim($v);
        }, explode("\x2c", $orderString));
        foreach ($sequenceItems as $index => $item) {
            if (!isset($orderArray[$index])) {
                goto F_b5L;
            }
            $currentQuestion["\x61\156\163\167\x65\x72\x73"][] = ["\x74\x65\170\x74" => $item["\x74\145\x78\164"], "\x69\x73\x5f\143\157\x72\x72\x65\x63\164" => true, "\x6f\x72\144\x65\162" => $orderArray[$index], "\x6f\162\x69\147\x69\x6e\141\x6c\137\164\145\x78\x74" => $item["\157\162\151\x67\x69\156\141\x6c\x5f\164\145\170\164"]];
            F_b5L:
            NT8NN:
        }
        QcOeL:
        $context["\141\156\x73\167\x65\162\x5f\166\x61\x72\x69\x61\x6e\164\163\x5f\163\x74\141\162\x74\x65\144"] = true;
        return;
        PFslP:
        if (!(!$answerVariantsStarted && preg_match("\x2f\x5e\50\134\144\x2b\51\134\51\134\x73\x2a\x28\x2e\53\x29\44\57\165", $line, $matches))) {
            goto L0ryQ;
        }
        $key = trim($matches[1]);
        $text = trim($matches[2]);
        if (preg_match("\x2f\x28\xd0\276\321\x82\xd0\262\320\265\321\x82\174\x6a\x61\x76\157\142\174\x61\x6e\x73\167\x65\162\x29\134\163\x2a\x3a\x2f\x75\x69", $text)) {
            goto NStur;
        }
        $context["\163\x65\x71\x75\145\156\x63\145\137\x69\164\x65\155\x73"][] = ["\x6b\x65\x79" => $key, "\164\x65\170\164" => $text, "\x6f\x72\x69\147\x69\x6e\x61\154\137\x74\145\x78\164" => $line];
        return;
        NStur:
        L0ryQ:
        if (!(!$answerVariantsStarted && !empty($line))) {
            goto wT8Wt;
        }
        if (!(!preg_match("\x2f\136\x5c\144\x2b\134\x29\x2f", $line) && !preg_match("\57\x28\320\276\321\x82\320\xb2\320\265\xd1\x82\174\152\x61\x76\157\142\174\141\x6e\x73\167\x65\x72\x29\x5c\x73\52\x3a\x2f\165\x69", $line))) {
            goto b41yr;
        }
        $currentQuestion["\164\x65\170\x74"] .= "\x20" . $line;
        b41yr:
        wT8Wt:
    }
    public function getType(): string
    {
        return "\163\x65\161\x75\145\156\x63\x65";
    }
    public function finalizeQuestion(array $question, array $context): array
    {
        return $question;
    }
}

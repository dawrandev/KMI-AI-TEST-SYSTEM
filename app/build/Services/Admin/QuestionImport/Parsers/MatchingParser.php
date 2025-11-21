<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Parsers;

class MatchingParser implements ParserInterface
{
    public function canParse(string $line, array $context): bool
    {
        return ($context["\143\x75\x72\162\145\156\x74\x5f\x71\x75\145\x73\164\151\x6f\x6e\137\164\171\160\145"] ?? null) === "\155\x61\x74\x63\150\151\156\147";
    }
    public function parse(string $line, array &$currentQuestion, array &$context): void
    {
        $originalLine = $context["\157\162\x69\x67\x69\x6e\x61\154\x5f\x6c\151\156\x65"] ?? $line;
        $lineNum = $context["\x6c\x69\x6e\x65\137\156\x75\155"] ?? 0;
        $answerVariantsStarted = $context["\141\x6e\163\167\145\162\x5f\166\141\162\151\141\156\x74\x73\137\163\164\141\162\164\145\x64"] ?? false;
        if (!(!$answerVariantsStarted && preg_match("\x2f\136\50\56\53\51\x3a\134\163\x2a\x24\x2f\165", $line, $matches))) {
            goto po_KG;
        }
        $titleText = trim($matches[1]);
        if (!(empty($context["\154\145\x66\164\x5f\x69\x74\x65\x6d\163"]) && empty($context["\x6c\145\x66\164\137\151\164\145\x6d\x73\x5f\164\151\x74\154\145"]))) {
            goto fmaQ6;
        }
        $context["\x6c\x65\146\164\x5f\151\x74\145\x6d\x73\137\164\151\x74\154\145"] = $titleText . "\72";
        return;
        fmaQ6:
        if (!(!empty($context["\x6c\145\146\164\x5f\x69\164\145\x6d\163"]) && empty($context["\x72\x69\147\x68\x74\x5f\x69\164\145\x6d\x73"]) && empty($context["\x72\x69\147\x68\x74\137\x69\x74\x65\x6d\163\x5f\x74\x69\164\154\x65"]))) {
            goto gAE5A;
        }
        $context["\162\151\x67\x68\164\137\151\x74\145\x6d\x73\137\164\x69\x74\154\x65"] = $titleText . "\x3a";
        return;
        gAE5A:
        po_KG:
        if (!(!$answerVariantsStarted && preg_match("\57\136\x28\133\320\x90\55\320\257\101\55\x5a\x5d\53\51\x5c\x2e\x5c\x73\52\x28\56\x2b\x29\44\57\x75", $line, $matches))) {
            goto N4jBp;
        }
        $key = trim($matches[1]);
        $text = trim($matches[2]);
        $text = rtrim($text, "\73");
        if (!(preg_match("\x2f\136\133\xd0\x90\55\xd0\257\x41\55\x5a\x5d\53\44\57\165", $key) && mb_strlen($key) <= 2)) {
            goto j21JB;
        }
        $context["\154\145\146\164\137\151\x74\145\155\163"][] = ["\x6b\145\x79" => $key, "\164\145\x78\164" => $text];
        return;
        j21JB:
        N4jBp:
        if (!preg_match("\57\136\134\x2a\x3f\x28\x5c\144\53\51\134\x29\x5c\163\x2a\x28\x2e\53\51\x24\57\x75", $line, $matches)) {
            goto caR4g;
        }
        $key = trim($matches[1]);
        $text = trim($matches[2]);
        $text = rtrim($text, "\73");
        $isCorrect = str_starts_with(trim($originalLine), "\x2a");
        $hasMatchingPattern = preg_match("\x2f\x5b\320\x90\55\320\257\x41\x2d\x5a\x30\55\x39\x5d\x2b\x2d\133\320\x90\55\320\257\x41\x2d\132\60\x2d\71\135\x2b\57", $text);
        if (!($hasMatchingPattern || $answerVariantsStarted)) {
            goto dNqQ_;
        }
        $context["\141\x6e\x73\x77\x65\162\x5f\x76\x61\162\x69\x61\x6e\x74\163\x5f\x73\164\141\x72\x74\145\x64"] = true;
        $currentQuestion["\x61\156\x73\167\x65\x72\x73"][] = ["\164\145\170\164" => $text, "\x69\x73\137\x63\x6f\x72\x72\145\x63\x74" => $isCorrect, "\157\162\x69\x67\151\x6e\141\x6c\137\164\x65\170\164" => $line];
        return;
        dNqQ_:
        $context["\162\151\x67\150\164\137\151\x74\x65\x6d\163"][] = ["\153\x65\171" => $key, "\164\x65\x78\x74" => $text];
        return;
        caR4g:
        if (!(!$answerVariantsStarted && !empty($line))) {
            goto QHBlY;
        }
        if (!(!preg_match("\57\136\133\320\220\55\320\xaf\101\x2d\132\x5d\x2b\134\x2e\x5c\x73\x2f", $line) && !preg_match("\x2f\x5e\134\52\x3f\x5c\144\53\134\51\134\163\x2f", $line) && !preg_match("\57\72\134\163\52\x24\57", $line))) {
            goto yxJEl;
        }
        $currentQuestion["\x74\x65\170\x74"] .= "\x20" . $line;
        yxJEl:
        QHBlY:
    }
    public function getType(): string
    {
        return "\155\141\164\143\x68\x69\156\147";
    }
    public function finalizeQuestion(array $question, array $context): array
    {
        $question["\x6c\145\146\164\x5f\151\x74\x65\x6d\x73"] = $context["\x6c\x65\146\x74\x5f\151\x74\x65\x6d\163"] ?? [];
        $question["\x72\151\x67\x68\x74\137\x69\164\x65\x6d\x73"] = $context["\x72\151\147\x68\x74\x5f\151\x74\x65\155\163"] ?? [];
        $question["\x6c\x65\x66\x74\x5f\151\x74\x65\x6d\x73\137\164\x69\164\154\x65"] = $context["\154\145\x66\164\137\151\x74\x65\155\x73\x5f\x74\151\164\x6c\x65"] ?? null;
        $question["\x72\151\147\150\164\x5f\151\164\145\155\x73\x5f\164\x69\x74\x6c\145"] = $context["\x72\x69\x67\x68\164\137\151\x74\145\x6d\163\137\164\151\164\154\145"] ?? null;
        return $question;
    }
}

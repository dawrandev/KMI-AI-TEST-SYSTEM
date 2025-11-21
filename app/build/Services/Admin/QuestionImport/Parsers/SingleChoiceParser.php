<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Parsers;

use Illuminate\Support\Facades\Log;

class SingleChoiceParser implements ParserInterface
{
    public function canParse(string $line, array $context): bool
    {
        $currentType = $context["\x63\x75\x72\x72\145\x6e\x74\137\161\165\x65\163\x74\x69\x6f\x6e\137\x74\x79\x70\x65"] ?? "\163\151\x6e\147\154\x65\137\x63\150\157\151\x63\x65";
        return $currentType === "\x73\x69\x6e\x67\x6c\x65\137\x63\x68\x6f\x69\143\145";
    }
    public function parse(string $line, array &$currentQuestion, array &$context): void
    {
        $originalLine = $context["\x6f\162\151\x67\x69\156\x61\x6c\137\x6c\151\156\145"] ?? $line;
        $lineNum = $context["\x6c\151\156\145\137\156\165\155"] ?? 0;
        if (!preg_match("\x2f\136\x5c\x2a\x3f\x28\x5b\141\55\x7a\101\55\x5a\x5d\51\133\134\56\134\x29\135\134\163\x2a\x28\56\52\x29\44\x2f\165", $line, $matches)) {
            goto SR8Qp;
        }
        $letter = $matches[1];
        $answerText = $matches[2];
        if (!($originalLine !== $line)) {
            goto foxNY;
        }
        if (!preg_match("\x2f\x5e\x5c\52\77\133\141\x2d\x7a\x41\55\132\x5d\133\x5c\x2e\134\x29\135\134\x73\x2a\50\x2e\x2a\51\x24\57\165", $originalLine, $origMatches)) {
            goto zOCRA;
        }
        $answerText = $origMatches[1];
        zOCRA:
        foxNY:
        $isCorrect = str_starts_with(trim($originalLine), "\52");
        $currentQuestion["\141\x6e\x73\167\145\162\163"][] = ["\x74\145\x78\164" => $answerText, "\151\x73\x5f\143\157\162\162\145\x63\164" => $isCorrect, "\x6f\162\x69\x67\x69\x6e\x61\x6c\x5f\x74\x65\170\164" => $originalLine];
        return;
        SR8Qp:
        if (empty($line)) {
            goto qv2QF;
        }
        if (empty($currentQuestion["\x61\156\x73\167\x65\x72\163"])) {
            goto qEfJX;
        }
        $lastIndex = count($currentQuestion["\141\156\x73\x77\x65\x72\x73"]) - 1;
        $currentQuestion["\141\156\163\167\145\x72\163"][$lastIndex]["\164\145\x78\164"] .= "\x20" . $originalLine;
        goto FtAOB;
        qEfJX:
        $currentQuestion["\x74\145\x78\164"] .= "\40" . $originalLine;
        FtAOB:
        qv2QF:
    }
    public function getType(): string
    {
        return "\163\151\156\147\154\x65\137\x63\150\157\151\143\145";
    }
    public function finalizeQuestion(array $question, array $context): array
    {
        return $question;
    }
}

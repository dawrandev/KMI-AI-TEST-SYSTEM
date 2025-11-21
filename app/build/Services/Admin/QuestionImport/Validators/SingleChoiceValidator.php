<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Validators;

class SingleChoiceValidator implements ValidatorInterface
{
    public function validate(array $question): array
    {
        $questionNumber = $question["\156\165\155\142\145\x72"] ?? "\116\57\x41";
        if (!empty($question["\164\145\170\x74"])) {
            goto Q7iKr;
        }
        return ["\x76\141\154\151\144" => false, "\155\145\x73\163\x61\x67\x65" => "\x53\141\x76\157\154\x20\43{$questionNumber}\72\40\123\141\x76\157\154\40\x6d\x61\x74\156\x69\40\x74\x6f\x70\151\x6c\155\x61\x64\x69"];
        Q7iKr:
        $questionText = trim($question["\x74\145\x78\x74"]);
        $cleanQuestionText = trim(preg_replace("\x2f\133\56\x3f\72\73\54\x21\135\x2f", '', $questionText));
        if (!(strlen($cleanQuestionText) < 10)) {
            goto pQo9n;
        }
        return ["\166\x61\154\x69\x64" => false, "\x6d\x65\x73\163\141\x67\x65" => "\x53\141\x76\x6f\x6c\40\43{$questionNumber}\72\x20\123\x61\166\x6f\154\x20\155\141\x74\156\x69\x20\152\165\x64\141\x20\x71\151\163\161\141"];
        pQo9n:
        if (!empty($question["\141\x6e\163\x77\145\x72\163"])) {
            goto iiPfs;
        }
        return ["\x76\141\154\151\x64" => false, "\155\145\x73\x73\x61\147\145" => "\123\x61\x76\157\154\x20\43{$questionNumber}\x3a\40\112\x61\166\157\x62\40\166\x61\162\x69\x61\156\164\x6c\141\162\x69\x20\x74\x6f\x70\151\x6c\155\x61\x64\x69"];
        iiPfs:
        if (!(count($question["\x61\x6e\163\167\145\x72\x73"]) < 2)) {
            goto slrP2;
        }
        return ["\x76\141\x6c\x69\144" => false, "\x6d\145\x73\163\x61\147\x65" => "\123\141\x76\x6f\154\40\x23{$questionNumber}\72\x20\113\141\155\x69\x64\141\x20\x32\x20\x74\x61\x20\152\x61\x76\157\x62\x20\x76\x61\x72\151\141\156\x74\x69\40\x62\157\x27\154\x69\163\x68\x69\x20\153\145\x72\x61\153"];
        slrP2:
        if (!(count($question["\141\x6e\x73\167\x65\162\163"]) > 10)) {
            goto EdLal;
        }
        return ["\166\141\x6c\151\x64" => false, "\x6d\x65\x73\163\141\147\145" => "\x53\x61\x76\x6f\x6c\x20\x23{$questionNumber}\x3a\40\112\141\x76\x6f\142\x20\166\x61\x72\151\x61\156\x74\154\x61\162\151\40\163\157\156\151\40\x31\x30\40\164\x61\x64\141\156\40\x6f\x73\150\x6d\x61\163\x6c\x69\x67\151\x20\x6b\145\162\x61\x6b"];
        EdLal:
        $correctAnswersCount = 0;
        foreach ($question["\141\156\163\x77\x65\162\163"] as $answer) {
            if (!$answer["\151\x73\x5f\x63\157\x72\162\x65\143\164"]) {
                goto KqGx0;
            }
            $correctAnswersCount++;
            KqGx0:
            O9Dke:
        }
        NPPWS:
        if (!($correctAnswersCount === 0)) {
            goto fOhRM;
        }
        return ["\x76\x61\154\x69\x64" => false, "\155\x65\x73\x73\141\x67\145" => "\123\x61\x76\x6f\x6c\x20\43{$questionNumber}\72\x20\113\141\x6d\151\x64\x61\x20\x31\x20\164\141\40\x74\157\47\x67\x27\x72\151\x20\x6a\x61\x76\x6f\x62\x20\x28\x2a\51\40\142\145\x6c\147\x69\x73\151\40\x62\x6f\x27\x6c\151\163\150\151\x20\153\145\162\141\153"];
        fOhRM:
        if (!($correctAnswersCount === count($question["\x61\x6e\163\167\145\x72\x73"]))) {
            goto DxlMz;
        }
        return ["\166\x61\x6c\x69\x64" => false, "\155\145\163\x73\x61\147\x65" => "\123\141\x76\157\154\x20\43{$questionNumber}\x3a\x20\102\x61\x72\143\x68\141\x20\x6a\x61\x76\157\x62\154\141\162\x20\x74\157\x27\147\47\162\x69\x20\142\x6f\x27\154\x69\163\150\x69\40\155\x75\x6d\x6b\151\x6e\x20\x65\155\141\x73\x2e\40\x4b\141\155\151\144\141\x20\61\x20\164\141\x20\156\157\164\157\x27\147\47\x72\x69\x20\x6a\141\x76\x6f\142\40\x62\157\x27\154\x69\x73\x68\151\40\153\x65\162\141\x6b"];
        DxlMz:
        foreach ($question["\x61\x6e\x73\167\x65\162\x73"] as $index => $answer) {
            if (!empty($answer["\164\145\x78\164"])) {
                goto lL_Rm;
            }
            return ["\166\x61\x6c\x69\144" => false, "\x6d\x65\x73\x73\141\147\x65" => "\123\x61\166\157\x6c\40\x23{$questionNumber}\72\40\102\x6f\x27\x73\x68\x20\152\141\x76\x6f\142\40\166\141\162\x69\x61\156\x74\x69\40\155\x61\166\152\165\x64"];
            lL_Rm:
            $cleanText = strip_tags($answer["\x74\145\x78\164"]);
            $cleanText = trim($cleanText);
            if (!empty($cleanText)) {
                goto K7AtY;
            }
            return ["\166\141\154\x69\144" => false, "\x6d\x65\163\x73\x61\147\145" => "\123\141\x76\x6f\x6c\40\43{$questionNumber}\x2c\40\x56\x61\x72\151\x61\156\164\x20" . chr(65 + $index) . "\72\x20\102\157\47\x73\150\x20\x6a\141\x76\157\142\40\x76\x61\162\151\x61\x6e\164\151\40\155\141\166\152\165\x64"];
            K7AtY:
            if (!(strlen($cleanText) < 1)) {
                goto bxJwN;
            }
            return ["\x76\x61\x6c\x69\144" => false, "\155\145\163\x73\x61\x67\x65" => "\123\x61\x76\157\x6c\40\43{$questionNumber}\x2c\40\x56\x61\x72\151\141\156\164\40" . chr(65 + $index) . "\72\40\112\x61\x76\157\x62\40\155\x61\x74\156\x69\x20\152\x75\144\141\x20\161\151\163\161\x61"];
            bxJwN:
            mswH3:
        }
        ZJQwR:
        try {
            $this->validateAnswerFormat($question["\x61\x6e\163\167\x65\162\163"], $questionNumber);
        } catch (\Exception $e) {
            return ["\x76\141\x6c\151\x64" => false, "\155\145\x73\x73\141\x67\x65" => $e->getMessage()];
        }
        $answerTexts = [];
        foreach ($question["\141\156\x73\x77\x65\x72\x73"] as $index => $answer) {
            $normalizedText = mb_strtolower(trim(strip_tags($answer["\x74\145\170\164"])));
            if (!in_array($normalizedText, $answerTexts)) {
                goto XU0k6;
            }
            return ["\x76\x61\x6c\151\x64" => false, "\155\x65\x73\x73\141\147\145" => "\x53\x61\166\x6f\x6c\x20\x23{$questionNumber}\x2c\40\x56\x61\162\151\x61\x6e\164\40" . chr(65 + $index) . "\x3a\x20\124\141\x6b\162\x6f\162\x69\x79\40\152\x61\x76\x6f\x62\40\x74\157\x70\151\154\144\x69"];
            XU0k6:
            $answerTexts[] = $normalizedText;
            h4q2_:
        }
        ESNSF:
        $expectedLetters = range("\101", chr(64 + count($question["\x61\156\x73\167\x65\162\163"])));
        foreach ($question["\141\156\x73\167\145\x72\x73"] as $index => $answer) {
            $originalText = $answer["\157\x72\151\147\x69\156\x61\154\137\x74\145\170\x74"] ?? '';
            $textToCheck = ltrim($originalText, "\x2a");
            $textToCheck = trim($textToCheck);
            if (empty($textToCheck)) {
                goto jzzKo;
            }
            $firstChar = mb_strtoupper(mb_substr($textToCheck, 0, 1));
            $expectedLetter = $expectedLetters[$index];
            if (!($firstChar !== $expectedLetter && $firstChar !== mb_strtolower($expectedLetter))) {
                goto JR1mx;
            }
            return ["\x76\x61\x6c\x69\x64" => false, "\155\x65\163\163\x61\x67\145" => "\123\x61\x76\x6f\154\x20\43{$questionNumber}\72\40\x4a\x61\x76\157\x62\40\x68\x61\x72\146\154\141\162\151\40\153\145\x74\155\141\55\x6b\x65\x74\154\x69\x67\x69\40\142\165\x7a\151\x6c\x67\141\156\x2e\x20\x4b\x75\x74\151\x6c\147\x61\x6e\x3a\x20{$expectedLetter}\54\40\164\x6f\x70\x69\154\147\141\156\72\40{$firstChar}"];
            JR1mx:
            jzzKo:
            Zf1Yz:
        }
        nsI5A:
        return ["\166\x61\154\151\144" => true, "\x6d\x65\163\x73\141\x67\145" => ''];
    }
    public function getType(): string
    {
        return "\x73\x69\156\x67\x6c\x65\137\x63\x68\157\151\x63\x65";
    }
    public function validateAnswerFormat(array $answers, $questionNumber): void
    {
        foreach ($answers as $index => $answer) {
            $originalText = $answer["\157\162\151\147\x69\x6e\141\x6c\x5f\164\x65\170\164"] ?? null;
            if ($originalText) {
                goto Q3ujT;
            }
            throw new \Exception("\123\x61\x76\x6f\x6c\x20\43{$questionNumber}\x2c\40\126\x61\162\151\141\156\164\x20" . chr(65 + $index) . "\72\40\x4f\x72\x69\147\151\x6e\141\x6c\x20\164\145\x78\164\40\x74\x6f\160\151\x6c\x6d\x61\x64\x69");
            Q3ujT:
            $textToCheck = strip_tags($originalText, "\x3c\163\x70\x61\156\x3e\x3c\x6d\x61\164\150\76");
            $textToCheck = ltrim($textToCheck, "\x2a");
            $textToCheck = trim($textToCheck);
            if (!empty($textToCheck)) {
                goto mMkxi;
            }
            throw new \Exception("\x53\141\166\x6f\x6c\40\43{$questionNumber}\54\40\x56\141\162\151\141\x6e\x74\x20" . chr(65 + $index) . "\72\x20\112\141\166\x6f\142\40\x6d\x61\x74\156\151\x20\142\157\47\x73\x68");
            mMkxi:
            $expectedLetterLower = chr(97 + $index);
            $expectedLetterUpper = chr(65 + $index);
            $pattern = "\57\136\133" . $expectedLetterLower . $expectedLetterUpper . "\135\133\x5c\x2e\134\51\x5d\x5c\x73\53\57\x75";
            if (preg_match($pattern, $textToCheck)) {
                goto cr0Bv;
            }
            throw new \Exception("\123\141\166\157\154\40\x23{$questionNumber}\x2c\40\126\x61\162\x69\141\x6e\164\40" . chr(65 + $index) . "\x3a\40\x4a\141\166\x6f\x62\x20\x66\157\162\155\141\x74\151\x20\156\x6f\x74\157\47\147\x27\162\151\x2e\40\x27{$expectedLetterLower}\51\47\40\171\x6f\x6b\x69\x20\47{$expectedLetterUpper}\x2e\x27\40\146\x6f\x72\155\141\164\x69\144\141\40\x62\x6f\x27\154\x69\163\x68\151\x20\x6b\x65\x72\141\153\x2e\40" . "\124\x6f\x70\151\x6c\x67\x61\156\72\x20\x27" . mb_substr($textToCheck, 0, 10) . "\56\x2e\56\x27");
            cr0Bv:
            if (preg_match("\x2f\136\133\141\x2d\172\101\55\x5a\x5d\x5b\x5c\56\x5c\51\135\x5c\x73\53\x2e\x2b\57\x75", $textToCheck)) {
                goto ccIyM;
            }
            throw new \Exception("\x53\141\x76\x6f\154\40\43{$questionNumber}\x2c\x20\126\x61\x72\151\141\156\164\x20" . chr(65 + $index) . "\72\x20\110\x61\162\x66\x20\x76\141\40\152\141\166\157\x62\40\x6d\x61\x74\156\151\40\157\162\x61\x73\x69\x64\x61\40\x70\x72\157\142\145\154\40\x62\157\47\154\x69\163\x68\x69\x20\x6b\145\x72\x61\x6b");
            ccIyM:
            uB8eK:
        }
        GTlS7:
    }
}

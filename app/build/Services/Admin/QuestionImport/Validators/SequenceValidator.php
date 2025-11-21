<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:03              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Validators;

class SequenceValidator implements ValidatorInterface
{
    public function validate(array $question): array
    {
        $questionNumber = $question["\x6e\165\x6d\142\145\x72"] ?? "\116\57\101";
        if (!empty($question["\164\x65\x78\x74"])) {
            goto cQRcw;
        }
        return ["\166\141\154\x69\144" => false, "\155\x65\x73\x73\x61\x67\x65" => "\123\141\x76\x6f\x6c\x20\x23{$questionNumber}\x20\133\x53\x45\x51\125\105\116\x43\105\135\x3a\40\123\141\166\157\154\x20\x6d\141\x74\156\151\x20\164\x6f\x70\x69\x6c\155\141\144\x69"];
        cQRcw:
        $questionText = trim($question["\164\x65\x78\x74"]);
        $cleanQuestionText = trim(preg_replace("\57\x5b\x2e\77\x3a\x3b\54\41\135\x2f", '', $questionText));
        if (!(strlen($cleanQuestionText) < 10)) {
            goto xqgHv;
        }
        return ["\166\141\154\151\144" => false, "\155\145\163\x73\141\x67\145" => "\123\x61\x76\157\154\x20\x23{$questionNumber}\40\133\x53\105\121\x55\105\116\x43\105\x5d\72\40\x53\x61\166\x6f\x6c\40\x6d\141\164\x6e\151\40\152\165\x64\141\x20\161\151\163\x71\141"];
        xqgHv:
        if (str_ends_with($questionText, "\x3a")) {
            goto ZU0R3;
        }
        return ["\166\x61\154\151\144" => false, "\x6d\x65\x73\163\x61\x67\x65" => "\x53\141\166\x6f\154\40\x23{$questionNumber}\40\133\123\105\121\x55\105\116\103\x45\135\x3a\40\123\x61\166\x6f\x6c\x20\155\x61\164\x6e\151\40\x6f\170\x69\x72\x69\144\141\40\x27\x3a\x27\40\x62\157\47\x6c\x69\163\150\151\x20\x6b\145\x72\141\x6b"];
        ZU0R3:
        if (!empty($question["\x61\x6e\x73\x77\x65\x72\x73"])) {
            goto y2CaP;
        }
        return ["\x76\141\x6c\151\x64" => false, "\x6d\145\163\x73\x61\147\145" => "\123\x61\x76\157\154\40\43{$questionNumber}\40\x5b\123\x45\x51\x55\105\116\x43\105\135\x3a\40\112\x61\x76\157\x62\x20\x65\154\145\x6d\x65\x6e\x74\x6c\141\x72\x69\40\x74\157\160\x69\154\x6d\x61\x64\x69"];
        y2CaP:
        if (!(count($question["\141\x6e\163\x77\145\x72\x73"]) < 2)) {
            goto f_wud;
        }
        return ["\x76\x61\x6c\151\144" => false, "\x6d\145\x73\x73\x61\x67\145" => "\123\x61\x76\157\x6c\40\43{$questionNumber}\x20\133\123\x45\x51\x55\105\x4e\x43\x45\x5d\72\40\x4b\x61\x6d\151\144\x61\x20\x32\40\x74\141\x20\x65\154\x65\x6d\145\156\164\x20\142\x6f\x27\154\x69\x73\150\151\x20\x6b\x65\162\141\153\56\40\x54\x6f\x70\151\154\x67\141\x6e\x3a\x20" . count($question["\x61\156\163\x77\145\x72\163"])];
        f_wud:
        if (!(count($question["\141\x6e\163\x77\145\162\163"]) > 10)) {
            goto KFyvv;
        }
        return ["\166\141\154\x69\x64" => false, "\155\x65\x73\x73\141\x67\145" => "\123\141\x76\x6f\x6c\40\x23{$questionNumber}\40\133\123\105\121\x55\x45\116\x43\x45\x5d\x3a\x20\105\154\x65\x6d\145\x6e\164\154\x61\162\x20\x73\157\x6e\x69\x20\61\x30\x20\x74\141\144\x61\156\40\157\163\x68\155\x61\163\154\151\x67\x69\40\x6b\x65\x72\x61\153\56\40\124\157\160\151\154\x67\x61\x6e\x3a\x20" . count($question["\x61\156\163\167\x65\x72\x73"])];
        KFyvv:
        foreach ($question["\141\x6e\163\x77\145\x72\163"] as $index => $answer) {
            if (isset($answer["\x6f\x72\144\x65\162"])) {
                goto Yxaqn;
            }
            return ["\x76\141\154\x69\144" => false, "\x6d\145\163\x73\141\x67\x65" => "\123\141\x76\157\x6c\40\x23{$questionNumber}\x20\x5b\x53\x45\x51\x55\x45\x4e\x43\105\x5d\72\40\105\x6c\x65\x6d\145\156\164\40\43" . ($index + 1) . "\40\x75\x63\150\x75\x6e\40\47\157\162\144\x65\162\x27\x20\x74\x6f\160\151\154\155\141\144\151"];
            Yxaqn:
            if (!(!is_numeric($answer["\157\x72\144\x65\162"]) || $answer["\157\162\144\145\162"] < 1)) {
                goto dw1_L;
            }
            return ["\166\141\154\x69\x64" => false, "\155\x65\163\x73\141\x67\145" => "\123\141\166\x6f\x6c\40\x23{$questionNumber}\x20\133\123\x45\121\125\105\x4e\103\105\x5d\72\40\105\x6c\145\155\x65\x6e\164\40\43" . ($index + 1) . "\x20\165\x63\150\165\x6e\40\x6e\157\x74\157\x27\147\x27\x72\151\40\47\x6f\x72\144\x65\x72\x27\40\161\151\171\x6d\x61\x74\x69\72\40{$answer["\157\x72\x64\x65\162"]}"];
            dw1_L:
            cvnYc:
        }
        pUA0j:
        foreach ($question["\141\x6e\x73\167\x65\162\x73"] as $index => $answer) {
            if (!empty($answer["\x74\x65\x78\164"])) {
                goto iVYZK;
            }
            return ["\x76\141\154\151\144" => false, "\x6d\x65\x73\163\x61\147\145" => "\x53\x61\x76\x6f\154\40\43{$questionNumber}\40\133\x53\x45\121\125\105\x4e\103\x45\135\x3a\40\105\x6c\x65\155\145\156\164\x20\x23" . ($index + 1) . "\40\155\141\x74\x6e\x69\40\x62\157\47\x73\x68"];
            iVYZK:
            $cleanText = trim(strip_tags($answer["\164\x65\170\x74"]));
            if (!empty($cleanText)) {
                goto UkYNh;
            }
            return ["\166\141\x6c\151\x64" => false, "\155\145\x73\x73\141\147\x65" => "\x53\141\166\157\154\x20\43{$questionNumber}\40\133\x53\105\121\125\x45\116\103\x45\135\x3a\x20\x45\x6c\145\155\x65\156\x74\40\x23" . ($index + 1) . "\40\155\x61\164\156\x69\x20\142\x6f\x27\x73\x68\x20\x28\x48\x54\x4d\114\40\164\145\x67\154\x61\162\144\141\x6e\40\164\157\172\x61\154\141\156\147\x61\156\144\141\156\40\153\x65\x79\151\156\51"];
            UkYNh:
            if (!(strlen($cleanText) < 2)) {
                goto nBjwl;
            }
            return ["\166\141\154\x69\x64" => false, "\155\145\163\163\141\147\x65" => "\x53\x61\166\x6f\154\40\x23{$questionNumber}\x20\133\x53\x45\x51\x55\x45\x4e\x43\x45\135\72\x20\x45\154\x65\155\x65\x6e\164\40\43" . ($index + 1) . "\40\155\x61\x74\156\x69\x20\x6a\165\144\141\x20\x71\x69\x73\x71\141"];
            nBjwl:
            KvOl0:
        }
        rHVO9:
        $orders = array_column($question["\141\x6e\163\x77\x65\x72\163"], "\157\162\x64\x65\162");
        $originalOrders = $orders;
        sort($orders);
        $expectedCount = count($orders);
        $i = 1;
        fxKiS:
        if (!($i <= $expectedCount)) {
            goto MkF4Y;
        }
        if (in_array($i, $orders)) {
            goto WIkcu;
        }
        return ["\x76\141\x6c\151\144" => false, "\155\x65\163\x73\141\147\145" => "\x53\x61\x76\x6f\x6c\x20\43{$questionNumber}\40\x5b\x53\x45\x51\125\105\116\103\x45\135\72\40{$i}\x20\162\141\x71\x61\155\151\40\x6a\x61\x76\157\142\x64\x61\x20\171\157\x27\x71\56\x20\113\165\x74\x69\154\x67\141\156\72\40\133\x31\x2c\40\x32\54\40\63\54\x20\x2e\x2e\56\x2c\x20{$expectedCount}\x5d\x2e\40\x54\x6f\160\151\154\147\141\x6e\x3a\40\x5b" . implode("\54\40", $originalOrders) . "\135"];
        WIkcu:
        prtLB:
        $i++;
        goto fxKiS;
        MkF4Y:
        if (!(count($orders) !== count(array_unique($orders)))) {
            goto DON2O;
        }
        $duplicates = array_diff_assoc($orders, array_unique($orders));
        return ["\x76\141\154\151\x64" => false, "\155\x65\163\x73\x61\x67\x65" => "\123\141\x76\x6f\x6c\40\x23{$questionNumber}\x20\133\x53\x45\x51\x55\105\x4e\x43\x45\135\72\40\x54\x61\x6b\162\x6f\162\154\141\156\x75\x76\143\150\x69\x20\x72\141\x71\x61\155\154\x61\162\40\155\x61\166\152\165\x64\x3a\40\133" . implode("\54\x20", array_unique($duplicates)) . "\135"];
        DON2O:
        $maxOrder = max($orders);
        if (!($maxOrder !== $expectedCount)) {
            goto lhS2m;
        }
        return ["\x76\x61\154\x69\144" => false, "\x6d\x65\163\163\x61\x67\145" => "\123\x61\166\x6f\154\40\x23{$questionNumber}\40\x5b\x53\x45\x51\x55\105\116\103\x45\135\x3a\40\117\x72\144\145\162\x20\x72\141\161\141\x6d\x6c\x61\162\x69\x20\x65\154\145\155\145\156\164\154\x61\162\40\x73\157\156\x69\147\141\x20\x6d\x6f\x73\40\153\145\x6c\x6d\x61\171\144\x69\x2e\40\105\x6c\x65\x6d\145\x6e\164\x6c\141\x72\x20\163\157\156\151\72\x20{$expectedCount}\x2c\40\155\141\153\x73\151\155\141\154\x20\157\x72\144\x65\162\72\x20{$maxOrder}"];
        lhS2m:
        foreach ($question["\141\x6e\x73\x77\x65\x72\x73"] as $index => $answer) {
            if (isset($answer["\157\x72\151\x67\x69\x6e\141\154\137\x74\x65\170\x74"])) {
                goto uyHn8;
            }
            return ["\166\141\154\151\144" => false, "\155\x65\x73\x73\x61\x67\145" => "\x53\x61\166\x6f\x6c\x20\x23{$questionNumber}\40\x5b\123\105\121\125\x45\116\x43\x45\135\x3a\40\105\154\145\x6d\x65\156\x74\x20\43" . ($index + 1) . "\40\165\143\150\x75\x6e\40\x27\157\x72\151\x67\151\x6e\x61\154\137\x74\x65\x78\164\x27\40\x74\x6f\x70\151\154\x6d\141\x64\151"];
            uyHn8:
            eMNGQ:
        }
        JsGKs:
        foreach ($question["\x61\x6e\163\x77\x65\162\x73"] as $index => $answer) {
            $originalText = trim($answer["\157\162\x69\x67\x69\156\x61\x6c\x5f\164\x65\x78\x74"]);
            if (preg_match("\x2f\x5e\134\x64\53\134\51\134\x73\x2b\56\x2b\57\165", $originalText)) {
                goto uIAmj;
            }
            return ["\x76\141\154\x69\x64" => false, "\155\145\163\163\x61\x67\145" => "\x53\141\166\x6f\154\x20\x23{$questionNumber}\x20\x5b\x53\105\121\x55\105\116\103\x45\135\x3a\40\105\154\145\155\x65\156\x74\40\x23" . ($index + 1) . "\40\146\157\162\155\x61\x74\151\40\x6e\x6f\164\x6f\47\147\x27\x72\x69\56\40\x4b\165\x74\x69\x6c\x67\141\x6e\72\40\47\x4e\x29\x20\x74\x65\x78\164\x27\56\x20\124\157\160\x69\x6c\x67\141\156\x3a\x20\47{$originalText}\x27"];
            uIAmj:
            m0EpZ:
        }
        EfVd6:
        $texts = [];
        foreach ($question["\x61\x6e\x73\x77\145\162\x73"] as $index => $answer) {
            $normalizedText = mb_strtolower(trim(strip_tags($answer["\164\x65\x78\x74"])));
            if (!in_array($normalizedText, $texts)) {
                goto asgSI;
            }
            return ["\166\x61\x6c\151\x64" => false, "\x6d\x65\163\163\141\147\x65" => "\x53\141\166\x6f\154\x20\x23{$questionNumber}\40\x5b\123\105\121\x55\x45\116\103\x45\x5d\x3a\40\124\141\x6b\x72\157\162\x69\x79\40\145\x6c\x65\x6d\145\x6e\164\40\x6d\x61\164\156\151\40\164\157\160\x69\154\144\x69\72\x20\47{$answer["\x74\x65\x78\x74"]}\47"];
            asgSI:
            $texts[] = $normalizedText;
            eOF1h:
        }
        Kyey5:
        foreach ($question["\x61\156\x73\167\145\x72\x73"] as $index => $answer) {
            if (!(!isset($answer["\x69\x73\137\143\x6f\x72\x72\145\143\x74"]) || $answer["\x69\x73\x5f\x63\x6f\162\162\x65\143\x74"] !== true)) {
                goto fizkX;
            }
            return ["\x76\141\x6c\x69\144" => false, "\x6d\x65\163\163\x61\x67\x65" => "\x53\x61\166\x6f\154\x20\43{$questionNumber}\x20\x5b\x53\x45\x51\125\x45\x4e\103\x45\x5d\72\40\105\154\145\155\x65\x6e\x74\x20\x23" . ($index + 1) . "\40\x75\x63\150\165\x6e\40\x27\x69\163\x5f\143\x6f\x72\x72\x65\x63\164\x27\40\164\x72\165\x65\x20\142\x6f\47\x6c\151\x73\150\151\x20\153\145\x72\x61\153"];
            fizkX:
            Mx9aQ:
        }
        zQrrt:
        return ["\166\x61\x6c\151\144" => true, "\x6d\x65\163\163\x61\147\145" => ''];
    }
    public function getType(): string
    {
        return "\163\145\161\165\x65\156\143\145";
    }
}

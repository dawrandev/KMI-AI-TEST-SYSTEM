<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport;

use Illuminate\Support\Facades\Log;

class DocumentProcessor
{
    protected string $documentText = '';
    protected array $extractedImages = [];
    public function extractContentAsHtml(string $docxPath, string $tempDir): string
    {
        $pandocCheck = shell_exec("\160\141\x6e\144\x6f\143\x20\x2d\55\166\x65\162\x73\151\157\156\40\x32\x3e\46\61");
        if (!(empty($pandocCheck) || stripos($pandocCheck, "\160\141\x6e\x64\x6f\x63") === false)) {
            goto Wg87S;
        }
        throw new \Exception("\120\x61\x6e\x64\157\143\x20\157\x27\x72\x6e\x61\164\151\x6c\155\141\147\x61\x6e\56");
        Wg87S:
        if (file_exists($tempDir)) {
            goto y4Rjf;
        }
        mkdir($tempDir, 0755, true);
        y4Rjf:
        $mediaDir = $tempDir . "\x2f\x6d\x65\x64\x69\x61\x5f" . uniqid();
        if (file_exists($mediaDir)) {
            goto Zqaf3;
        }
        mkdir($mediaDir, 0755, true);
        Zqaf3:
        $tempHtml = $tempDir . "\57\143\157\x6e\164\x65\156\x74\137" . uniqid() . "\x2e\x68\164\155\x6c";
        $docxPathEscaped = "\42" . str_replace("\x22", "\x22\x22", $docxPath) . "\42";
        $htmlPathEscaped = "\x22" . str_replace("\42", "\x22\42", $tempHtml) . "\x22";
        $pandoc = $this->getPandocPath();
        $command = "{$pandoc}\40{$docxPathEscaped}\40\x2d\x66\40\x64\x6f\x63\x78\x20\x2d\164\40\150\x74\x6d\x6c\x20\x2d\55\x6d\x61\x74\x68\x6d\x6c\x20\55\x2d\x77\162\x61\160\x3d\x6e\x6f\156\x65\40\x2d\x2d\x65\x78\x74\x72\141\143\x74\55\155\145\144\x69\141\75\42{$mediaDir}\x22\40\x2d\157\x20{$htmlPathEscaped}\40\62\76\x26\x31";
        $output = shell_exec($command);
        if (file_exists($tempHtml)) {
            goto L132j;
        }
        throw new \Exception("\x50\141\x6e\144\x6f\x63\x20\x48\x54\115\114\40\171\141\162\x61\x74\151\x73\150\144\141\40\x78\141\x74\x6f\154\x69\153\x3a\x20" . $output);
        L132j:
        $this->documentText = file_get_contents($tempHtml);
        if (!empty($this->documentText)) {
            goto hTlAL;
        }
        throw new \Exception("\110\x54\x4d\114\x20\146\x61\x79\x6c\x20\142\157\47\x73\x68\x2e");
        hTlAL:
        $this->processExtractedMedia($mediaDir);
        @unlink($tempHtml);
        $this->deleteDirectory($mediaDir);
        return $this->documentText;
    }
    protected function cleanLaTeXFormat(string $html): string
    {
        if (!(substr_count($html, "\x3c\x6d\x61\164\x68") > 0)) {
            goto oWrby;
        }
        $html = preg_replace("\57\134\134\134\50\56\x2a\77\134\x5c\134\51\57\x73", '', $html);
        $html = preg_replace("\57\134\x5c\x5c\x5b\x2e\52\77\x5c\x5c\x5c\135\57\163", '', $html);
        oWrby:
        return $html;
    }
    protected function getPandocPath(): string
    {
        $path = env("\x50\101\x4e\104\117\x43\137\120\x41\124\110", "\160\x61\156\x64\x6f\x63");
        return "\x22" . str_replace("\x22", "\42\x22", $path) . "\x22";
    }
    protected function processExtractedMedia(string $mediaDir): void
    {
        $mediaPath = $mediaDir . "\57\x6d\x65\x64\x69\141";
        if (!(!file_exists($mediaPath) || !is_dir($mediaPath))) {
            goto kFH6x;
        }
        return;
        kFH6x:
        $files = scandir($mediaPath);
        foreach ($files as $file) {
            if (!($file === "\x2e" || $file === "\x2e\56")) {
                goto GyXa9;
            }
            goto KQmmW;
            GyXa9:
            $sourcePath = $mediaPath . "\57" . $file;
            if (is_file($sourcePath)) {
                goto pB8Dg;
            }
            goto KQmmW;
            pB8Dg:
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            $fileName = "\161\165\145\163\164\151\x6f\156\137" . time() . "\x5f" . uniqid() . "\56" . $extension;
            $destinationPath = public_path("\x73\164\157\162\x61\147\145\x2f\161\165\145\x73\164\151\x6f\156\x73\57" . $fileName);
            $directory = public_path("\x73\x74\x6f\162\x61\x67\145\x2f\x71\165\145\163\164\x69\x6f\156\x73");
            if (file_exists($directory)) {
                goto RqmGR;
            }
            mkdir($directory, 0755, true);
            RqmGR:
            if (!copy($sourcePath, $destinationPath)) {
                goto r22fK;
            }
            $this->documentText = preg_replace("\x2f\74\x69\155\x67\133\136\76\135\x2a\x73\162\x63\75\x22\133\136\42\x5d\x2a" . preg_quote($file, "\x2f") . "\42\133\x5e\76\135\52\76\57\151", "\74\x69\155\147\x20\x64\x61\x74\141\55\151\155\141\147\145\75\x22" . $fileName . "\x22\x3e", $this->documentText);
            r22fK:
            KQmmW:
        }
        aLP_G:
    }
    public function extractImagesFromDocx(string $docxPath): array
    {
        $images = [];
        try {
            $zip = new \ZipArchive();
            if (!($zip->open($docxPath) === true)) {
                goto OKXgL;
            }
            $i = 0;
            daYER:
            if (!($i < $zip->numFiles)) {
                goto NUa30;
            }
            $filename = $zip->getNameIndex($i);
            if (!(strpos($filename, "\x77\157\162\144\x2f\155\x65\144\x69\141\x2f") === 0)) {
                goto Ul31j;
            }
            $imageData = $zip->getFromIndex($i);
            if (!($imageData !== false)) {
                goto ZjsSK;
            }
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $images[] = ["\144\x61\164\141" => $imageData, "\x65\x78\164\x65\156\163\x69\157\156" => $extension, "\x6f\x72\x69\147\151\x6e\x61\154\x5f\156\x61\x6d\145" => basename($filename)];
            ZjsSK:
            Ul31j:
            PsjwN:
            $i++;
            goto daYER;
            NUa30:
            $zip->close();
            OKXgL:
        } catch (\Exception $e) {
            Log::error("\x49\155\141\147\x65\x20\x65\170\x74\162\141\143\164\151\x6f\156\x20\x65\x72\x72\x6f\162\72\x20" . $e->getMessage());
        }
        return $images;
    }
    public function extractLinesFromDom(\DOMNode $node): array
    {
        $lines = [];
        $currentLine = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                goto T5NsA;
            }
            if ($child->nodeType === XML_ELEMENT_NODE) {
                goto utC3e;
            }
            goto X8niq;
            T5NsA:
            $text = $child->textContent;
            $textLines = explode("\xa", $text);
            foreach ($textLines as $i => $textLine) {
                if (!($i > 0 && !empty($currentLine))) {
                    goto xLc7E;
                }
                $lines[] = $currentLine;
                $currentLine = '';
                xLc7E:
                $currentLine .= $textLine;
                z0Tem:
            }
            uNAW8:
            goto X8niq;
            utC3e:
            if ($child->nodeName === "\x69\155\147") {
                goto pglMJ;
            }
            if ($child->nodeName === "\155\141\x74\150") {
                goto ACwFe;
            }
            if ($child->nodeName === "\x73\x70\x61\156" && ($child->getAttribute("\143\x6c\x61\163\163") === "\x6d\x61\x74\150\x20\x64\151\163\160\154\x61\x79" || $child->getAttribute("\143\154\x61\163\x73") === "\155\141\164\x68\40\x69\x6e\154\151\156\x65")) {
                goto ft9Jh;
            }
            if (in_array($child->nodeName, ["\x70", "\144\151\166", "\142\162"])) {
                goto CWo5I;
            }
            if (in_array($child->nodeName, ["\x73\165\160", "\x73\165\142", "\163\164\162\x6f\156\147", "\145\155", "\151", "\x62"])) {
                goto zcLi2;
            }
            $inlineHtml = $child->ownerDocument->saveHTML($child);
            $currentLine .= $inlineHtml;
            goto rjdUH;
            pglMJ:
            $imgHtml = $child->ownerDocument->saveHTML($child);
            $currentLine .= $imgHtml;
            goto rjdUH;
            ACwFe:
            $mathHtml = $child->ownerDocument->saveHTML($child);
            $currentLine .= $mathHtml;
            goto rjdUH;
            ft9Jh:
            $spanHtml = $child->ownerDocument->saveHTML($child);
            $currentLine .= $spanHtml;
            goto rjdUH;
            CWo5I:
            if (empty($currentLine)) {
                goto aSEdW;
            }
            $lines[] = $currentLine;
            $currentLine = '';
            aSEdW:
            $childLines = $this->extractLinesFromDom($child);
            $lines = array_merge($lines, $childLines);
            goto rjdUH;
            zcLi2:
            $inlineHtml = $child->ownerDocument->saveHTML($child);
            $currentLine .= $inlineHtml;
            rjdUH:
            X8niq:
            auAP1:
        }
        gEYms:
        if (empty($currentLine)) {
            goto ZP02o;
        }
        $lines[] = $currentLine;
        ZP02o:
        return $lines;
    }
    protected function deleteDirectory(string $dir): void
    {
        if (file_exists($dir)) {
            goto NUnlm;
        }
        return;
        NUnlm:
        $files = array_diff(scandir($dir), ["\x2e", "\56\56"]);
        foreach ($files as $file) {
            $path = $dir . "\x2f" . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
            DBg76:
        }
        zjIyl:
        rmdir($dir);
    }
}

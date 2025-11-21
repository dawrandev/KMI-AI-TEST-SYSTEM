<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:02              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Services\Admin\QuestionImport\Parsers;

interface ParserInterface
{
    public function canParse(string $line, array $context): bool;
    public function parse(string $line, array &$currentQuestion, array &$context): void;
    public function getType(): string;
    public function finalizeQuestion(array $question, array $context): array;
}

<?php


namespace App\Services\Admin\QuestionImport\Parsers;

interface ParserInterface
{
    public function canParse(string $line, array $context): bool;
    public function parse(string $line, array &$currentQuestion, array &$context): void;
    public function getType(): string;
    public function finalizeQuestion(array $question, array $context): array;
}

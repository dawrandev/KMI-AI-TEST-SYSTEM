<?php

namespace App\Services\Admin\QuestionImport\Validators;

interface ValidatorInterface
{
    public function validate(array $question): array;
    public function getType(): string;
}

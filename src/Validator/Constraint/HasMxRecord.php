<?php
// src/Validator/Constraint/HasMxRecord.php

namespace App\Validator\Constraint;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
class HasMxRecord extends Constraint
{
    public string $message = 'The domain "{{ domain }}" does not appear to accept email (no MX records found).';

    public function validatedBy(): string
    {
        return HasMxRecordValidator::class;
    }
}
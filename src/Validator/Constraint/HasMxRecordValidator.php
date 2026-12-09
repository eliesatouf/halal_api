<?php
// src/Validator/Constraint/HasMxRecordValidator.php

namespace App\Validator\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class HasMxRecordValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof HasMxRecord) {
            throw new UnexpectedTypeException($constraint, HasMxRecord::class);
        }

        if ($value === null || $value === '') {
            return; // NotBlank handles this
        }

        if (!is_string($value)) {
            throw new UnexpectedTypeException($value, 'string');
        }

        $atPos = strrpos($value, '@');
        if ($atPos === false) {
            return; // Email format handled by Assert\Email
        }

        $domain = strtolower(substr($value, $atPos + 1));

        if ($domain === '' || str_contains($domain, '..') || !str_contains($domain, '.')) {
            return; // Malformed — Assert\Email handles it
        }

        // Fast native DNS lookup
        $mxHosts = [];
        $weights = [];
        $hasMx = @getmxrr($domain, $mxHosts, $weights);

        if ($hasMx && count($mxHosts) > 0) {
            return; // ✅ Valid
        }

        // RFC 5321 fallback: if no MX, check A record
        $aRecord = @gethostbyname($domain);

        if ($aRecord !== $domain && filter_var($aRecord, FILTER_VALIDATE_IP)) {
            return; // ✅ Has A record — email delivery will fall back
        }

        // ❌ No MX and no A record → reject
        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ domain }}', $domain)
            ->addViolation();
    }
}
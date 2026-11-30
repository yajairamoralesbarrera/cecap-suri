<?php

namespace App\Rules;

use App\Models\InstitutionSetting;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class InstitutionalEmailDomain implements ValidationRule
{
    public function __construct(private ?string $expectedDomain = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));
        $domain = strtolower(trim($this->expectedDomain ?: InstitutionSetting::current()->staffEmailDomain()));
        $domain = ltrim($domain, '@');

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $fail("Ingrese un correo institucional válido con el dominio @{$domain}.");

            return;
        }

        $parts = explode('@', $email);
        if (count($parts) !== 2 || $parts[1] !== $domain) {
            $fail("El correo institucional de colaboradores, administrativos y profesores debe pertenecer al dominio @{$domain}.");
        }
    }
}

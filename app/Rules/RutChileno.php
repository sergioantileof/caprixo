<?php

namespace App\Rules;

use App\Services\RutService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class RutChileno implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! RutService::esValido($value)) {
            $fail('El RUT no es válido. Revisa el número y el dígito verificador.');
        }
    }
}

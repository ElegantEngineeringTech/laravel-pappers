<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Rules;

use Closure;
use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidSirenNumber implements ValidationRule
{
    /**
     * @param  bool  $luhn  Whether the SIREN number must pass the Luhn check.
     * @param  bool  $found  Whether the SIREN number must exist in the database.
     * @param  bool  $active  Whether the SIREN number must correspond to an active entity.
     */
    public function __construct(
        public bool $luhn = true,
        public bool $found = true,
        public bool $active = true,
    ) {
        //
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {

        if (! is_string($value) && ! is_int($value)) {
            $fail('pappers::validation.siren_format')->translate();

            return;
        }

        $value = (string) $value;

        if (! ctype_digit($value)) {
            $fail('pappers::validation.siren_format')->translate();

            return;
        }

        if (mb_strlen($value) !== 9) {
            $fail('pappers::validation.siren_length')->translate();

            return;
        }

        if (
            $this->luhn &&
            ! ValidLuhnSirenNumber::check($value)
        ) {
            $fail('pappers::validation.siren_luhn')->translate();

            return;
        }

        if (
            $this->found === false &&
            $this->active === false
        ) {
            return;
        }

        $response = Pappers::france()->send(new EntrepriseRequest(
            numero_entreprise: $value,
        ));

        if ($response->status() === 404) {
            $fail('pappers::validation.siren')->translate();

            return;
        }

        // Any other error (invalid key, no credits left, rate limit, outage) says nothing about the number.
        $response->throw();

        if ($this->active === false) {
            return;
        }

        $statut = $response->json('statut');

        if ($statut === 'inactif') {
            $fail('pappers::validation.siren_active')->translate();

            return;
        }
    }
}

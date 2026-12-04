<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Rules;

use Closure;
use Elegantly\Pappers\Facades\Pappers;
use Elegantly\Pappers\Integrations\France\Requests\EntrepriseEtablissementsRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidSiretNumber implements ValidationRule
{
    /**
     * @param  bool  $luhn  Whether the SIREN part of the SIRET number must pass the Luhn check.
     * @param  bool  $found  Whether the establishment must exist in the database.
     * @param  bool  $active  Whether the establishment must be active.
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
            $fail('pappers::validation.siret_format')->translate();

            return;
        }

        $siret = (string) $value;

        if (! ctype_digit($siret)) {
            $fail('pappers::validation.siret_format')->translate();

            return;
        }

        if (mb_strlen($siret) !== 14) {
            $fail('pappers::validation.siret_length')->translate();

            return;
        }

        $siren = mb_substr($siret, 0, 9);

        if (
            $this->luhn &&
            ! ValidLuhnSirenNumber::check($siren)
        ) {
            $fail('pappers::validation.siret_luhn')->translate();

            return;
        }

        if (
            $this->found === false &&
            $this->active === false
        ) {
            return;
        }

        $response = Pappers::france()->send(new EntrepriseEtablissementsRequest(
            numero_entreprise: $siren,
            numero: $siret,
        ));

        if ($response->status() === 404) {
            $fail('pappers::validation.siret')->translate();

            return;
        }

        // Any other error (invalid key, no credits left, rate limit, outage) says nothing about the number.
        $response->throw();

        $etablissement = $response->json('resultats.0');

        if (! is_array($etablissement)) {
            $fail('pappers::validation.siret')->translate();

            return;
        }

        if ($this->active === false) {
            return;
        }

        $statut = $etablissement['statut'] ?? null;

        if ($statut === 'inactif') {
            $fail('pappers::validation.siret_active')->translate();

            return;
        }
    }
}

<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Enums;

/**
 * Documents of `GET /entreprise/{code_pays}/{numero_entreprise}/document/{type}`.
 * Only `ExtraitPappers` is available in every country, the others are for FR only.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Document
 */
enum TypeDocument: string
{
    case ExtraitPappers = 'extrait_pappers';
    case RapportFinancier = 'rapport_financier';
    case RapportFinancierAfdcc = 'rapport_financier_afdcc';
    case RapportNonFinancier = 'rapport_non_financier';
    case DeclarationBeneficiairesEffectifs = 'declaration_beneficiaires_effectifs';
    case AvisSituationInsee = 'avis_situation_insee';
    case ExtraitRne = 'extrait_rne';
    case Statuts = 'statuts';
}

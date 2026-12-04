<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\France\Enums;

/**
 * Additional fields (`champs_supplementaires`) of `GET /entreprise/{code_pays}/{numero_entreprise}`.
 * Collections are only returned when requested. Costs below are per response, in credits.
 *
 * @see https://www.pappers.fr/api/documentation/v3#tag/Champs-supplementaires
 */
enum ChampSupplementaire: string
{
    // Free
    case Dirigeants = 'dirigeants';
    case BeneficiairesEffectifs = 'beneficiaires_effectifs'; // Requires an authorization, 403 otherwise
    case Etablissements = 'etablissements';
    case Documents = 'documents';
    case InscriptionsRegistre = 'inscriptions_registre';
    case ClotureExercice = 'cloture_exercice';
    case ProceduresCollectives = 'procedures_collectives';

    // Charged only when not empty
    case Publications = 'publications'; // 0.2
    case Comptes = 'comptes'; // 0.3, consolidated accounts included
    case NumerosTvaValidite = 'numeros_tva.validite'; // 0.5
    case PersonnePolitiquementExposee = 'personne_politiquement_exposee'; // 1
    case EntreprisesDirigees = 'entreprises_dirigees'; // 1
    case ContactsSitesInternet = 'contacts.sites_internet'; // 1
    case Sanctions = 'sanctions'; // 2
    case ContactsEmails = 'contacts.emails'; // 3
    case ContactsTelephones = 'contacts.telephones'; // 3
    case ContactsEmailsRecommandes = 'contacts.emails_recommandes'; // 3
    case ContentieuxJuridiques = 'contentieux_juridiques'; // 5
    case ScoringFinancierAfdccV1 = 'scoring.financier_afdcc_v1'; // 10
    case ScoringFinancierV1 = 'scoring.financier_v1'; // 10
    case ScoringNonFinancierV1 = 'scoring.non_financier_v1'; // 10
    case Filiales = 'filiales'; // 10
    case Actionnaires = 'actionnaires'; // 30
}

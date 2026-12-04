<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Enums;

/**
 * Documents of `GET /company/{country_code}/{company_number}/document/{type}`.
 * Only `PappersExtract` is available in every country, the others are for FR only.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Document
 */
enum DocumentType: string
{
    case PappersExtract = 'pappers_extract';
    case FinancialReport = 'financial_report';
    case AfdccFinancialReport = 'afdcc_financial_report';
    case NonFinancialReport = 'non_financial_report';
    case UltimateBeneficialOwnersDeclaration = 'ultimate_beneficial_owners_declaration';
    case InseeStatusNotice = 'insee_status_notice';
    case RneExtract = 'rne_extract';
    case Statutes = 'statutes';
}

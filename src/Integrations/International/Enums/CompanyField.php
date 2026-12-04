<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\International\Enums;

/**
 * Additional fields of `GET /company/{country_code}/{company_number}`.
 * Some of them cost extra credits.
 *
 * @see https://www.pappers.in/api/documentation/v3#tag/Additional-fields
 */
enum CompanyField: string
{
    case Officers = 'officers';
    case UltimateBeneficialOwners = 'ultimate_beneficial_owners';
    case Shareholders = 'shareholders';
    case Documents = 'documents';
    case Publications = 'publications';
    case Establishments = 'establishments';
    case Sanctions = 'sanctions';
    case PoliticallyExposedPerson = 'politically_exposed_person';
    case ManagedCompanies = 'managed_companies';
    case Subsidiaries = 'subsidiaries';
    case FiscalYearEnd = 'fiscal_year_end';
    case LegalCases = 'legal_cases';
    case ScoringAfdccFinancialV1 = 'scoring.afdcc_financial_v1';
    case ScoringFinancialV1 = 'scoring.financial_v1';
    case ScoringNonFinancialV1 = 'scoring.non_financial_v1';
    case Registrations = 'registrations';
    case VatNumbersValidity = 'vat_numbers.validity';
    case FinancialStatements = 'financial_statements';
    case ContactsEmails = 'contacts.emails';
    case ContactsPhones = 'contacts.phones';
    case ContactsWebsites = 'contacts.websites';
    case ContactsRegisteredEmails = 'contacts.registered_emails';
}

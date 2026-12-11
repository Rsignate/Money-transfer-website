<?php
// Supported destination countries with DEMO exchange rates (USD -> local currency).
// These rates are fixed sample values for display only. They are NOT live rates.
function countries(): array {
    return [
        'US' => ['United States',  'USD', 1.00],
        'GB' => ['United Kingdom', 'GBP', 0.79],
        'FR' => ['France',         'EUR', 0.92],
        'DE' => ['Germany',        'EUR', 0.92],
        'CA' => ['Canada',         'CAD', 1.36],
        'MX' => ['Mexico',         'MXN', 17.00],
        'MA' => ['Morocco',        'MAD', 10.00],
        'SN' => ['Senegal',        'XOF', 605.00],
        'ML' => ['Mali',           'XOF', 605.00],
        'CI' => ['Cote d\'Ivoire', 'XOF', 605.00],
        'GN' => ['Guinea',         'GNF', 8600.00],
        'GH' => ['Ghana',          'GHS', 15.00],
        'NG' => ['Nigeria',        'NGN', 1500.00],
        'IN' => ['India',          'INR', 83.00],
        'CN' => ['China',          'CNY', 7.20],
        'AF' => ['Afghanistan',    'AFN', 70.00],
        'AL' => ['Albania',        'ALL', 95.00],
    ];
}

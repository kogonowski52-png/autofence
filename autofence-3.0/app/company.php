<?php
declare(strict_types=1);

const COMPANY_DEFAULTS = [
    'company_name'=>'AutoFence',
    'phone'=>'882 554 173',
    'email'=>'biuro@autofence.pl',
    'service_radius'=>100,
    'contact_widget'=>true,
    'contact_widget_label'=>'Zadzwoń do nas',
    'contact_widget_actions'=>true,
];

function companyPhoneUri(string $number): string
{
    $digits = preg_replace('/[^0-9]/','',$number);
    if (str_starts_with($digits,'00')) return '+'.substr($digits,2);
    if (str_starts_with($number,'+')) return '+'.$digits;
    if (strlen($digits) === 9) return '+48'.$digits;
    return $digits;
}

function companySettings(array $config, array $saved = []): array
{
    $effective = COMPANY_DEFAULTS;
    foreach ([$config,$saved] as $source) {
        foreach (array_keys(COMPANY_DEFAULTS) as $key) {
            if (isset($source[$key]) && $source[$key] !== '') $effective[$key] = $source[$key];
        }
    }
    return $effective;
}

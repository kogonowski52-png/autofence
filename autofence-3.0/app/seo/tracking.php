<?php
declare(strict_types=1);

function seoAnalyticsSettings(array $config): array
{
    $stored = $config['seo_settings']['analytics'] ?? [];
    $out = [];
    foreach (['ga4'=>'G-[A-Z0-9]{6,20}','gtm'=>'GTM-[A-Z0-9]{4,16}','ads'=>'AW-[0-9]{5,20}','label'=>'[A-Za-z0-9_-]{1,60}'] as $key=>$pattern) {
        $value = $stored[$key] ?? '';
        $out[$key] = is_string($value) && preg_match('/\A'.$pattern.'\z/D',$value) ? $value : '';
    }
    $out['method'] = ($stored['method'] ?? '') === 'gtm' && $out['gtm'] !== '' ? 'gtm' : 'direct';
    return $out;
}

function seoAnalyticsPageAllowed(string $path,array $query): bool
{
    return $path === '/wycena' || $path === '/prywatnosc' || ($path === '/koszyk-wyceny' && !$query)
        || (!seoProtected($path) && !isset($query['projekt']) && !isset($query['pomiar']));
}

function seoAnalyticsRequestTags(array $config,string $path,array $query): array
{
    if (!seoAnalyticsPageAllowed($path,$query)) return [];
    if ($path === '/wycena' || ($path === '/kontakt' && isset($query['wyslano']))) {
        return $query === ['wyslano'=>'1'] ? seoAnalyticsPublic($config) : [];
    }
    foreach ($query as $key=>$value) {
        if (!in_array($key,['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id'],true) ||
            !is_string($value) || !preg_match('/\A[a-z0-9][a-z0-9._-]{0,89}\z/iD',$value)) return [];
    }
    return seoAnalyticsPublic($config);
}

function seoAnalyticsPublic(array $config): array
{
    if (!empty($config['quote_demo']) || !empty($config['catalog_demo'])) return [];
    $settings = seoAnalyticsSettings($config);
    if ($settings['method'] === 'gtm') return ['gtm'=>$settings['gtm']];
    return array_filter(['ga4'=>$settings['ga4'],'ads'=>$settings['label']!==''?$settings['ads']:'','label'=>$settings['ads']!==''?$settings['label']:'']);
}

function seoContentSecurity(array $tags): string
{
    $google = ($tags['ga4'] ?? '') !== '' || ($tags['ads'] ?? '') !== '' || ($tags['gtm'] ?? '') !== '';
    $tagScript = $google ? ' https://www.googletagmanager.com' : '';
    $analytics = $google ? ' https://www.google-analytics.com https://region1.google-analytics.com https://analytics.google.com https://www.googletagmanager.com' : '';
    $ads = $google && (!empty($tags['ads']) || !empty($tags['gtm'])) ? ' https://www.googleadservices.com https://www.google.com https://googleads.g.doubleclick.net https://www.google.pl' : '';
    return "default-src 'self'; img-src 'self' data:$analytics$ads; style-src 'self'; script-src 'self'$tagScript; connect-src 'self'$analytics$ads; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";
}

function seoSaveAnalytics(PDO $db,int $actor,array $post): array
{
    $method = setupText($post,'method');
    if (!in_array($method,['direct','gtm'],true)) throw new DomainException('Wybierz sposób uruchamiania znaczników.');
    $input = ['method'=>$method];
    foreach (['ga4','gtm','ads','label'] as $key) $input[$key] = catalogText($post,$key,60);
    $normalized = seoAnalyticsSettings(['seo_settings'=>['analytics'=>$input]]);
    if ($input !== ['method'=>$normalized['method']]+$normalized || ($input['ads'] === '') !== ($input['label'] === '')) {
        throw new DomainException('Sprawdź identyfikatory Google i podaj parę ID i etykieta konwersji Ads.');
    }
    seoUpdateSettings($db,$actor,static fn(array $settings): array => ['analytics'=>$input]+$settings);
    return ['sekcja'=>'analityka'];
}

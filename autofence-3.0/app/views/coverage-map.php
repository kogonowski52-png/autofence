<?php
$radius = max(1,(int)$config['service_radius']);
$scale = 104 / $radius;
$center = (require __DIR__.'/../seo/towns-geo.php')['lomza'];
$mapPoints = array_filter($towns, static fn(array $entry): bool => $entry['slug'] !== 'lomza'
    && is_numeric($entry['lat'] ?? null) && is_numeric($entry['lon'] ?? null));
?>
<svg class="coverage-map" viewBox="0 0 360 245" role="img" aria-labelledby="coverage-title coverage-desc">
    <title id="coverage-title">Obszar obsługi AutoFence</title>
    <desc id="coverage-desc">Orientacyjny promień <?= $radius ?> kilometrów od centrum Łomży.</desc>
    <rect class="map-background" width="360" height="245" rx="14"/>
    <path class="map-grid" d="M56 20v200m62-200v200m62-200v200m62-200v200m62-200v200M30 43h300m-300 40h300m-300 40h300m-300 40h300m-300 40h300"/>
    <circle class="map-range" cx="180" cy="122" r="104"/>
    <path class="map-axis" d="M180 122h104"/>
    <text class="map-note" x="228" y="115"><?= $radius ?> km</text>
    <text class="map-note" x="315" y="31">↑ N</text>
    <?php foreach ($mapPoints as $point):
        $x = (float)$point['lon'] - $center[1];
        $y = (float)$point['lat'] - $center[0];
        $px = (int)round(180 + $x * 66.7 * $scale);
        $py = (int)round(122 - $y * 111.2 * $scale);
        if ($px < 25 || $px > 335 || $py < 20 || $py > 225) continue;
        ?><circle class="map-place" cx="<?= $px ?>" cy="<?= $py ?>" r="3"><title><?= e($point['name']) ?></title></circle>
    <?php endforeach; ?>
    <circle class="map-center" cx="180" cy="122" r="6"/>
    <text class="map-name" x="180" y="147" text-anchor="middle">Łomża</text>
</svg>

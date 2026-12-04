<?php
declare(strict_types=1);

/** Dimensioned, renderer-independent description of the fence elevation. */
function fenceScene(array $configuration, array $pricing): array
{
    $openings = [];
    foreach (['sliding', 'swing'] as $gate) {
        if ($configuration[$gate]) {
            $openings[] = ['kind' => $gate, 'width' => $configuration[$gate], 'powered' => $configuration['motor'] !== 'none'];
        }
    }
    if ($configuration['wicket']) {
        $openings[] = ['kind' => 'wicket', 'width' => ($configuration['design']['wicket_width'] ?? $pricing['wicket']['width']), 'powered' => false];
    }
    $project=isset($configuration['design'])?studioProperty($configuration,$pricing):null;
    $layout=$project?plannerRuns($project,$pricing):null;
    return [
        'runs'=>$layout['runs']??[],
        'warnings'=>$layout['warnings']??[],
        'boundary'=>$project['points']??[],
        'closed'=>$project['closed']??false,
        'length' => $configuration['length_cm'],
        'height' => $configuration['height'],
        'foundation' => $configuration['foundation'] === 'none' ? 0 : ($configuration['design']['base_height'] ?? $pricing['foundations'][$configuration['foundation']][2]),
        'style' => $pricing['types'][$configuration['type']][2],
        'density' => $pricing['models'][$configuration['type']][$configuration['model']][2],
        'color' => $pricing['colors'][$configuration['color']][1],
        'openings' => $openings,
        'plan' => $layout ? array_column($layout['runs'],'bays') : designPlan($configuration, $pricing),
        'details' => $configuration['design'] ?? [],
        'block_width' => $pricing['design_rates']['block_widths'][$configuration['model']],
        'powered' => $configuration['motor'] !== 'none',

    ];
}

function fenceElevation(array $scene): string
{
    $bottom = 218;
    $foundation = (int)round($scene['foundation'] * 0.53);
    $top = $bottom - $foundation - (int)round($scene['height'] * 0.65);
    $height = $bottom - $foundation - $top;
    $count = min(7, max(1, (int)ceil($scene['length'] / 250)));
    $openings = $scene['openings'];
    $openingTotal = array_sum(array_column($openings, 'width'));
    $openingWidth = $openingTotal > 0 ? (int)max(130, min(440, 720 * $openingTotal / ($openingTotal + $scene['length']))) : 0;
    $spanWidth = (720 - $openingWidth) / $count;
    $color = $scene['color'];
    $density = $scene['density'];
    $style = $scene['style'];
    $segments = [];
    for ($i = 0; $i < $count; $i++) {
        $segments[] = ['kind' => 'span', 'width' => $spanWidth, 'powered' => false];
    }
    $openingSegments = [];
    foreach ($openings as $opening) {
        $openingSegments[] = [
            'kind' => $opening['kind'],
            'width' => $openingWidth * $opening['width'] / $openingTotal,
            'powered' => $opening['powered'],
        ];
    }
    array_splice($segments, (int)ceil($count / 2), 0, $openingSegments);
    if ($scene['details']) {
        $segments = [];
        foreach ($scene['plan'] as $run) {
            $length = 0;
            foreach ($run as $bay) {
                if ($bay['kind'] === 'span') {
                    $length += $bay['cm'];
                    continue;
                }
                if ($length) $segments[] = ['kind'=>'span','width'=>$length*$spanWidth*$count/$scene['length'],'powered'=>false];
                $length = 0;
                $segments[] = [
                    'kind'=>$bay['kind'],'width'=>$openingWidth*$bay['cm']/$openingTotal,
                    'powered'=>$bay['kind']!=='wicket'&&$scene['powered'],
                ];
            }
            if ($length) $segments[] = ['kind'=>'span','width'=>$length*$spanWidth*$count/$scene['length'],'powered'=>false];
        }
    }


    ob_start();
    ?>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 820 290" width="820" height="290" role="img" aria-label="Schemat elewacji ogrodzenia z wybranym wypełnieniem i elementami wjazdu">
        <defs>
            <pattern id="scene-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" fill="none" stroke="#d7dee2" opacity=".6"/></pattern>
        </defs>
        <rect width="820" height="290" fill="#ecf1f3"/>
        <rect width="820" height="290" fill="url(#scene-grid)"/>
        <path d="M0 219h820v71H0z" fill="#e1e6e5"/>
        <path d="M0 218h820" stroke="#98a39f" stroke-width="2"/>
        <path d="M32 <?= $top ?>H18v<?= $height ?>h14m-3-<?= $height ?>h6m-6 <?= $height ?>h6" fill="none" stroke="#a74612" stroke-width="2"/>
        <?php $x = 50; ?>
        <?php foreach ($segments as $segment):
            $left = (int)round($x);
            $x += $segment['width'];
            $right = (int)round($x);
            $width = $right - $left;
            $kind = $segment['kind'];
            $baseY = $kind === 'span' ? $bottom - $foundation : $bottom - 6;
            $fillHeight = $baseY - $top;
        ?>
            <?php if ($kind === 'span' && $foundation): ?>
                <rect x="<?= $left ?>" y="<?= $baseY ?>" width="<?= $width ?>" height="<?= $foundation ?>" fill="<?= $scene['foundation'] > 20 ? '#8a8b86' : '#9da39f' ?>" stroke="#626e68" stroke-width="1"/>
            <?php endif; ?>
            <?php if ($kind === 'span' && in_array($style, ['mesh2d', 'mesh3d'], true)): ?>
                <rect x="<?= $left ?>" y="<?= $top ?>" width="<?= $width ?>" height="<?= $fillHeight ?>" fill="<?= $color ?>" opacity=".13"/>
                <?php for ($column = 1; $column < $density; $column++): $barX = round($left + $column * $width / $density, 1); ?>
                    <path d="M<?= $barX ?> <?= $top ?>V<?= $baseY ?>" stroke="<?= $color ?>" stroke-width="1.6"/>
                <?php endfor; ?>
                <?php for ($row = 0; $row <= 7; $row++): $barY = round($top + $row * $fillHeight / 7, 1); ?>
                    <path d="M<?= $left ?> <?= $barY ?>H<?= $right ?>" stroke="<?= $color ?>" stroke-width="<?= $style === 'mesh3d' && ($row === 1 || $row === 6) ? '4' : '1.8' ?>"/>
                <?php endfor; ?>
            <?php elseif ($kind === 'span' && $style === 'vertical'): ?>
                <path d="M<?= $left ?> <?= $top + 8 ?>H<?= $right ?>m-<?= $width ?> <?= $fillHeight - 16 ?>h<?= $width ?>" stroke="<?= $color ?>" opacity=".8" stroke-width="5"/>
                <?php for ($column = 0; $column < $density; $column++): ?>
                    <rect x="<?= round($left + $column * $width / $density, 2) ?>" y="<?= $top ?>" width="<?= round($width / $density * 0.66, 2) ?>" height="<?= $fillHeight ?>" fill="<?= $color ?>"/>
                <?php endfor; ?>
            <?php elseif ($kind === 'span' && in_array($style, ['concrete', 'block'], true)): ?>
                <rect x="<?= $left ?>" y="<?= $top ?>" width="<?= $width ?>" height="<?= $fillHeight ?>" fill="<?= $color ?>" opacity=".79"/>
                <?php for ($row = 0; $row < $density; $row++): $rowY = round($top + $row * $fillHeight / $density, 2); ?>
                    <path d="M<?= $left ?> <?= $rowY ?>H<?= $right ?>" stroke="#eef3ef" opacity=".45"/>
                    <?php if ($style === 'block' || $density === 5): ?>
                        <path d="M<?= round($left + ($row % 2 ? .37 : .65) * $width, 2) ?> <?= $rowY ?>v<?= round($fillHeight / $density, 2) ?>" stroke="#eef3ef" opacity=".39"/>
                    <?php endif; ?>
                <?php endfor; ?>
            <?php else:
                $rows = $kind === 'span' ? $density : 7;
                $gap = ($style === 'louver' && $kind === 'span') ? 1 : 3;
                for ($row = 0; $row < $rows; $row++): ?>
                    <rect x="<?= $left ?>" y="<?= round($top + $row * $fillHeight / $rows, 2) ?>" width="<?= $width ?>" height="<?= round($fillHeight / $rows - $gap, 2) ?>" fill="<?= $color ?>"/>
                <?php endfor; ?>
                <?php if ($kind !== 'span'): ?>
                    <rect x="<?= $left ?>" y="<?= $top ?>" width="<?= $width ?>" height="<?= $fillHeight ?>" fill="none" stroke="<?= $color ?>" stroke-width="4"/>
                    <?php if ($kind === 'swing'): ?>
                        <path d="M<?= (int)round(($left + $right) / 2) ?> <?= $top ?>V<?= $baseY ?>" stroke="#a7adaa" stroke-width="3"/>
                    <?php elseif ($kind === 'sliding'): ?>
                        <path d="M<?= $left + 14 ?> <?= $baseY + 13 ?>h<?= max(8, $width - 28) ?>" stroke="#a74612" stroke-width="2" stroke-dasharray="6 4"/>
                    <?php endif; ?>
                    <?php if ($segment['powered']): ?><rect x="<?= $right - 14 ?>" y="<?= $baseY - 12 ?>" width="12" height="11" rx="1" fill="#cb4b00"/><?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            <rect x="<?= $left - 3 ?>" y="<?= $top - 5 ?>" width="6" height="<?= $bottom - $top + 5 ?>" fill="<?= $color ?>" stroke="#111a24" stroke-opacity=".5"/>
        <?php endforeach; ?>
        <rect x="767" y="<?= $top - 5 ?>" width="6" height="<?= $bottom - $top + 5 ?>" fill="<?= $color ?>" stroke="#111a24" stroke-opacity=".5"/>
        <path d="M50 246v14m0-7h720m0-7v14" fill="none" stroke="#87948c"/>
        <text x="410" y="275" text-anchor="middle" fill="#43534d" font-size="15" font-weight="700" font-family="system-ui, sans-serif">Przęsła: <?= e(meters($scene['length'])) ?><?php if ($openingTotal): ?> · otwory: <?= e(meters($openingTotal)) ?><?php endif; ?> · wysokość: <?= e(meters($scene['height'])) ?></text>
        <path d="M44 219h732" stroke="#738079" stroke-width="2"/>
    </svg>
    <?php
    return trim(ob_get_clean());
}

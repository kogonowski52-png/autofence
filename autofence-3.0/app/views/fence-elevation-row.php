<?php
$diagram = fenceElevationRow($run);
$base = $run['style']['foundation'] * .53;
$height = $run['style']['height'] * .53;
$ground = 185;
$bottom = $ground - $base - 3;
$top = $bottom - $height;
$rowEnd = fenceSvgNumber($diagram['end']);
$rowWidth = fenceSvgNumber($diagram['end'] - 84);
$postNames = ['start'=>'początkowy', 'end'=>'końcowy', 'intermediate'=>'pośredni', 'corner'=>'narożny', 'gate'=>'przy otworze'];
?>
<text x="29" y="32" fill="#223244" font-size="21" font-weight="800">Elewacja · odcinek <?= $run['number'] ?></text>
<text x="995" y="31" text-anchor="end" fill="#536477" font-size="17" font-weight="650">Wymiary w metrach · w osiach słupków</text>
<rect x="84" y="<?= $ground ?>" width="<?= $rowWidth ?>" height="11" fill="#dbe4e7"/>
<path d="M84 <?= $ground ?>H<?= $rowEnd ?>" stroke="#788895" stroke-width="1.5"/>
<g fill="#4a6074" stroke="#8091a1" stroke-width="1.2">
    <path d="M39 <?= $top ?>h14m-7 0v<?= $height ?>m-7 0h14" fill="none"/>
    <text x="31" y="<?= $top + $height / 2 ?>" transform="rotate(-90 31 <?= $top + $height / 2 ?>)"
          text-anchor="middle" stroke="none" font-size="16" font-weight="700"><?= e(meters($run['style']['height'])) ?></text>
</g>
<?php foreach ($diagram['bays'] as $bay):
    $kind = $bay['kind'];
    $start = round($bay['x'], 2);
    $end = round($bay['x'] + $bay['w'], 2);
    $width = round($end - $start, 2);
    $middle = round(($start + $end) / 2, 2);
    if ($kind === 'break'):
        $label = $bay['count'] . ' × ' . meters($bay['module']);
        ?>
        <g data-axis-break="<?= $bay['count'] ?>" data-omitted-cm="<?= $bay['cm'] ?>">
            <title><?= e('Skrót osi · ' . $label . ' · ' . meters($bay['cm']) . ' w kosztorysie') ?></title>
            <rect x="<?= $start + 5 ?>" y="<?= $top - 13 ?>" width="<?= $width - 10 ?>" height="<?= $height + $base + 27 ?>" rx="5" fill="#ebf0f3"/>
            <path d="M<?= $middle - 19 ?> <?= $top + 23 ?>l8-12m2 12 8-12m2 12 8-12M<?= $middle - 11 ?> <?= $ground + 7 ?>l8-12m3 12 8-12"
                  stroke="#64788b" stroke-width="2" fill="none"/>
            <text x="<?= $middle ?>" y="<?= $top + 49 ?>" fill="#405368" text-anchor="middle" font-size="14" font-weight="700">Skrót osi</text>
            <text x="<?= $middle ?>" y="<?= $top + 69 ?>" fill="#405368" text-anchor="middle" font-size="16" font-weight="800"><?= e($label) ?></text>
        </g>
        <?php continue;
    endif;
    $span = $kind === 'span';
    $cut = $span && $bay['cut'];
    $color = $span ? ($cut ? '#994717' : '#47596c') : '#9d400e';
    $label = $span ? ($cut ? 'Docinka' : 'Przęsło') : (FENCE_DRAWING_OPENINGS[$kind][1] ?? 'Przerwa');
    ?>
    <g data-bay="<?= e($kind) ?>" data-offset-cm="<?= $bay['offset'] ?>" data-length-cm="<?= $bay['cm'] ?>"<?= $cut ? ' data-cut="true"' : '' ?>>
        <title><?= e($label . ' · ' . meters($bay['cm'])) ?></title>
        <?php if ($span):
            $gap = min($width / 5, max(3.2, $diagram['scale'] * 4.5));
            if ($base > 0):
                ?>
                <rect x="<?= $start + $gap ?>" y="<?= $ground - $base ?>" width="<?= $width - $gap * 2 ?>" height="<?= $base ?>" fill="url(#fence-foundation-hatch)" stroke="#858f96" stroke-width=".85" data-foundation="true"/>
            <?php endif;
            fenceSvgInfill($run['style'], $family, $bay['cm'], $start + $gap, $top, $width - $gap * 2, $height, false, $bay['comb']??null);
            ?>
            <?php if ($run['style']['style']!=='comb'): ?><rect x="<?= $start + $gap ?>" y="<?= $top ?>" width="<?= $width - $gap * 2 ?>" height="<?= $height ?>" fill="none" stroke="#62717b" stroke-width="1.1"/><?php endif; ?>
            <?php if ($cut): ?>
                <path d="M<?= $start + 4 ?> <?= $top - 7 ?>H<?= $end - 4 ?>" stroke="#b6551d" stroke-width="2" stroke-dasharray="4 3"/>
                <?php if ($width >= 17): ?>
                    <text x="<?= $middle ?>" y="<?= $top - 12 ?>" fill="#994717" text-anchor="middle" font-size="13" font-weight="800"><?= $width >= 74 ? 'DOCINKA' : 'D' ?></text>
                <?php endif; ?>
            <?php endif; ?>
        <?php elseif (isset(FENCE_DRAWING_OPENINGS[$kind])):
            [$code] = FENCE_DRAWING_OPENINGS[$kind];
            $leafY = $top + $base * .38 + 2;
            $leafHeight = $ground - 9 - $leafY;
            $halves = $kind === 'swing' ? 2 : 1;
            $leafWidth = ($width - 12) / $halves;
            ?>
            <rect x="<?= $start + 1 ?>" y="<?= $leafY - 5 ?>" width="<?= $width - 2 ?>" height="<?= $ground - $leafY + 5 ?>" fill="#fff1e3"/>
            <?php for ($i = 0; $i < $halves; $i++):
                $x = $start + 6 + $i * $leafWidth;
                fenceSvgInfill($run['style'], $family, (int)($bay['cm'] / $halves), $x + 2, $leafY + 2, $leafWidth - 4, $leafHeight - 4, true);
                ?>
                <?php if ($run['style']['style']!=='comb'): ?><rect x="<?= $x + 1 ?>" y="<?= $leafY ?>" width="<?= $leafWidth - 2 ?>" height="<?= $leafHeight ?>" rx="1.5" fill="none" stroke="#aa470f" stroke-width="3"/><?php endif; ?>
            <?php endfor; ?>
            <?php if ($kind === 'sliding'): ?>
                <path d="M<?= $start + 5 ?> <?= $ground - 4 ?>H<?= $end - 5 ?>" stroke="#b45a2a" stroke-dasharray="5 3" fill="none"/>
                <circle cx="<?= $start + $width * .20 ?>" cy="<?= $ground - 7 ?>" r="3" fill="#825134"/>
                <circle cx="<?= $start + $width * .80 ?>" cy="<?= $ground - 7 ?>" r="3" fill="#825134"/>
            <?php elseif ($kind === 'wicket'): ?>
                <path d="M<?= $end - 14 ?> <?= $leafY + $leafHeight * .56 ?>h-7" stroke="#a0470e" stroke-width="3.3" stroke-linecap="round"/>
            <?php endif; ?>
            <rect x="<?= $middle - 15 ?>" y="<?= $leafY - 31 ?>" width="30" height="21" rx="4" fill="#9d400e"/>
            <text x="<?= $middle ?>" y="<?= $leafY - 16 ?>" fill="white" text-anchor="middle" font-size="13" font-weight="800"><?= e($code) ?></text>
        <?php endif; ?>
        <?php if ($width >= 35 || !$span):
            fenceSvgDimension($start, $end, 221, meters($bay['cm']), $color);
        elseif ($cut && $width >= 17):
            $short = rtrim(rtrim(number_format($bay['cm'] / 100, 2, ',', ''), '0'), ',');
            fenceSvgDimension($start, $end, 221, $short, $color, 12);
        endif; ?>
    </g>
<?php endforeach; ?>
<?php foreach ($diagram['posts'] as $post):
    $role = $post['role'];
    $x = round($diagram['positions'][$post['offset']] + ($post['inset'] ?? 0) * $diagram['scale'], 2);
    $gate = $role === 'gate';
    $intermediate = $role === 'intermediate';
    $width = max($gate ? 10 : ($intermediate ? 6 : 8), ($post['kind']==='masonry-post'?380:$post['section']) / 10 * $diagram['scale']);
    $postTop = $top - ($gate ? 7 : 4);
    $tone = $post['kind']==='masonry-post'?'#777670':($intermediate ? '#3d4b59' : '#233142');
    ?>
    <g data-post="<?= e($role) ?>" data-post-offset="<?= $post['offset'] ?>">
        <title><?= e('Słupek ' . $postNames[$role] . ' · ' . $post['section'] . ' mm' . (!empty($post['shared']) ? ' · wspólny dla obu odcinków' : '')) ?></title>
        <rect x="<?= $x - $width / 2 ?>" y="<?= $postTop ?>" width="<?= $width ?>" height="<?= $ground - $postTop + 1 ?>"
              rx="1" fill="<?= $tone ?>" stroke="<?= $gate ? '#a84a1a' : '#253447' ?>" stroke-width="<?= $gate ? '1.8' : '.7' ?>"/>
        <path d="M<?= $x - $width / 2 - 1.2 ?> <?= $postTop - 1 ?>h<?= $width + 2.4 ?>" stroke="<?= $gate ? '#b6531a' : '#324458' ?>" stroke-width="<?= $intermediate ? '1.7' : '2.5' ?>"/>
        <?php if (!$gate && !$intermediate): ?>
            <text x="<?= $x ?>" y="<?= $postTop - 9 ?>" fill="#34495e" text-anchor="middle" font-size="13" font-weight="800"><?= match($role) {'start' => 'P', 'end' => 'K', default => 'N'} ?></text>
        <?php endif; ?>
    </g>
<?php endforeach; ?>
<?php fenceSvgDimension(84, $diagram['end'], 249, 'Odcinek ' . $run['number'] . ' · ' . meters($run['cm'])); ?>

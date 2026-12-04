<?php
declare(strict_types=1);

const FENCE_DRAWING_OPENINGS = [
    'sliding' => ['B1', 'Brama przesuwna'],
    'swing' => ['B2', 'Brama dwuskrzydłowa'],
    'wicket' => ['F', 'Furtka'],
];

function fenceSpanEquation(array $counts): string
{
    krsort($counts, SORT_NUMERIC);
    $parts = [];
    foreach ($counts as $cm => $count) {
        $parts[] = $count . ' × ' . meters($cm);
    }
    return implode(' + ', $parts);
}

function fenceDrawingSummary(array $scene): array
{
    if (isset($scene['runs'][0]['joniec'])) return joniecDrawingSummary($scene);
    $sizes = [];
    $cuts = [];
    $sides = [];
    $openings = [];
    $posts = [];
    $total = 0;
    foreach ($scene['runs'] as $run) {
        $total += $run['cm'];
        $sideSizes = [];
        foreach ($run['bays'] as $bay) {
            $cm = $bay['cm'];
            if (isset(FENCE_DRAWING_OPENINGS[$bay['kind']])) {
                [, $name] = FENCE_DRAWING_OPENINGS[$bay['kind']];
                $openings[$name] = meters($cm);
            }
            if ($bay['kind'] !== 'span') {
                continue;
            }
            $sizes[$cm] = ($sizes[$cm] ?? 0) + 1;
            $sideSizes[$cm] = ($sideSizes[$cm] ?? 0) + 1;
            if ($bay['cut']) {
                $cuts[$cm] = ($cuts[$cm] ?? 0) + 1;
            }
        }
        foreach ($run['posts'] as $post) {
            $role = $post['role'];
            $posts[$role] = ($posts[$role] ?? 0) + 1;
        }
        $sides[] = 'Odcinek ' . $run['number'] . ' · ' . meters($run['cm'])
            . ($sideSizes ? ' · ' . fenceSpanEquation($sideSizes) : '');
    }

    $roles = ['start'=>'początkowe', 'intermediate'=>'pośrednie', 'end'=>'końcowe',
        'corner'=>'narożne', 'gate'=>'przy otworach'];
    $postDetails = [];
    foreach ($roles as $key => $label) {
        if (isset($posts[$key])) {
            $postDetails[] = $label . ' ' . $posts[$key];
        }
    }

    return [
        'metrics' => [
            'Długość całkowita' => meters($total),
            'Długość przęseł' => meters($scene['length']),
            'Liczba przęseł' => (string) array_sum($sizes),
            'Moduł podstawowy' => meters($scene['details']['module']),
            'Wysokość wypełnienia' => meters($scene['height']),
        ] + $openings,
        'layout' => fenceSpanEquation($sizes),
        'cuts' => $cuts ? fenceSpanEquation($cuts) : 'Brak',
        'posts' => array_sum($posts) . ' szt. · ' . implode(' · ', $postDetails),
        'sides' => count($sides) > 1 ? $sides : [],
    ];
}

/** Shorten only uninterrupted sequences of identical, full-size spans. */
function fenceElevationBays(array $bays): array
{
    $count = count($bays);
    if ($count <= 12) {
        return $bays;
    }
    $fullOnly = !array_filter($bays, static fn($bay) => $bay['kind'] !== 'span' || $bay['cut']);
    $keepAtEachEnd = $fullOnly ? 4 : 2;
    $drawn = [];
    for ($i = 0; $i < $count;) {
        $start = $i++;
        $bay = $bays[$start];
        if ($bay['kind'] !== 'span' || $bay['cut']) {
            $drawn[] = $bay;
            continue;
        }
        while ($i < $count && $bays[$i]['kind'] === 'span' && !$bays[$i]['cut'] && $bays[$i]['cm'] === $bay['cm']) {
            $i++;
        }
        $length = $i - $start;
        $omitted = $length - $keepAtEachEnd * 2;
        if ($omitted < 2) {
            array_push($drawn, ...array_slice($bays, $start, $length));
            continue;
        }

        $firstHidden = $start + $keepAtEachEnd;
        array_push($drawn, ...array_slice($bays, $start, $keepAtEachEnd));
        $drawn[] = [
            'kind' => 'break',
            'offset' => $bays[$firstHidden]['offset'],
            'cm' => $omitted * $bay['cm'],
            'count' => $omitted,
            'module' => $bay['cm'],
        ];
        array_push($drawn, ...array_slice($bays, $i - $keepAtEachEnd, $keepAtEachEnd));
    }
    return $drawn;
}

function fenceElevationRow(array $run): array
{
    $bays = fenceElevationBays($run['bays']);
    $breaks = array_filter($bays, static fn($bay) => $bay['kind'] === 'break');
    $omitted = array_sum(array_column($breaks, 'cm'));
    $scale = min(.60, (912 - 112 * count($breaks)) / max(1, $run['cm'] - $omitted));
    $x = 84.0;
    $positions = [0 => $x];
    foreach ($bays as &$bay) {
        $bay['x'] = $x;
        $bay['w'] = $bay['kind'] === 'break' ? 112 : $bay['cm'] * $scale;
        $x += $bay['w'];
        $positions[$bay['offset'] + $bay['cm']] = $x;
    }
    unset($bay);
    $posts = $run['posts'];
    foreach ($run['junctions'] as $offset => $post) {
        $post['offset'] = $offset;
        $posts[] = $post + ['shared' => true];
    }

    return [
        'bays' => $bays, 'breaks' => $breaks, 'end' => $x,
        'posts' => array_values(array_filter($posts, static fn($post) => isset($positions[$post['offset']]))),
        'positions' => $positions, 'scale' => $scale,
    ];
}

function fenceSvgNumber(float $value): string
{
    return (string) round($value, 2);
}

function fenceSvgDimension(float $left, float $right, float $y, string $text, string $color = '#47596c', int $fontSize = 17): void
{
    $l = fenceSvgNumber($left);
    $width = fenceSvgNumber($right - $left);
    $mid = fenceSvgNumber(($left + $right) / 2);
    ?>
    <g fill="<?= e($color) ?>">
        <path d="M<?= $l ?> <?= $y - 5 ?>v10m0-5h<?= $width ?>m0-5v10" fill="none" stroke="<?= e($color) ?>" stroke-width="1.25"/>
        <text x="<?= $mid ?>" y="<?= $y - 6 ?>" text-anchor="middle" font-size="<?= $fontSize ?>" font-weight="750"
              stroke="#f8fafc" stroke-width="5" stroke-linejoin="round" paint-order="stroke"><?= e($text) ?></text>
    </g>
    <?php
}

function fenceSvgInfill(array $style, string $family, int $cm, float $x, float $y, float $w, float $h, bool $moving, ?array $fit=null): void
{
    $form = $style['style'];
    $density = $style['density'];
    $color = e($style['color']);
    $x = round($x, 2);
    $y = round($y, 2);
    $w = round($w, 2);
    if ($w < 1) {
        return;
    }
    if ($moving && $form === 'concrete') {
        // The gate uses matching steelwork, as in the 3D model for masonry systems.
        $form = 'horizontal';
        $density = 10;
    }
    ?>
    <g transform="translate(<?= $x ?> <?= $y ?>)" data-infill="<?= e($form) ?>" data-family="<?= e($family) ?>">
    <?php if ($form==='comb'):
        $shape=$style['comb'];
        $fit??=combFit($cm*10,$shape);
        $mmScale=$w/max(1,$fit['width_mm']);
        $hidden=$shape['rail']==='hidden'&&!$moving;
        ?>
        <rect y="<?= $h-($hidden?1:6) ?>" width="<?= $w ?>" height="<?= $hidden?2:6 ?>" fill="<?= $color ?>" <?= $hidden?'opacity=".35"':'' ?> data-bottom-rail="<?= $hidden?'hidden':'visible' ?>"/>
        <?php for ($i=0;$i<$fit['count'];$i++): ?>
            <rect x="<?= fenceSvgNumber(($fit['start_mm']+$i*$fit['step_mm'])*$mmScale) ?>" width="<?= fenceSvgNumber($shape['w']*$mmScale) ?>" height="<?= $h ?>" fill="<?= $color ?>" data-comb-profile="<?= $i+1 ?>"/>
        <?php endfor; ?>
    <?php elseif (str_starts_with($form, 'mesh')): ?>
        <rect width="<?= $w ?>" height="<?= $h ?>" fill="<?= $color ?>" opacity=".075"/>
        <?php
        $columns = max(3, min((int) floor($w / 3), (int) round($density * $cm / 250)));
        $rows = max(5, (int) round($style['height'] / 18));
        $wires = '';
        for ($i = 1; $i < $columns; $i++) {
            $wires .= 'M' . fenceSvgNumber($w * $i / $columns) . ' 0v' . $h;
        }
        for ($i = 1; $i < $rows; $i++) {
            $row = $h * $i / $rows;
            $wires .= 'M0 ' . fenceSvgNumber($row) . 'h' . $w;
            if ($form === 'mesh2d') {
                $wires .= 'M0 ' . fenceSvgNumber($row + 2.8) . 'h' . $w;
            }
        }
        ?>
        <path d="<?= $wires ?>" fill="none" stroke="<?= $color ?>" stroke-width="1.6"/>
        <?php if ($form === 'mesh3d'): ?>
            <path d="M0 <?= $h * .22 ?>h<?= $w ?>M0 <?= $h * .76 ?>h<?= $w ?>" stroke="<?= $color ?>" stroke-width="6" opacity=".34"/>
            <path d="M0 <?= $h * .22 + 1 ?>h<?= $w ?>M0 <?= $h * .76 + 1 ?>h<?= $w ?>" stroke="<?= $color ?>" stroke-width="2.4"/>
        <?php endif; ?>
    <?php elseif ($form === 'vertical'): ?>
        <?php
        $pitch = max(25, $style['profile'] + $style['spacing']);
        $columns = max(2, min((int) floor($w / 3), (int) round(($density / 250) * $cm * 80 / $pitch)));
        $step = $w / $columns;
        $bar = $step * max(.28, min(.82, $style['profile'] / $pitch));
        $front = $family === 'frontowe';
        ?>
        <path d="M0 <?= $h * .16 ?>h<?= $w ?>M0 <?= $h * .83 ?>h<?= $w ?>" stroke="<?= $color ?>" stroke-width="<?= $front ? '5.1' : '3.7' ?>" opacity=".76"/>
        <?php for ($i = 0; $i < $columns; $i++): ?>
            <rect x="<?= fenceSvgNumber(($i + .5) * $step - $bar / 2) ?>" y="<?= $front ? 4 : 0 ?>"
                  width="<?= fenceSvgNumber($bar) ?>" height="<?= $front ? $h - 4 : $h ?>" rx=".5" fill="<?= $color ?>"/>
            <?php if ($front): ?>
                <path d="M<?= fenceSvgNumber(($i + .5) * $step - $bar / 2) ?> 5l<?= fenceSvgNumber($bar / 2) ?> -5l<?= fenceSvgNumber($bar / 2) ?> 5Z" fill="<?= $color ?>"/>
            <?php endif; ?>
        <?php endfor; ?>
    <?php elseif ($form === 'concrete'): ?>
        <?php
        $rows = $density;
        $course = $h / $rows;
        $brick = $w * .37;
        ?>
        <rect width="<?= $w ?>" height="<?= $h ?>" fill="<?= $color ?>" opacity=".66"/>
        <?php for ($row = 0; $row < $rows; $row++): ?>
            <rect y="<?= fenceSvgNumber($course * $row) ?>" width="<?= $w ?>" height="<?= fenceSvgNumber($course - .9) ?>" fill="#fff" opacity="<?= $row % 2 ? '.06' : '.14' ?>"/>
            <?php if ($density === 5): ?>
                <?php for ($joint = $brick * ($row % 2 ? .5 : 1); $joint < $w - 1; $joint += $brick): ?>
                    <path d="M<?= fenceSvgNumber($joint) ?> <?= fenceSvgNumber($course * $row) ?>v<?= fenceSvgNumber($course - .5) ?>" stroke="#f7fafb" opacity=".63" stroke-width="1.15"/>
                <?php endfor; ?>
            <?php endif; ?>
            <path d="M0 <?= fenceSvgNumber($course * $row) ?>h<?= $w ?>" stroke="#f7fafb" opacity=".78" stroke-width="1.3"/>
        <?php endfor; ?>
    <?php else: ?>
        <?php
        $louver = $form === 'louver';
        $profile = min(90,$style['profile']);
        $measured = !empty($style['profile_layout']);
        $rows = $measured ? min(32,max(3,(int)floor($style['height']*10/($profile+$style['spacing']*1.65))+$density-7)) : $density;
        $step = $h / $rows;
        $bar = $louver ? $step*.94 : ($measured ? min($step*.8,$h*$profile*1.65/($style['height']*10)) : $step*.68);
        ?>
        <path d="M1 0v<?= $h ?>M<?= $w - 1 ?> 0v<?= $h ?>" stroke="<?= $color ?>" stroke-width="2.6"/>
        <?php for ($i = 0; $i < $rows; $i++): ?>
            <?php $row = fenceSvgNumber($step * $i + ($step - $bar) / 2); ?>
            <rect y="<?= $row ?>" width="<?= $w ?>" height="<?= fenceSvgNumber($bar) ?>" rx=".9" fill="<?= $color ?>"/>
            <path d="M1 <?= (float) $row + 1.7 ?>h<?= $w - 2 ?>" stroke="#fff" stroke-opacity="<?= $louver ? '.38' : '.16' ?>" stroke-width="<?= $louver ? '1.8' : '1.2' ?>"/>
        <?php endfor; ?>
    <?php endif; ?>
    </g>
    <?php
}

function fenceTechnicalElevation(array $scene, string $family): string
{
    $panels = [];
    $height = 0;
    foreach ($scene['runs'] as $run) {
        $rowHeight=isset($run['joniec'])?306:264;
        $panels[] = ['kind' => 'elevation', 'run' => $run, 'y' => $height, 'height' => $rowHeight];
        $height += $rowHeight;
    }
    foreach ($scene['runs'] as $run) {
        foreach ($run['bays'] as $bay) {
            if (!isset(FENCE_DRAWING_OPENINGS[$bay['kind']])) {
                continue;
            }
            $panelHeight = $bay['kind'] === 'sliding' ? 254 : 292;
            $panels[] = ['kind' => $bay['kind'], 'run' => $run, 'bay' => $bay, 'y' => $height, 'height' => $panelHeight];
            $height += $panelHeight;
        }
    }
    ob_start();
    require __DIR__ . '/views/fence-technical-svg.php';
    return trim(ob_get_clean());
}

function joniecDrawingSummary(array $scene): array
{
    $g=$scene['runs'][0]['joniec'];
    $all=0;
    $lights=0;
    $counts=[];
    $cut=[];
    $postCount=0;
    $sizes=[];
    $holes=[];
    $sides=[];
    foreach ($scene['runs'] as $r) {
        $all+=$r['cm']*10;
        $lights+=$r['joniec']['clear_mm'];
        $postCount+=count($r['posts']);
        foreach ($r['bays'] as $b) {
            if ($b['kind']==='span') {
                $mm=$b['axis_mm'];
                $counts[$mm]=($counts[$mm]??0)+1;
                if ($b['cut']) $cut[$mm]=($cut[$mm]??0)+1;
            } elseif (isset(FENCE_DRAWING_OPENINGS[$b['kind']])) {
                $holes[FENCE_DRAWING_OPENINGS[$b['kind']][1]]=mmLabel($b['to_mm']-$b['from_mm']);
            }
        }
        foreach ($r['posts'] as $post) {
            $size=mmLabel($post['w_mm']).' × '.mmLabel($post['d_mm']);
            $sizes[$size]=($sizes[$size]??0)+1;
        }
        $sides[]='Odcinek '.$r['number'].' · '.mmLabel($r['cm']*10).' · światła między słupkami '.mmLabel($r['joniec']['clear_mm']);
    }
    $equation=static function(array $numbers): string {
        krsort($numbers,SORT_NUMERIC);
        $parts=[];
        foreach ($numbers as $mm=>$count) $parts[]=$count.' × '.mmLabel($mm);
        return implode(' + ',$parts);
    };
    $posts=[];
    foreach ($sizes as $size=>$qty) $posts[]=$qty.' × '.$size;
    $fillHeight=match($g['settings']['infill']) {
        'wall'=>mmLabel($g['base']['top_mm']),
        'none'=>'Brak',
        default=>mmLabel($g['infill']['height']*10),
    };
    return [
        'metrics'=>['Długość całkowita'=>mmLabel($all),'Suma świateł pól'=>mmLabel($lights),
            'Pola między słupkami'=>(string)array_sum($counts),'Rozstaw osiowy'=>meters($scene['details']['module']),
            'Wysokość wypełnienia'=>$fillHeight,
            'Wysokość słupka'=>mmLabel($g['post_h_mm']*$g['settings']['post_layers']+$g['post_cap_height_mm'])]+$holes,
        'layout'=>$equation($counts),'cuts'=>$equation($cut)?:'Brak',
        'posts'=>$postCount.' szt. · '.implode(' · ',$posts),
        'sides'=>count($sides)>1?$sides:[],
    ];
}

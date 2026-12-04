<?php
$sliding = $bay['kind'] === 'sliding';
$double = $bay['kind'] === 'swing';
[$code, $name] = FENCE_DRAWING_OPENINGS[$bay['kind']];
$inside = $bay['direction'] === 'inside';
$supports = [];
foreach ($run['posts'] as $candidate) {
    if (!isset($candidate['x_mm'])) continue;
    if ($candidate['x_mm']+$candidate['w_mm']===$bay['from_mm']) $supports['left']=$candidate;
    if ($candidate['x_mm']===$bay['to_mm']) $supports['right']=$candidate;
}
$supportColor=static fn($side)=>($supports[$side]['kind']??'steel')==='masonry'?$run['joniec']['color']:'#273646';
?>
<text x="29" y="32" fill="#223244" font-size="21" font-weight="800"><?= e($code . ' · ' . $name) ?></text>
<text x="995" y="31" text-anchor="end" fill="#536477" font-size="17" font-weight="650">Rzut z góry · odcinek <?= $run['number'] ?></text>
<?php if ($sliding):
    $leftwards = $bay['direction'] === 'left';
    $reserve = $bay['clearance'];
    $tail = $bay['tail'];
    $width = $bay['cm'];
    $factor = 804 / ($width + $reserve);
    $left = 110 + ($leftwards ? $reserve * $factor : 0);
    $right = $left + $width * $factor;
    $trackStart = $leftwards ? $left : $right;
    $trackEnd = $trackStart + ($leftwards ? -1 : 1) * $reserve * $factor;
    $tailEnd = $trackStart + ($leftwards ? -1 : 1) * $tail * $factor;
    $trackWidth = $reserve * $factor;
    $insufficient = max(0, $reserve - $bay['free']);
    $freeEnd = $trackStart + ($leftwards ? -1 : 1) * ($reserve - $insufficient) * $factor;
    $powered = $bay['motor'] !== 'none';
    $guide = $trackStart + ($leftwards ? -15 : 15);
    ?>
    <g data-travel="<?= e($bay['direction']) ?>" data-clear-width="<?= $width ?>" data-leaf-length="<?= $reserve ?>"
       data-track-free="<?= $bay['free'] ?>" data-track-shortage="<?= $insufficient ?>">
        <text x="30" y="76" fill="#6a461f" font-size="17" font-weight="750">Przesuw <?= $leftwards ? 'w lewo' : 'w prawo' ?></text>
        <text x="994" y="76" text-anchor="end" font-size="17" font-weight="750" fill="<?= $insufficient ? '#a22b29' : '#566979' ?>">
            <?= e('Tor wymagany ' . meters($reserve) . ' · dostępne ' . mmLabel((int)round($bay['free']*10))) ?>
        </text>
        <path d="M<?= $left - 38 ?> 113h38M<?= $right ?> 113h38" stroke="#697f90" stroke-width="4"/>
        <rect x="<?= $left ?>" y="100" width="<?= $width * $factor ?>" height="26" fill="#fff7eb" stroke="#d9aa87" stroke-dasharray="4 4"/>
        <?php $pw1=isset($supports['left'])?max(11,$supports['left']['w_mm']*$factor/10):12;
        $pw2=isset($supports['right'])?max(11,$supports['right']['w_mm']*$factor/10):12; ?>
        <rect x="<?= $left - $pw1 ?>" y="97" width="<?= $pw1 ?>" height="32" rx="2" fill="<?= e($supportColor('left')) ?>" stroke="#aa4a12" stroke-width="2"/>
        <rect x="<?= $right ?>" y="97" width="<?= $pw2 ?>" height="32" rx="2" fill="<?= e($supportColor('right')) ?>" stroke="#aa4a12" stroke-width="2"/>
        <rect x="<?= min($trackStart, $trackEnd) ?>" y="136" width="<?= $trackWidth ?>" height="21" fill="url(#fence-travel-hatch)" stroke="#b35c28" stroke-width="1.4" stroke-dasharray="5 4"/>
        <?php if ($insufficient): ?>
            <rect x="<?= min($freeEnd, $trackEnd) ?>" y="136" width="<?= abs($freeEnd - $trackEnd) ?>" height="21" fill="url(#fence-shortage-hatch)" stroke="#a22b29" data-track-blocked="true"/>
            <path d="M<?= $freeEnd ?> 132v29" stroke="#a22b29" stroke-width="2.1"/>
        <?php endif; ?>
        <path d="M<?= $trackStart ?> 146.5H<?= $trackEnd + ($leftwards ? 3 : -3) ?>" fill="none" stroke="#ac4108" stroke-width="2" stroke-dasharray="7 4" marker-end="url(#fence-motion-arrow)"/>
        <text x="<?= ($left + $right) / 2 ?>" y="116" fill="#9d400e" text-anchor="middle" font-size="13.5" font-weight="750">Skrzydło zamknięte</text>
        <rect x="<?= $left ?>" y="121" width="<?= $width * $factor ?>" height="8" rx="2" fill="#9d400e" data-leaf="closed"/>
        <rect x="<?= min($trackStart, $tailEnd) ?>" y="121" width="<?= $tail * $factor ?>" height="8" rx="1" fill="#efb287" stroke="#9d400e" data-counterweight-cm="<?= $tail ?>"/>
        <text x="<?= ($trackStart + $tailEnd) / 2 ?>" y="111" text-anchor="middle" fill="#8f431d" font-size="13.5" font-weight="750">Przeciwwaga</text>
        <rect x="<?= $guide - 4 ?>" y="116" width="8" height="8" fill="#223244">
            <title>Słupek prowadzący</title>
        </rect>
        <?php if ($powered): ?>
            <path d="M<?= $left + 7 ?> 132h<?= max(3, ($right - $left) - 14) ?>" stroke="#ac560d" stroke-dasharray="2 2.4" stroke-width="2">
                <title>Listwa zębata</title>
            </path>
            <rect x="<?= $guide - 7 ?>" y="83" width="14" height="14" rx="2.5" fill="#a96b1e" data-motor="true">
                <title>Napęd bramy</title>
            </rect>
        <?php endif; ?>
        <?php fenceSvgDimension($left, $right, 186, 'Światło wjazdu · ' . meters($width), '#9d400e'); ?>
        <?php fenceSvgDimension(min($left, $tailEnd), max($right, $tailEnd), 215, 'Skrzydło z przeciwwagą · ' . meters($reserve), '#47596c'); ?>
        <text x="30" y="240" fill="<?= $bay['blocked'] ? '#a22b29' : '#536477' ?>" font-size="15" font-weight="700">
            <?= e($insufficient ? 'Za krótki tor o ' . mmLabel((int)round($insufficient*10))
                : ($bay['blocked'] ? 'Kolizja na torze przesuwu' : 'Linia przerywana pokazuje tor przesuwu')) ?>
        </text>
        <text x="995" y="240" text-anchor="end" fill="#536477" font-size="15"><?= $powered ? 'Prowadzenie · napęd · listwa zębata' : 'Prowadzenie skrzydła' ?></text>
    </g>
<?php else:
    $width = $double ? 270 : 135;
    $radius = 135;
    $halves = $double ? 2 : 1;
    $left = 330 - $width / 2;
    $right = $left + $width;
    $axisY = $inside ? 205 : 100;
    $openY = $axisY + ($inside ? -$radius : $radius);
    $clearLabel = $double ? 'Światło wjazdu' : 'Światło przejścia';
    ?>
    <g data-hinge-direction="<?= e($bay['direction']) ?>" data-clear-width="<?= $bay['cm'] ?>">
        <rect x="30" y="69" width="132" height="30" rx="4" fill="#eaf0f4"/>
        <text x="96" y="89" text-anchor="middle" fill="#465b6c" font-size="14" font-weight="800">POSESJA</text>
        <rect x="30" y="232" width="132" height="30" rx="4" fill="#eaf0f4"/>
        <text x="96" y="252" text-anchor="middle" fill="#465b6c" font-size="14" font-weight="800">ULICA</text>
        <path d="M<?= $left - 44 ?> <?= $axisY ?>h44M<?= $right ?> <?= $axisY ?>h44" stroke="#697f90" stroke-width="4"/>
        <rect x="<?= $left - (isset($supports['left'])?25:13) ?>" y="<?= $axisY - 10 ?>" width="<?= isset($supports['left'])?25:13 ?>" height="20" rx="2" fill="<?= e($supportColor('left')) ?>" stroke="#aa4a12" stroke-width="1.7"/>
        <rect x="<?= $right ?>" y="<?= $axisY - 10 ?>" width="<?= isset($supports['right'])?25:13 ?>" height="20" rx="2" fill="<?= e($supportColor('right')) ?>" stroke="#aa4a12" stroke-width="1.7"/>
        <?php for ($i = 0; $i < $halves; $i++):
            $pivot = $i === 0 ? $left : $right;
            $tip = $pivot + ($i === 0 ? 1 : -1) * $radius;
            $sweep = ($i === 0) === $inside ? 0 : 1;
            ?>
            <path d="M<?= $pivot ?> <?= $axisY ?>H<?= $tip ?>A<?= $radius ?> <?= $radius ?> 0 0 <?= $sweep ?> <?= $pivot ?> <?= $openY ?>Z" fill="#e9a978" fill-opacity=".29"/>
            <path d="M<?= $tip ?> <?= $axisY ?>A<?= $radius ?> <?= $radius ?> 0 0 <?= $sweep ?> <?= $pivot ?> <?= $openY ?>"
                  fill="none" stroke="#ac4108" stroke-width="2.15" stroke-dasharray="6 4" marker-end="url(#fence-motion-arrow)" data-swing-arc="<?= $i + 1 ?>"/>
            <path d="M<?= $pivot ?> <?= $axisY ?>V<?= $openY ?>" stroke="#b46b3a" stroke-width="3" stroke-dasharray="5 5"/>
            <path d="M<?= $pivot ?> <?= $axisY ?>H<?= $tip + ($i === 0 ? -3 : 3) ?>" stroke="#9d400e" stroke-width="5.6" stroke-linecap="round"/>
            <circle cx="<?= $pivot ?>" cy="<?= $axisY ?>" r="5.5" fill="#fffaf4" stroke="#9d400e" stroke-width="2.5" data-hinge="<?= $i + 1 ?>"/>
        <?php endfor; ?>
        <?php fenceSvgDimension($left, $right, $inside ? 248 : 74, $clearLabel . ' · ' . meters($bay['cm']), '#9d400e'); ?>
        <rect x="560" y="74" width="432" height="168" rx="7" fill="#fff" stroke="#dbe4eb"/>
        <text x="581" y="105" fill="#8b3b0f" font-size="19" font-weight="800"><?= $inside ? 'Otwieranie do posesji' : 'Otwieranie na zewnątrz' ?></text>
        <path d="M584 131h36" stroke="#9d400e" stroke-width="4.3" stroke-linecap="round"/>
        <text x="634" y="136" fill="#465b6c" font-size="16"><?= $double ? 'Skrzydła w pozycji zamkniętej' : 'Skrzydło w pozycji zamkniętej' ?></text>
        <path d="M584 163h36" stroke="#9d400e" stroke-width="2" stroke-dasharray="5 3" marker-end="url(#fence-motion-arrow)"/>
        <text x="634" y="168" fill="#465b6c" font-size="16"><?= $double ? 'Tor otwarcia każdego skrzydła' : 'Tor otwarcia skrzydła' ?></text>
        <circle cx="602" cy="195" r="5" stroke="#9d400e" fill="#fff" stroke-width="2"/>
        <text x="634" y="200" fill="#465b6c" font-size="16"><?= $double ? 'Osie zawiasów' : 'Oś zawiasów' ?></text>
        <?php if (!empty($bay['blocked'])): ?>
            <text x="581" y="225" fill="#a22b29" font-size="15" font-weight="800">Możliwa kolizja przy otwarciu</text>
        <?php endif; ?>
    </g>
<?php endif; ?>

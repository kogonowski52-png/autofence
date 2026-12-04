<?php
$g=$run['joniec'];
$warnings=$g['warnings'];
$bays=$run['bays'];
$lo=$hi=0;
$longest=0;
for ($i=0,$n=count($bays);$i<$n;) {
    $from=$i++;
    $bay=$bays[$from];
    if ($bay['kind']!=='span'||$bay['cut']) continue;
    while ($i<$n&&$bays[$i]['kind']==='span'&&!$bays[$i]['cut']&&$bays[$i]['axis_mm']===$bay['axis_mm']) $i++;
    if ($i-$from>$longest&&$i-$from>11) {
        $longest=$i-$from;
        $lo=(int)round($bays[$from+3]['axis_from_mm']);
        $hi=(int)round($bays[$i-4]['axis_to_mm']);
    }
}
$end=$run['cm']*10;
$break=$hi>$lo?108:0;
$scale=min(.36,(912-$break)/max(1,$end-$hi+$lo));
$x=static fn(int|float $mm)=>round(83+($mm>=$hi?($mm-$hi+$lo)*$scale+$break:($mm>=$lo?($lo*$scale+$break/2):$mm*$scale)),2);
$floor=197;
$vertical=143/max(1650,$g['max_height_mm']);
$y=static fn(int|float $mm)=>round($floor-$mm*$vertical,2);
$infill=$g['infill'];
$gate=$g['gate'];
$base=$g['base'];
$stone=e($g['color']);
$capColor=e($g['cap_color']);
$tile=static function(int $start,int $end,int $courses,int $rowHeight,int $unit,string $color,bool $stagger) use ($x,$y): void {
    for ($i=0;$i<$courses;$i++) {
        $mm=$start;
        $step=$stagger&&$i%2?(int)floor($unit/2):$unit;
        $top=$y(($i+1)*$rowHeight);
        $bottom=$y($i*$rowHeight);
        while ($mm<$end) {
            $to=min($mm+$step,$end);
            ?>
            <rect x="<?= $x($mm) ?>" y="<?= $top ?>" width="<?= max(.2,$x($to)-$x($mm)) ?>" height="<?= $bottom-$top ?>"
                  fill="<?= $color ?>" stroke="#e1e4e6" stroke-opacity=".62" stroke-width="1.15"/>
            <?php
            $mm=$to;
            $step=$unit;
        }
    }
};
?>
<text x="29" y="32" fill="#223244" font-size="21" font-weight="800"><?= e($g['name']) ?> · odcinek <?= $run['number'] ?></text>
<text x="995" y="31" text-anchor="end" fill="#536477" font-size="17" font-weight="650"><?= e($g['settings']['post_sku']) ?> · <?= e($base['sku']) ?> · elewacja</text>
<path d="M<?= $x(0) ?> <?= $floor ?>H<?= $x($end) ?>" stroke="#748492" stroke-width="1.6"/>
<?php foreach ($g['footings'] as [$a,$b]): ?>
    <rect x="<?= $x($a) ?>" y="<?= $floor+1 ?>" width="<?= $x($b)-$x($a) ?>" height="13"
          fill="url(#fence-foundation-hatch)" stroke="#86949d" stroke-width=".65">
        <title>Fundament · <?= $g['settings']['footing_width'] ?> × <?= $g['settings']['footing_depth'] ?> mm · przekrój schematyczny</title>
    </rect>
<?php endforeach; ?>
<?php foreach ($bays as $bay):
    if ($break && $bay['from_mm']>$lo && $bay['to_mm']<$hi) continue;
    $left=$x($bay['from_mm']); $right=$x($bay['to_mm']);
    if ($right-$left<2) continue;
    $middle=($left+$right)/2;
    if ($bay['kind']==='span'):
        ?>
        <g data-bay="span" data-light-mm="<?= $bay['to_mm']-$bay['from_mm'] ?>" <?= $bay['cut']?'data-j-cut="true"':'' ?>>
            <title><?= e('Światło '.mmLabel($bay['to_mm']-$bay['from_mm']).' · rozstaw osiowy '.mmLabel($bay['axis_mm'])) ?></title>
            <?php if ($bay['courses']):
                $tile($bay['from_mm'],$bay['to_mm'],$bay['courses'],$base['h'],$base['w'],$stone,true);
                if ($base['cap']):
                    ?>
                    <rect x="<?= $left ?>" y="<?= $y($bay['base_top_mm']) ?>" width="<?= $right-$left ?>" height="<?= $base['cap']['h']*$vertical ?>"
                          fill="<?= $capColor ?>" stroke="#eef0ef" stroke-width=".8" data-masonry-cap="<?= e($base['cap']['sku']) ?>"/>
                <?php endif;
            endif;
            if ($bay['metal'] && $right-$left>5):
                $bottom=$y($bay['base_top_mm']+26);
                $height=$run['style']['height']*10*$vertical;
                fenceSvgInfill($infill,$infill['family'],(int)round($bay['cm']),$left+2,$bottom-$height,$right-$left-4,$height,false,$infill['style']==='comb'?combFit($bay['to_mm']-$bay['from_mm']-46,$infill['comb']):null);
                ?>
                <?php if ($infill['style']!=='comb'): ?><rect x="<?= $left+2 ?>" y="<?= $bottom-$height ?>" width="<?= $right-$left-4 ?>" height="<?= $height ?>" fill="none" stroke="<?= e($infill['color']) ?>" stroke-width="1.6"/><?php endif; ?>
            <?php endif; ?>
            <?php if ($bay['cut'] && $right-$left>35): ?>
                <text x="<?= $middle ?>" y="<?= $floor-5 ?>" text-anchor="middle" fill="#84431a" font-size="12" font-weight="800"
                      stroke="#f8fafc" stroke-width="3" paint-order="stroke">D</text>
            <?php endif; ?>
        </g>
    <?php elseif (isset(FENCE_DRAWING_OPENINGS[$bay['kind']])):
        [$code,$label]=FENCE_DRAWING_OPENINGS[$bay['kind']];
        $bottom=$y(42);
        $fullHeight=$bay['leaf_height_mm']*$vertical-5;
        $leaves=$bay['kind']==='swing'?2:1;
        $w=($right-$left)/$leaves;
        ?>
        <g data-bay="<?= e($bay['kind']) ?>" data-light-mm="<?= $bay['to_mm']-$bay['from_mm'] ?>">
            <title><?= e($label.' · '.mmLabel($bay['to_mm']-$bay['from_mm'])) ?></title>
            <?php for ($i=0;$i<$leaves;$i++):
                $start=$left+$i*$w+1;
                fenceSvgInfill(array_replace($gate,['height'=>$bay['leaf_height_mm']/10]),$gate['family'],(int)round($bay['cm']/$leaves),$start+2,$bottom-$fullHeight+2,$w-5,$fullHeight-4,true);
                ?>
                <?php if ($gate['style']!=='comb'): ?><rect x="<?= $start ?>" y="<?= $bottom-$fullHeight ?>" width="<?= $w-2 ?>" height="<?= $fullHeight ?>" stroke="#a74917" stroke-width="2.4" fill="none"/><?php endif; ?>
            <?php endfor; ?>
            <text x="<?= $middle ?>" y="<?= $bottom-$fullHeight-7 ?>" text-anchor="middle" fill="#8a3d12" font-size="14" font-weight="800"><?= e($code) ?></text>
        </g>
    <?php endif;
    if ($right-$left>49) {
        fenceSvgDimension($left,$right,233,mmLabel($bay['to_mm']-$bay['from_mm']),$bay['kind']==='span'?'#3b586e':'#9d400e',15);
    }
    $axisLeft=$x($bay['axis_from_mm']);
    $axisRight=$x($bay['axis_to_mm']);
    if ($axisRight-$axisLeft>58) fenceSvgDimension($axisLeft,$axisRight,260,mmLabel($bay['axis_mm']),'#5a6c7d',14);
endforeach; ?>
<?php foreach ($run['posts'] as $post):
    $mm=$post['x_mm'];
    if ($break && $mm+$post['w_mm']>$lo && $mm<$hi) continue;
    $left=$x($mm);
    $right=$x($mm+$post['w_mm']);
    $middle=($left+$right)/2;
    $top=$y($post['h_mm']);
    $role=['start'=>'Początkowy','end'=>'Końcowy','corner'=>'Narożny','intermediate'=>'Pośredni','gate'=>'Przy otworze'][$post['role']];
    ?>
    <g data-j-pier="<?= e($post['kind']) ?>" data-j-role="<?= e($post['role']) ?>">
        <title><?= e($role.' · '.($post['sku']??'Stal').' · '.mmLabel($post['w_mm']).' × '.mmLabel($post['d_mm'])) ?></title>
        <?php if ($post['kind']==='masonry'):
            $tile($mm,$mm+$post['w_mm'],$post['layers'],$g['post_h_mm'],$post['w_mm'],$stone,false);
            if ($post['cap']):
                $cap=$post['cap'];
                $overhang=($cap['envelope']-$post['w_mm'])/2;
                $capL=$x($mm-$overhang);
                ?>
                <rect x="<?= $capL ?>" y="<?= $y($post['h_mm']+$cap['h']) ?>" width="<?= $x($mm+$post['w_mm']+$overhang)-$capL ?>"
                      height="<?= $cap['h']*$vertical ?>" fill="<?= $capColor ?>" stroke="#f1f3f5" stroke-width=".8"/>
            <?php endif;
        else: ?>
            <rect x="<?= $left ?>" y="<?= $top ?>" width="<?= $right-$left ?>" height="<?= $floor-$top ?>" fill="#2c3a45" stroke="#a94e20" stroke-width="1.2"/>
        <?php endif; ?>
        <?php if ($post['role']==='gate'): ?>
            <path d="M<?= $left ?> <?= $top+3 ?>V<?= $floor ?>H<?= $right ?>V<?= $top+3 ?>" fill="none" stroke="#a94e20" stroke-width="1.35"/>
        <?php endif; ?>
    </g>
<?php endforeach; ?>
<?php foreach ($run['equipment'] as $device):
    if (!isset($device['depth_mm'])) continue;
    $dx=$x($device['offset']*10);
    $dy=$y(min(1430,$device['height_mm']-160));
    ?>
    <?php if ($device['kind']==='intercom'): ?>
        <rect x="<?= $dx-7 ?>" y="<?= $dy-8 ?>" width="10" height="16" rx="1" fill="#d0d5d5" stroke="#495760"/>
        <circle cx="<?= $dx-2 ?>" cy="<?= $dy-3 ?>" r="1.9" fill="#3c484e"/>
    <?php elseif ($device['kind']==='letterbox'): ?>
        <rect x="<?= $dx-9 ?>" y="<?= $dy+14 ?>" width="18" height="8" rx="1" fill="#b9bbbc" stroke="#46525b"/>
    <?php elseif ($device['kind']==='lighting'): ?>
        <rect x="<?= $dx-5 ?>" y="<?= $y($device['height_mm'])-9 ?>" width="10" height="7" rx="1" fill="#f3c35c" stroke="#756542"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php if ($break):
    $middle=($x($lo-1)+$x($hi))/2;
    ?>
    <rect x="<?= $middle-50 ?>" y="61" width="100" height="153" rx="4" fill="#edf1f4"/>
    <path d="M<?= $middle-11 ?> 100l8-12m3 12 8-12M<?= $middle-11 ?> 204l8-12m3 12 8-12" stroke="#688095" fill="none" stroke-width="2"/>
    <text x="<?= $middle ?>" y="127" text-anchor="middle" font-size="14" fill="#405368">Skrót osi</text>
    <text x="<?= $middle ?>" y="148" text-anchor="middle" font-size="15" font-weight="800" fill="#405368"><?= e(mmLabel($hi-$lo)) ?></text>
<?php endif; ?>
<text x="29" y="228" font-size="13" fill="#3b586e">Światła</text>
<text x="29" y="255" font-size="13" fill="#5a6c7d">Osie</text>
<?php fenceSvgDimension($x(0),$x($end),291,'Długość całkowita · '.mmLabel($end)); ?>

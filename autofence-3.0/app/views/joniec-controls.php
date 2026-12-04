<?php
$catalog=$pricing['joniec'];
$jspec=$joniecSettings;
$system=$catalog['systems'][$jspec['system']];
$blockOptions=static function(array $skus) use ($catalog): array {
    $choices=[];
    foreach ($skus as $sku) {
        [$w,$d,$h]=$catalog['blocks'][$sku];
        $choices[$sku]=$sku.' · '.$w.' × '.$d.' × '.$h.' mm';
    }
    return $choices;
};
$attr=static fn($key)=>' data-joniec-field="' . e($key).'"'.($joniecStudio?' name="j_'.e($key).'"':'');
$field=static function($title,$key,$options) use ($attr,$jspec): void {
    ?><label><?= e($title) ?><select<?= $attr($key) ?>><?php optionList($options,$jspec[$key]); ?></select></label><?php
};
$number=static function($label,$key,$min,$max,$step=1) use ($attr,$jspec): void {
    ?><label><?= e($label) ?><input type="number" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= e((string)$jspec[$key]) ?>"<?= $attr($key) ?>></label><?php
};
?>
<details class="<?= $joniecStudio?'tool-card':'planner-control-group' ?> joniec-editor" data-joniec-editor <?= $joniecActive?'open':'hidden' ?>>
    <summary>Konstrukcja JONIEC</summary>
    <div class="joniec-controls">
        <?php $field('System bloczków','system',array_map(static fn($v)=>$v['name'],$catalog['systems'])); ?>
        <div class="joniec-pair">
            <?php $field('Bloczek słupkowy','post_sku',$blockOptions($system['posts'])); ?>
            <?php $field('Ułożenie słupka','orientation',['along'=>'Dłuższy bok wzdłuż','across'=>'Obrót o 90°']); ?>
            <?php $number('Warstwy słupka','post_layers',2,22); ?>
            <?php $field('Słupki przy otworach','gate_support',['auto'=>'Automatycznie wg bloczka','masonry'=>'Murowane wg bloczka','steel'=>'Niezależne stalowe']); ?>
        </div>
        <p data-joniec-dimensions class="field-hint"></p>
        <div class="joniec-pair">
            <?php $field('Bloczek podmurówki / muru','base_sku',$blockOptions($system['base'])); ?>
            <?php $number('Warstwy podmurówki (0 – brak)','base_layers',0,12); ?>
            <?php $field('Kolor bloczków','masonry_color',joniecColorChoices($catalog,$jspec)); ?>
            <?php $field('Kolor daszków','cap_color',['matched'=>'Dopasowany do bloczków']+joniecColorChoices($catalog,$jspec,true)); ?>
            <?php $field('Daszki słupkowe','post_cap',['catalog'=>'Pasujący model katalogowy','none'=>'Bez daszka']); ?>
            <?php $field('Daszki murkowe','base_cap',['catalog'=>'Pasujący model katalogowy','none'=>'Bez daszka']); ?>
            <?php $field('Wypełnienie','infill',array_map(static fn($v)=>$v[0],$catalog['infills'])); ?>
            <?php $field('Wypełnienie bramy przy murze','gate_infill',array_map(static fn($v)=>$v[0],array_filter($catalog['infills'],static fn($v)=>$v[1]!==null))); ?>
        </div>
        <details class="joniec-subgroup">
            <summary>Fundament i zbrojenie</summary>
            <div class="joniec-pair">
                <?php $field('Rodzaj fundamentu','footing',['strip'=>'Ława pod konstrukcją','pads'=>'Stopy pod słupkami']); ?>
                <?php $number('Szerokość (mm)','footing_width',200,1400); ?>
                <?php $number('Głębokość (mm)','footing_depth',400,2000); ?>
                <?php $number('Pręty pionowe / słupek','vertical_rods',0,12); ?>
                <?php $number('Średnica pionowych (mm)','vertical_diameter',6,20); ?>
                <?php $number('Pręty poziome','horizontal_rods',0,12); ?>
                <?php $number('Średnica poziomych (mm)','horizontal_diameter',6,20); ?>
                <?php $number('Komora słupka (l / moduł)','post_litres',.001,100,.001); ?>
                <?php $number('Komory murka (l / bloczek)','base_litres',.001,100,.001); ?>
            </div>
            <p class="field-hint">Podaj pojemność z dokumentacji, jeżeli brakuje jej w katalogu. Założenia fundamentu i prętów służą przedmiarowi.</p>
        </details>
        <details class="joniec-subgroup">
            <summary>Wyposażenie słupka</summary>
            <div class="joniec-pair">
                <?php $field('Wideodomofon','intercom',[0=>'Bez wideodomofonu',1=>'Z wideodomofonem']); ?>
                <?php $field('Skrzynka na listy','letterbox',[0=>'Bez skrzynki',1=>'Ze skrzynką']); ?>
                <?php $field('Oświetlenie','lighting',[0=>'Bez lampy',1=>'Z lampą']); ?>
            </div>
        </details>
        <p class="field-hint">RAL, model, wysokość i profil przęsła zmienisz w ustawieniach wypełnienia. Światła wyliczamy z wymiarów słupków, przy zachowaniu długości odcinka.</p>
        <a class="text-link" data-joniec-source href="<?= e($system['source']) ?>" target="_blank" rel="noopener">Karta systemu JONIEC</a>
    </div>
</details>

<?php $designLabels=['basis'=>'Podana długość oznacza','module'=>'Rozstaw przęsła','profile'=>'Grubość profilu','spacing'=>'Prześwit profili','post'=>'Rodzaj słupka','base_height'=>'Wysokość podmurówki','wicket_width'=>'Szerokość furtki','gate_position'=>'Położenie bram','wicket_position'=>'Położenie furtki','path_mode'=>'Przebieg', 'slide_direction'=>'Brama przesuwna', 'swing_direction'=>'Brama dwuskrzydłowa', 'wicket_direction'=>'Kierunek furtki','intercom'=>'Wideodomofon','ground'=>'Warunki terenu']; ?>
<details class="tool-card design-controls">
    <summary>Wymiary, przebieg i wyposażenie</summary>
    <div class="field-grid">
        <?php foreach (designOptions($pricing) as $key=>$options):
            if ($key==='basis' && $joniecActive) $options['spans']='Długość bez otworów, ze słupkami'; ?>
            <label <?= in_array($key,['base_height','intercom'],true)?'class="joniec-generic"':'' ?>><?= e($designLabels[$key]) ?><select name="<?= e($key) ?>"><?php optionList($options,$values[$key]); ?></select></label>
        <?php endforeach; ?>
        <label>Szerokość prostokąta (m)<input name="plot_width" type="number" min="1" max="1250" step="0.01" value="<?= e($values['plot_width']) ?>" required></label>
        <label>Głębokość prostokąta (m)<input name="plot_depth" type="number" min="1" max="1250" step="0.01" value="<?= e($values['plot_depth']) ?>" required></label>
        <label>Narożniki (bez odcinków własnych)<select name="corners"><?php optionList([0=>'Prosta',1=>'1 · kształt L',2=>'2 · kształt U',3=>'3 · cztery odcinki'],$values['corners']); ?></select></label>
        <label>Własne odcinki bez otworów (m)<input name="segments" maxlength="40" value="<?= e($values['segments']) ?>" placeholder="6; 5; 5"></label>
        <label>Transport w jedną stronę (km)<input name="distance" type="number" min="0" max="1000" step="0.01" value="<?= e($values['distance']) ?>" required></label>
    </div>
    <p class="field-hint">Własne odcinki rozdziel średnikiem. Ich suma musi odpowiadać długości bez otworów. Bez odcinków własnych długość dzieli się równo. Środkowa brama znajduje się na pierwszym odcinku. W trybie prostokąta o długości całkowitej decydują wymiary obu boków.</p>
</details>

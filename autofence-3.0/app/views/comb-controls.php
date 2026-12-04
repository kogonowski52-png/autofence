<?php $control=static fn($key)=>' data-comb-field="'.$key.'"'.($combStudio?' name="c_'.$key.'"':''); ?>
<details class="<?= $combStudio?'tool-card':'planner-control-group' ?> comb-editor" data-comb-editor <?= $combActive?'open':'hidden' ?>>
    <summary>Profile grzebieniowe</summary>
    <div class="field-grid">
        <?php foreach (['w'=>['Szerokość (mm)',20,120],'d'=>['Głębokość (mm)',20,140],'spacing'=>['Prześwit (mm)',15,150]] as $key=>[$label,$min,$max]): ?>
            <label><?= e($label) ?><input type="number" min="<?= $min ?>" max="<?= $max ?>" step="1" value="<?= $combSettings[$key] ?>"<?= $control($key) ?>></label>
        <?php endforeach; ?>
        <label>Belka dolna<select<?= $control('rail') ?>><?php optionList(['visible'=>'Widoczna','hidden'=>'Ukryta w podstawie'],$combSettings['rail']); ?></select></label>
        <label data-comb-post>Słupki<select<?= $control('post') ?>><?php optionList(['steel'=>'Stalowe','masonry'=>'Murowane 380 × 380 mm'],$combSettings['post']); ?></select></label>
    </div>
</details>

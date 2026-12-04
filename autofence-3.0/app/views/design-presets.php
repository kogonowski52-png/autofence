<?php
$presets = [
    ['Panelowe ekonomiczne','panelowe-3d','standard',[]], ['Panelowe premium','panelowe-2d','premium',['post'=>80]],
    ['Palisadowe nowoczesne','palisadowe-poziome','standard',[]], ['Palisadowe prywatne','palisadowe-pionowe','premium',['spacing'=>20]],
    ['Żaluzjowe','zaluzjowe','premium',[]],
    ['Frontowe premium','frontowe','premium',['color'=>'9005']], ['Przemysłowe','panelowe-2d','premium',['height'=>200,'post'=>120]],
    ['Brama, furtka i automatyka','palisadowe-poziome','premium',['sliding'=>400,'wicket'=>1,'motor'=>'standard','labor'=>1,'intercom'=>1]],
];
?>
<section class="tool-card presets" aria-labelledby="presets-heading">
    <h2 id="presets-heading">Gotowe konfiguracje</h2>
    <div>
        <?php foreach ($presets as [$label,$type,$model,$params]): ?>
            <a class="studio-button" href="/konfigurator?<?= e(http_build_query($params+['type'=>$type,'model'=>$model,'length'=>'16','advanced'=>'1'])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</section>
<details class="tool-card presets">
    <summary>Gotowe układy JONIEC</summary>
    <div>
        <?php foreach (joniecPresets() as $key=>[$label,$system,$masonry,$fields]):
            $params=$fields+['type'=>'joniec','length'=>'16','advanced'=>'1','j_system'=>$system,'j_preset'=>$key];
            foreach ($masonry as $name=>$value) $params['j_'.$name]=$value; ?>
            <a class="studio-button" href="/konfigurator?<?= e(http_build_query($params)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</details>

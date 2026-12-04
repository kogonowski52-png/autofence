<?php
$presets = [
    ['Panelowe ekonomiczne','panelowe-3d','standard',[]], ['Panelowe premium','panelowe-2d','premium',['post'=>80]],
    ['Palisadowe nowoczesne','palisadowe-poziome','standard',[]], ['Palisadowe prywatne','palisadowe-pionowe','premium',['spacing'=>20]],
    ['Żaluzjowe','zaluzjowe','premium',[]], ['Joniec i brama palisadowa','joniec','standard',['sliding'=>400,'foundation'=>'stone']],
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

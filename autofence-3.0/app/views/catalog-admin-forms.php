<?php
declare(strict_types=1);

function adminToken(string $action): void
{
    ?><input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['setup_token']) ?>"><?php
}

function adminField(string $label,string $name,mixed $value='',string $type='text',bool $required=false,int $max=150): void
{
    $required=$required?'required':'';
    ?>
    <label class="admin-field <?= $type==='textarea'?'admin-wide':'' ?>"><?= e($label) ?>
        <?php if ($type==='textarea'): ?><textarea name="<?= e($name) ?>" maxlength="<?= $max ?>" <?= $required ?>><?= e((string)$value) ?></textarea>
        <?php else: ?><input name="<?= e($name) ?>" type="<?= e($type) ?>" maxlength="<?= $max ?>" value="<?= e((string)$value) ?>" <?= $required ?>><?php endif; ?>
    </label><?php
}

function adminSelect(string $label,string $name,array $options,mixed $value): void
{
    ?><label class="admin-field"><?= e($label) ?><select name="<?= e($name) ?>"><?php optionList($options,(string)$value); ?></select></label><?php
}

function adminMoneyField(string $label,string $key,mixed $amount): void
{
    adminField($label,$key,$amount===null?'':number_format($amount/100,2,'.',''),'text',false,12);
}

function adminParams(array $spec,array $pricing,bool $variant=false): void
{
    $values=$spec['params']??[];
    $opts=designOptions($pricing);
    $choices=[
        'type'=>['Rodzaj ogrodzenia',array_map(static fn($v)=>$v[0],$pricing['types'])],
        'height'=>['Wysokość',array_combine(array_keys($pricing['heights']),array_map('meters',array_keys($pricing['heights'])))],
        'color'=>['Kolor RAL',array_map(static fn($v)=>$v[0],$pricing['colors'])],
        'module'=>['Rozstaw osiowy',$opts['module']], 'foundation'=>['Podmurówka',array_map(static fn($v)=>$v[0],$pricing['foundations'])],
        'post'=>['Profil słupka',$opts['post']], 'profile'=>['Profil metalowy',$opts['profile']], 'spacing'=>['Prześwit',$opts['spacing']],
        'sliding'=>['Brama przesuwna',[0=>'Bez bramy']+array_combine(array_keys($pricing['gates']['sliding'][1]),array_map('meters',array_keys($pricing['gates']['sliding'][1])))],
        'swing'=>['Brama dwuskrzydłowa',[0=>'Bez bramy']+array_combine(array_keys($pricing['gates']['swing'][1]),array_map('meters',array_keys($pricing['gates']['swing'][1])))],
        'wicket'=>['Furtka',[0=>'Bez furtki',1=>'Z furtką']], 'wicket_width'=>['Światło furtki',$opts['wicket_width']],
        'motor'=>['Napęd',['none'=>'Bez napędu']+array_map(static fn($v)=>$v[0],$pricing['motors'])], 'labor'=>['Montaż',[0=>'Bez montażu',1=>'Z montażem']],
        'j_system'=>['System JONIEC',array_map(static fn($v)=>$v['name'],$pricing['joniec']['systems'])],
        'j_infill'=>['Wypełnienie JONIEC',array_map(static fn($v)=>$v[0],$pricing['joniec']['infills'])],
        'j_masonry_color'=>['Kolor bloczka',array_map(static fn($v)=>$v[0],$pricing['joniec']['colors'])],
        'c_rail'=>['Belka dolna grzebienia',['visible'=>'Widoczna','hidden'=>'Ukryta']], 'c_post'=>['Słupki grzebienia',['steel'=>'Stalowe','masonry'=>'Murowane']],
    ];
    $plain=['model'=>'Model z narzędzia (np. standard, premium)','length'=>'Długość projektu (m)','base_height'=>'Wysokość płyty (cm)',
        'c_w'=>'Szerokość profilu grzebieniowego (mm)','c_d'=>'Głębokość profilu grzebieniowego (mm)','c_spacing'=>'Prześwit profili (mm)',
        'j_post_sku'=>'Kod bloczka słupkowego JONIEC','j_base_sku'=>'Kod bloczka podmurówki JONIEC','j_post_layers'=>'Warstwy słupka JONIEC','j_base_layers'=>'Warstwy podmurówki JONIEC'];
    $allowedVariant=['model','height','color','module','profile','spacing','c_w','c_d','c_spacing','c_rail','c_post','j_infill','j_masonry_color'];
    ?>
    <details class="admin-param-set admin-wide" <?= $variant?'open':'' ?>><summary>Geometria i opcje narzędzia</summary><div class="admin-grid">
        <?php foreach ($choices as $key=>[$label,$choicesForField]) {
            if ($variant&&!in_array($key,$allowedVariant,true)) continue;
            adminSelect($label,'params['.$key.']',[''=>'Domyślnie']+$choicesForField,$values[$key]??'');
        }
        foreach ($plain as $key=>$label) {
            if ($variant&&!in_array($key,$allowedVariant,true)) continue;
            adminField($label,'params['.$key.']',$values[$key]??'');
        }
        foreach (array_diff_key($values,$choices,$plain) as $key=>$value): ?>
            <input type="hidden" name="params[<?= e($key) ?>]" value="<?= e((string)$value) ?>">
        <?php endforeach; ?>
    </div></details><?php
}

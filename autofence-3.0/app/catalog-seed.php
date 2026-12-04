<?php
declare(strict_types=1);

function catalogProductDefaults(): array
{
    return ['sku'=>'','slug'=>'','category'=>'','brand'=>'autofence','name'=>'','status'=>'draft','intro'=>'','description'=>'',
        'material'=>'','privacy'=>'','usage_text'=>'','unit'=>'szt.','height_mm'=>0,'color'=>'','price_net'=>null,'labor_net'=>null,
        'approved'=>0,'spec'=>[],'gallery'=>[],'seo_title'=>'','seo_description'=>'','document_url'=>'','sort_order'=>100];
}

function catalogVariantDefaults(): array
{
    return ['sku'=>'','product_sku'=>'','label'=>'','height_mm'=>0,'color'=>'','price_net'=>null,'labor_net'=>null,'spec'=>[],'sort_order'=>100];
}

function catalogInsertSeed(PDO $db,string $table,array $shape): PDOStatement
{
    $keys=implode(',',array_keys($shape));
    $parameters=implode(',',array_fill(0,count($shape),'?'));
    return $db->prepare("INSERT IGNORE INTO {$table} ({$keys}) VALUES ({$parameters})");
}

function seedCatalog(PDO $db): void
{
    $catalog=require __DIR__.'/../config/catalog.php';
    $p=require __DIR__.'/../config/pricing.php';
    $db->beginTransaction();
    try {
        $categories=$db->prepare('INSERT IGNORE INTO af_catalog_categories (slug,label,section,description,question,answer,family,image,sort_order) VALUES (?,?,?,?,?,?,?,?,?)');
        $i=0;
        foreach ($catalog['categories'] as $slug=>$category) $categories->execute([$slug,...$category,++$i]);
        $brands=$db->prepare('INSERT IGNORE INTO af_catalog_brands (slug,name,website) VALUES (?,?,?)');
        foreach ($catalog['brands'] as $slug=>$brand) $brands->execute([$slug,...$brand]);
        $product=catalogInsertSeed($db,'af_catalog_products',catalogProductDefaults());
        $variant=catalogInsertSeed($db,'af_catalog_variants',catalogVariantDefaults());
        $add=static function(string $category,string $slug,string $name,array $spec,array $extra=[],array $variants=[]) use ($catalog,$product,$variant,$p): void {
            $sku='AF-'.strtoupper($slug);
            [$label,,$summary,,,,$photo]=$catalog['categories'][$category];
            $params=$spec['params']??[];
            if (!empty($spec['rate'])) $spec['base_rate']=catalogPriceValue($p,$spec['rate']);
            $row=array_replace(catalogProductDefaults(),[
                'sku'=>$sku,'slug'=>$slug,'category'=>$category,'name'=>$name,'status'=>'demo','intro'=>$spec['lead']??$summary,
                'description'=>$spec['description']??$summary,'height_mm'=>($params['height']??0)*10,'color'=>(string)($params['color']??''),
                'gallery'=>["/assets/{$photo}-640.webp"],'spec'=>$spec,
            ],$extra);
            $row['spec']=json_encode($row['spec'],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $row['gallery']=json_encode($row['gallery'],JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $product->execute(array_values($row));
            foreach ($variants as $index=>[$label,$params]) {
                $variant->execute(array_values(array_replace(catalogVariantDefaults(),[
                    'sku'=>$sku.'-V'.($index+1),'product_sku'=>$sku,'label'=>$label,
                    'height_mm'=>($params['height']??0)*10,'color'=>(string)($params['color']??''),'sort_order'=>$index+1,
                    'spec'=>json_encode(['params'=>$params],JSON_THROW_ON_ERROR),
                ])));
            }
        };
        $fence=static fn(array $params,array $extra=[]): array => ['tool'=>'studio','kind'=>'fence','params'=>$params+['color'=>'7016','length'=>'16','height'=>150,'module'=>250]]+$extra;
        $palette=[['RAL 9005 · czarny',['color'=>'9005']],['RAL 7035 · jasny szary',['color'=>'7035']],['Wysokość 1,75 m',['height'=>175]]];
        foreach (array_slice($catalog['categories'],0,10,true) as $key=>[$categoryLabel,,,,,$family]) {
            if ($family==='grzebieniowe') {
                foreach ($p['comb']['models'] as $model=>[$name,$w,$d,$spacing,$rail,$post,$height]) {
                    $description="Profil stalowy {$w} × {$d} mm, prześwit {$spacing} mm. Pionowe profile mocowane są do dolnej belki. Góra pozostaje otwarta.";
                    $add($key,'grzebien-'.$model,'Grzebień '.$name,$fence(['type'=>$family,'model'=>$model,'height'=>$height],['lead'=>$description]),
                        ['material'=>'Stal','privacy'=>'medium','unit'=>'m','usage_text'=>'Front posesji','sort_order'=>$model==='premium'?3:($model==='standard'?17:44)],$palette);
                }
            } elseif ($family==='joniec') {
                foreach ($p['joniec']['systems'] as $system=>$data) {
                    $params=['type'=>'joniec','j_system'=>$system];
                    $sku=$data['posts'][0];
                    $add($key,$system.'-front',$data['name'].' · front modułowy',$fence($params,['details'=>['Bloczek słupka'=>$sku],
                        'lead'=>'Przykładowy układ z bloczków '.$sku.', murowanym słupkiem i przęsłami. Dobierz kolory i wypełnienie w konfiguratorze.']),
                        ['brand'=>'joniec','material'=>'Beton i stal','privacy'=>'medium','unit'=>'m','document_url'=>$data['source'],'sort_order'=>$system==='horizon'?4:31],
                        [['Palisada pionowa',['j_infill'=>'vertical']],['Grzebień',['j_infill'=>'comb']],['Mur pełny',['j_infill'=>'wall']]]);
                }
            } else {
                foreach ($p['models'][$family] as $model=>[$name]) {
                    $params=['type'=>$family,'model'=>$model];
                    $privacy=match($family){'panelowe-2d','panelowe-3d','frontowe'=>'open','betonowe','zaluzjowe'=>'high',default=>'medium'};
                    $label=$key==='przemyslowe'?'Panel przemysłowy '.$name:$name;
                    $add($key,$key.'-'.$model,$label,$fence($params,['rate'=>'types.'.$family.'.1','rate_factor'=>100,'labor_rate'=>'mounting.'.$family,'labor_factor'=>100]),
                        ['unit'=>'m','material'=>$family==='betonowe'?'Beton':'Stal','privacy'=>$privacy,'usage_text'=>$key==='przemyslowe'?'Zakład, magazyn, parking':'Dom i posesja','sort_order'=>$model==='standard'?10:46],$palette);
                }
            }
        }
        foreach (['sliding'=>'bramy-przesuwne','swing'=>'bramy-dwuskrzydlowe'] as $kind=>$category) {
            foreach (array_keys($p['gates'][$kind][1]) as $width) {
                $name='Brama '.strtolower($p['gates'][$kind][0]).' '.meters($width);
                $add($category,$category.'-'.$width,$name,['tool'=>'studio','kind'=>$kind,'params'=>['type'=>'palisadowe-poziome',$kind=>$width,'length'=>'16'],
                    'details'=>['Światło wjazdu'=>meters($width)],'rate'=>'gates.'.$kind.'.1.'.$width,'rate_factor'=>100,
                    'labor_rate'=>'gates.'.$kind.'.2','labor_factor'=>100],['material'=>'Stal','color'=>'7016'],array_slice($palette,0,2));
            }
        }
        foreach ([90,100,120] as $width) {
            $add('furtki','furtka-'.$width,'Furtka palisadowa '.meters($width),['tool'=>'studio','kind'=>'wicket',
                'params'=>['type'=>'palisadowe-pionowe','wicket'=>1,'wicket_width'=>$width,'length'=>'16'],'details'=>['Światło przejścia'=>meters($width)],
                'rate'=>'wicket.rate','rate_factor'=>$width,'labor_rate'=>'wicket.mounting','labor_factor'=>100],['material'=>'Stal','color'=>'7016'],array_slice($palette,0,2));
        }
        foreach ([
            ['przesla','przeslo-panel','Przęsło panelowe', 'types.panelowe-3d.1',250,'Stal','m'],
            ['przesla','przeslo-palisada','Przęsło palisady poziomej','types.palisadowe-poziome.1',250,'Stal','m'],
            ['slupki','slupek-60','Słupek stalowy 60 × 60 mm','design_rates.posts.60',1,'Stal','szt.'],
            ['slupki','slupek-80','Słupek stalowy 80 × 80 mm','design_rates.posts.80',1,'Stal','szt.'],
            ['slupki','slupek-120','Słupek wzmocniony 120 × 120 mm','design_rates.posts.120',1,'Stal','szt.'],
            ['podmurowki','podmurowka-20','Podmurówka prefabrykowana 20 cm','foundations.prefab.1',100,'Beton','m'],
            ['podmurowki','podmurowka-30','Podmurówka fakturowana 30 cm','foundations.stone.1',100,'Beton','m'],
            ['akcesoria','obejma','Obejma panelowa','design_rates.clamp',1,'Stal','szt.'],
            ['akcesoria','mocowanie','Mocowanie przęsła','design_rates.fastener',1,'Stal','kpl.'],
            ['akcesoria','fotokomorki','Komplet fotokomórek','planner.equipment.photocells',1,'','kpl.'],
            ['akcesoria','daszek-ch28','Daszek JONIEC CH28','joniec.caps.CH28.3',1,'Beton','szt.'],
            ['napedy','naped-przesuwny','Napęd do bramy przesuwnej','motors.standard.1.sliding',100,'','kpl.'],
            ['napedy','naped-skrzydlowy','Napęd do bramy dwuskrzydłowej','motors.standard.1.swing',100,'','kpl.'],
            ['szlabany','szlaban-300','Szlaban do przejazdu 3 m','planner.barrier.300',1,'','kpl.'],
            ['szlabany','szlaban-400','Szlaban do przejazdu 4 m','planner.barrier.400',1,'','kpl.'],
            ['wideodomofony','wideodomofon','Wideodomofon przy furtce','planner.equipment.intercom',1,'','kpl.'],
            ['monitoring','kamera-zewnetrzna','Kamera zewnętrzna',null,1,'','szt.'],
            ['monitoring','rejestrator','Rejestrator monitoringu',null,1,'','szt.'],
            ['monitoring','przewody-monitoringu','Okablowanie do monitoringu',null,1,'','kpl.'],
            ['uslugi','usluga-montaz-panelowy','Montaż ogrodzenia panelowego','mounting.panelowe-3d',100,'','m'],
            ['uslugi','usluga-montaz-bramy','Montaż bramy przesuwnej','gates.sliding.2',100,'','kpl.'],
            ['uslugi','usluga-fundament','Wykonanie fundamentu JONIEC','joniec.rates.footing_labor',1,'','m'],
        ] as [$category,$slug,$name,$rate,$factor,$material,$unit]) {
            if ($category==='przesla') $factor=100;
            $add($category,$slug,$name,['tool'=>'item','kind'=>$category==='uslugi'?'service':'item','rate'=>$rate,'rate_factor'=>$factor],
                ['unit'=>$unit,'material'=>$material,'brand'=>$slug==='daszek-ch28'?'joniec':'autofence']);
        }
        foreach (catalogKits() as $slug=>[$label,$facets]) {
            $add('zestawy','zestaw-'.$slug,$label,$facets,['unit'=>'kpl.','sort_order'=>30]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function catalogKits(): array
{
    $studio=static fn(array $params): array=>['tool'=>'studio','kind'=>'kit','params'=>$params+['length'=>'16','labor'=>1]];
    $parts=static fn(array $items): array=>['tool'=>'basket','kind'=>'kit','parts'=>$items];
    return [
        'panel25'=>['Ogrodzenie panelowe · 25 m',$studio(['type'=>'panelowe-3d','length'=>'25'])],
        'panel50'=>['Ogrodzenie panelowe · 50 m',$studio(['type'=>'panelowe-3d','length'=>'50'])],
        'panel100'=>['Ogrodzenie panelowe · 100 m',$studio(['type'=>'panelowe-3d','length'=>'100'])],
        'podmurowka'=>['Panele z podmurówką',$studio(['type'=>'panelowe-2d','length'=>'30','foundation'=>'prefab'])],
        'palisada'=>['Palisada pozioma z wjazdem',$studio(['type'=>'palisadowe-poziome','sliding'=>400])],
        'grzebien'=>['Ogrodzenie grzebieniowe z furtką',$studio(['type'=>'grzebieniowe','model'=>'premium','wicket'=>1])],
        'front'=>['Front premium z bramą dwuskrzydłową',$studio(['type'=>'frontowe','model'=>'premium','color'=>'9005','swing'=>400])],
        'horizon'=>['JONIEC ROMA Horizon',$studio(['type'=>'joniec','j_system'=>'horizon'])],
        'gorc'=>['JONIEC GORC de Luxe',$studio(['type'=>'joniec','j_system'=>'gorc-deluxe','j_infill'=>'vertical'])],
        'joniec-grzebien'=>['JONIEC z grzebieniem',$studio(['type'=>'joniec','j_infill'=>'comb','c_w'=>40,'c_d'=>80,'c_spacing'=>50,'c_rail'=>'hidden'])],
        'joniec-palisada'=>['JONIEC z palisadą i furtką',$studio(['type'=>'joniec','j_base_layers'=>2,'j_infill'=>'horizontal','wicket'=>1])],
        'brama-przesuwna'=>['Brama przesuwna z napędem',$studio(['type'=>'palisadowe-poziome','sliding'=>400,'motor'=>'standard'])],
        'brama-skrzydlowa'=>['Brama dwuskrzydłowa z napędem',$studio(['type'=>'palisadowe-pionowe','swing'=>400,'motor'=>'standard'])],
        'brama-i-wejscie'=>['Brama, furtka i wideodomofon',$studio(['type'=>'grzebieniowe','sliding'=>400,'wicket'=>1,'intercom'=>1])],
        'posesja'=>['Kompletny front posesji',$studio(['type'=>'joniec','length'=>'20','sliding'=>400,'wicket'=>1,'motor'=>'standard','j_intercom'=>1,'slide_direction'=>'left'])],
        'przemysl'=>['Ogrodzenie przemysłowe z napędem',$studio(['type'=>'panelowe-2d','model'=>'premium','length'=>'50','height'=>200,'sliding'=>500,'motor'=>'intensive'])],
        'monitoring4'=>['Monitoring · 4 kamery',$parts([['AF-KAMERA-ZEWNETRZNA',4],['AF-REJESTRATOR',1],['AF-PRZEWODY-MONITORINGU',1]])],
        'monitoring8'=>['Monitoring · 8 kamer',$parts([['AF-KAMERA-ZEWNETRZNA',8],['AF-REJESTRATOR',1],['AF-PRZEWODY-MONITORINGU',1]])],
        'kontrola-wjazdu'=>['Kompletny system kontroli wjazdu',$parts([['AF-SZLABAN-300',1],['AF-FOTOKOMORKI',1],['AF-WIDEODOMOFON',1]])],
        'dzialka'=>['Ogrodzenie całej działki',['tool'=>'planner','kind'=>'kit','preset'=>'joniec-front']],
    ];
}

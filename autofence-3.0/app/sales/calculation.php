<?php
declare(strict_types=1);

const SALES_COSTS = [
    'material'=>'Zakup materiałów', 'production'=>'Produkcja', 'labor'=>'Robocizna',
    'equipment'=>'Sprzęt', 'transport'=>'Transport', 'extra'=>'Koszty dodatkowe',
];
const SALES_UNITS = ['mb.', 'm', 'm²', 'm³', 'szt.', 'kpl.', 'kg', 'tona', 'roboczogodzina', 'maszynogodzina', 'km', 'usługa'];
const SALES_RMS = ['R'=>'Robocizna', 'M'=>'Materiały', 'S'=>'Sprzęt'];
const SALES_RESOURCES = [''=>'Nie przypisano','material'=>'Materiały','labor'=>'Robocizna','equipment'=>'Sprzęt'];
const SALES_RMS_WORK = [
    'panel'=>'Ogrodzenia panelowe','slat'=>'Ogrodzenia palisadowe','comb'=>'Ogrodzenia grzebieniowe','joniec'=>'Ogrodzenia JONIEC',
    'concrete'=>'Ogrodzenia betonowe','access'=>'Bramy i furtki','automation'=>'Automatyka','barrier'=>'Szlabany','camera'=>'Monitoring',
    'intercom'=>'Wideodomofony','earth'=>'Roboty ziemne','foundation'=>'Fundamenty','paving'=>'Kostka brukowa','public'=>'Inwestycje publiczne','subcontract'=>'Podwykonawstwo',
];
const SALES_POLICIES = [
    'minimum'=>'Minimalna marża', 'target'=>'Docelowa marża', 'material_markup'=>'Narzut na materiały',
    'labor_markup'=>'Narzut na robociznę', 'overhead'=>'Koszty pośrednie', 'discount'=>'Rabat dla klienta',
    'contractor_discount'=>'Rabat dla generalnego wykonawcy',
];
const SALES_TERMS = [
    'advance'=>'Zaliczka','deposit'=>'Zadatek','materials'=>'Płatność za materiały','completion'=>'Płatność po zakończeniu','stage'=>'Płatność etapowa',
];
const SALES_SCHEDULE = [
    'payment_due'=>'Termin płatności','valid_until'=>'Ważna do','installation'=>'Planowany termin montażu','lead_time'=>'Szacowany czas realizacji',
];
const SALES_COMPANY = [
    'name'=>'Nazwa firmy','address'=>'Adres firmy','nip'=>'NIP','email'=>'E-mail','phone'=>'Telefon','website'=>'Strona WWW',
];

function salesText(array $input,string $field,int $max,bool $required=false): string
{
    $value=$input[$field]??'';
    if (!is_string($value)||!preg_match('/\A.{0,'.$max.'}\z/su',$value)||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$value)) {
        throw new DomainException('Sprawdź długość i znaki w polu „'.$field.'”.');
    }
    $value=trim($value);
    if ($required&&$value==='') throw new DomainException('Uzupełnij pole „'.$field.'”.');
    return $value;
}

function salesEmail(array $input,string $field,bool $required=false): string
{
    $email=salesText($input,$field,254,$required);
    if ($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Wpisz poprawny adres e-mail.');
    return strtolower($email);
}

/** Fixed point input. Money uses grosze, percentages basis points and quantities thousandths. */
function salesDecimal(mixed $value,int $scale,int $max,string $label,int $minimum=0): int
{
    if ($value===''||$value===null) $value='0';
    if (!is_string($value)&&!is_int($value)) throw new DomainException('Wpisz liczbę w polu „'.$label.'”.');
    $value=str_replace(',','.',trim((string)$value));
    if (!preg_match('/\A(\d{1,9})(?:\.(\d{1,'.$scale.'}))?\z/D',$value,$parts)) {
        throw new DomainException('Wpisz liczbę w polu „'.$label.'” (maks. '.$scale.' miejsca po przecinku).');
    }
    $amount=(int)$parts[1]*(10 ** $scale)+(int)str_pad($parts[2]??'',$scale,'0');
    if ($amount<$minimum||$amount>$max) throw new DomainException('Wartość w polu „'.$label.'” wykracza poza dopuszczalny zakres.');
    return $amount;
}

function salesAmount(mixed $value,string $label): int
{
    return salesDecimal($value,2,1000000000,$label);
}

function salesPrice(int|float|null $cents): string
{
    return $cents===null?'':number_format($cents/100,2,'.','');
}

function salesQuantity(int $milli): string
{
    return rtrim(rtrim(number_format($milli/1000,3,'.',''),'0'),'.');
}

/** Round half up without multiplying the entire running total by a percentage. */
function salesScale(int $amount,int $factor,int $base): int
{
    return intdiv($amount,$base)*$factor+intdiv(($amount%$base)*$factor+intdiv($base,2),$base);
}

function salesJson(mixed $value): string
{
    return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}

function salesReadJson(mixed $raw,int $limit=3800000): array
{
    if (!is_string($raw)||strlen($raw)>$limit) throw new DomainException('Dane mają nieprawidłowy format lub przekraczają limit.');
    $data=json_decode($raw,true,40);
    if (!is_array($data)||json_last_error()!==JSON_ERROR_NONE) throw new DomainException('Wybierz prawidłowy plik lub treść JSON.');
    return $data;
}

function salesRows(mixed $raw,int $max): array
{
    if (!is_array($raw)||!array_is_list($raw)||count($raw)>$max) throw new DomainException('Sprawdź format i liczbę pozycji.');
    foreach ($raw as $entry) if (!is_array($entry)) throw new DomainException('Sprawdź format pozycji.');
    return $raw;
}

function salesPolicy(array $raw): array
{
    $policy=[];
    foreach (SALES_POLICIES as $key=>$label) {
        $limit=match($key) {'target','minimum'=>9500,'discount','contractor_discount'=>10000,default=>50000};
        $policy[$key]=salesDecimal($raw[$key]??null,2,$limit,$label);
    }
    return $policy;
}

function salesLine(array $row,array $policy): array
{
    $qty=salesDecimal($row['quantity']??null,3,100000000,'Ilość',1);
    $line=[
        'name'=>salesText($row,'name',180,true),'description'=>salesText($row,'description',1600),
        'sku'=>salesText($row,'sku',65),'unit'=>salesText($row,'unit',32,true),'quantity'=>$qty,
        'markup'=>salesDecimal($row['markup']??null,2,50000,'Narzut'),
        'discount_rate'=>salesDecimal($row['discount']??null,2,10000,'Rabat pozycji'),
        'vat_rate'=>salesDecimal($row['vat']??'23',2,10000,'Stawka VAT'),
        'demo'=>($row['demo']??false)===true,'pending'=>($row['pending']??false)===true,'review_costs'=>($row['review_costs']??false)===true,
    ];
    $resource=$row['resource']??'';
    if (!is_string($resource)||!array_key_exists($resource,SALES_RESOURCES)) throw new DomainException('Wybierz prawidłowy rodzaj zasobu.');
    $line['resource']=$resource;
    $costs=[];
    foreach (SALES_COSTS as $key=>$label) $costs[$key]=salesAmount($row[$key]??null,$label);
    $directCosts=array_map(static fn(int $cost)=>salesScale($cost,$qty,1000),$costs);
    $rms=[];
    foreach (salesRows($row['rms']??[],35) as $component) {
        $type=$component['type']??'';
        if (!is_string($type)||!isset(SALES_RMS[$type])) throw new DomainException('Wybierz rodzaj składnika RMS.');
        $norm=salesDecimal($component['norm']??null,3,100000000,'Norma własna',1);
        $rate=salesAmount($component['rate']??null,'Stawka RMS');
        $cost=salesScale($norm,$rate,1000);
        $rms[]=[
            'type'=>$type,'name'=>salesText($component,'name',150,true),'unit'=>salesText($component,'unit',32,true),
            'norm'=>$norm,'rate'=>$rate,'quantity'=>salesScale($norm,$qty,1000),'amount'=>salesScale($cost,$qty,1000),
        ];
        $costs[match($type) {'R'=>'labor','M'=>'material','S'=>'equipment'}]+=$cost;
    }
    $costs['indirect']=salesScale(array_sum($costs),$policy['overhead'],10000);
    $unitCost=array_sum($costs);
    if ($unitCost>1000000000000) throw new DomainException('Koszt obliczony dla pozycji jest zbyt wysoki.');
    $marked=$unitCost+salesScale($costs['material'],$policy['material_markup'],10000)+salesScale($costs['labor'],$policy['labor_markup'],10000);
    $automatic=salesScale($marked,10000+$line['markup'],10000);
    if ($policy['target']>0) $automatic=max($automatic,intdiv($unitCost*10000+(9999-$policy['target']),10000-$policy['target']));
    $unitPrice=($row['sale']??'')!=='' ? salesAmount($row['sale'],'Cena sprzedaży netto'):$automatic;
    if ($line['pending']) $unitPrice=0;
    if ($unitPrice>1000000000000) throw new DomainException('Kwota obliczona dla pozycji jest zbyt wysoka.');
    $before=salesScale($unitPrice,$qty,1000);
    $net=$before;
    foreach ([$line['discount_rate'],$policy['discount'],$policy['contractor_discount']] as $rate) $net-=salesScale($net,$rate,10000);
    $vat=salesScale($net,$line['vat_rate'],10000);
    foreach ($costs as &$cost) $cost=salesScale($cost,$qty,1000);
    unset($cost);
    return $line+[
        'unit_price'=>$unitPrice,'before_discount'=>$before,'rebate'=>$before-$net,'net'=>$net,'vat'=>$vat,'gross'=>$net+$vat,
        'costs'=>$costs,'direct_costs'=>$directCosts,'cost'=>array_sum($costs),'profit'=>$net-array_sum($costs),'rms'=>$rms,
    ];
}

function salesProfit(array $totals,array $policy): array
{
    $profit=$totals['net']-$totals['cost'];
    $margin=$totals['net']>0?round(100*$profit/$totals['net'],2):null;
    $markup=$totals['cost']>0?round(100*$profit/$totals['cost'],2):null;
    return ['profit'=>$profit,'margin'=>$margin,'markup'=>$markup,
        'below_cost'=>$profit<0,'below_margin'=>$margin!==null&&$margin<$policy['minimum']/100];
}

function salesCalculate(array $input): array
{
    $policy=salesPolicy(is_array($input['policy']??null)?$input['policy']:[]);
    $variants=salesRows($input['variants']??[],8);
    if (!$variants) throw new DomainException('Dodaj przynajmniej jeden wariant.');
    $computed=[];
    $allLines=0;
    $names=[];
    foreach ($variants as $variant) {
        $name=salesText($variant,'name',90,true);
        if (isset($names[$name])) throw new DomainException('Nadaj każdemu wariantowi inną nazwę.');
        $names[$name]=true;
        $totals=array_fill_keys(['net','vat','gross','cost','rebate'],0);
        $costs=array_fill_keys([...array_keys(SALES_COSTS),'indirect'],0);
        $vatTotals=[];
        $lines=[];
        $demo=$pending=$reviewCosts=false;
        foreach (salesRows($variant['lines']??[],100) as $row) {
            if (++$allLines>240) throw new DomainException('Oferta może zawierać do 240 pozycji we wszystkich wariantach.');
            $line=salesLine($row,$policy);
            foreach ($totals as $key=>&$value) $value+=$line[$key];
            unset($value);
            foreach ($costs as $key=>&$value) $value+=$line['costs'][$key];
            unset($value);
            $vatTotals[$line['vat_rate']]=($vatTotals[$line['vat_rate']]??0)+$line['vat'];
            $demo=$demo||$line['demo'];
            $pending=$pending||$line['pending'];
            $reviewCosts=$reviewCosts||$line['review_costs'];
            $lines[]=$line;
        }
        $computed[]=[
            'name'=>$name,'scope'=>salesText($variant,'scope',1500),'lines'=>$lines,'costs'=>$costs,
            'taxes'=>$vatTotals,'demo'=>$demo,'pending'=>$pending,'review_costs'=>$reviewCosts,
        ]+$totals+salesProfit($totals,$policy);
    }
    return ['variants'=>$computed,'policy'=>$policy];
}

function salesPublicVariant(array $variant): array
{
    $lines=array_map(static fn(array $line)=>array_intersect_key($line,array_flip(
        ['name','description','sku','unit','quantity','unit_price','rebate','net','vat_rate','vat','gross','demo','pending']
    )),$variant['lines']);
    return array_replace(array_intersect_key($variant,array_flip(['name','scope','net','vat','gross','rebate','taxes','demo','pending'])),['lines'=>$lines]);
}

function salesRmsTotals(array $lines): array
{
    $res=['R'=>[],'M'=>[],'S'=>[]];
    foreach ($lines as $line) {
        foreach ($line['rms'] as $entry) {
            $type=$entry['type'];
            $key=salesJson([$entry['name'],$entry['unit'],$entry['rate']]);
            if (!isset($res[$type][$key])) {
                $res[$type][$key]=array_intersect_key($entry,array_flip(['name','unit','rate']))+['amount'=>0,'quantity'=>0];
            }
            $res[$type][$key]['quantity']+=$entry['quantity'];
            $res[$type][$key]['amount']+=$entry['amount'];
        }
    }
    return array_map('array_values',$res);
}

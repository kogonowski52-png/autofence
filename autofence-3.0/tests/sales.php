<?php
declare(strict_types=1);

require __DIR__.'/../app/sales/calculation.php';
require __DIR__.'/../app/sales/production.php';
require __DIR__.'/../app/sales/imports.php';

function eq(mixed $actual,mixed $expected,string $message): void
{
    if ($actual!==$expected) throw new RuntimeException($message.' · oczekiwano '.json_encode($expected).', było '.json_encode($actual));
}

$line=array_replace(salesBlankLine('Montaż przęseł','mb.','23'),[
    'quantity'=>'2.500','sale'=>'1000.00','material'=>'300','production'=>'20','labor'=>'30','equipment'=>'40','transport'=>'50','extra'=>'60',
    'discount'=>'10','rms'=>[
        ['type'=>'R','name'=>'Praca montera','unit'=>'roboczogodzina','norm'=>'0.25','rate'=>'100'],
        ['type'=>'M','name'=>'Kruszywo','unit'=>'kg','norm'=>'2','rate'=>'10'],
        ['type'=>'S','name'=>'Koparka','unit'=>'maszynogodzina','norm'=>'0.1','rate'=>'150'],
    ],
]);
$input=['policy'=>['discount'=>'5','contractor_discount'=>'4','minimum'=>'35','overhead'=>'10'],
    'variants'=>[['name'=>'Premium','scope'=>'Zakres testowy','lines'=>[$line]]]];
$variant=salesCalculate($input)['variants'][0];
eq($variant['net'],205200,'Rabat 10%, 5% i 4% liczony kolejno');
eq($variant['vat'],47196,'VAT od netto');
eq($variant['gross'],252396,'Brutto');
eq($variant['cost'],154000,'Koszt własny i pośredni');
eq($variant['profit'],51200,'Zysk netto przed podatkiem');
eq($variant['margin'],24.95,'Marża od przychodu');
eq($variant['markup'],33.25,'Narzut od kosztu');
eq($variant['below_margin'],true,'Próg rentowności');
eq(salesRmsTotals($variant['lines'])['R'][0]['quantity'],625,'RMS z ilością ułamkową');
eq(salesRmsTotals($variant['lines'])['M'][0]['amount'],5000,'RMS materiały');
$public=salesPublicVariant($variant);
eq(isset($public['cost'])||isset($public['lines'][0]['rms'])||isset($public['lines'][0]['profit']),false,'Publiczna projekcja cen');
$line['sale']='4';
$loss=salesCalculate(['variants'=>[['name'=>'Minus','lines'=>[$line]]]])['variants'][0];
eq($loss['below_cost'],true,'Sprzedaż ze stratą');
$line['pending']=true;
$pending=salesCalculate(['variants'=>[['name'=>'Do wyceny','lines'=>[$line]]]])['variants'][0];
eq($pending['gross'],0,'Pozycja do wyceny poza sumą');
$line=salesBlankLine('Przęsło');$line['material']='100';
$forTarget=salesCalculate(['policy'=>['target'=>'20'],'variants'=>[['name'=>'Standard','lines'=>[$line]]]])['variants'][0]['lines'][0];
eq($forTarget['unit_price'],12500,'Cena z docelowej marży');

$stock=['name'=>'Rama','section'=>'rhs','a'=>'40','b'=>'40','wall'=>'2','stock'=>'6000','kg_rate'=>'5','count'=>'2','length'=>'2998'];
$shop=salesProduction(['product'=>'custom','profiles'=>[$stock],'kerf'=>'2',
    'operations'=>['cutting'=>['qty'=>'2','rate'=>'4.5','unit'=>'szt.'],'installation'=>['qty'=>'1','rate'=>'150','unit'=>'usługa']]]);
eq($shop['totals']['pieces'],2,'Liczba detali');
eq($shop['totals']['bars'],1,'Optymalizacja odcinka handlowego');
eq($shop['totals']['kerf'],40,'Rzaz dwóch cięć w dziesiątych mm');
eq($shop['totals']['scrap'],0,'Pełne wykorzystanie odcinka');
eq(round($shop['totals']['stock_weight'],3),14.318,'Masa zakupowa RHS');
eq($shop['totals']['steel'],7159,'Cena pełnej długości handlowej');
eq($shop['factory'],900,'Operacja cięcia');
eq($shop['cost'],23059,'Rozbicie stal, produkcja i montaż');
try {
    salesCut([['name'=>'Za długi','length'=>59999]],60000,20);
    throw new RuntimeException('Przyjęto detal bez miejsca na rzaz.');
} catch (DomainException) {}

foreach (array_diff_key(SALES_PRODUCTS,['custom'=>1]) as $code=>$name) {
    $parts=salesProductionProfiles(['product'=>$code,'width'=>'2500','height'=>'1500','batches'=>'1',
        'pitch'=>'120','stock'=>'6000','counterweight'=>'1200','steel_rate'=>'4.5']);
    eq(count($parts)>0,true,$name.' · profile');
}
echo "OK sprzedaż, VAT, rabaty, RMS, rentowność, zakres publiczny i rozkrój stali\n";

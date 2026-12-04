<?php
declare(strict_types=1);

require_once __DIR__.'/../vendor/fpdf/fpdf.php';

const SALES_CUSTOMER_DOCUMENTS = [
    'standard'=>'Oferta standardowa','premium'=>'Oferta premium z wizualizacją','simple'=>'Oferta uproszczona',
    'business'=>'Oferta dla firmy','contractor'=>'Oferta dla generalnego wykonawcy','compare'=>'Porównanie wariantów',
];
const SALES_INTERNAL_DOCUMENTS = [
    'detailed'=>'Kosztorys szczegółowy','rms'=>'Kosztorys RMS','production'=>'Wewnętrzny kosztorys produkcji','materials'=>'Zestawienie materiałów',
];

function salesPdfText(string $value): string
{
    $value=strtr($value,["\u{00a0}"=>' ',"\u{202f}"=>' ',"\u{2212}"=>'-',"\u{00b2}"=>'2',"\u{00b3}"=>'3']);
    if (function_exists('iconv')) return iconv('UTF-8','Windows-1250//TRANSLIT//IGNORE',$value)?:($value==='0'?'0':'');
    $map=['ą'=>0xb9,'ć'=>0xe6,'ę'=>0xea,'ł'=>0xb3,'ń'=>0xf1,'ó'=>0xf3,'ś'=>0x9c,'ź'=>0x9f,'ż'=>0xbf,
        'Ą'=>0xa5,'Ć'=>0xc6,'Ę'=>0xca,'Ł'=>0xa3,'Ń'=>0xd1,'Ó'=>0xd3,'Ś'=>0x8c,'Ź'=>0x8f,'Ż'=>0xaf,
        '–'=>0x96,'—'=>0x97,'…'=>0x85,'°'=>0xb0,'«'=>0xab,'»'=>0xbb,'„'=>0x84,'”'=>0x94,'×'=>0xd7,'÷'=>0xf7,'Ø'=>0xd8,'·'=>0xb7];
    $map=array_map('chr',$map);
    return preg_replace_callback('/[^\x00-\x7f]/u',static fn($match)=>$map[$match[0]]??'?', $value)??'';
}

final class SalesPdf extends FPDF
{
    private array $ink=[26,39,50];
    private array $dim=[74,90,104];
    private array $accent=[233,90,22];
    private bool $useFont=false;

    public function __construct(private string $label,private string $reference,private bool $internal=false)
    {
        parent::__construct('P','mm','A4');
        $this->SetMargins(16,16,16);
        $this->SetAutoPageBreak(true,21);
        $this->AliasNbPages();
        $this->AddFont('AF','','af-regular.php');
        $this->AddFont('AF','B','af-bold.php');
        $this->useFont=true;
        $this->SetTitle($label.' · '.$reference,true);
        $this->SetCreator('AutoFence 3.0 Build 1006',true);
        $this->AddPage();
    }

    public function Header()
    {
        $this->SetFillColor(...$this->ink);$this->Rect(0,0,210,29,'F');
        $this->SetFillColor(...$this->accent);
        $this->Rect(16,11,2,9,'F');$this->Rect(19.2,9,2,11,'F');$this->Rect(22.4,6.8,2,13.2,'F');
        $this->SetTextColor(255,255,255);$this->SetFont('AF','B',18);
        $this->SetXY(28,8.5);$this->Cell(17,12,'Auto',0,0);
        $this->SetTextColor(...$this->accent);$this->Cell(35,12,'Fence',0,0);
        $this->SetXY(91,11);$this->SetTextColor(218,229,235);$this->SetFont('AF','',9);
        $this->Cell(103,7,salesPdfText($this->reference),0,1,'R');
        $this->SetY(39);
    }

    public function Footer()
    {
        if (!$this->useFont) return;
        $this->SetY(-17);$this->SetDrawColor(192,202,209);$this->Line(16,$this->GetY(),194,$this->GetY());
        $this->SetFont('AF','',8);$this->SetTextColor(...$this->dim);
        $this->Cell(138,9,salesPdfText($this->internal?'AutoFence · Dokument wewnętrzny':'AutoFence · '.$this->label),0,0);
        $this->Cell(40,9,salesPdfText('Strona '.$this->PageNo().' / {nb}'),0,0,'R');
    }

    public function heading(string $text,int $size=15): void
    {
        if ($this->GetY()>263) $this->AddPage();
        $this->SetFont('AF','B',$size);$this->SetTextColor(...$this->ink);
        $this->MultiCell(178,$size>20?11:7,salesPdfText($text));
        $this->SetFillColor(...$this->accent);$this->Rect(17,$this->GetY()+1,20,0.7,'F');$this->Ln(5);
    }

    public function paragraph(string $text,int $size=9): void
    {
        if ($text==='') return;
        $this->SetFont('AF','',$size);$this->SetTextColor(...$this->dim);
        $this->MultiCell(178,5.1,salesPdfText($text));$this->Ln(2);
    }

    public function picture(array $file): void
    {
        if ($file['mime']==='image/svg+xml') return;
        $image=@getimagesizefromstring($file['content']);
        if (!$image) return;
        $blob=$file['content'];$type=$image['mime']==='image/png'?'PNG':'JPG';
        if ($image['mime']==='image/webp') {
            if (!function_exists('imagecreatefromstring')) return;
            $resource=@imagecreatefromstring($blob);
            if (!$resource) return;
            ob_start();imagejpeg($resource,null,87);$blob=ob_get_clean();
        }
        $scale=min(178/$image[0],110/$image[1]);
        $w=$image[0]*$scale;$h=$image[1]*$scale;
        if ($this->GetY()+$h+12>270) $this->AddPage();
        $tmp=tempnam(sys_get_temp_dir(),'af-pdf-');
        if ($tmp===false) throw new RuntimeException('Katalog tymczasowy PDF jest niedostępny.');
        try {
            if (file_put_contents($tmp,$blob)!==strlen($blob)) throw new RuntimeException('Nie zapisano obrazu PDF.');
            $this->Image($tmp,16+(178-$w)/2,$this->GetY(),$w,$h,$type);
        } finally { unlink($tmp); }
        $this->Ln($h+2);
        $this->paragraph((SALES_VISUALS[$file['kind']]??'Wizualizacja').' · '.$file['label'],8);
    }

    private function tableHead(array $columns): void
    {
        $this->SetTextColor(255,255,255);$this->SetFillColor(...$this->ink);$this->SetFont('AF','B',8);
        foreach ($columns as [$name,$width]) $this->Cell($width,8,salesPdfText($name),0,0,'L',true);
        $this->Ln();
    }

    public function grid(array $columns,array $rows): void
    {
        if (!$rows) return;
        if ($this->GetY()>256) $this->AddPage();
        $this->tableHead($columns);
        foreach ($rows as $i=>$row) {
            $this->SetFont('AF','',8);
            $wrapped=[];
            foreach ($row as $k=>$value) $wrapped[]=$this->wrap((string)$value,$columns[$k][1]-4);
            $height=4.2*max(array_map('count',$wrapped))+3.2;
            if ($this->GetY()+$height>273) { $this->AddPage();$this->tableHead($columns); }
            $left=16;$top=$this->GetY();
            $this->SetTextColor(...$this->ink);$this->SetFillColor($i%2?249:237,$i%2?250:242,$i%2?251:245);$this->Rect(16,$top,178,$height,'F');
            $this->SetFont('AF','',8);
            foreach ($wrapped as $j=>$parts) {
                foreach ($parts as $k=>$part) {
                    $this->SetXY($left+1,$top+1.6+$k*4.2);
                    $this->Cell($columns[$j][1]-2,4.2,$part);
                }
                $left+=$columns[$j][1];
            }
            $this->SetY($top+$height);
        }
        $this->Ln(5);
    }

    private function wrap(string $value,float $width): array
    {
        $out=[];
        foreach (explode("\n",salesPdfText($value)) as $paragraph) {
            $line='';
            foreach (explode(' ',$paragraph) as $word) {
                if ($line!==''&&$this->GetStringWidth($line.' '.$word)>$width) { $out[]=$line;$line=''; }
                while ($this->GetStringWidth($word)>$width) {
                    $limit=1;
                    while ($this->GetStringWidth(substr($word,0,$limit+1))<=$width) ++$limit;
                    $out[]=substr($word,0,$limit);$word=substr($word,$limit);
                }
                $line.=($line===''?'':' ').$word;
            }
            $out[]=$line;
        }
        return $out;
    }

    public function total(string $label,int $cents,bool $highlight=false): void
    {
        if ($this->GetY()>260) $this->AddPage();
        $this->SetFont('AF','B',$highlight?12:9);
        $this->SetTextColor(...($highlight?$this->accent:$this->ink));
        $this->SetFillColor(241,245,247);
        $this->Cell(102,8,salesPdfText($label),0,0,'L',true);
        $this->Cell(76,8,salesPdfText(money($cents)),0,1,'R',true);
    }
}

function salesGenerateOfferPdf(PDO $db,array $public,string $type): string
{
    $label=SALES_CUSTOMER_DOCUMENTS[$type]??SALES_CUSTOMER_DOCUMENTS['standard'];
    $doc=new SalesPdf($label,$public['number'].' · wersja '.$public['revision']);
    $doc->heading($label,25);
    $doc->paragraph($public['number'].' · '.$public['date'].' · PLN',10);
    $doc->heading($public['title']);
    $company=$public['company'];
    $customer=$public['customer'];
    if (array_filter($company)) {
        $doc->paragraph(implode(' · ',array_filter([$company['name'],$company['address'],$company['nip']?'NIP '.$company['nip']:'',$company['email'],$company['phone'],$company['website']])));
    }
    $line=implode(' · ',array_filter([$customer['name'],$customer['company'],$customer['nip']?'NIP '.$customer['nip']:'',$customer['email'],$customer['phone'],$customer['address']]));
    if ($line!=='') $doc->paragraph('Klient  '.$line);
    if ($customer['site_address']!=='') $doc->paragraph('Adres inwestycji  '.$customer['site_address']);
    $doc->paragraph($public['description']);
    if ($type==='premium') {
        foreach ($public['files'] as $id) {
            $file=salesOne($db,'SELECT kind,label,mime,content FROM af_sales_files WHERE id=?',[$id]);
            if ($file) $doc->picture($file);
        }
    }
    if (count($public['variants'])>1||$type==='compare') {
        $doc->heading('Porównanie wariantów');
        $doc->grid([['Wariant',74],['Netto',36],['VAT',30],['Brutto',38]],array_map(static fn($v)=>[$v['name'],money($v['net']),money($v['vat']),money($v['gross'])],$public['variants']));
    }
    foreach ($public['variants'] as $variant) {
        $doc->heading($variant['name']);
        $doc->paragraph($variant['scope']);
        if ($variant['demo']) $doc->paragraph('Ceny demonstracyjne wymagają potwierdzenia przez AutoFence.');
        if ($variant['pending']) $doc->paragraph('Suma obejmuje pozycje wycenione. Pozostałe pozycje oznaczono jako „Do wyceny”.');
        $compact=$type==='simple';
        $contract=$type==='business'||$type==='contractor';
        $columns=$compact?[['Pozycja',105],['Ilość',29],['Brutto',44]]:
            [[$contract?'Zakres / SKU':'Pozycja',72],['Ilość',23],['Netto/j.',27],['VAT',19],['Netto',37]];
        $rows=array_map(static function($item)use($compact,$contract): array {
            $name=$item['name'].($contract&&$item['sku']!==''?' · '.$item['sku']:'');
            $quantity=salesQuantity($item['quantity']).' '.$item['unit'];
            if ($compact) return [$name,$quantity,$item['pending']?'Do wyceny':money($item['gross'])];
            $description=implode("\n",array_slice(explode("\n",$item['description']),0,12));
            return [$name.($description!==''?"\n".$description:''),$quantity,$item['pending']?'—':money($item['unit_price']),
                salesPrice($item['vat_rate']).'%', $item['pending']?'Do wyceny':money($item['net'])];
        },$variant['lines']);
        $doc->grid($columns,$rows);
        if ($variant['rebate']>0) $doc->total('Rabat łącznie',$variant['rebate']);
        $doc->total('Razem netto',$variant['net']);
        foreach ($variant['taxes'] as $rate=>$vat) $doc->total('VAT '.salesPrice((int)$rate).'%',$vat);
        $doc->total('Razem brutto',$variant['gross'],true);
        $doc->Ln(5);
    }
    if ($public['payments']||array_filter($public['schedule'])) {
        $doc->heading('Płatność i realizacja');
        foreach ($public['payments'] as $key=>$term) $doc->paragraph(SALES_TERMS[$key].'  '.salesTermValue($term));
        foreach (array_filter($public['schedule']) as $key=>$value) $doc->paragraph(SALES_SCHEDULE[$key].'  '.$value);
    }
    if ($public['warranty']!=='') { $doc->heading('Gwarancja');$doc->paragraph($public['warranty']); }
    if ($public['notes']!=='') { $doc->heading('Uwagi');$doc->paragraph($public['notes']); }
    if ($type==='premium'||$type==='business') $doc->paragraph('Wybór wariantu stanowi informację dla AutoFence. Zawarcie umowy odbywa się w odrębnym kroku.',8);
    return $doc->Output('S');
}

function salesTermValue(array $term): string
{
    return $term['mode']==='percent'?salesPrice($term['value']).'%':money($term['value']);
}

function salesRmsRows(array $rms,?string $only=null): array
{
    $rows=[];
    foreach ($rms as $type=>$components) {
        if ($only!==null&&$type!==$only) continue;
        foreach ($components as $item) $rows[]=[$type,$item['name'],salesQuantity($item['quantity']).' '.$item['unit'],money($item['rate']),money($item['amount'])];
    }
    return $rows;
}

function salesInternalPdf(string $title,array $result,string $type,string $mode='detail'): string
{
    $label=SALES_INTERNAL_DOCUMENTS[$type]??SALES_INTERNAL_DOCUMENTS['detailed'];
    $doc=new SalesPdf($label,'AutoFence · dokument wewnętrzny',true);
    $doc->heading($label,23);
    $doc->paragraph($title,11);
    if ($result['demo']??false) $doc->paragraph('Stawki demonstracyjne · do zatwierdzenia');
    if ($type==='production') {
        $tot=$result['totals'];
        $doc->paragraph($result['product'].' · stal 7 850 kg/m3 · rzaz '.($result['kerf']/10).' mm');
        $doc->paragraph('Detale '.$tot['pieces'].' · odcinki handlowe '.$tot['bars'].' · masa detali '.number_format($tot['weight'],2,',',' ').' kg');
        $doc->paragraph('Zakup '.number_format($tot['stock_weight'],2,',',' ').' kg · odcinki resztkowe '.number_format($tot['scrap']/10000,3,',',' ').' m · rzaz '.number_format($tot['kerf']/10000,3,',',' ').' m');
        $doc->paragraph('Odpad łącznie '.number_format(($tot['waste']??$tot['scrap']+$tot['kerf'])/10000,3,',',' ').' m');
        foreach ($result['profiles'] as $profile) {
            $doc->heading($profile['section'].' · '.$profile['dimensions'],11);
            $doc->paragraph($profile['material'].' · odcinek '.$profile['stock']/10 .' mm · koszt '.money($profile['steel']));
            $rows=[];
            foreach ($profile['bars'] as $i=>$bar) {
                $cut=array_map(static fn($v)=>$v['name'].' '.($v['length']/10).' mm',$bar['cuts']);
                foreach (array_chunk($cut,12) as $j=>$parts) $rows[]=[(string)($i+1).($j?' cd.':''),implode(' / ',$parts),($bar['remaining']/10).' mm',($bar['kerf']/10).' mm'];
            }
            $doc->grid([['Odcinek',21],['Detale w kolejności cięcia',107],['Resztka',25],['Rzaz',25]],$rows);
        }
        $doc->heading('Operacje i wyposażenie');
        $doc->grid([['Operacja',75],['Ilość',34],['Stawka',34],['Koszt',35]],
            array_map(static fn($v)=>[$v['name'],salesQuantity($v['qty']).' '.$v['unit'],money($v['rate']),money($v['cost'])],array_values($result['operations'])));
        $doc->total('Stal',$tot['steel']);$doc->total('Produkcja i wyposażenie',$result['factory']);
        $doc->total('Montaż',$result['installation']);$doc->total('Koszt razem',$result['cost'],true);
        $doc->paragraph('Kalkulacja warsztatowa do potwierdzenia. Dobór przekrojów i nośność wymagają osobnego projektu konstrukcyjnego.');
        return $doc->Output('S');
    }
    foreach ($result['variants']??[$result] as $variant) {
        $doc->heading($variant['name']??$title);
        if ($type==='rms') $doc->paragraph('Normy własne (robocizna, materiały i sprzęt).');
        if ($mode!=='summary'&&$type!=='materials') {
            $doc->grid([['Pozycja',68],['Ilość',20],['Koszt',30],['Netto',30],['Brutto',30]],array_map(static fn($line)=>[
                $line['name'],salesQuantity($line['quantity']).' '.$line['unit'],money($line['cost']),money($line['net']),money($line['gross']),
            ],$variant['lines']??[]));
        }
        if ($type==='rms'||$type==='materials') {
            $groups=$variant['rms']??salesRmsTotals($variant['lines']);
            if ($mode==='detail'&&$type==='rms') {
                foreach ($variant['lines'] as $line) {
                    if (!$line['rms']) continue;
                    $doc->paragraph($line['name'].' · '.salesQuantity($line['quantity']).' '.$line['unit']);
                    $doc->grid([['Typ',13],['Nakład jednostkowy',68],['Norma',32],['Stawka',32],['Wartość',33]],
                        array_map(static fn($v)=>[$v['type'],$v['name'],salesQuantity($v['norm']).' '.$v['unit'],money($v['rate']),money($v['amount'])],$line['rms']));
                }
            }
            $only=$type==='materials'?'M':null;
            $doc->grid([['Typ',13],['Zestawienie zasobów',68],['Ilość',32],['Stawka',32],['Wartość',33]],salesRmsRows($groups,$only));
            if ($type==='materials') {
                $doc->grid([['Pozycja',112],['Ilość',31],['Koszt zakupu',35]],array_map(static fn($line)=>[
                    $line['name'],salesQuantity($line['quantity']).' '.$line['unit'],empty($line['direct_costs']['material'])?'—':money($line['direct_costs']['material']),
                ],array_values(array_filter($variant['lines']??[],static fn($line)=>!empty($line['direct_costs']['material'])||($line['resource']??'')==='material'))));
            }
        }
        if ($type!=='materials') {
            foreach ($variant['costs']??[] as $key=>$cost) if ($cost) $doc->total(SALES_COSTS[$key]??'Koszty pośrednie',$cost);
            $doc->total('Koszt realizacji',$variant['cost'],true);
            $doc->total('Przychód netto',$variant['net']);$doc->total('Przewidywany zysk',$variant['profit']);
        }
    }
    return $doc->Output('S');
}

function salesPdfDownload(string $pdf,string $name): void
{
    $filename=trim((string)preg_replace('/[^a-zA-Z0-9._-]+/','-',$name),'-');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'.pdf"');
    header('Content-Length: '.strlen($pdf));
    if (($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD') echo $pdf;
}

function salesCsv(string $name,array $columns,iterable $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$name.'.csv"');
    $stream=fopen('php://output','wb');
    fwrite($stream,"\xEF\xBB\xBF");
    fputcsv($stream,$columns,';','"','');
    foreach ($rows as $row) fputcsv($stream,array_map(static function($value): string {
        $text=(string)$value;
        return preg_match('/\A(?:[\t\r\n]|[\p{Z}\p{C}\s]*[=+@\-])/u',$text)?"'".$text:$text;
    },array_values($row)),';','"','');
    fclose($stream);
}

function salesJsonDownload(string $name,mixed $data): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$name.'.json"');
    echo salesJson($data);
}

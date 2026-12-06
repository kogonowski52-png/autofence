<?php
declare(strict_types=1);

require __DIR__.'/../app/seo/technical.php';
require __DIR__.'/../app/seo/quality.php';

function qualityTest(bool $condition, string $test): void
{
    if (!$condition) throw new RuntimeException($test);
    echo "OK — $test\n";
}

$sections = [
    'Wymiary inwestycji'=>'W Łomży przed rozpoczęciem inwestycji zmierz długości trzech boków i zanotuj wszystkie różnice poziomów.',
    'Podział odcinków'=>'Rozrysuj miejsca narożników, rozdziel pola przy furtce i potwierdź dostęp dla dostawy przed zamówieniem.',
    'Warunki wykonania'=>'W strefach o różnej wysokości oszacuj uskok, uwzględnij poziom przyszłych prac brukarskich i wykonaj kontrolny pomiar.',
];
$a = seoQualityEntry('miasto + usługa','Ogrodzenia Łomża','Pomiar, montaż i transport w Łomży',$sections,[],
    ['town'=>'lomza','town_name'=>'Łomża','service'=>'ogrodzenia-panelowe']);
$b = seoQualityEntry('miasto + usługa','Ogrodzenia Zambrów','Przygotowanie montażu w Zambrowie',array_map(
    static fn(string $text): string => str_replace('Łomży','Zambrowie',$text),$sections),[],
    ['town'=>'zambrow','town_name'=>'Zambrów','service'=>'ogrodzenia-panelowe']);
$thresholds = seoQualityThresholds([]);
$result = seoQualityIssues(seoQualityDocument($a),seoQualityDocument($b),$thresholds);
qualityTest($result['block'] && $result['score'] >= 92 && $result['fragment'] !== '', 'podmiana miejscowości nie tworzy odrębnej treści');
$pairs = seoQualityReport(['/a'=>$a,'/b'=>$b],[],['/a'=>true],$thresholds,[]);
qualityTest($pairs['/b']['pairs']['/a']['otherFragment'] === $pairs['/a']['pairs']['/b']['fragment'], 'raport pokazuje właściwe fragmenty obu stron');

$unique = seoQualityEntry('usługa','Renowacja słupka','Wymiana zawiasu i kontrola mocowania',[
    'Skontaktuj się z wykonawcą w sprawie weryfikacji spawów, rozstawu i śladów korozji.']);
$published = array_replace($a,['status'=>'scheduled']);
$config = ['seo_quality_corpus'=>static fn(): array => ['/a'=>$published,'/c'=>$unique],'seo_settings'=>[]];
$blocked = false;
try { seoQualityAssert($config,'/b',$b); } catch (DomainException $error) { $blocked = str_contains($error->getMessage(),'/a'); }
qualityTest($blocked, 'kolizja z zaplanowaną publikacją blokuje kolejną');
seoQualityAssert($config,'/c',$unique);
qualityTest(true, 'odrębna treść przechodzi kontrolę publikacji');

$groups = ['uslugi'=>['/a'=>null,'/b'=>null,'/c'=>null]];
$review = ['/c'=>['status'=>'review']];
qualityTest(seoQualityScreen($groups,['/a'=>$a,'/b'=>$b,'/c'=>$unique],$review,$thresholds) === ['uslugi'=>['/a'=>null]],
    'sitemap pomija duplikat i wpis wstrzymany w przeglądzie');
qualityTest(seoQualityThresholds(['quality_thresholds'=>['review'=>91,'block'=>48]]) === ['review'=>90,'block'=>93],
    'progi pozostają w określonym zakresie');

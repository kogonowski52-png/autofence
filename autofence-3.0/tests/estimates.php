<?php
declare(strict_types=1);

require __DIR__ . '/../app/estimates.php';
require __DIR__ . '/../app/design.php';
require __DIR__ . '/../app/fence-geometry.php';
require __DIR__ . '/../app/planner.php';
require __DIR__ . '/../app/planner-estimate.php';
require __DIR__ . '/../app/calculators.php';
require __DIR__ . '/../app/fence-scene.php';
require __DIR__ . '/../app/views/components.php';
$pricing = require __DIR__ . '/../config/pricing.php';

function expect(mixed $actual, mixed $expected, string $test): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($test . ': ' . var_export($actual, true) . ' != ' . var_export($expected, true));
    }
}

$base = fenceConfiguration([], $pricing);
expect(estimateFence($base, $pricing)['total'], 425000, 'Default 50 m panel estimate in cents');
$withLabor = fenceConfiguration(['foundation' => 'prefab', 'labor' => '1'], $pricing);
expect(estimateFence($withLabor, $pricing)['total'], 1080000, 'Legacy quick estimate with both extras');

$custom = fenceConfiguration([
    'type' => 'palisadowe-poziome', 'model' => 'premium', 'length' => '26,40', 'height' => 175,
    'color' => '7035', 'foundation' => 'prefab', 'sliding' => 400, 'swing' => 350,
    'wicket' => '1', 'motor' => 'intensive', 'labor' => '1',
], $pricing);
$estimate = estimateFence($custom, $pricing);
expect($estimate['materials'], 2536184, 'Materials with all components');
expect($estimate['labor'], 583800, 'Labor with two powered gates');
expect($estimate['total'], 3119984, 'Custom configuration total');
expect(fenceConfiguration(fenceFields($custom), $pricing), $custom, 'Configuration survives transfer to quote form');
expect(count(fenceScene($custom, $pricing)['openings']), 3, 'Physical model has two gates and a wicket');
expect(str_contains(fenceElevation(fenceScene($custom, $pricing)), 'Przęsła: 26,4 m'), true, 'Drawing includes current dimensions');

foreach ([['length' => '-1'], ['length' => '1.001'], ['height' => '323'], ['color' => ['7016']], ['sliding' => '300'], ['motor' => 'standard']] as $invalid) {
    expect(fenceConfiguration($invalid, $pricing), null, 'Reject invalid parameters ' . json_encode($invalid));
}

[$input, $result] = calculateTool('panele-i-slupki', $calculators['panele-i-slupki'], $pricing, ['length' => '11', 'runs' => '3', 'width' => '250', 'reserve' => '10']);
expect($result['value'], '17 szt.', 'Materials round up independently for each segment');
expect($result['lines']['Słupki'], '16 szt.', 'Shared corner posts');
$input['joining'] = 'separate';
[, $result] = calculateTool('panele-i-slupki', $calculators['panele-i-slupki'], $pricing, $input);
expect($result['lines']['Słupki'], '18 szt.', 'Independent end posts');

echo "OK — wyceny w groszach, dane konfiguracji, SVG i obliczenia paneli.\n";

$design = fenceConfiguration(['advanced'=>'1','basis'=>'total','length'=>'20','sliding'=>400,'wicket'=>1,'segments'=>'6;5;4'], $pricing);
expect($design['length_cm'],1500,'Subtract openings once from total length');
expect($design['design']['corners'],2,'Corner count inferred from unequal segments');
expect(fenceConfiguration(fenceFields($design),$pricing),$design,'Advanced configuration round trip');
$lines = array_merge(...designPlan($design,$pricing));
expect(array_sum(array_column($lines,'cm')),2000,'Full plan includes both openings exactly once');
$invoice = estimateFence($design,$pricing);
expect($invoice['net'],array_sum(array_column($invoice['items'],'amount')),'Itemized net sum in cents');
expect($invoice['total'],$invoice['net']+$invoice['vat'],'Gross cost includes VAT once');
expect(fenceConfiguration(['advanced'=>'1','length'=>'20','segments'=>'12;12'],$pricing),null,'Reject segment sum inconsistent with stated length');

$plain = fenceConfiguration(['advanced'=>'1', 'length'=>'16'], $pricing);
$plainScene = fenceScene($plain, $pricing);
$row = fenceElevationRow($plainScene['runs'][0]);
$moduleWidths = array_column($row['bays'], 'cm');
expect($moduleWidths, [250, 250, 250, 250, 250, 250, 100], 'All modules are drawn with their calculated widths');
expect(round($row['bays'][6]['w'] / $row['bays'][0]['w'], 2), 0.4, 'A cut bay is drawn proportionally');
expect(array_count_values(array_column($row['posts'], 'role')), ['start'=>1,'intermediate'=>6,'end'=>1], 'One post per position');
expect(fenceDrawingSummary($plainScene)['layout'], '6 × 2,5 m + 1 × 1 m', 'Module distribution shown under the drawing');

$sliding = fenceConfiguration(['advanced'=>'1', 'length'=>'16', 'sliding'=>'400', 'slide_direction'=>'left'], $pricing);
$slidingScene = fenceScene($sliding, $pricing);
$slidingSvg = fenceElevation($slidingScene, $sliding['type']);
expect(str_contains($slidingSvg, 'data-travel="left" data-clear-width="400" data-leaf-length="532"'), true, 'A sliding gate shows the configured opening, full leaf length and travel direction');
expect(str_contains($slidingSvg, 'data-bay="sliding" data-offset-cm="800" data-length-cm="400"'), true, 'Gate drawn at its priced position');
expect(substr_count($slidingSvg, 'data-post="gate"'), 2, 'The opening has both gate posts');
expect(fenceDrawingSummary($slidingScene)['cuts'], '2 × 0,5 m', 'Both cuts around a centered opening are counted');
expect(fenceDrawingSummary($slidingScene)['metrics']['Długość całkowita'], '20 m', 'The total includes the gate once');
expect(fenceDrawingSummary($slidingScene)['metrics']['Liczba przęseł'], (string) estimateFence($sliding, $pricing)['spans'], 'Drawing and cost use the same span count');

$long = fenceConfiguration(['advanced'=>'1', 'length'=>'500', 'sliding'=>'400', 'gate_position'=>'start'], $pricing);
$longScene = fenceScene($long, $pricing);
$compressed = fenceElevationRow($longScene['runs'][0]);
expect(count($compressed['breaks']), 1, 'A long sequence uses a marked axis break');
expect(array_sum(array_column($compressed['bays'], 'cm')), 50400, 'Axis break preserves the actual total and gate');
expect(array_sum(array_column($compressed['breaks'], 'count')), 196, 'Axis break states the number of hidden modules');

$corner = fenceConfiguration(['advanced'=>'1', 'path_mode'=>'rectangle', 'sliding'=>'400'], $pricing);
$cornerScene = fenceScene($corner, $pricing);
$cornerSummary = fenceDrawingSummary($cornerScene);
expect($cornerSummary['metrics']['Długość całkowita'], '40 m', 'Each leg of the rectangle keeps its original length');
expect($cornerSummary['metrics']['Długość przęseł'], '36 m', 'Opening subtracted once on the selected side');
expect(count($cornerSummary['sides']), 4, 'The technical summary identifies each side');
expect(str_contains(fenceElevation($cornerScene), 'data-track-shortage="232"'), true, 'Short travel zone is highlighted from the geometry');

echo "OK — proporcje modułów 2D, osie słupków, skrót osi, wymiary i tor bramy.\n";

<?php
declare(strict_types=1);

require __DIR__ . '/../app/estimates.php';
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

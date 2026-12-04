<?php
return [
    'types' => [
        'panelowe-2d' => ['Panelowe 2D', 110, 'mesh2d'],
        'panelowe-3d' => ['Panelowe 3D', 85, 'mesh3d'],
        'palisadowe-poziome' => ['Palisada pozioma', 310, 'horizontal'],
        'palisadowe-pionowe' => ['Palisada pionowa', 290, 'vertical'],
        'zaluzjowe' => ['Żaluzjowe', 365, 'louver'],
        'betonowe' => ['Betonowe', 230, 'concrete'],
        'joniec' => ['Modułowe Joniec', 345, 'block'],
        'frontowe' => ['Frontowe', 320, 'vertical'],
    ],
    'models' => [
        'panelowe-2d' => ['standard' => ['Duo 6/5/6', 0, 15], 'premium' => ['Duo 8/6/8', 23, 18]],
        'panelowe-3d' => ['standard' => ['Forma 3D', 0, 14], 'premium' => ['Forma 3D Gęsta', 19, 20]],
        'palisadowe-poziome' => ['standard' => ['Linia 80', 0, 7], 'premium' => ['Linia Szeroka', 44, 5]],
        'palisadowe-pionowe' => ['standard' => ['Rytm 40', 0, 13], 'premium' => ['Rytm Gęsty', 38, 19]],
        'zaluzjowe' => ['standard' => ['Osłona', 0, 8], 'premium' => ['Osłona Gęsta', 42, 12]],
        'betonowe' => ['standard' => ['Kamień Warstwowy', 0, 5], 'premium' => ['Beton Gładki', 31, 4]],
        'joniec' => ['standard' => ['Bloczek Klasyczny', 0, 6], 'premium' => ['Bloczek Długi', 38, 4]],
        'frontowe' => ['standard' => ['Front Klasyczny', 0, 11], 'premium' => ['Front Gęsty', 37, 17]],
    ],
    'heights' => [100 => 85, 125 => 93, 150 => 100, 175 => 116, 200 => 132],
    'colors' => [
        '7016' => ['Antracyt', '#383e43', 0],
        '9005' => ['Czerń', '#22252a', 0],
        '7024' => ['Grafit', '#4b4d55', 11],
        '8017' => ['Brąz', '#50392f', 16],
        '7035' => ['Jasny szary', '#afb5b2', 16],
        '6005' => ['Zieleń', '#294a3b', 14],
    ],
    'foundations' => [
        'none' => ['Bez podmurówki', 0, 0],
        'prefab' => ['Prefabrykowana · 20 cm', 46, 20],
        'stone' => ['Fakturowana · 30 cm', 78, 30],
    ],
    'mounting' => ['panelowe-2d' => 85, 'panelowe-3d' => 85, 'palisadowe-poziome' => 120, 'palisadowe-pionowe' => 120, 'zaluzjowe' => 125, 'betonowe' => 145, 'joniec' => 160, 'frontowe' => 120],
    'ground' => [
        'level' => ['Równy, dostępny teren', 100],
        'slope' => ['Spadek lub miejscowe utrudnienia', 120],
        'complex' => ['Ograniczony dostęp lub trudne podłoże', 145],
    ],
    'gates' => [
        'sliding' => ['Przesuwna', [350 => 3950, 400 => 4450, 450 => 4950, 500 => 5500], 780],
        'swing' => ['Dwuskrzydłowa', [300 => 2950, 350 => 3300, 400 => 3650, 450 => 4100], 640],
    ],
    'wicket' => ['width' => 100, 'rate' => 980, 'mounting' => 240],
    'motors' => [
        'standard' => ['Do użytku domowego', ['sliding' => 1350, 'swing' => 1620], ['sliding' => 370, 'swing' => 460]],
        'intensive' => ['Do intensywnego użytkowania', ['sliding' => 1990, 'swing' => 2350], ['sliding' => 450, 'swing' => 560]],
    ],
    'panel_widths' => [200, 250, 300],
    'demo' => true,
];

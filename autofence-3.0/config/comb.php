<?php
declare(strict_types=1);

return [
    // Display name, width, depth and clear spacing in millimetres, bottom rail, support, height in cm.
    'models'=>[
        'standard'=>['Linia 40',40,60,55,'visible','steel',150],
        'premium'=>['Kadrowe 60',60,80,40,'hidden','steel',150],
        'filigran'=>['Smukłe 25',25,50,45,'hidden','steel',125],
        'rytm'=>['Rytm 50',50,50,75,'visible','steel',150],
        'glebia'=>['Głębia 40',40,100,35,'hidden','steel',175],
        'miejski'=>['Miejskie 30',30,60,65,'visible','steel',150],
        'monolit'=>['Monolit 80',80,80,45,'hidden','masonry',150],
        'rezydencja'=>['Rezydencja 60',60,100,30,'hidden','masonry',175],
    ],
    // Reference prices are demonstration rates per metre in cents.
    'rates'=>['profile_40x60'=>1240,'rail_visible'=>5750,'rail_hidden'=>8850,'end_fixing'=>1150],
];

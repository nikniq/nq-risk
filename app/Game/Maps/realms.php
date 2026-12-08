<?php

// Board definition. Coordinates are SVG pixels on a 2000x1260 canvas.
return [
    'name' => 'Shattered Realms',
    'description' => '24 territories in five fictional realms. Balanced and quick to learn.',
    'width' => 2000,
    'height' => 1260,
    'armies' => [
        2 => 30,
        3 => 25,
        4 => 20,
        5 => 17,
    ],
    'regions' => [
        'borealis' => [
            'name' => 'Borealis',
            'bonus' => 3,
            'color' => '#5b7a99',
        ],
        'verdan' => [
            'name' => 'Verdan',
            'bonus' => 3,
            'color' => '#5d8a55',
        ],
        'midland' => [
            'name' => 'Midland',
            'bonus' => 4,
            'color' => '#9a7c4a',
        ],
        'oriens' => [
            'name' => 'Oriens',
            'bonus' => 2,
            'color' => '#8a5a8a',
        ],
        'austral' => [
            'name' => 'Austral',
            'bonus' => 2,
            'color' => '#a35d4a',
        ],
    ],
    'territories' => [
        'frostholm' => [
            'name' => 'Frostholm',
            'region' => 'borealis',
            'x' => 300,
            'y' => 200,
        ],
        'ironfjord' => [
            'name' => 'Ironfjord',
            'region' => 'borealis',
            'x' => 600,
            'y' => 180,
        ],
        'wolfmark' => [
            'name' => 'Wolfmark',
            'region' => 'borealis',
            'x' => 900,
            'y' => 230,
        ],
        'skaldheim' => [
            'name' => 'Skaldheim',
            'region' => 'borealis',
            'x' => 1220,
            'y' => 190,
        ],
        'glacierpoint' => [
            'name' => 'Glacierpoint',
            'region' => 'borealis',
            'x' => 1540,
            'y' => 230,
        ],
        'thornwood' => [
            'name' => 'Thornwood',
            'region' => 'verdan',
            'x' => 220,
            'y' => 480,
        ],
        'mossvale' => [
            'name' => 'Mossvale',
            'region' => 'verdan',
            'x' => 500,
            'y' => 520,
        ],
        'emberfield' => [
            'name' => 'Emberfield',
            'region' => 'verdan',
            'x' => 190,
            'y' => 760,
        ],
        'greywater' => [
            'name' => 'Greywater',
            'region' => 'verdan',
            'x' => 490,
            'y' => 800,
        ],
        'lowmarsh' => [
            'name' => 'Lowmarsh',
            'region' => 'verdan',
            'x' => 340,
            'y' => 1020,
        ],
        'kingsreach' => [
            'name' => 'Kingsreach',
            'region' => 'midland',
            'x' => 800,
            'y' => 490,
        ],
        'highcross' => [
            'name' => 'Highcross',
            'region' => 'midland',
            'x' => 1060,
            'y' => 460,
        ],
        'stonegate' => [
            'name' => 'Stonegate',
            'region' => 'midland',
            'x' => 1310,
            'y' => 530,
        ],
        'ashford' => [
            'name' => 'Ashford',
            'region' => 'midland',
            'x' => 790,
            'y' => 750,
        ],
        'duskhollow' => [
            'name' => 'Duskhollow',
            'region' => 'midland',
            'x' => 1060,
            'y' => 730,
        ],
        'redcliff' => [
            'name' => 'Redcliff',
            'region' => 'midland',
            'x' => 1300,
            'y' => 790,
        ],
        'sunspire' => [
            'name' => 'Sunspire',
            'region' => 'oriens',
            'x' => 1620,
            'y' => 490,
        ],
        'jadeport' => [
            'name' => 'Jadeport',
            'region' => 'oriens',
            'x' => 1820,
            'y' => 640,
        ],
        'saltmere' => [
            'name' => 'Saltmere',
            'region' => 'oriens',
            'x' => 1600,
            'y' => 790,
        ],
        'pearlcoast' => [
            'name' => 'Pearlcoast',
            'region' => 'oriens',
            'x' => 1810,
            'y' => 920,
        ],
        'cinderreach' => [
            'name' => 'Cinderreach',
            'region' => 'austral',
            'x' => 840,
            'y' => 1020,
        ],
        'dunesea' => [
            'name' => 'Dunesea',
            'region' => 'austral',
            'x' => 1120,
            'y' => 1040,
        ],
        'coralbay' => [
            'name' => 'Coralbay',
            'region' => 'austral',
            'x' => 1420,
            'y' => 1050,
        ],
        'southwatch' => [
            'name' => 'Southwatch',
            'region' => 'austral',
            'x' => 1160,
            'y' => 1180,
        ],
    ],
    'borders' => [
        0 => [
            0 => 'frostholm',
            1 => 'ironfjord',
        ],
        1 => [
            0 => 'ironfjord',
            1 => 'wolfmark',
        ],
        2 => [
            0 => 'wolfmark',
            1 => 'skaldheim',
        ],
        3 => [
            0 => 'skaldheim',
            1 => 'glacierpoint',
        ],
        4 => [
            0 => 'thornwood',
            1 => 'mossvale',
        ],
        5 => [
            0 => 'thornwood',
            1 => 'emberfield',
        ],
        6 => [
            0 => 'mossvale',
            1 => 'greywater',
        ],
        7 => [
            0 => 'mossvale',
            1 => 'emberfield',
        ],
        8 => [
            0 => 'emberfield',
            1 => 'greywater',
        ],
        9 => [
            0 => 'emberfield',
            1 => 'lowmarsh',
        ],
        10 => [
            0 => 'greywater',
            1 => 'lowmarsh',
        ],
        11 => [
            0 => 'kingsreach',
            1 => 'highcross',
        ],
        12 => [
            0 => 'highcross',
            1 => 'stonegate',
        ],
        13 => [
            0 => 'kingsreach',
            1 => 'ashford',
        ],
        14 => [
            0 => 'highcross',
            1 => 'duskhollow',
        ],
        15 => [
            0 => 'highcross',
            1 => 'ashford',
        ],
        16 => [
            0 => 'stonegate',
            1 => 'redcliff',
        ],
        17 => [
            0 => 'ashford',
            1 => 'duskhollow',
        ],
        18 => [
            0 => 'duskhollow',
            1 => 'redcliff',
        ],
        19 => [
            0 => 'sunspire',
            1 => 'jadeport',
        ],
        20 => [
            0 => 'sunspire',
            1 => 'saltmere',
        ],
        21 => [
            0 => 'jadeport',
            1 => 'saltmere',
        ],
        22 => [
            0 => 'jadeport',
            1 => 'pearlcoast',
        ],
        23 => [
            0 => 'saltmere',
            1 => 'pearlcoast',
        ],
        24 => [
            0 => 'cinderreach',
            1 => 'dunesea',
        ],
        25 => [
            0 => 'dunesea',
            1 => 'coralbay',
        ],
        26 => [
            0 => 'dunesea',
            1 => 'southwatch',
        ],
        27 => [
            0 => 'cinderreach',
            1 => 'southwatch',
        ],
        28 => [
            0 => 'coralbay',
            1 => 'southwatch',
        ],
        29 => [
            0 => 'frostholm',
            1 => 'thornwood',
        ],
        30 => [
            0 => 'ironfjord',
            1 => 'mossvale',
        ],
        31 => [
            0 => 'wolfmark',
            1 => 'kingsreach',
        ],
        32 => [
            0 => 'skaldheim',
            1 => 'stonegate',
        ],
        33 => [
            0 => 'glacierpoint',
            1 => 'sunspire',
        ],
        34 => [
            0 => 'mossvale',
            1 => 'kingsreach',
        ],
        35 => [
            0 => 'greywater',
            1 => 'ashford',
        ],
        36 => [
            0 => 'lowmarsh',
            1 => 'cinderreach',
        ],
        37 => [
            0 => 'stonegate',
            1 => 'sunspire',
        ],
        38 => [
            0 => 'redcliff',
            1 => 'saltmere',
        ],
        39 => [
            0 => 'redcliff',
            1 => 'coralbay',
        ],
        40 => [
            0 => 'duskhollow',
            1 => 'dunesea',
        ],
        41 => [
            0 => 'ashford',
            1 => 'cinderreach',
        ],
        42 => [
            0 => 'pearlcoast',
            1 => 'coralbay',
        ],
    ],
    'landmasses' => [
    ],
];

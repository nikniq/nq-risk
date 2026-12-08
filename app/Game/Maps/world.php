<?php

// Board definition. Coordinates are SVG pixels on a 2000x830 canvas.
return [
    'name' => 'World',
    'description' => '36 territories on six continents, with a Pacific crossing.',
    'width' => 2000,
    'height' => 830,
    'armies' => [
        2 => 40,
        3 => 35,
        4 => 30,
        5 => 25,
    ],
    'regions' => [
        'north_america' => [
            'name' => 'North America',
            'bonus' => 5,
            'color' => '#c9a55a',
            'lx' => 263,
            'ly' => 459,
        ],
        'south_america' => [
            'name' => 'South America',
            'bonus' => 2,
            'color' => '#6aa36a',
            'lx' => 375,
            'ly' => 594,
        ],
        'europe' => [
            'name' => 'Europe',
            'bonus' => 5,
            'color' => '#5b86b8',
            'lx' => 739,
            'ly' => 224,
        ],
        'africa' => [
            'name' => 'Africa',
            'bonus' => 3,
            'color' => '#c27a45',
            'lx' => 896,
            'ly' => 582,
        ],
        'asia' => [
            'name' => 'Asia',
            'bonus' => 7,
            'color' => '#9b7ab8',
            'lx' => 1439,
            'ly' => 482,
        ],
        'oceania' => [
            'name' => 'Oceania',
            'bonus' => 2,
            'color' => '#4aa3a3',
            'lx' => 1859,
            'ly' => 549,
        ],
    ],
    'territories' => [
        'alaska' => [
            'name' => 'Alaska',
            'region' => 'north_america',
            'x' => 112,
            'y' => 118,
        ],
        'western_canada' => [
            'name' => 'Western Canada',
            'region' => 'north_america',
            'x' => 302,
            'y' => 134,
        ],
        'eastern_canada' => [
            'name' => 'Eastern Canada',
            'region' => 'north_america',
            'x' => 515,
            'y' => 168,
        ],
        'greenland' => [
            'name' => 'Greenland',
            'region' => 'north_america',
            'x' => 728,
            'y' => 62,
        ],
        'western_us' => [
            'name' => 'Western US',
            'region' => 'north_america',
            'x' => 325,
            'y' => 241,
        ],
        'eastern_us' => [
            'name' => 'Eastern US',
            'region' => 'north_america',
            'x' => 493,
            'y' => 263,
        ],
        'mexico' => [
            'name' => 'Mexico',
            'region' => 'north_america',
            'x' => 398,
            'y' => 353,
        ],
        'andes' => [
            'name' => 'Andes',
            'region' => 'south_america',
            'x' => 549,
            'y' => 470,
        ],
        'amazonia' => [
            'name' => 'Amazonia',
            'region' => 'south_america',
            'x' => 672,
            'y' => 515,
        ],
        'pampas' => [
            'name' => 'Pampas',
            'region' => 'south_america',
            'x' => 599,
            'y' => 661,
        ],
        'british_isles' => [
            'name' => 'British Isles',
            'region' => 'europe',
            'x' => 890,
            'y' => 151,
        ],
        'scandinavia' => [
            'name' => 'Scandinavia',
            'region' => 'europe',
            'x' => 1025,
            'y' => 73,
        ],
        'iberia' => [
            'name' => 'Iberia',
            'region' => 'europe',
            'x' => 913,
            'y' => 258,
        ],
        'france' => [
            'name' => 'France',
            'region' => 'europe',
            'x' => 969,
            'y' => 202,
        ],
        'central_europe' => [
            'name' => 'Central Europe',
            'region' => 'europe',
            'x' => 1109,
            'y' => 157,
        ],
        'balkans' => [
            'name' => 'Balkans',
            'region' => 'europe',
            'x' => 1114,
            'y' => 235,
        ],
        'russia' => [
            'name' => 'Russia',
            'region' => 'europe',
            'x' => 1221,
            'y' => 146,
        ],
        'maghreb' => [
            'name' => 'Maghreb',
            'region' => 'africa',
            'x' => 963,
            'y' => 314,
        ],
        'sahel' => [
            'name' => 'Sahel',
            'region' => 'africa',
            'x' => 974,
            'y' => 398,
        ],
        'egypt' => [
            'name' => 'Egypt',
            'region' => 'africa',
            'x' => 1131,
            'y' => 330,
        ],
        'horn_of_africa' => [
            'name' => 'Horn of Africa',
            'region' => 'africa',
            'x' => 1198,
            'y' => 431,
        ],
        'congo' => [
            'name' => 'Congo',
            'region' => 'africa',
            'x' => 1086,
            'y' => 487,
        ],
        'southern_africa' => [
            'name' => 'Southern Africa',
            'region' => 'africa',
            'x' => 1103,
            'y' => 616,
        ],
        'middle_east' => [
            'name' => 'Middle East',
            'region' => 'asia',
            'x' => 1221,
            'y' => 302,
        ],
        'central_asia' => [
            'name' => 'Central Asia',
            'region' => 'asia',
            'x' => 1338,
            'y' => 224,
        ],
        'siberia' => [
            'name' => 'Siberia',
            'region' => 'asia',
            'x' => 1512,
            'y' => 112,
        ],
        'mongolia' => [
            'name' => 'Mongolia',
            'region' => 'asia',
            'x' => 1546,
            'y' => 207,
        ],
        'china' => [
            'name' => 'China',
            'region' => 'asia',
            'x' => 1568,
            'y' => 297,
        ],
        'far_east' => [
            'name' => 'Far East',
            'region' => 'asia',
            'x' => 1747,
            'y' => 134,
        ],
        'japan' => [
            'name' => 'Japan',
            'region' => 'asia',
            'x' => 1747,
            'y' => 258,
        ],
        'india' => [
            'name' => 'India',
            'region' => 'asia',
            'x' => 1400,
            'y' => 353,
        ],
        'southeast_asia' => [
            'name' => 'Southeast Asia',
            'region' => 'asia',
            'x' => 1540,
            'y' => 392,
        ],
        'indonesia' => [
            'name' => 'Indonesia',
            'region' => 'oceania',
            'x' => 1607,
            'y' => 487,
        ],
        'west_australia' => [
            'name' => 'Western Australia',
            'region' => 'oceania',
            'x' => 1618,
            'y' => 610,
        ],
        'east_australia' => [
            'name' => 'Eastern Australia',
            'region' => 'oceania',
            'x' => 1798,
            'y' => 633,
        ],
        'new_zealand' => [
            'name' => 'New Zealand',
            'region' => 'oceania',
            'x' => 1926,
            'y' => 706,
        ],
    ],
    'borders' => [
        0 => [
            0 => 'alaska',
            1 => 'western_canada',
        ],
        1 => [
            0 => 'western_canada',
            1 => 'eastern_canada',
        ],
        2 => [
            0 => 'western_canada',
            1 => 'western_us',
        ],
        3 => [
            0 => 'eastern_canada',
            1 => 'eastern_us',
        ],
        4 => [
            0 => 'eastern_canada',
            1 => 'greenland',
        ],
        5 => [
            0 => 'western_canada',
            1 => 'greenland',
        ],
        6 => [
            0 => 'western_us',
            1 => 'eastern_us',
        ],
        7 => [
            0 => 'western_us',
            1 => 'mexico',
        ],
        8 => [
            0 => 'eastern_us',
            1 => 'mexico',
        ],
        9 => [
            0 => 'andes',
            1 => 'amazonia',
        ],
        10 => [
            0 => 'andes',
            1 => 'pampas',
        ],
        11 => [
            0 => 'amazonia',
            1 => 'pampas',
        ],
        12 => [
            0 => 'british_isles',
            1 => 'scandinavia',
        ],
        13 => [
            0 => 'british_isles',
            1 => 'france',
        ],
        14 => [
            0 => 'iberia',
            1 => 'france',
        ],
        15 => [
            0 => 'france',
            1 => 'central_europe',
        ],
        16 => [
            0 => 'central_europe',
            1 => 'scandinavia',
        ],
        17 => [
            0 => 'central_europe',
            1 => 'balkans',
        ],
        18 => [
            0 => 'central_europe',
            1 => 'russia',
        ],
        19 => [
            0 => 'scandinavia',
            1 => 'russia',
        ],
        20 => [
            0 => 'balkans',
            1 => 'russia',
        ],
        21 => [
            0 => 'maghreb',
            1 => 'sahel',
        ],
        22 => [
            0 => 'maghreb',
            1 => 'egypt',
        ],
        23 => [
            0 => 'sahel',
            1 => 'egypt',
        ],
        24 => [
            0 => 'sahel',
            1 => 'congo',
        ],
        25 => [
            0 => 'egypt',
            1 => 'horn_of_africa',
        ],
        26 => [
            0 => 'horn_of_africa',
            1 => 'congo',
        ],
        27 => [
            0 => 'congo',
            1 => 'southern_africa',
        ],
        28 => [
            0 => 'horn_of_africa',
            1 => 'southern_africa',
        ],
        29 => [
            0 => 'middle_east',
            1 => 'central_asia',
        ],
        30 => [
            0 => 'middle_east',
            1 => 'india',
        ],
        31 => [
            0 => 'central_asia',
            1 => 'siberia',
        ],
        32 => [
            0 => 'central_asia',
            1 => 'china',
        ],
        33 => [
            0 => 'central_asia',
            1 => 'india',
        ],
        34 => [
            0 => 'siberia',
            1 => 'mongolia',
        ],
        35 => [
            0 => 'siberia',
            1 => 'far_east',
        ],
        36 => [
            0 => 'mongolia',
            1 => 'china',
        ],
        37 => [
            0 => 'mongolia',
            1 => 'far_east',
        ],
        38 => [
            0 => 'china',
            1 => 'india',
        ],
        39 => [
            0 => 'china',
            1 => 'southeast_asia',
        ],
        40 => [
            0 => 'china',
            1 => 'far_east',
        ],
        41 => [
            0 => 'far_east',
            1 => 'japan',
        ],
        42 => [
            0 => 'india',
            1 => 'southeast_asia',
        ],
        43 => [
            0 => 'indonesia',
            1 => 'west_australia',
        ],
        44 => [
            0 => 'indonesia',
            1 => 'east_australia',
        ],
        45 => [
            0 => 'west_australia',
            1 => 'east_australia',
        ],
        46 => [
            0 => 'east_australia',
            1 => 'new_zealand',
        ],
        47 => [
            0 => 'mexico',
            1 => 'andes',
        ],
        48 => [
            0 => 'greenland',
            1 => 'british_isles',
        ],
        49 => [
            0 => 'iberia',
            1 => 'maghreb',
        ],
        50 => [
            0 => 'balkans',
            1 => 'egypt',
        ],
        51 => [
            0 => 'amazonia',
            1 => 'sahel',
        ],
        52 => [
            0 => 'middle_east',
            1 => 'egypt',
        ],
        53 => [
            0 => 'middle_east',
            1 => 'horn_of_africa',
        ],
        54 => [
            0 => 'middle_east',
            1 => 'balkans',
        ],
        55 => [
            0 => 'central_asia',
            1 => 'russia',
        ],
        56 => [
            0 => 'siberia',
            1 => 'russia',
        ],
        57 => [
            0 => 'southeast_asia',
            1 => 'indonesia',
        ],
        58 => [
            0 => 'far_east',
            1 => 'alaska',
        ],
    ],
    'landmasses' => [
        'north_america' => '22,101 56,78 179,78 263,67 431,62 515,78 616,134 655,179 594,218 571,235 538,274 510,302 515,330 498,308 459,302 420,325 420,358 470,353 476,386 498,420 526,426 487,409 448,386 375,358 347,336 319,302 308,286 269,246 269,202 235,162 179,134 112,146 39,134',
        'greenland' => '655,134 711,134 851,78 862,22 767,6 627,11 560,34 638,67',
        'south_america' => '526,426 627,414 683,470 767,504 739,594 694,622 638,666 599,706 582,778 543,750 560,638 571,571 538,549 510,498 515,459',
        'eurasia' => '907,269 913,230 952,224 935,202 974,185 1008,168 1019,146 991,123 1047,84 1103,73 1187,90 1299,78 1411,62 1523,39 1635,62 1747,67 1859,78 1971,90 1971,106 1915,134 1876,151 1831,140 1758,174 1747,213 1702,230 1680,258 1674,274 1646,263 1646,297 1635,330 1579,358 1568,381 1557,414 1540,459 1523,431 1512,386 1478,347 1456,353 1411,386 1394,426 1372,370 1338,330 1288,330 1277,325 1254,336 1271,375 1210,403 1198,381 1159,314 1154,297 1165,269 1120,263 1109,246 1092,263 1075,246 1036,218 1053,241 1030,258 1008,224 980,230 958,263',
        'britain' => '930,190 974,185 963,168 952,140 930,146 907,179',
        'africa' => '868,353 907,302 930,274 1019,263 1075,291 1142,297 1154,314 1204,403 1249,403 1187,482 1187,554 1159,605 1142,633 1075,666 1058,638 1030,566 1036,498 1014,448 918,448 868,392',
        'japan' => '1691,297 1719,280 1747,269 1758,246 1753,218 1742,235 1725,269 1691,280',
        'indonesia' => '1495,442 1551,504 1607,515 1663,521 1747,515 1753,487 1691,476 1624,442 1568,459 1523,470',
        'australia' => '1602,594 1646,566 1691,538 1730,538 1758,532 1781,577 1820,616 1803,678 1753,683 1702,650 1607,661',
        'new_zealand' => '1926,661 1960,683 1938,700 1904,728 1898,717 1926,694',
    ],
];

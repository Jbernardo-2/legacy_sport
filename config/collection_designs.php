<?php
declare(strict_types=1);

$designs = [];
$nbaTeams = [
    'ATL_Hawks' => 'Atlanta Hawks',
    'BKN_Nets' => 'Brooklyn Nets',
    'BOS_Celtics' => 'Boston Celtics',
    'CHA_Hornets' => 'Charlotte Hornets',
    'CHI_Bulls' => 'Chicago Bulls',
    'CLE_Cavaliers' => 'Cleveland Cavaliers',
    'DAL_Mavericks' => 'Dallas Mavericks',
    'DEN_Nuggets' => 'Denver Nuggets',
    'DET_Pistons' => 'Detroit Pistons',
    'GSW_Warriors' => 'Golden State Warriors',
    'HOU_Rockets' => 'Houston Rockets',
    'IND_Pacers' => 'Indiana Pacers',
    'LAC_Clippers' => 'Los Angeles Clippers',
    'LAL_Lakers' => 'Los Angeles Lakers',
    'MEM_Grizzlies' => 'Memphis Grizzlies',
    'MIA_Heat' => 'Miami Heat',
    'MIL_Bucks' => 'Milwaukee Bucks',
    'MIN_Timberwolves' => 'Minnesota Timberwolves',
    'NOP_Pelicans' => 'New Orleans Pelicans',
    'NYK_Knicks' => 'New York Knicks',
    'OKC_Thunder' => 'Oklahoma City Thunder',
    'ORL_Magic' => 'Orlando Magic',
    'PHI_76ers' => 'Philadelphia 76ers',
    'PHX_Suns' => 'Phoenix Suns',
    'POR_Trail_Blazers' => 'Portland Trail Blazers',
    'SAC_Kings' => 'Sacramento Kings',
    'SAS_Spurs' => 'San Antonio Spurs',
    'TOR_Raptors' => 'Toronto Raptors',
    'UTA_Jazz' => 'Utah Jazz',
    'WAS_Wizards' => 'Washington Wizards',
];
$nbaVariants = [
    'association' => 'Association',
    'icon' => 'Icon',
    'alternate' => 'Alternate',
];

foreach ($nbaTeams as $folder => $team) {
    foreach ($nbaVariants as $variant => $edition) {
        $basePath = 'assets/img/colecciones/nba/' . $folder . '/' . $variant;
        $designs[] = [
            'categoria' => 'NBA',
            'nombre' => $team,
            'edicion' => $edition,
            'frente' => $basePath . '_front.png',
            'dorso' => $basePath . '_back.png',
        ];
    }
}

$f1Designs = [
    ['Scuderia Ferrari', 'Equipo', 'ferrari.jpg'],
    ['McLaren', 'Equipo', 'mclaren.jpg'],
    ['Mercedes-AMG', 'Equipo', 'mercedes.jpg'],
    ['Red Bull Racing', 'Equipo', 'red-bull.jpg'],
    ['Carlos Sainz', 'Piloto', 'carlos-sainz.jpg'],
    ['Charles Leclerc', 'Piloto', 'charles-leclerc.jpg'],
    ['Franco Colapinto', 'Piloto', 'franco-colapinto.jpg'],
    ['Max Verstappen', 'Piloto', 'max-verstappen.jpg'],
    ['Sergio Pérez', 'Piloto', 'sergio-perez.jpg'],
];
foreach ($f1Designs as [$name, $edition, $filename]) {
    $designs[] = [
        'categoria' => 'Fórmula 1',
        'nombre' => $name,
        'edicion' => $edition,
        'frente' => 'assets/img/colecciones/f1/' . $filename,
        'dorso' => null,
    ];
}

$mlbDesigns = [
    ['Los Angeles Dodgers', 'dodgers'],
    ['New York Yankees', 'yankees'],
    ['Toronto Blue Jays', 'blue-jays'],
    ['San Francisco Giants', 'giants'],
    ['Chicago Cubs', 'cubs'],
    ['Seattle Mariners', 'mariners'],
    ['Philadelphia Phillies', 'phillies'],
    ['Boston Red Sox', 'red-sox'],
    ['San Diego Padres', 'padres'],
    ['New York Mets', 'mets'],
];
foreach ($mlbDesigns as [$name, $slug]) {
    $basePath = 'assets/img/colecciones/mlb/' . $slug;
    $designs[] = [
        'categoria' => 'MLB',
        'nombre' => $name,
        'edicion' => 'Camiseta',
        'frente' => $basePath . '-front.jpg',
        'dorso' => $basePath . '-back.jpg',
    ];
}

return $designs;

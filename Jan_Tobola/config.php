<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host    = '127.0.0.1';
$db      = 'cherry_gp';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = null;
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    $pdo = null;
}

if (!isset($_SESSION['kosik'])) {
    $_SESSION['kosik'] = [];
}

$tribuny = [
    'general' => ['nazev' => 'General Admission', 'nasobitel' => 1.0],
    'tribuna' => ['nazev' => 'Hlavní tribuna',    'nasobitel' => 1.5],
    'vip'     => ['nazev' => 'VIP / Paddock',     'nasobitel' => 2.5],
];

$zavody = [
    1  => ['nazev' => 'FORMULA 1 AUSTRALIAN GRAND PRIX',    'okruh' => 'Melbourne',         'datum' => 'Březen',              'vlajka' => 'AU', 'cena' => 4200],
    2  => ['nazev' => 'FORMULA 1 CHINESE GRAND PRIX',       'okruh' => 'Šanghaj',           'datum' => 'Březen',              'vlajka' => 'CN', 'cena' => 3900],
    3  => ['nazev' => 'FORMULA 1 JAPANESE GRAND PRIX',      'okruh' => 'Suzuka',            'datum' => 'Březen / Duben',      'vlajka' => 'JP', 'cena' => 4800],
    4  => ['nazev' => 'FORMULA 1 BAHRAIN GRAND PRIX',       'okruh' => 'Sakhir',            'datum' => 'Duben',               'vlajka' => 'BH', 'cena' => 3600],
    5  => ['nazev' => 'FORMULA 1 SAUDI ARABIAN GRAND PRIX', 'okruh' => 'Džidda',            'datum' => 'Duben',               'vlajka' => 'SA', 'cena' => 4500],
    6  => ['nazev' => 'FORMULA 1 MIAMI GRAND PRIX',         'okruh' => 'Miami',             'datum' => 'Květen',              'vlajka' => 'US', 'cena' => 5200],
    7  => ['nazev' => 'FORMULA 1 CANADIAN GRAND PRIX',      'okruh' => 'Montreal',          'datum' => 'Květen',              'vlajka' => 'CA', 'cena' => 4300],
    8  => ['nazev' => 'FORMULA 1 MONACO GRAND PRIX',        'okruh' => 'Monte Carlo',       'datum' => 'Červen',              'vlajka' => 'MC', 'cena' => 7500],
    9  => ['nazev' => 'FORMULA 1 SPANISH GRAND PRIX',       'okruh' => 'Barcelona',         'datum' => 'Červen',              'vlajka' => 'ES', 'cena' => 4100],
    10 => ['nazev' => 'FORMULA 1 AUSTRIAN GRAND PRIX',      'okruh' => 'Spielberg',         'datum' => 'Červen / Červenec',   'vlajka' => 'AT', 'cena' => 4200],
    11 => ['nazev' => 'FORMULA 1 BRITISH GRAND PRIX',       'okruh' => 'Silverstone',       'datum' => 'Červenec',            'vlajka' => 'GB', 'cena' => 5500],
    12 => ['nazev' => 'FORMULA 1 BELGIAN GRAND PRIX',       'okruh' => 'Spa-Francorchamps', 'datum' => 'Červenec',            'vlajka' => 'BE', 'cena' => 5400],
    13 => ['nazev' => 'FORMULA 1 HUNGARIAN GRAND PRIX',     'okruh' => 'Budapešť',          'datum' => 'Červenec / Srpen',    'vlajka' => 'HU', 'cena' => 3800],
    14 => ['nazev' => 'FORMULA 1 DUTCH GRAND PRIX',         'okruh' => 'Zandvoort',         'datum' => 'Srpen',               'vlajka' => 'NL', 'cena' => 4900],
    15 => ['nazev' => 'FORMULA 1 ITALIAN GRAND PRIX',       'okruh' => 'Monza',             'datum' => 'Září',                'vlajka' => 'IT', 'cena' => 4900],
    16 => ['nazev' => 'FORMULA 1 MADRID GRAND PRIX',        'okruh' => 'Madrid',            'datum' => 'Září',                'vlajka' => 'ES', 'cena' => 4700],
    17 => ['nazev' => 'FORMULA 1 AZERBAIJAN GRAND PRIX',    'okruh' => 'Baku',              'datum' => 'Září',                'vlajka' => 'AZ', 'cena' => 4000],
    18 => ['nazev' => 'FORMULA 1 SINGAPORE GRAND PRIX',     'okruh' => 'Marina Bay',        'datum' => 'Říjen',               'vlajka' => 'SG', 'cena' => 5300],
    19 => ['nazev' => 'FORMULA 1 UNITED STATES GRAND PRIX', 'okruh' => 'Austin',            'datum' => 'Říjen',               'vlajka' => 'US', 'cena' => 4800],
    20 => ['nazev' => 'FORMULA 1 MEXICO CITY GRAND PRIX',   'okruh' => 'Ciudad de México',  'datum' => 'Říjen / Listopad',    'vlajka' => 'MX', 'cena' => 4600],
    21 => ['nazev' => 'FORMULA 1 SAO PAULO GRAND PRIX',     'okruh' => 'Interlagos',        'datum' => 'Listopad',            'vlajka' => 'BR', 'cena' => 4400],
    22 => ['nazev' => 'FORMULA 1 LAS VEGAS GRAND PRIX',     'okruh' => 'Las Vegas',         'datum' => 'Listopad',            'vlajka' => 'US', 'cena' => 6200],
    23 => ['nazev' => 'FORMULA 1 QATAR GRAND PRIX',         'okruh' => 'Lusail',            'datum' => 'Listopad / Prosinec', 'vlajka' => 'QA', 'cena' => 4100],
    24 => ['nazev' => 'FORMULA 1 ABU DHABI GRAND PRIX',     'okruh' => 'Yas Marina',        'datum' => 'Prosinec',            'vlajka' => 'AE', 'cena' => 5100],
];

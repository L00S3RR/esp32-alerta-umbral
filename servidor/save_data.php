<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); exit;
}

$dataFile   = __DIR__ . '/data.txt';
$logFile    = __DIR__ . '/log.txt';
$alarmFile  = __DIR__ . '/alarm_log.txt';
$configFile = __DIR__ . '/config.txt';

$conf = file_exists($configFile)
    ? json_decode(file_get_contents($configFile), true)
    : ['umbral' => 3000, 'alarma_activa' => false, 'alarma_reconocida' => true];

$valor  = isset($_POST['valor'])  ? (int)$_POST['valor']  : 0;
$umbral = isset($_POST['umbral']) ? (int)$_POST['umbral'] : $conf['umbral'];
$alarma = isset($_POST['alarma']) ? (int)$_POST['alarma'] : 0;

$ahora = time();
$hora  = date('H:i:s');
$fecha = date('Y-m-d H:i:s');

$estadoPrevio = $conf['alarma_activa'];

// Detectar flanco de activacion
if ($alarma && !$estadoPrevio) {
    $conf['alarma_activa']     = true;
    $conf['alarma_reconocida'] = false;
    $conf['inicio_alarma']     = $ahora;

    $linea = "[$fecha] ALARMA DISPARADA | Sensor: $valor | Umbral: $umbral\n";
    file_put_contents($alarmFile, $linea, FILE_APPEND | LOCK_EX);
    file_put_contents($logFile, $linea, FILE_APPEND | LOCK_EX);
}

// Detectar flanco de desactivacion
if (!$alarma && $estadoPrevio && !$conf['alarma_reconocida']) {
    $conf['alarma_activa']     = false;
    $conf['alarma_reconocida'] = true;

    $linea = "[$fecha] ALARMA NORMALIZADA | Sensor: $valor\n";
    file_put_contents($alarmFile, $linea, FILE_APPEND | LOCK_EX);
    file_put_contents($logFile, $linea, FILE_APPEND | LOCK_EX);
}

file_put_contents($configFile, json_encode($conf), LOCK_EX);

$entry = json_encode([
    'valor'  => $valor,
    'umbral' => $umbral,
    'alarma' => $alarma,
    'time'   => $ahora,
    'date'   => $hora
]);
file_put_contents($dataFile, $entry, LOCK_EX);

// Si el servidor pide reset, responder RESET
if ($alarma && $conf['alarma_reconocida']) {
    echo "RESET_OK";
} else {
    echo "OK";
}

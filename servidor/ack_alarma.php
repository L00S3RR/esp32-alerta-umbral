<?php
header('Access-Control-Allow-Origin: *');

$configFile = __DIR__ . '/config.txt';

$conf = file_exists($configFile)
    ? json_decode(file_get_contents($configFile), true)
    : ['umbral' => 3000, 'alarma_activa' => false, 'alarma_reconocida' => true];

$conf['alarma_reconocida'] = true;
$conf['alarma_activa']     = false;

file_put_contents($configFile, json_encode($conf), LOCK_EX);

$fecha = date('Y-m-d H:i:s');
$linea = "[$fecha] ALARMA RECONOCIDA POR OPERADOR\n";
file_put_contents(__DIR__ . '/alarm_log.txt', $linea, FILE_APPEND | LOCK_EX);
file_put_contents(__DIR__ . '/log.txt', $linea, FILE_APPEND | LOCK_EX);

echo "OK";

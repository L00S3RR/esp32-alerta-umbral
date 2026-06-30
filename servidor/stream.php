<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Access-Control-Allow-Origin: *');
header('Connection: keep-alive');

$dataFile   = __DIR__ . '/data.txt';
$configFile = __DIR__ . '/config.txt';
$lastMod    = 0;

while (true) {
    clearstatcache();
    $mod = file_exists($dataFile) ? filemtime($dataFile) : 0;

    if ($mod > $lastMod) {
        $lastMod = $mod;
        $data    = file_get_contents($dataFile);
        $config  = file_exists($configFile) ? file_get_contents($configFile) : '{}';
        echo "data: {\"sensor\": $data, \"config\": $config}\n\n";
    } else {
        echo "data: {\"keepalive\": true}\n\n";
    }

    ob_flush(); flush();
    if (connection_aborted()) break;
    usleep(300000);
}

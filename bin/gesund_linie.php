<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'BYD Autos',
    'bibliothek' => 'html/by_lib.php',
    'lage' => 'by_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('byd.json' => '.backup.byd.json', 'zugang.json' => '.backup.zugang.json'),
);

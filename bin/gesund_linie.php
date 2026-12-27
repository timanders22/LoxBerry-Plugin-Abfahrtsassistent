<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Abfahrts-Assistent',
    'bibliothek' => 'html/abfahrt_lib.php',
    'lage' => 'abfahrt_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('abfahrt.json' => '.backup.json'),
    'vorher' => function () { define('ABFAHRT_HEALTHCHECK', true); },
);

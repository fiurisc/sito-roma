<?php
/**
 * Parametri di posta per invia.php.
 * Copia questo file in config.php e inserisci i dati reali.
 * config.php è escluso da git: va caricato a mano sul server.
 */
return array(
    'host'      => 'smtps.aruba.it',
    'porta'     => 465,
    'sicurezza' => 'ssl',              // 'ssl' (porta 465) oppure 'tls' (porta 587)
    'utente'    => 'arep@arepsrl.it',  // indirizzo completo della casella
    'password'  => '',                 // password della casella
);

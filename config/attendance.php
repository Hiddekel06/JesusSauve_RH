<?php

return [
    // Fuseau horaire par défaut des sites (chaque site peut avoir le sien).
    'default_timezone' => env('ATTENDANCE_TIMEZONE', 'Africa/Dakar'),

    // Rayon autour du site et précision GPS maximale acceptée, en mètres (valeurs par défaut des nouveaux sites).
    'default_radius' => 150,
    'default_max_accuracy' => 150,

    // Un pointage d'entrée est rattaché à un horaire s'il a lieu entre
    // (début - window_before) et la fin de l'horaire.
    'window_before_minutes' => 180,

    // Délai minimal entre une entrée et une sortie (évite les doubles scans involontaires).
    'min_minutes_between_scans' => 2,

    'checkout_statuses' => [
        'scanned' => 'Sortie pointée',
        'forgotten' => 'Sortie oubliée',
        'corrected' => 'Corrigée',
    ],

    'attempt_reasons' => [
        'invalid_qr' => 'QR code invalide',
        'disabled' => 'Pointage désactivé sur ce site',
        'site_not_located' => 'Position du site non configurée',
        'not_worker' => "N'est pas ouvrier de ce site",
        'no_location' => 'Position GPS non transmise',
        'low_accuracy' => 'Position GPS trop imprécise',
        'out_of_zone' => 'Hors de la zone du site',
        'too_soon' => 'Sortie trop rapprochée de l\'entrée',
    ],

    'weekdays' => [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 0 => 'Dimanche'],
];

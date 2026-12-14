<?php

/*
|--------------------------------------------------------------------------
| Module Témoignages (département Médias)
|--------------------------------------------------------------------------
|
| Valeurs techniques (serveur). Les réglages métier modifiables depuis
| l'application (mots-clés, catégories, modèle Whisper...) sont dans la table
| testimony_settings ; "defaults" ci-dessous sert de valeur initiale.
|
*/

return [

    // Fonctionnalité de DepartmentType qui active le module sur un département.
    'feature' => 'testimonies',

    // Disque privé : les fichiers ne sont JAMAIS servis directement par le web.
    'disk' => env('TESTIMONIES_DISK', 'local'),
    'root' => 'testimonies',

    // Taille max d'un export importé via le navigateur (Ko). Voir aussi
    // upload_max_filesize / post_max_size dans php.ini. Pour les très gros
    // exports, utiliser : php artisan temoignages:import
    'max_upload_kb' => (int) env('TESTIMONIES_MAX_UPLOAD_KB', 512000),

    'whisper' => [
        // Exécutable Python qui a faster-whisper installé (voir scripts/whisper/README.md).
        'python' => env('WHISPER_PYTHON', 'python'),
        'script' => base_path('scripts/whisper/transcribe.py'),
        'device' => env('WHISPER_DEVICE', 'cpu'),          // cpu ou cuda
        'compute_type' => env('WHISPER_COMPUTE_TYPE', 'int8'),
        'timeout' => (int) env('WHISPER_TIMEOUT', 1800),   // secondes par audio
    ],

    // Valeurs initiales des réglages modifiables dans l'application.
    'defaults' => [
        'reference_prefix' => 'TEM',

        // "Azilar témoignage", "Témoignage de sœur Marie" : annonce suivie du texte ou de l'audio.
        'announcement_keywords' => ['témoignage', 'temoignage', 'témoignages', 'testimony'],

        // Mots qui signalent un témoignage probable dans un message isolé.
        'detection_keywords' => [
            'gloire à dieu', 'gloire a dieu', 'merci seigneur', 'merci jésus', 'merci jesus',
            'guéri', 'gueri', 'guérison', 'miracle', 'délivr', 'deliv', 'exaucé', 'exauce',
            'alléluia', 'alleluia', 'dieu a fait', 'le seigneur a fait',
        ],

        // Un message texte plus long que ceci est proposé comme candidat.
        'min_text_length' => 250,

        // Messages d'un même expéditeur rattachés à une annonce s'ils suivent à moins de N minutes.
        'grouping_window_minutes' => 30,

        // Une annonce est un message court (au-delà, c'est déjà un témoignage écrit).
        'announcement_max_length' => 120,

        'whisper_enabled' => true,
        'whisper_auto' => true,       // transcrire dès la création du témoignage
        'whisper_model' => 'small',   // tiny, base, small, medium, large-v3
        'whisper_language' => 'fr',
    ],

    'default_categories' => [
        ['name' => 'Guérison', 'color' => 'emerald'],
        ['name' => 'Délivrance', 'color' => 'indigo'],
        ['name' => 'Provision / Finances', 'color' => 'amber'],
        ['name' => 'Famille / Mariage', 'color' => 'rose'],
        ['name' => 'Emploi / Études', 'color' => 'sky'],
        ['name' => 'Salut / Conversion', 'color' => 'violet'],
        ['name' => 'Protection', 'color' => 'slate'],
        ['name' => 'Autre', 'color' => 'gray'],
    ],

    'statuses' => [
        'to_review' => 'À vérifier',
        'validated' => 'Validé',
        'archived' => 'Archivé',
    ],
];

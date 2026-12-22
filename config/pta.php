<?php

/* Module PTA (Plan de Travail Annuel). */
return [

    // Couleurs des catégories : tons sourds, assortis au design sobre.
    'colors' => [
        'green' => ['label' => 'Vert', 'hex' => '#2f6b4f'],
        'teal' => ['label' => 'Sarcelle', 'hex' => '#2c6e73'],
        'blue' => ['label' => 'Bleu', 'hex' => '#3b5b8c'],
        'indigo' => ['label' => 'Indigo', 'hex' => '#55508f'],
        'plum' => ['label' => 'Prune', 'hex' => '#7a4d6e'],
        'rose' => ['label' => 'Rose', 'hex' => '#9c4b54'],
        'ochre' => ['label' => 'Ocre', 'hex' => '#a3742c'],
        'olive' => ['label' => 'Olive', 'hex' => '#6b6b2f'],
        'brown' => ['label' => 'Brun', 'hex' => '#7a5a45'],
        'slate' => ['label' => 'Ardoise', 'hex' => '#52606d'],
    ],

    'statuses' => [
        'planned' => 'Prévue',
        'done' => 'Réalisée',
        'postponed' => 'Reportée',
        'cancelled' => 'Annulée',
    ],

    'levels' => [
        'church' => "Toute l'église",
        'site' => 'Un site',
        'department' => 'Un département',
    ],

    'recurrences' => [
        'weekly' => 'Chaque semaine',
        'monthly_day' => 'Chaque mois (même date)',
        'monthly_nth' => 'Chaque mois (ex. 1er vendredi)',
        'yearly' => 'Chaque année',
    ],

    // Garde-fou : nombre maximal d'occurrences calculées par série et par requête.
    'max_occurrences' => 1000,
];

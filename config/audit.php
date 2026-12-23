<?php

/*
 * Journal d'activité (page « Journal d'activité », réservée à la permission « audit.view » sur toute l'église).
 * Chaque événement a un libellé, une rubrique et une couleur de badge.
 */
return [

    // Durée de conservation, en jours (purge automatique chaque nuit).
    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    // Une adresse IP est signalée « à surveiller » à partir de ce nombre de refus en 24 h.
    'suspicious_failures' => 5,

    'categories' => [
        'connexion' => 'Connexions',
        'securite' => 'Sécurité',
        'administration' => 'Administration',
    ],

    'events' => [
        'auth.login' => ['label' => 'Connexion', 'category' => 'connexion', 'tone' => 'brand'],
        'auth.logout' => ['label' => 'Déconnexion', 'category' => 'connexion', 'tone' => 'gray'],
        'auth.failed' => ['label' => 'Connexion refusée', 'category' => 'connexion', 'tone' => 'red'],
        'auth.lockout' => ['label' => 'Connexion bloquée', 'category' => 'securite', 'tone' => 'red'],
        'auth.reset_link' => ['label' => 'Lien de réinitialisation demandé', 'category' => 'securite', 'tone' => 'amber'],
        'auth.password_reset' => ['label' => 'Mot de passe réinitialisé', 'category' => 'securite', 'tone' => 'amber'],
        'auth.password_changed' => ['label' => 'Mot de passe changé', 'category' => 'securite', 'tone' => 'amber'],
        'access.denied' => ['label' => 'Accès refusé', 'category' => 'securite', 'tone' => 'red'],
        'account.deleted' => ['label' => 'Compte supprimé', 'category' => 'securite', 'tone' => 'red'],

        'members.created' => ['label' => 'Membre ajouté', 'category' => 'administration', 'tone' => 'gray'],
        'members.updated' => ['label' => 'Fiche modifiée', 'category' => 'administration', 'tone' => 'gray'],
        'members.role_changed' => ['label' => 'Rôle changé', 'category' => 'securite', 'tone' => 'amber'],
        'members.imported' => ['label' => 'Import de membres', 'category' => 'administration', 'tone' => 'gray'],
        'members.exported' => ['label' => 'Export des membres', 'category' => 'administration', 'tone' => 'amber'],
        'roles.created' => ['label' => 'Rôle créé', 'category' => 'securite', 'tone' => 'amber'],
        'roles.updated' => ['label' => 'Rôle modifié', 'category' => 'securite', 'tone' => 'amber'],
        'roles.deleted' => ['label' => 'Rôle supprimé', 'category' => 'securite', 'tone' => 'red'],
        'sites.created' => ['label' => 'Site créé', 'category' => 'administration', 'tone' => 'gray'],
        'sites.updated' => ['label' => 'Site modifié', 'category' => 'administration', 'tone' => 'gray'],
        'settings.updated' => ['label' => 'Paramètres d\'envoi modifiés', 'category' => 'securite', 'tone' => 'amber'],
        'audit.exported' => ['label' => 'Journal exporté', 'category' => 'securite', 'tone' => 'amber'],
    ],
];

<?php

/*
 * Catalogue des permissions attribuables aux rôles (page « Rôles et permissions »).
 * Le super admin les a toutes, sur toute l'église ; il est le seul à gérer les rôles.
 *
 * Une permission dit CE QUE le rôle peut faire ; le périmètre du rôle dit SUR QUI / QUOI.
 */
return [

    'scopes' => [
        'church' => [
            'label' => "Toute l'église",
            'description' => 'Tous les sites, départements et membres.',
            'rank' => 3,
        ],
        'site' => [
            'label' => 'Son site',
            'description' => 'Les membres et départements du site de la personne.',
            'rank' => 2,
        ],
        'departments' => [
            'label' => 'Ses départements',
            'description' => 'Les membres de ses départements, et les nouveaux venus de son site (sans département).',
            'rank' => 1,
        ],
        'self' => [
            'label' => 'Lui-même',
            'description' => 'Uniquement ses propres informations.',
            'rank' => 0,
        ],
    ],

    'groups' => [
        'dashboard' => [
            'label' => 'Tableau de bord',
            'permissions' => [
                'dashboard.stats' => 'Voir les statistiques (membres, ouvriers, présences)',
            ],
        ],
        'members' => [
            'label' => 'Membres',
            'permissions' => [
                'members.view' => 'Voir la liste et les fiches des membres',
                'members.create' => 'Ajouter un membre',
                'members.edit' => 'Modifier une fiche (identité, départements)',
                'members.assign_role' => 'Changer le rôle d’un membre',
                'members.import' => 'Importer des membres (Excel)',
                'members.export' => 'Exporter les membres (Excel)',
            ],
        ],
        'sites' => [
            'label' => 'Sites et départements',
            'permissions' => [
                'sites.view' => 'Voir les sites et leurs départements',
                'sites.manage' => 'Créer et modifier les sites',
                'departments.manage' => 'Créer des départements',
            ],
        ],
        'attendance' => [
            'label' => 'Pointage',
            'permissions' => [
                'attendance.team' => 'Voir les présences de l’équipe (jour, historique, refus)',
                'attendance.correct' => 'Corriger ou saisir un pointage à la main',
                'attendance.export' => 'Exporter les présences (Excel)',
                'attendance.configure' => 'Configurer le pointage des sites (lieu, horaires, QR code)',
            ],
        ],
        'testimonies' => [
            'label' => 'Témoignages',
            'permissions' => [
                'testimonies.view_all' => 'Accéder aux témoignages sans être membre du département',
                'testimonies.manage' => 'Valider, archiver et paramétrer les témoignages',
            ],
        ],
        'pta' => [
            'label' => 'Calendrier (PTA)',
            'permissions' => [
                'pta.manage' => 'Créer, modifier et suivre les activités du calendrier',
                'pta.categories' => 'Gérer les catégories du calendrier',
            ],
        ],
        'communication' => [
            'label' => 'Communication',
            'permissions' => [
                'communications.send' => 'Envoyer des messages (notification, SMS, email) aux personnes de sa portée',
            ],
        ],
        'intercession' => [
            'label' => 'Intercession',
            'permissions' => [
                'intercession.view_all' => 'Accéder aux groupes d’intercession sans en être membre',
            ],
        ],
        'audit' => [
            'label' => 'Sécurité',
            'permissions' => [
                'audit.view' => 'Consulter le journal d’activité (connexions, refus, actions sensibles) — rôle « toute l’église » uniquement',
            ],
        ],
    ],
];

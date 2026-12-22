# 📜 Mémoire du Projet : Jésus Sauve RH (V1)

Ce fichier sert de contexte permanent pour le développement du système RH de l'église Jésus Sauve. Il récapitule l'état actuel, les choix techniques et la vision du projet.

## 🚀 État Actuel (Mai 2026)
L'application est une solution de gestion RH multi-site et multi-département, pensée pour l'autonomie des campus locaux et la centralisation des données spirituelles.

### 🛠️ Stack Technique
- **Framework :** Laravel 13 (PHP 8.4 / 8.5)
- **Authentification :** Laravel Breeze (Customisé pour Prénom/Nom)
- **Frontend :** Blade Templates + Alpine.js
- **Design :** Tailwind CSS (Style "Clean Enterprise" Émeraude/Mixte)
- **Base de données :** MySQL (Structure Site -> Département -> Utilisateur)
- **Utilitaires :** Maatwebsite/Excel 4 (Imports/Exports), DomPDF (PDF), Chart.js (Statistiques), faster-whisper (transcription)

## 🏗️ Architecture & Rôles

### Modèles de Données
- **Country :** Table centralisée des pays (Sénégal, Canada, etc.).
- **Site :** Campus ou église locale rattachée à un pays, avec logo personnalisable.
- **DepartmentType :** Définit la catégorie (Louange, Intercession, Technique, etc.) et active des fonctionnalités spécifiques.
- **Department :** Unité opérationnelle rattachée à un site et à un type.
- **User (Membre) :** Rattaché à un site (obligatoire). L'assignation aux départements est facultative et se fait via sa fiche profil.
- **PrayerWord :** Visions et Songes reçus par les membres du département Intercession.

### Système de Permissions (module « Rôles et permissions » — Décembre 2026)
- Rôles **paramétrables** (table `roles`, page `/roles`, super admin uniquement). `users.role` contient le **slug** du rôle.
- Chaque rôle = **permissions** (catalogue dans `config/permissions.php`) + **périmètre** : toute l'église, son site,
  ses départements (+ nouveaux venus du site sans département), ou lui-même.
- Contrôles : middleware `permission:xxx` sur les routes, `$user->hasPermission()`, périmètre via
  `$user->limitUsers()/limitDepartments()/limitSites()` et `canReach*()`. Ne plus tester `role === '...'` dans le code.
- Anti-escalade : on ne peut attribuer un rôle / modifier une fiche que si ce rôle a des droits ⊆ aux siens
  (`Role::isWithin`, `User::canActOn`, `User::assignableRoles`).
- **Super admin** : tous les droits, non modifiable. **Membre** : rôle par défaut, système (non supprimable).
- Suppression d'un rôle utilisé : ses membres reçoivent un rôle de remplacement.
- Témoignages / Intercession : accès aux membres du département, ou permission `*.view_all` dans le périmètre.

## ✅ Fonctionnalités Implémentées
- [x] **Gestion des Sites & Pays :** Liste priorisée (Siège en premier), modification et upload de logos.
- [x] **Fiche Membre Statutaire :** Page dédiée pour modifier les infos, le rôle et l'affectation aux départements.
- [x] **Import/Export Excel :** Exportation filtrée et importation sécurisée avec **prévisualisation** et **anti-doublons** (Nom/Prénom/Tel).
- [x] **Dashboard Analytique :** Graphiques Chart.js (H/F), KPI dynamiques et isolation des données selon le rôle.
- [x] **Module Intercession (V1) :** Saisie et consultation des Visions & Songes pour les membres du département.

## ⏱️ Module Pointage (tous les ouvriers) — Décembre 2026
Un « ouvrier » = un membre rattaché à au moins un département. Pointage **par site** (une seule fois, visible par chaque responsable de ses départements).
- **Scan :** un QR code fixe par site (affiche imprimable) → `/pointage/scan/{jeton}` → bouton « Pointer mon entrée / ma sortie ». Le serveur décide entrée/sortie.
- **GPS :** position demandée au moment du scan ; refus si hors du rayon du site, précision insuffisante ou position absente. **Chaque refus est journalisé** (`attendance_attempts`, onglet « Refus »).
- **Horaires** (`attendance_schedules`, par site, éventuellement par département) : servent à signaler **retards** (au-delà de la tolérance) et **absences** (calculées, jamais stockées).
- **Sortie oubliée :** les entrées encore ouvertes d'un jour précédent passent en `forgotten` (à chaque scan/écran + `php artisan pointage:fermer-oublis`, planifiée toutes les heures). Le responsable corrige avec un motif obligatoire.
- **Rôles :** ouvrier → « Mon pointage » ; responsable → ses départements ; admin de site → son site + paramètres du site ; super admin → tout.
- **Production :** HTTPS obligatoire (sinon le navigateur bloque la géolocalisation) ; imprimer l'affiche depuis l'URL de production.
- **Code :** `app/Services/Attendance/`, `app/Http/Controllers/Attendance/`, `resources/views/attendance/`, `config/attendance.php`.
## 🎙️ Module Témoignages (département Médias) — Novembre 2026
Activé par la fonctionnalité `testimonies` du type « Technique & Média ». Un seul département « Médias » (au siège) pour toute l'église, créé par `MediaDepartmentSeeder`.
- **Flux :** export WhatsApp (.zip) → `whatsapp_imports` → `whatsapp_messages` (bruts, dédoublonnés par empreinte) → **tri humain** → `testimonies` (+ `testimony_audios` transcrits par Whisper).
- **Détection :** annonces « Azilar témoignage » + messages suivants du même expéditeur, vocaux, textes longs, mots-clés. Ce sont des suggestions, jamais des décisions.
- **Statuts :** À vérifier → Validé → Archivé. Membres : importer, trier, corriger. Responsable/admin membre du département ou super admin : valider, archiver, supprimer, paramétrer.
- **Whisper local :** `scripts/whisper/` (faster-whisper, Python), appelé en file d'attente. Texte brut conservé, correction manuelle à part.
- **Exports :** recueil mensuel PDF (dompdf), Excel, audios .zip. Gros fichiers : `php artisan temoignages:import`.
- **Confidentialité :** fichiers sur le disque privé (`storage/app/private/testimonies`), servis uniquement via des routes authentifiées.
- **Code :** `app/Services/Testimonies/`, `app/Http/Controllers/Testimonies/`, `resources/views/testimonies/`, `config/testimonies.php`.

## 📅 Module PTA / Calendrier du ministère — Décembre 2026
- Menu « Calendrier » visible par **tout le monde** (`/pta`). FullCalendar 6 (CDN) : vues Année, Mois, Semaine, Liste (liste par défaut sur mobile).
- Activités à 3 niveaux : église, site, département (`pta_activities.level`). Visibilité/gestion : `App\Services\Pta\PtaAccess` (permission `pta.manage` + portée du rôle).
- Récurrences : hebdo (jours + intervalle), mensuel même jour, mensuel « n-ième jour » (ou dernier), annuel. Dépliées à la volée par `PtaCalendar` ; une date précise d'une série = ligne `pta_occurrences` (statut, note, nouvelle date).
- Glisser-déposer : activité simple = dates modifiées ; série = seule la date déplacée (override).
- Statuts : prévue / réalisée / reportée / annulée ; « en retard » = prévue et date passée (calculé, pas stocké).
- Validation automatique (`auto_validate`, séries uniquement) : une date passée restée « prévue » compte comme réalisée (calculé dans `PtaCalendar`). Pour désapprouver : marquer Annulée ou Reportée.
- Vue Année maison (pas FullCalendar multiMonth, trop lent) : grille HTML légère avec points de couleur, rendue dans `renderYear()`. L'API `/pta/evenements` renvoie `{events, activities}` : les infos communes d'une série ne sont envoyées qu'une fois.
- Suivi : sélection multiple + validation groupée (`PATCH /pta/statuts`, `bulkStatus`), bilans existants conservés. `PtaOccurrence::for()` retrouve une date par `whereDate` (SQLite stocke l'heure).
- Survol d'une activité : petite fiche d'aperçu (date, lieu, responsable, statut, bilan).
- Suivi prévu / réalisé (`/pta/suivi`) : taux, mois par mois, par catégorie, liste « À mettre à jour ».
- Catégories modifiables (`pta.categories`), couleurs sobres dans `config/pta.php`.

## 📣 Module Communication — Décembre 2026
- Menu « Communication » (`/communication`) pour la permission `communications.send` ; on ne peut écrire qu'aux personnes de sa portée (`limitUsers`). Cibles : tout le monde, sites, départements, rôles, personnes (`Services\Communication\Audience`).
- 3 canaux : notification push (PWA, **toujours**), SMS et email **à cocher** à chaque envoi (désactivés tant que non configurés). Envoi en file d'attente (`Jobs\SendMessage`), suivi par destinataire et par canal (`message_recipients`), taux de lecture.
- Boîte « Mes notifications » (`/notifications`) + cloche dans l'en-tête pour tous ; ouvrir une notification la marque lue.
- Paramètres d'envoi (`/communication/parametres`, super admin) : SMTP, fournisseur SMS (journal de test, Orange, Twilio, API HTTP générique), automatismes. Stockés **chiffrés** dans `app_settings` (`AppSetting`, cache vidé à chaque job de file). Secrets laissés vides = inchangés.
- Push : `public/sw.js` + `resources/js/app.js` (bouton « Activer », abonnement `/push/abonnements`). Clés VAPID générées automatiquement (`CommunicationSettings::createVapidKeys`, compatible OpenSSL XAMPP sans configuration). **Ne marche qu'en https (ou localhost).**
- Automatique : case « Prévenir les personnes concernées » à la création d'une activité (`PtaNotifier::newActivity`) ; rappel la veille (`communication:rappels`, planifié toutes les heures, n'envoie qu'à l'heure choisie, dédoublonné par `source_key`).
- Production : il faut un worker (`php artisan queue:work`) et le cron `schedule:run` chaque minute.

## 🎨 Identité Visuelle
- **Style :** "Clean Enterprise". Mélange de sérieux (KPI carrés) et de modernité (Cartes très arrondies `rounded-3xl`).
- **Sidebar :** Fermée par défaut, état mémorisé localement (`localStorage`).
- **Code Couleur :** Émeraude (Structure), Ambre (Songes/Alertes), Indigo (Visions).

## 🔮 Évolutions Futures (Idées)
- [ ] Module Louange : Gestion du répertoire de chants et planning des répétitions.
- [ ] Module Technique : Inventaire du matériel par site/département.
- [ ] Suivi des présences (Pointage) commun à tous les départements.
- [ ] Messagerie interne ou notifications par rôle.

---
*Dernière mise à jour : 29 Mai 2026 par Gemini CLI*

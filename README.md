# Bibliothèque de l'ENSPD de Douala

Plateforme web de gestion de la bibliothèque de l'ENSPD : catalogue et dépôt institutionnel des documents, accès à distance, PV de notes individuels, traçabilité des entrées et sorties.
Elle suit le cahier des charges « Système de gestion de la bibliothèque de l'ENSPD de Douala » (10 décembre 2026), qui est prioritaire sur toute fonctionnalité antérieure.

## Pile technique

- **Interface** : HTML, CSS, JavaScript, Bootstrap 5, Chart.js
- **Serveur** : PHP 8.3 + Laravel 13
- **Base de données** : SQLite par défaut (`database/database.sqlite`) ; MySQL possible (voir ci-dessous)
- **Biométrie** : WebAuthn (clés d'accès) — `web-auth/webauthn-lib`
- **QR codes** : `qrcode` (fichier `public/js/qrcode.min.js`), affichage uniquement ; le scan se fait avec l'appareil photo du téléphone
- **Lecture à voix haute** : Web Speech API du navigateur + PDF.js pour lire le texte du PDF
- **Hors ligne** : application web progressive (PWA : `manifest.webmanifest` + `sw.js`)
- **Anti-plagiat** : comparaison locale avec les documents publiés (`pdftotext` requis côté serveur)
- **Notifications** : WhatsApp via une passerelle HTTP configurable (envoi simulé tant qu'elle n'est pas configurée)
- **SSO** : OpenID Connect (inactif tant que l'université n'a pas fourni ses paramètres)
- **Tâches planifiées** : `biblio:maintenance` (rappels, alertes de disponibilité, expirations, sorties oubliées, purge)

## Installation

```bash
composer install
copy .env.example .env        # si absent
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve --port=8002
```

Puis ouvrir http://localhost:8002 (utiliser `localhost`, pas `127.0.0.1` : les clés d'accès biométriques refusent une adresse IP).

### Utiliser MySQL (conforme au CDC)

1. Créer une base `bibliotheque_enspd` dans phpMyAdmin.
2. Dans `.env` : `DB_CONNECTION=mysql`, `DB_DATABASE=bibliotheque_enspd`, `DB_USERNAME=root`, `DB_PASSWORD=` (vide par défaut sous WAMP).
3. `php artisan migrate --seed`.

Le projet a été testé avec SQLite ; faire un essai complet après le changement.

### Tâche planifiée

Rappels de réservation, alertes de disponibilité, fermeture des entrées oubliées (12 h) et purge de l'historique (12 mois) passent par `biblio:maintenance`.
En production : cron `* * * * * php artisan schedule:run`. En développement : `php artisan schedule:work`, ou manuellement `php artisan biblio:maintenance`.

### Lecture audio et anti-plagiat sur le serveur

Installer `pdftotext` (Poppler) pour l'analyse anti-plagiat. Sans lui, l'encadreur saisit lui-même le taux de similarité. La lecture à voix haute n'en dépend pas : le PDF est lu dans le navigateur (connexion internet requise pour charger PDF.js ; un PDF scanné, sans texte, n'est pas lisible).

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@enspd.cm | admin12345 |
| Bibliothécaire | biblio@enspd.cm | biblio12345 |
| Service de scolarité | scolarite@enspd.cm | scolarite12345 |
| Étudiant | etudiant@enspd.cm | etudiant12345 |
| Enseignant | enseignant@enspd.cm | enseignant12345 |

## Configuration (`.env`)

| Variable | Rôle |
|---|---|
| `LIBRARY_IPS` | Réseau de la bibliothèque autorisé à scanner les QR (ex. `192.168.1.0/24`). Vide : pas de restriction |
| `LIBRARY_URL` | Adresse publique utilisée dans les QR (ex. `https://bibliotheque.enspd.cm`) |
| `WHATSAPP_URL`, `WHATSAPP_TOKEN` | Passerelle WhatsApp. Sans URL, les messages sont seulement écrits dans les journaux. Le format d'envoi (`to`, `message`) est à adapter au fournisseur |
| `SSO_CLIENT_ID`, `SSO_SECRET`, `SSO_AUTHORIZE_URL`, `SSO_TOKEN_URL`, `SSO_USERINFO_URL` | Connexion avec le compte universitaire (OpenID Connect). Le bouton n'apparaît que si `SSO_CLIENT_ID` est renseigné |
| `MAIL_*` | Envoi du lien « mot de passe oublié » (par défaut : écrit dans `storage/logs`) |
| `SESSION_LIFETIME` | Durée de session en minutes. `43200` (30 jours) évite de se reconnecter à chaque entrée |
| `TRUSTED_PROXIES` | `127.0.0.1` derrière un tunnel ou un proxy (le HTTPS est aussi détecté automatiquement) |
| `APP_DEBUG` | À mettre à `false` dès que le site est accessible depuis Internet |

## Règles de gestion

| Règle | Valeur (réglable dans Admin → Paramètres) |
|---|---|
| Expiration d'une réservation non utilisée | 24 h |
| Limite de réservations étudiant / personnel | 3 documents |
| Limite de réservations enseignant | 5 documents |
| Code QR d'entrée/sortie | renouvelé toutes les 10 s, valable 30 s |
| Entrée restée ouverte | fermée automatiquement après 12 h (marquée « auto ») |
| Conservation de l'historique des entrées | 12 mois (à valider avec l'école) |

La bibliothèque fonctionne en **consultation sur place** : il n'y a ni prêt à l'extérieur, ni pénalité de retard.

## Rôles

| Rôle | Principales actions |
|---|---|
| Étudiant | Recherche, lecture, réservation, dépôt de mémoire/thèse, « Mes PV », suggestions d'acquisition |
| Enseignant | Recherche, lecture, validation des dépôts dont il est l'encadreur |
| Service de scolarité | Ajout et import des PV de notes, retrait d'un PV publié par erreur |
| Bibliothécaire | Gestion du catalogue, validation des comptes, publication des dépôts, enregistrement des consultations sur place |
| Administrateur | Tableau de bord, liste des entrées/sorties, lien d'affichage des QR, paramètres, journaux, comptes |

Chaque utilisateur retrouve ses informations personnelles et ses préférences dans **Mon profil**. Le **tableau de bord** (statistiques) est réservé à l'administrateur.

## Fonctionnement

- **Inscription** : nom, prénom, matricule, e-mail, filière, téléphone et **carte nationale d'identité (CNI)**, pour tous les profils. Compte validé ou rejeté par le bibliothécaire ou l'administrateur. Renouvellement annuel de la CNI.
- **Connexion** : e-mail et mot de passe (avec bouton d'affichage), « mot de passe oublié », connexion par empreinte ou visage (clé d'accès WebAuthn, les données biométriques restent sur l'appareil), SSO universitaire si configuré.
- **Catalogue** : recherche par type, filière, titre, auteur, année et disponibilité. Types : ouvrages, mémoires, rapports de stage, revues, supports de cours, thèses. Les PV de notes n'apparaissent jamais dans la recherche.
- **Niveaux de diffusion** : *public* (tout usager), *campus* (usagers connectés), *restreint* (auteur, encadreur, bibliothécaire, administration), *embargo* (auteur, encadreur, bibliothécaire). Les rôles sont vérifiés côté serveur. Toute consultation d'un document restreint, sous embargo ou personnel est journalisée.
- **Lecture et téléchargement** : consultation du PDF en ligne ; téléchargement et enregistrement pour lecture hors ligne pour les documents **publics** ; lecture à voix haute ; mode clair/sombre ; taille du texte réglable.
- **PV de notes** : importés par la scolarité (un par un, ou plusieurs PDF nommés avec l'e-mail de l'étudiant). Chaque étudiant ne voit que les siens dans « Mes PV ». Un PV ne se réserve pas.
- **Dépôt institutionnel** : l'étudiant dépose son PDF (consentement obligatoire, niveau de diffusion choisi). L'analyse anti-plagiat donne un taux de similarité. Circuit : encadreur → bibliothécaire → publication ; chacun peut rejeter avec un motif.
- **Réservations et consultations sur place** : réservation en ligne, enregistrement de la consultation par le bibliothécaire, alerte WhatsApp (« me prévenir ») quand un document redevient disponible, rappel avant expiration. Préférence WhatsApp modifiable dans le profil.
- **Entrées et sorties** : une page d'affichage à lien secret (créée par l'administrateur, révocable) montre deux QR codes, **ENTRÉE** et **SORTIE**, sans connexion. Chacun scanne le code correspondant ; l'heure du serveur est enregistrée aussitôt, pour tous les rôles. Un usager non connecté se connecte, puis son passage est enregistré. Un double scan dans les 30 s est ignoré ; une incohérence (entrée déjà dedans, sortie sans entrée) alerte l'usager et apparaît en rouge dans la liste de l'administrateur, sans envoi de message.
- **Tableau de bord** (administrateur) : documents les plus consultés et réservés, consultations par filière (graphique), recherches sans résultat, suggestions d'acquisition, export CSV.
- **Hors ligne et mobile** : site installable (PWA). Les documents publics enregistrés restent lisibles sans connexion, sont actualisés au retour du réseau, et sont effacés à la déconnexion.

## Afficher les QR codes

1. Admin → **Écran QR** → « Créer le lien » (le lien complet n'est montré qu'une fois).
2. Ouvrir ce lien en plein écran sur l'ordinateur de l'entrée.
3. Renseigner `LIBRARY_IPS` pour que seuls les appareils du Wi-Fi de la bibliothèque puissent scanner (sinon une photo du code reste utilisable à distance pendant 30 s).

Pour un essai à distance, un tunnel (`cloudflared tunnel --url http://localhost:8002 --protocol http2 --edge-ip-version 4`) donne une adresse HTTPS temporaire **publique** : à réserver aux démonstrations, avec `APP_DEBUG=false`. Les clés d'accès et le mode hors ligne exigent HTTPS ou `localhost`.

## Sécurité et données personnelles

- Mots de passe hachés (bcrypt), protection CSRF, contrôle des rôles côté serveur, limitation des tentatives sur le mot de passe oublié et les scans.
- PV et documents restreints servis uniquement après contrôle d'accès (jamais en accès direct), sans mise en cache partagée.
- CNI stockées hors du dossier public, consultables par le titulaire et le personnel habilité ; durée de conservation à fixer avec l'école.
- Entrées/sorties : nom, matricule, téléphone, filière et heures enregistrés ; information des usagers à l'inscription et sur l'écran d'entrée.
- Le lien d'affichage des QR n'est conservé que sous forme d'empreinte et peut être révoqué.

## Tests

```bash
php artisan test
```

## Limites connues

- L'anti-plagiat compare uniquement avec les documents déjà publiés, pas avec Internet (Compilatio ou équivalent : abonnement et clé d'accès à brancher).
- La connexion par e-mail et mot de passe n'a pas encore de limitation du nombre d'essais.
- WhatsApp et SSO nécessitent un fournisseur et les paramètres de l'université ; non testés avec de vrais services.
- La fin d'un embargo est levée manuellement par le bibliothécaire.
- Les PV importés doivent être nommés avec l'e-mail exact de l'étudiant.
- Durées de conservation (CNI, entrées/sorties) et consentement écrit : à faire valider par l'école.

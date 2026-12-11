# Bibliothèque de l'ENSPD de Douala

Application web de gestion des entrées/sorties et des emprunts de la bibliothèque de l'ENSPD.

## Pile technique

- **Interface** : HTML, CSS, JavaScript, Bootstrap 5, Chart.js
- **Serveur** : PHP 8.3 + Laravel 13
- **Base de données** : SQLite (`database/database.sqlite`)
- **Biométrie** : WebAuthn (passkeys) — `web-auth/webauthn-lib`
- **Scan QR** : `html5-qrcode` (côté navigateur), `qrcodejs` pour l'affichage
- **Rappels / expirations** : tâche planifiée `biblio:maintenance` (cron) + e-mail

## Installation

```bash
composer install
copy .env.example .env        # si absent
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Puis ouvrir http://localhost:8000

### Tâche planifiée (rappels, expirations, sorties manquantes)

En production : ajouter `* * * * * php artisan schedule:run` au cron.
En développement : `php artisan schedule:work` — ou lancer manuellement `php artisan biblio:maintenance`.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@enspd.cm | admin12345 |
| Bibliothécaire | biblio@enspd.cm | biblio12345 |
| Étudiant | etudiant@enspd.cm | etudiant12345 |
| Enseignant | enseignant@enspd.cm | enseignant12345 |

## Règles de gestion implémentées

| Règle | Valeur (réglable dans Admin → Paramètres) |
|---|---|
| Expiration d'une réservation non retirée | 24 h |
| Durée d'un emprunt | 14 jours |
| Limite étudiant / personnel | 3 documents |
| Limite enseignant | 5 documents |
| Pénalité de retard | 100 FCFA / jour / document |
| Paiement de la pénalité | Sur place, encaissé par le bibliothécaire |
| Retard ou pénalité impayée | Nouveaux emprunts et réservations bloqués |

## Fonctionnement

- **Inscription** : justificatif obligatoire (carte d'étudiant / attestation), compte validé ou rejeté par le bibliothécaire ou l'administrateur. Renouvellement annuel du justificatif.
- **Passages** : l'usager connecté scanne le QR code affiché à la porte (`/scanner` ou directement l'URL du QR). Le système détecte automatiquement entrée/sortie. Le bibliothécaire peut enregistrer une correction manuelle (journalisée). Présents du jour et sorties manquantes signalés à la fermeture.
- **Catalogue** : filtres combinables (type, filière, titre, auteur, année, disponibilité). Types : livres, mémoires, rapports, revues scientifiques, supports de cours.
- **Circulation** : réservation en ligne (exemplaire bloqué 24 h), retrait enregistré par le bibliothécaire, retour enregistré par le bibliothécaire, pénalité calculée automatiquement.
- **Suivi** : historique personnel, alertes (retards, sorties manquantes, réservations expirant, justificatifs à renouveler), statistiques Chart.js + export CSV.
- **Biométrie** : ajout d'une clé d'accès depuis le tableau de bord, connexion par empreinte/visage (WebAuthn) — les données biométriques restent sur l'appareil. Nécessite HTTPS ou `localhost`.
- **Restriction réseau** : le scan de la porte peut être limité au réseau de la bibliothèque via le paramètre `ips_autorisees` (préfixes séparés par des virgules).
- **Journalisation** : connexions, passages manuels, validations, prêts, retours, paiements et modifications de paramètres sont tracés dans les journaux (admin).

## Sécurité et données personnelles

- Mots de passe hachés (bcrypt), contrôle des rôles côté serveur (middleware `role`), jeton de porte régénérable.
- Justificatifs stockés hors webroot, consultables uniquement par le titulaire et le personnel de la bibliothèque.
- Collecte minimale (nom, e-mail, téléphone facultatif, filière, justificatif).

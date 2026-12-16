# Trans-van

Application web de gestion d'une activité de taxi-brousse : comptes et rôles, clients, trajets, réservations et suivi de l'activité. Le projet utilise **FlightPHP**, **PHP**, **SQLite**. Les vues sont en PHP simple (clients, réservations, tableau de bord) ou en Twig (trajets, héritées du squelette Flight).

## État du projet

Déjà en place :

- Authentification par inscription, connexion et déconnexion; les mots de passe sont hachés.
- Contrôle d'accès par rôle (utilisateur, gestionnaire, administrateur) sur les routes de gestion.
- Gestion des clients : liste paginée, détail, création, modification, suppression logique et suppression définitive (administrateur).
- Gestion des trajets : liste et détail publics, création, modification et suppression réservées au gestionnaire et à l'administrateur.
- Réservations : création avec plusieurs lignes (le prix du trajet est copié dans la ligne), total recalculé à chaque affichage, statuts `brouillon`, `validee`, `terminee` et `annulee`. Un utilisateur ne modifie que ses propres réservations, l'annulation est réservée au gestionnaire et à l'administrateur.
- Tableau de bord (gestionnaire et administrateur) : réservations du jour, réservations en attente, chiffre d'affaires sur une période choisie et courbe d'évolution.
- Profil : modification du nom et de l'e-mail, changement de mot de passe avec saisie de l'ancien.
- Schéma SQLite pour les utilisateurs, clients, catégories, trajets, réservations, lignes de réservation et journal d'actions.
- Maquettes dans [Maquettes – Trans-van.pdf](Maquettes%20%E2%80%93%20Trans-van.pdf).

À développer : consultation du journal des actions, réinitialisation du mot de passe par e-mail (optionnel).

## Prérequis

- PHP 8.2 ou plus récent recommandé; le projet a été vérifié avec PHP 8.3.
- Composer 2.
- Extensions PHP `pdo`, `pdo_sqlite` et `json`.
- Pour installer les dépendances de développement et exécuter PHPUnit : extensions PHP `dom` et `xml`.
- Facultatif, pour charger les données de démonstration : outil en ligne de commande `sqlite3`.
- Connexion internet pour afficher la courbe du tableau de bord (bibliothèque Chart.js chargée depuis un CDN).

Vérifier PHP et les extensions :

```bash
php -v
php -m
composer --version
```

Sur Ubuntu/Debian avec PHP 8.3, les extensions SQLite et XML s'installent généralement avec :

```bash
sudo apt install php8.3-sqlite3 php8.3-xml
```

## Installation locale

Depuis un terminal, se placer dans le dossier du dépôt qui contient `composer.json` :

```bash
cd trans-van
composer install
```

Créer les fichiers de configuration locaux seulement s'ils n'existent pas déjà :

```bash
[[ -f .env ]] || cp .env.example .env
[[ -f app/config/config.php ]] || cp app/config/config_sample.php app/config/config.php
```

Dans `.env`, utiliser une base locale ignorée par Git :

```dotenv
DB_DRIVER=sqlite
DB_SQLITE_PATH=database.sqlite
```

Le fichier `.env` et `database.sqlite` sont locaux et ne doivent pas être ajoutés au dépôt. Cette configuration évite de modifier la base de démonstration suivie dans `migrations/database/`.

## Créer la base SQLite

Après avoir configuré `DB_SQLITE_PATH` dans `.env`, lancer depuis la racine du dépôt :

```bash
bash scripts/creer_base.sh
```

Le script vérifie la présence des dépendances, de la configuration locale et de `pdo_sqlite`, puis utilise Runway pour créer le fichier SQLite et appliquer les migrations SQL horodatées du dossier `migrations/`. Le chemin est celui défini par `DB_SQLITE_PATH`; par exemple `database.sqlite` crée la base locale ignorée par Git. Les fichiers `migrations/database/schema.sql` et `migrations/database/seed.sql` restent des scripts de référence et de démonstration; ils ne sont pas exécutés automatiquement par Runway.

## Données de démonstration (facultatif)

Pour insérer les données fournies dans la base locale configurée ci-dessus :

```bash
sqlite3 database.sqlite < migrations/database/seed.sql
```

**Attention :** le script de seed supprime d'abord les données existantes des tables métier avant d'insérer les données de démonstration. Ne l'exécuter que sur une base locale jetable ou sauvegardée, jamais sur une base contenant des données à conserver. Les identifiants de démonstration et le mot de passe sont indiqués dans le fichier `seed.sql`; ne pas réutiliser ces comptes en production.

## Lancer l'application

```bash
composer start
```

Ouvrir [http://localhost:8000](http://localhost:8000). Arrêter le serveur avec `Ctrl+C` dans le terminal.

## Routes et droits par rôle

| Adresse | Utilisation | Rôles autorisés |
|---|---|---|
| `/` | Page d'accueil du squelette Flight | tous |
| `/inscription`, `/connexion` | Créer un compte, se connecter | tous |
| `POST /deconnexion` | Se déconnecter | connecté |
| `/trips`, `/trips/{id}` | Consulter les trajets | tous |
| `/trips/nouveau`, `/trips/{id}/modifier` | Créer ou modifier un trajet | gestionnaire, administrateur |
| `POST /trips/{id}/supprimer` | Suppression logique d'un trajet | gestionnaire, administrateur |
| `POST /trips/{id}/supprimer-definitivement` | Suppression définitive d'un trajet | administrateur |
| `/clients`, `/clients/{id}` | Liste et fiche d'un client | utilisateur, gestionnaire, administrateur |
| `/clients/nouveau`, `/clients/{id}/modifier` | Créer ou modifier un client | utilisateur, gestionnaire, administrateur |
| `POST /clients/{id}/supprimer` | Suppression logique d'un client | gestionnaire, administrateur |
| `POST /clients/{id}/supprimer-definitivement` | Suppression définitive d'un client | administrateur |
| `/reservations`, `/reservations/{id}` | Liste et détail d'une réservation | utilisateur, gestionnaire, administrateur |
| `/reservations/nouveau` | Créer une réservation | utilisateur, gestionnaire, administrateur |
| `POST /reservations/{id}/lignes` | Ajouter ou retirer une ligne (réservation en brouillon) | propriétaire de la réservation, gestionnaire, administrateur |
| `POST /reservations/{id}/statut` | Valider (propriétaire), terminer ou annuler (gestionnaire) | selon l'action |
| `/dashboard` | Tableau de bord | gestionnaire, administrateur |
| `/profil`, `POST /profil/mot-de-passe` | Modifier son profil et son mot de passe | utilisateur, gestionnaire, administrateur |

Les routes `/posts` et `/api/posts` sont des exemples techniques hérités du squelette Flight.

## Fonctionnement et retours à l'utilisateur

- **Messages** : un message de succès (✔) ou d'erreur (✖) s'affiche après chaque action (message « flash » affiché une seule fois).
- **Formulaires** : la validation est faite côté serveur, les erreurs apparaissent près du champ concerné et la saisie est conservée. Après un envoi valide, une redirection (Post/Redirect/Get) évite le double envoi, et le bouton est désactivé pendant l'envoi.
- **Navigation** : fil d'Ariane sur les écrans de détail et de formulaire, message avec consigne quand une liste est vide.
- **Erreurs** : aucune trace technique n'est affichée; les erreurs détaillées vont dans le journal du serveur.

## Tests et analyse statique

```bash
composer test
composer analyse
```

Ou exécuter les deux contrôles à la suite :

```bash
composer check
```

Si Composer signale `ext-dom` manquante, installer l'extension XML/DOM de la version PHP utilisée, puis relancer `composer install`.

## Utilisateurs

admin@transvan.mg
gestionnaire@transvan.mg
hery.guichet@transvan.mg
nadia.guichet@transvan.mg

mdp: Password123

## Organisation du code

```text
app/
├── Controller/     Contrôleurs HTTP
├── Middleware/     Sécurité et autorisations
├── Model/          Accès aux données
├── config/         Configuration, services et routes
└── views/          Vues PHP et Twig
migrations/         Migrations SQLite/MySQL appliquées par Runway
tests/              Tests PHPUnit
public/             Point d'entrée web (document root)
```

Les contrôleurs sont dans `app/Controller/`, les modèles dans `app/Model/`, les routes dans `app/config/routes.php` et les migrations à la racine de `migrations/`. Le répertoire `public/` est le seul répertoire qui doit être exposé par le serveur web. Ne jamais placer `.env` ou une base SQLite dans `public/`.

## Dépannage

- **« Config file not found »** : vérifier que `app/config/config.php` a été copié depuis `app/config/config_sample.php`.
- **Erreur PDO SQLite** : vérifier que `pdo_sqlite` est activée et que `DB_SQLITE_PATH` correspond à la base locale.
- **Erreur `ext-dom` pendant `composer install`** : installer l'extension `php-xml` correspondant à la version de PHP.
- **Port 8000 déjà utilisé** : arrêter l'autre serveur local ou lancer le serveur PHP sur un autre port avec `php -S localhost:8001 -t public`.
- **Courbe du tableau de bord absente** : elle nécessite internet (Chart.js chargé depuis un CDN).

## Sécurité

Ne pas versionner `.env`, les secrets, ni les bases contenant des données réelles. En production, désactiver le mode debug, utiliser HTTPS et conserver les vérifications d'autorisation côté serveur. Voir [SECURITY.md](SECURITY.md).

## Suppression logique, suppression définitive et règles sur les données liées

* **Suppression logique (`deleted_at`) :** la suppression normale renseigne `deleted_at = datetime('now')` (et `supprime_le` sur `clients` pour compatibilité) sans effacer physiquement la ligne. Les listes et recherches excluent les lignes dont `deleted_at IS NOT NULL`. Les données liées existantes restent conservées en base.
* **Suppression définitive (`DELETE`) :** réservée au rôle `administrateur` (vérifiée par `RoleMiddleware` sur la route et par contrôle de rôle dans le contrôleur).
* **Règles d'intégrité référentielle sur les données liées (`PRAGMA foreign_keys = ON`) :**
  * `categories` → `trajets` (`ON DELETE RESTRICT`) : impossible de supprimer définitivement une catégorie référencée par un trajet.
  * `clients` → `reservations` (`ON DELETE RESTRICT`) : impossible de supprimer définitivement un client lié à une réservation.
  * `utilisateurs` → `reservations` (`ON DELETE RESTRICT`) : impossible de supprimer définitivement un utilisateur ayant enregistré des réservations.
  * `trajets` → `lignes_reservation` (`ON DELETE RESTRICT`) : impossible de supprimer définitivement un trajet présent dans une ligne de réservation.
  * `reservations` → `lignes_reservation` (`ON DELETE CASCADE`) : la suppression définitive d'une réservation supprime automatiquement ses lignes de réservation associées.
  * `utilisateurs` → `journal_actions` (`ON DELETE SET NULL`) : l'entrée du journal est conservée avec `utilisateur_id` remis à `NULL` si le compte utilisateur est supprimé définitivement.
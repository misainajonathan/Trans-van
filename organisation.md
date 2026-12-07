# Règles de travail — Projet Trans-van

**Binôme :** misainajonathan (ETU004102) & mandresy10 (ETU003880)

## 1. Branches Git

* `main` : version stable et fonctionnelle du projet (pas de push direct).
* `dev` : branche commune pour assembler et tester le travail des deux membres.
* `cap/nom-tache` : branche pour créer une fonctionnalité (ex. `cap/clients`, `cap/login`).
* `fix/nom-bug` : branche pour corriger un problème (ex. `fix/erreur-404`).

**Règles simples :**

* Créer une branche depuis `dev` pour chaque tâche.
* Faire `git pull origin dev` avant de fusionner son travail pour éviter les conflits.
* Relire rapidement le code de l'autre avant de valider sur `main`.

## 2. Messages de commit

Format : `type: description courte`

* `cap:` ajout d'une fonctionnalité (ex. `cap: ajout liste des clients`)
* `fix:` correction d'un bug (ex. `fix: verification mot de passe`)
* `db:` base de données SQLite (ex. `db: creation schema.sql`)
* `docs:` documentation et suivi (ex. `docs: mise a jour suivi etape 1`)
* `chore:` configuration (ex. `chore: ajout .gitignore`)

## 3. Conventions de nommage (Code et SQL)

**Base de données (SQLite) — `snake_case` :**
* **Fichiers SQL :** en minuscules (`schema.sql`, `seed.sql`).
* **Tables :** au pluriel et en minuscules (ex. `users`, `customers`, `orders`, `order_lines`).
* **Colonnes :** au singulier et en minuscules (ex. `id`, `first_name`, `created_at`, `customer_id`).

**Classes PHP — `PascalCase` :**
* Nom au singulier avec une majuscule à chaque mot, identique au nom du fichier (ex. `CustomerController.php` -> `class CustomerController`, `User.php` -> `class User`).

**Fonctions, méthodes et variables — `camelCase` :**
* Première lettre en minuscule, majuscule aux mots suivants (ex. `getAllCustomers()`, `findById($id)`, `$totalPrice`).
* Utiliser un verbe d'action clair pour les fonctions (ex. `create()`, `update()`, `delete()`, `checkRole()`).
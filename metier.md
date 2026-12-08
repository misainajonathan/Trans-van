### Conventions du dépôt

* **Contrôleurs** : `app/Controller/` (namespace `App\Controller`)
* **Modèles** : `app/Model/` (namespace `App\Model`)
* **Vues** : `app/views/` (moteur de templates **Twig**)
* **Routes** : `app/config/routes.php`
* **Middleware** : `app/Middleware/`
* **Base de données** : migrations SQL horodatées dans `migrations/`, appliquées via `php runway migrate`
* **Tests** : `tests/`

> **Règle d'organisation** : le dépôt utilise strictement les dossiers au singulier (`Controller`, `Model`) et `views` en minuscules. Ne pas créer en parallèle de dossiers `Controllers/`, `Models/`, `Views/`, ni un second système de connexion ou de migration.
# Cahier des charges — Trans-van (Taxi-brousse)

**Binôme :** misainajonathan (`ETU004102`) & mandresy10 (`ETU003880`)  
**Technologies :** Flight PHP & SQLite

## 1. Objectif et contexte
Développer une application web pour la gestion d'une activité de **taxi-brousse** (**Trans-van**) : gestion des passagers (clients), des trajets ou billets (produits/services) et des réservations (commandes).  
Les deux membres du binôme participent ensemble à la recherche, la conception, le développement et la démonstration finale.

## 2. Rôles utilisateurs
* **Visiteur :** personne non connectée.
* **Utilisateur :** employé au guichet qui saisit les clients et les réservations/commandes.
* **Gestionnaire :** responsable de l'activité (gestion des trajets/tarifs, suivi des réservations, consultation des statistiques).
* **Administrateur :** responsable des comptes utilisateurs, des rôles et des droits d'accès.

## 3. Fonctionnalités attendues
* **Authentification & Autorisation :** inscription, connexion, déconnexion, mots de passe sécurisés (hachage), contrôle d'accès par rôle sur les écrans et sur chaque route.
* **Navigation :** menu clair, une URL par écran et gestion propre des pages introuvables (`404`).
* **Listes et fiches détaillées :**
  * Listes des clients, trajets/billets et réservations avec pagination, tri, recherche et filtres.
  * Fiche détaillée d'un élément avec ses données liées et gestion des identifiants inexistants.
* **Formulaires et suppression :**
  * Création et modification avec validation côté serveur et protection contre le double envoi.
  * Suppression avec confirmation (choix réfléchi entre suppression logique et définitive).
* **Tableau de bord, profil et retours visuels :**
  * Indicateurs clés liés au taxi-brousse et graphique.
  * Modification du profil et du mot de passe.
  * Messages de succès et d'erreur clairs, états de chargement et affichage d'état « liste vide ».

## 4. Modèle de données (SQLite)
Entités à modéliser avec attributs, types, clés primaires/étrangères et contraintes :
* `users` : comptes utilisateurs et rôles.
* `customers` : passagers / clients.
* `categories` : catégories de lignes ou services (ex. trajet régional, colis, VIP).
* `products` : trajets, billets ou services proposés.
* `orders` : réservations / commandes passées par un client.
* `order_lines` : détails d'une réservation (trajet/billet choisi, quantité de places, prix).
* `audit_logs` *(niveau avancé)* : journal des actions sensibles.

## 5. Progression et livrables
* **Niveau 1 (Socle) :** inscription, connexion, rôles, gestion complète des clients (liste, détail, formulaire, suppression).
* **Niveau 2 (Complet) :** trajets/produits et réservations/commandes, tri, recherche, filtres, tableau de bord et profil.
* **Niveau 3 (Avancé) :** réinitialisation du mot de passe, historique, corbeille et journal des actions.
* **Livrables :** dépôt Git avec `README`, scripts `schema.sql` et `seed.sql`, maquettes d'interface, application fonctionnelle et note de recherche sourcée (3 à 5 lignes par piste).
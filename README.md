# AMYSH COSMETICS — Backend PHP/MySQL

## Structure

- `database/schema.sql` : création de la base, tables, relations et données initiales.
- `config/database.php` : configuration PDO MySQL.
- `app/Core/` : connexion, session, CSRF, rôles, audit.
- `public/api/` : API JSON produits, contact, liste d’attente et commandes.
- `public/account/` : inscription, connexion, profil et commandes.
- `public/admin/` : tableau de bord et gestion complète.
- `public/uploads/` : fichiers téléversés futurs.

## Installation avec WAMP

1. Importer `database/schema.sql` dans phpMyAdmin.
2. Vérifier les paramètres dans `config/database.php` (root sans mot de passe par défaut).
3. Ouvrir un terminal dans le dossier du projet puis exécuter :
   `php config/seed-admin.php`
4. Ouvrir `http://localhost/amyshcosmetics/`.

## Compte administrateur initial

- E-mail : `admin@amyshcosmetics.com`
- Mot de passe : `Admin123!`

Change immédiatement ce mot de passe après la première connexion.

## Rôles

- `user` : accès au profil et à ses commandes.
- `admin` : accès à toute l’administration : utilisateurs, rôles, statuts, produits, commandes, messages, liste d’attente et journal d’audit.

## Sécurité

Mots de passe hachés avec bcrypt, sessions HTTP-only, CSRF, PDO préparé, transactions MySQL, journal d’audit et protection HTTP via `.htaccess`.

## Commandes et suivi

- L’utilisateur valide ses commandes depuis `public/checkout.php`.
- Chaque changement de statut crée une notification dans son espace client.
- La page compte affiche l’historique détaillé de la commande.
- Le reçu PDF est disponible depuis `public/account/receipt.php`.
- Pour une base déjà créée, importer `database/tracking.sql` une seule fois.
- Pour ajouter les prix en FCFA sur une base déjà installée, importer `database/fcfa-pricing.sql` une seule fois. Les commandes déjà enregistrées restent en EUR.

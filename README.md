# AMYSH COSMETICS — Backend PHP/MySQL

## Structure

- `database/schema.sql` : création de la base, tables, relations et données initiales.
- `config/database.php` : configuration PDO MySQL.
- `app/Core/` : connexion, session, CSRF, rôles, audit.
- `public/api/` : API JSON produits, contact, liste d’attente et commandes.
- `public/account/` : inscription, connexion, profil et commandes.
- `public/admin/` : tableau de bord et gestion complète.
- `public/uploads/` : fichiers téléversés futurs.

## Images des produits

Les images téléversées depuis l’administration sont stockées dans `public/uploads/products/`, et leurs adresses sont enregistrées dans la base de données. Le dossier doit être accessible en lecture par le serveur web et conservé lors des déploiements. Sauvegarder ensemble ce dossier et la base de données : restaurer la base seule ne restaure pas les images.

Si une image est introuvable, la boutique essaie les autres photos du produit, puis affiche une vignette neutre. Pour retrouver la photo d’origine, il faut restaurer le fichier ou le téléverser à nouveau depuis l’administration.

## Installation avec WAMP

1. Créer une base de données dans phpMyAdmin puis importer `database/schema.sql`.
2. Ouvrir `http://localhost/amyshcosmetics/public/setup-admin.php` et saisir les identifiants MySQL de phpMyAdmin ainsi que les informations du premier compte administrateur. Les identifiants MySQL dépendent de l’installation WAMP; `root` sans mot de passe n’est pas garanti.
3. Ouvrir `http://localhost/amyshcosmetics/`.

## Compte administrateur initial

Le compte administrateur initial est créé depuis l’assistant de configuration avec l’adresse e-mail et le mot de passe choisis pendant l’installation. N’utilise pas d’identifiants par défaut.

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

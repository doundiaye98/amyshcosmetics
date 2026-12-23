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

## Paiements en ligne

Le client peut choisir Wave manuel pour une commande en FCFA : après l'enregistrement de la commande, le site affiche le QR code, le montant et la référence. La maison doit vérifier le paiement reçu dans son compte Wave avant de confirmer la commande ; le site ne vérifie ni n'encaisse automatiquement le paiement. Le mode choisi apparaît dans la liste des commandes administrateur.

Wave Checkout et le paiement par carte bancaire ne sont pas encore intégrés. Une image de carte bancaire ne remplace pas un compte et une intégration auprès d'un prestataire. L'activation de Wave Checkout nécessite une intégration marchande et des vérifications côté serveur ; Stripe nécessite un compte activé, une intégration et la vérification des événements de paiement. Le statut d'une commande ne doit pas être considéré comme une preuve de paiement.

Le fichier `.env.example` liste uniquement des variables réservées à une future intégration ; l'application ne lit pas encore de fichier `.env`. Ne pas envoyer de clés par chat ni les placer dans le dépôt. En production, utiliser les variables d'environnement de l'hébergeur ou un gestionnaire de secrets, hors du dossier public. La règle Apache qui bloque les fichiers `.env` ne protège pas un serveur configuré autrement ; vérifier également que tout fichier sensible reste inaccessible depuis Internet.

## Assistant client

L’assistant du site fonctionne en mode FAQ local et lit les fiches publiques des produits pour répondre sur le catalogue et les prix. Il couvre les questions courantes sur Wave manuel, la livraison, les retours, les commandes, les engagements de marque et le contact. Les messages restent dans la page et ne sont pas enregistrés. Ce n’est pas un modèle d’IA générative : en l’absence d’informations vérifiées, il oriente vers le contact plutôt que d’inventer une réponse. Les délais/frais de livraison, les conditions de retour et le suivi automatique restent à configurer par la maison.

Le fichier `.env` local définit `CHATBOT_MODE=faq`, les informations Wave non secrètes et les interrupteurs des intégrations. Les secrets API Wave/Stripe et les identifiants MySQL ne sont pas renseignés sans les comptes et clés de la propriétaire. Le serveur doit protéger le `.env`, et les clés réelles doivent être saisies dans le gestionnaire de variables d’environnement de l’hébergeur, jamais dans une conversation.

## Commandes et suivi

- L’utilisateur valide ses commandes depuis `public/checkout.php`.
- Chaque changement de statut crée une notification dans son espace client.
- La page compte affiche l’historique détaillé de la commande.
- Le reçu PDF est disponible depuis `public/account/receipt.php`.
- Pour une base déjà créée, importer `database/tracking.sql` une seule fois.
- Pour ajouter les prix en FCFA sur une base déjà installée, importer `database/fcfa-pricing.sql` une seule fois. Les commandes déjà enregistrées restent en EUR.
- Pour activer les prix des coffrets sur une base existante, sauvegarder la base puis importer `database/coffret-pricing.sql` une seule fois après déploiement. Ces prix sont informatifs : pour vendre un coffret, créer aussi un produit publié avec ses propres prix et son stock, puis relier le bouton du coffret à ce produit. Vérifier que les prix correspondent.
- Pour ajouter les références et les couleurs sur une base existante, sauvegarder la base puis importer `database/product-details.sql` une seule fois. La référence et les couleurs, séparées par des virgules, peuvent ensuite être renseignées dans l'administration des produits. La liste est informative : le panier ne permet pas encore de choisir une couleur ni de gérer un stock par teinte.

## Accès simultanés et capacité

L'API catalogue lit les images par lots et libère la session avant les requêtes. Les API publiques ne créent plus les tables à chaque visite : la base doit être installée depuis `database/schema.sql` et les migrations nécessaires appliquées avant le déploiement. Si l'ancienne base ne possède pas encore la table de galerie, les produits restent visibles sans images de galerie ; la page d'administration des produits peut la créer.

La capacité dépend des ressources de l'hébergeur, des processus PHP, de MySQL et de la taille des médias : le code seul ne garantit pas un nombre d'utilisateurs simultanés. Avant mise en production, effectuer des tests de charge progressifs sur une copie de préproduction avec données fictives, mesurer les délais et erreurs, et tester les commandes simultanées pour un stock limité. Ne pas générer de commandes de test dans la base de production.

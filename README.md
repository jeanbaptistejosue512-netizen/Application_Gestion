# GESTION PRO — Version 2 ERP

Application web de gestion d'entreprise : PHP 8.1+, MySQL/MariaDB, HTML, CSS et JavaScript.

## Modules
- Tableau de bord et graphique des ventes (Chart.js via CDN).
- Clients, produits, employés.
- Ventes avec calcul du montant et sortie de stock dans une transaction SQL.
- Mouvements de stock, seuil d'alerte et historique.
- Factures numérotées, imprimables ou enregistrables en PDF via la boîte d'impression du navigateur.
- Dépenses, paie, rapports financiers simples.
- Comptes avec rôles administrateur/gestionnaire et journal d'audit.

## Installation XAMPP
1. Installer XAMPP (PHP 8.1 ou supérieur, MySQL/MariaDB).
2. Décompresser le dossier `gestion_pro_v2` dans `C:/xampp/htdocs/`.
3. Démarrer Apache et MySQL.
4. Ouvrir phpMyAdmin et importer `database/schema_v2.sql`.
5. Modifier `config/config.php` selon les identifiants de votre base.
6. Depuis un terminal dans le dossier du projet, lancer `php scripts/create_admin.php`. Choisir un mot de passe long (12 caractères minimum).
7. Ouvrir `http://localhost/gestion_pro_v2/public/`.

## Mise à niveau depuis la V1
- Faire une sauvegarde complète de la base V1 et des fichiers.
- Ne pas écraser la V1 directement : installer cette version dans un nouveau dossier.
- Le script `schema_v2.sql` crée les tables nécessaires avec `IF NOT EXISTS`, mais ne transforme pas automatiquement toutes les anciennes colonnes.
- Si les tables V1 existent déjà, vérifier les colonnes `products.sku`, `products.min_stock`, `employees.salary`, et créer les nouvelles tables manquantes. Pour une migration sûre, faire cela sur une copie de la base d'abord.
- Les ventes historiques de la V1 ne contiennent pas forcément de lignes `sale_items`; elles restent visibles, mais ne peuvent pas être reconstruites automatiquement en détail produit.
- Garder la sauvegarde jusqu'à validation des données.

## Sécurité incluse
- PDO avec requêtes préparées et mode exceptions.
- Hachage des mots de passe avec `password_hash()` / vérification `password_verify()`.
- Jeton CSRF sur les formulaires POST.
- Échappement HTML avec `htmlspecialchars`.
- Sessions avec cookies HttpOnly/SameSite et régénération de session après connexion.
- Contrôle d'accès serveur par rôle.
- Transactions SQL pour ventes et mouvements de stock.
- Journal d'audit des connexions et opérations principales.

## Limites et vérifications à faire avant production
- Facture : l'impression/PDF utilise la fonction d'impression du navigateur (choisir « Enregistrer au format PDF »); aucune bibliothèque PDF serveur n'est incluse.
- Les rapports sont des totaux simples; ils ne constituent pas une comptabilité certifiée.
- Les modules paie et dépenses enregistrent les données, mais ne calculent pas les obligations fiscales ou légales.
- Chart.js est chargé depuis un CDN : connexion Internet requise pour le graphique.
- Le formulaire permet les ajouts; les écrans de liste sont fournis, mais la modification/suppression avancée des enregistrements n'est pas encore développée.
- Tester en environnement local, renforcer la limitation des tentatives de connexion, configurer HTTPS, désactiver les erreurs publiques, protéger les sauvegardes et utiliser un compte SQL à privilèges minimaux.
- L'interface et les flux principaux sont fournis comme base pédagogique; effectuer des tests fonctionnels avec des données fictives avant toute utilisation réelle.

## Arborescence
- `app/bootstrap.php` : connexion, session, CSRF, rôles, fonctions communes.
- `config/config.php` : paramètres MySQL et application.
- `database/schema_v2.sql` : schéma de la base.
- `public/index.php` : routeur et modules.
- `public/assets/` : styles et JavaScript.
- `scripts/create_admin.php` : création du premier administrateur.

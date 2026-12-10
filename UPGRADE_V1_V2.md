# Guide rapide de mise à niveau V1 → V2

1. Exporter la base V1 depuis phpMyAdmin (onglet Exporter → SQL).
2. Copier les fichiers V1 ailleurs; ne pas supprimer la version fonctionnelle.
3. Créer une base de test, puis importer la sauvegarde V1.
4. Appliquer les changements de schéma nécessaires à la base de test :
   - `ALTER TABLE products ADD COLUMN sku VARCHAR(80) NULL, ADD COLUMN min_stock INT NOT NULL DEFAULT 0;`
   - `ALTER TABLE employees ADD COLUMN salary DECIMAL(12,2) NOT NULL DEFAULT 0;`
   - Créer les tables supplémentaires `sale_items`, `stock_movements`, `invoices`, `expenses`, `payroll`, `audit_logs` à partir de `database/schema_v2.sql` (ne pas relancer la création de tables déjà existantes sans vérifier).
5. Vérifier la compatibilité de `users.role` : la V2 utilise `admin` et `manager`. Attribuer `admin` au compte administrateur principal.
6. Copier la V2 dans un nouveau répertoire `htdocs/gestion_pro_v2`; configurer `config/config.php`.
7. Tester login, création client/produit, vente avec stock, mouvement de stock, facture, dépense et rapport.
8. Après validation, effectuer une sauvegarde finale. Ne migrer les données réelles qu'après les tests.

Attention : le script SQL fourni est un schéma d'installation neuve. Pour une base V1 existante, utiliser une migration adaptée à sa structure réelle; ne pas exécuter aveuglément des `ALTER TABLE` si les colonnes existent déjà.

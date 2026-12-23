-- Sauvegarder la base puis importer une seule fois sur une installation existante.
ALTER TABLE products
  ADD COLUMN reference VARCHAR(100) NULL AFTER category_id,
  ADD COLUMN colors VARCHAR(500) NULL AFTER reference;
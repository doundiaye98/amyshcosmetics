-- À importer une seule fois après une sauvegarde, sur une base déjà installée.
ALTER TABLE coffrets
  ADD COLUMN price_eur DECIMAL(10,2) NULL AFTER description,
  ADD COLUMN price_fcfa DECIMAL(14,0) NULL AFTER price_eur;
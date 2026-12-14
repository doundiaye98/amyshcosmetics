-- À exécuter une seule fois sur une base AMYSH déjà installée.
-- Les nouveaux prix FCFA sont saisis manuellement par produit, sans taux de change implicite.
ALTER TABLE products
  ADD COLUMN price_fcfa DECIMAL(14,0) NULL AFTER price;

-- Les commandes existantes sont conservées et considérées comme libellées en EUR.
ALTER TABLE orders
  ADD COLUMN currency VARCHAR(8) NOT NULL DEFAULT 'EUR' AFTER total,
  MODIFY COLUMN total DECIMAL(14,2) NOT NULL DEFAULT 0;

ALTER TABLE order_items
  MODIFY COLUMN unit_price DECIMAL(14,2) NOT NULL;

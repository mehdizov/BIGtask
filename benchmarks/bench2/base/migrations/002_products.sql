CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  category_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO products (name, price, stock, category_id)
SELECT * FROM (SELECT 'iPhone 12' AS n, 399.90 AS p, 5 AS s, (SELECT id FROM categories WHERE name='Téléphones') AS c
  UNION ALL SELECT 'Coque silicone', 9.99, 50, (SELECT id FROM categories WHERE name='Accessoires')
  UNION ALL SELECT 'iPad Air', 549.00, 2, (SELECT id FROM categories WHERE name='Tablettes')) t
WHERE NOT EXISTS (SELECT 1 FROM products);

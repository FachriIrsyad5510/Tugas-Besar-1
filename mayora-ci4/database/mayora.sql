CREATE DATABASE IF NOT EXISTS mayora_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE mayora_db;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE machines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_machines_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE operators (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_operators_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE production_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_code VARCHAR(20) NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  machine_id INT UNSIGNED NOT NULL,
  operator_id INT UNSIGNED NOT NULL,
  target_qty INT UNSIGNED NOT NULL,
  due_date DATE NOT NULL,
  produced_qty INT UNSIGNED NOT NULL DEFAULT 0,
  inspected_qty INT UNSIGNED NOT NULL DEFAULT 0,
  passed_qty INT UNSIGNED NOT NULL DEFAULT 0,
  failed_qty INT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_production_orders_code (order_code),
  KEY ix_production_orders_product (product_id),
  KEY ix_production_orders_machine (machine_id),
  KEY ix_production_orders_operator (operator_id),
  CONSTRAINT fk_production_orders_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_production_orders_machine FOREIGN KEY (machine_id) REFERENCES machines (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_production_orders_operator FOREIGN KEY (operator_id) REFERENCES operators (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE production_records (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_production_records_order (order_id),
  CONSTRAINT fk_production_records_order FOREIGN KEY (order_id) REFERENCES production_orders (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quality_inspections (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  inspected_qty INT UNSIGNED NOT NULL,
  failed_qty INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_quality_inspections_order (order_id),
  CONSTRAINT fk_quality_inspections_order FOREIGN KEY (order_id) REFERENCES production_orders (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (name) VALUES
  ('Chocolate Bar'), ('Wafer Roll'), ('Biscuit Cream'), ('Candy Mint');
INSERT INTO machines (name) VALUES
  ('Production Machine 01'), ('Production Machine 02'), ('Production Machine 03');
INSERT INTO operators (name) VALUES
  ('Budi Santoso'), ('Siti Rahma'), ('Agus Pratama');
INSERT INTO production_orders
  (order_code, product_id, machine_id, operator_id, target_qty, due_date, produced_qty, inspected_qty, passed_qty, failed_qty, status)
VALUES
  ('PO-001', 1, 1, 1, 1000, '2026-12-15', 500, 500, 480, 20, 'InProgress'),
  ('PO-002', 2, 2, 2, 800, '2026-12-18', 0, 0, 0, 0, 'Pending');
INSERT INTO production_records (order_id, quantity) VALUES (1, 500);
INSERT INTO quality_inspections (order_id, inspected_qty, failed_qty) VALUES (1, 500, 20);

-- Additional synthetic columns/tables for PHP context and projection queries.
-- Never run against a real database; called only by the disposable CI fixture.
USE maderas7_ttrazabilidad;
ALTER TABLE sales ADD warehouse_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
 ADD client_name_snapshot VARCHAR(100) NOT NULL DEFAULT 'Fixture',
 ADD status VARCHAR(20) NOT NULL DEFAULT 'completed';
UPDATE sales SET warehouse_id=2 WHERE id=200;
ALTER TABLE serial_reservations ADD sale_id BIGINT UNSIGNED NULL,
 ADD quote_id BIGINT UNSIGNED NULL, ADD expires_on DATE NULL,
 ADD warehouse_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
 ADD status VARCHAR(20) NOT NULL DEFAULT 'pending';
UPDATE serial_reservations SET sale_id=100 WHERE id=1;
UPDATE serial_reservations SET sale_id=101,status='dispatched' WHERE id=2;
UPDATE serial_reservations SET sale_id=200,warehouse_id=2,status='dispatched' WHERE id=3;
ALTER TABLE products ADD business_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
 ADD sale_unit VARCHAR(20) NOT NULL DEFAULT 'unidad';
ALTER TABLE sale_items ADD quantity DECIMAL(14,3) NOT NULL DEFAULT 1,
 ADD product_name_snapshot VARCHAR(100) NOT NULL DEFAULT 'Synthetic product';
UPDATE sale_items SET quantity=5 WHERE id=1001;
UPDATE sale_items SET quantity=3 WHERE id=1002;
CREATE TABLE serial_reservation_items(
 reservation_id BIGINT UNSIGNED NOT NULL,business_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,quantity DECIMAL(14,3) NOT NULL,
 dispatched_quantity DECIMAL(14,3) NOT NULL,
 PRIMARY KEY(reservation_id,product_id)
) ENGINE=InnoDB;
INSERT INTO serial_reservation_items VALUES (1,1,10,5,2),(1,1,20,3,2),(2,1,10,1,1),(3,2,10,1,1);
CREATE TABLE customer_returns(id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED NOT NULL,sale_id BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TABLE serial_sale_reversals(unit_id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED NOT NULL,sale_id BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB;
UPDATE advance_reversal_executions SET snapshot_sha256=SHA2(snapshot_json,256);

-- Synthetic physical return evidence for one still-sold serialized unit.
ALTER TABLE products ADD stock_qty DECIMAL(14,3) NOT NULL DEFAULT 0, ADD is_active TINYINT NOT NULL DEFAULT 1;
ALTER TABLE warehouses ADD business_id BIGINT UNSIGNED NOT NULL DEFAULT 1, ADD is_active TINYINT NOT NULL DEFAULT 1;
UPDATE warehouses SET business_id=2 WHERE id=2;
CREATE TABLE warehouse_stocks(business_id BIGINT UNSIGNED NOT NULL,product_id BIGINT UNSIGNED NOT NULL,warehouse_id BIGINT UNSIGNED NOT NULL,qty DECIMAL(14,3) NOT NULL,PRIMARY KEY(business_id,product_id,warehouse_id)) ENGINE=InnoDB;
INSERT INTO warehouse_stocks VALUES(1,20,1,0);
CREATE TABLE serial_product_controls(product_id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB;
INSERT INTO serial_product_controls VALUES(20,1);
ALTER TABLE serial_units ADD business_id BIGINT UNSIGNED NOT NULL DEFAULT 1, ADD product_id BIGINT UNSIGNED NOT NULL DEFAULT 10, ADD warehouse_id BIGINT UNSIGNED NOT NULL DEFAULT 1, ADD status VARCHAR(30) NOT NULL DEFAULT 'sold', ADD serial_number VARCHAR(120) NOT NULL DEFAULT 'synthetic';
UPDATE serial_units SET product_id=20,serial_number='B222' WHERE id=222;
CREATE TABLE serial_sale_units(business_id BIGINT UNSIGNED NOT NULL,sale_id BIGINT UNSIGNED NOT NULL,sale_item_id BIGINT UNSIGNED NOT NULL,unit_id BIGINT UNSIGNED NOT NULL,warehouse_id BIGINT UNSIGNED NOT NULL,PRIMARY KEY(sale_id,unit_id)) ENGINE=InnoDB;
INSERT INTO serial_sale_units VALUES(1,100,1002,222,1);
CREATE TABLE service_cases(id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED NOT NULL,unit_id BIGINT UNSIGNED NOT NULL,physical_unit_id BIGINT UNSIGNED NULL,status VARCHAR(24) NOT NULL) ENGINE=InnoDB;
CREATE TABLE warranty_free_exchanges(business_id BIGINT UNSIGNED NOT NULL,sale_id BIGINT UNSIGNED NOT NULL,root_unit_id BIGINT UNSIGNED NOT NULL,PRIMARY KEY(business_id,sale_id,root_unit_id)) ENGINE=InnoDB;

-- Original synthetic commercial amounts; 100 pesos over 5 units, 200 over 3.
ALTER TABLE sales ADD total_clp BIGINT UNSIGNED NOT NULL DEFAULT 100;
UPDATE sales SET total_clp=300 WHERE id=100;
ALTER TABLE sale_items ADD subtotal_clp BIGINT UNSIGNED NOT NULL DEFAULT 100;
UPDATE sale_items SET subtotal_clp=200 WHERE id=1002;

ALTER TABLE products ADD name VARCHAR(120) NOT NULL DEFAULT 'Fixture', ADD sku VARCHAR(50) NULL;
ALTER TABLE warehouses ADD name VARCHAR(120) NOT NULL DEFAULT 'Fixture', ADD is_sales_location TINYINT NOT NULL DEFAULT 1;
CREATE TABLE product_changes(business_id BIGINT UNSIGNED,product_id BIGINT UNSIGNED,changed_by BIGINT UNSIGNED,old_values_json TEXT,new_values_json TEXT) ENGINE=InnoDB;

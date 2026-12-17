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

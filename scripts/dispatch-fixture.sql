-- Disposable fixture only. Reuse sale 101 as a fresh three-unit commitment.
USE maderas7_ttrazabilidad;
ALTER TABLE users ADD role VARCHAR(20) DEFAULT 'admin', ADD sales_warehouse_id BIGINT DEFAULT 1, ADD is_active TINYINT DEFAULT 1;
ALTER TABLE warehouses ADD code VARCHAR(20) DEFAULT 'local';
ALTER TABLE sales ADD client_id BIGINT DEFAULT 9, ADD direct_payload_hash CHAR(64);
ALTER TABLE serial_reservations ADD closed_by BIGINT, ADD closed_at DATETIME;
ALTER TABLE sale_items ADD unit_price_clp BIGINT DEFAULT 100;
ALTER TABLE serial_units ADD unit_cost_clp BIGINT, ADD receipt_id BIGINT;
ALTER TABLE dte_sale_test_attempts ADD business_id BIGINT, ADD sale_id BIGINT, ADD source_key VARCHAR(40), ADD document_type INT, ADD status VARCHAR(40), ADD folio INT, ADD xml_bytes BLOB, ADD xml_sha256 CHAR(64);
INSERT INTO dte_sale_test_attempts VALUES(99,1,101,'sale:101',33,'provider_confirmed',88,'fixture',SHA2('fixture',256));
UPDATE serial_reservations SET status='dispatched' WHERE id=1;
UPDATE serial_reservations SET status='pending' WHERE id=2;
UPDATE serial_reservation_items SET quantity=3,dispatched_quantity=0 WHERE reservation_id=2;
UPDATE sale_items SET quantity=3 WHERE id=1011;
UPDATE products SET stock_qty=3,is_active=1,sale_unit='unidad' WHERE id=10;
INSERT INTO warehouse_stocks VALUES(1,10,1,3);
CREATE TRIGGER fixture_balance AFTER UPDATE ON products FOR EACH ROW UPDATE warehouse_stocks SET qty=qty+NEW.stock_qty-OLD.stock_qty WHERE business_id=NEW.business_id AND product_id=NEW.id AND warehouse_id=1;
CREATE TABLE advance_warranty_terms(business_id BIGINT,sale_id BIGINT,sale_item_id BIGINT,kind VARCHAR(30),policy_id BIGINT,offered INT,duration_value INT,duration_unit VARCHAR(20),start_event VARCHAR(20),terms TEXT,manufacturer_name TEXT,activation_status VARCHAR(30),sold_on DATE) ENGINE=InnoDB;
INSERT INTO advance_warranty_terms VALUES(1,101,1011,'legal',1,1,6,'months','receipt','','','not_required','2020-01-01');
CREATE TABLE sale_warranty_coverages(business_id BIGINT,sale_id BIGINT,sale_item_id BIGINT,unit_id BIGINT,unit_key BIGINT,client_id BIGINT,kind VARCHAR(30),policy_id BIGINT,offered INT,duration_value INT,duration_unit VARCHAR(20),start_event VARCHAR(20),starts_on DATE,ends_on DATE,terms TEXT,manufacturer_name TEXT,activation_status VARCHAR(30),legacy_warranty_id BIGINT,advance_dispatch_id BIGINT,covered_quantity DECIMAL(14,3),delivered_on DATE,advance_dispatch_key BIGINT GENERATED ALWAYS AS (COALESCE(advance_dispatch_id,0)) STORED,UNIQUE KEY uq_warranty_delivery_scope(sale_item_id,kind,unit_key,advance_dispatch_key)) ENGINE=InnoDB;
CREATE TABLE fixture_moves(sale_id BIGINT,id BIGINT AUTO_INCREMENT PRIMARY KEY,delta DECIMAL(14,3),balance DECIMAL(14,3)) ENGINE=InnoDB AUTO_INCREMENT=500;
CREATE TRIGGER fixture_move AFTER INSERT ON fixture_moves FOR EACH ROW INSERT INTO stock_movements VALUES(NEW.id,1,NEW.sale_id,10);

CREATE TABLE serial_sale_snapshots(sale_id BIGINT PRIMARY KEY,business_id BIGINT,client_id BIGINT,client_name VARCHAR(100),payload_hash CHAR(64)) ENGINE=InnoDB;
ALTER TABLE serial_sale_units ADD unit_price_clp BIGINT;
CREATE TABLE serial_unit_events(business_id BIGINT,unit_id BIGINT,actor_id BIGINT,event_type VARCHAR(20),details TEXT) ENGINE=InnoDB;
INSERT INTO sales(id,business_id,direct_payload_hash) VALUES(102,1,SHA2('sale102',256));
INSERT INTO sale_items(id,sale_id,product_id,quantity) VALUES(1021,102,10,2);
INSERT INTO serial_reservations(id,business_id,sale_id,status) VALUES(4,1,102,'dispatched');
INSERT INTO serial_reservation_items VALUES(4,1,10,2,0);
INSERT INTO dte_sale_test_attempts VALUES(98,1,102,'sale:102',33,'provider_confirmed',89,'serial',SHA2('serial',256));

-- Reset only the old synthetic delivery for the reused test sale.
DELETE FROM advance_dispatch_units WHERE dispatch_id=11;
DELETE FROM advance_dispatch_items WHERE dispatch_id=11;
DELETE FROM advance_dispatches WHERE id=11;
ALTER TABLE customer_returns MODIFY id BIGINT UNSIGNED AUTO_INCREMENT, ADD created_by BIGINT, ADD request_id CHAR(36) UNIQUE, ADD payload_hash CHAR(64), ADD return_kind VARCHAR(32), ADD item_condition VARCHAR(32), ADD resolution VARCHAR(32), ADD reason TEXT, ADD amount_clp BIGINT, ADD refund_status VARCHAR(32);
CREATE TABLE customer_return_items(return_id BIGINT,sale_item_id BIGINT,product_id BIGINT,quantity DECIMAL(14,3),unit_price_clp BIGINT,amount_clp BIGINT,restocked TINYINT,PRIMARY KEY(return_id,sale_item_id)) ENGINE=InnoDB;
ALTER TABLE serial_sale_reversals ADD return_id BIGINT, ADD warehouse_id BIGINT, ADD actor_id BIGINT, ADD reversal_kind VARCHAR(30), ADD credit_adjustment_id BIGINT;

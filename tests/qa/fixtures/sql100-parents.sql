-- Minimal synthetic parents for SQL100 migration only.
CREATE DATABASE maderas7_ttrazabilidad;
USE maderas7_ttrazabilidad;
CREATE TABLE businesses(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE users(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE habitual_clients(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE bank_statement_entries(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE credit_accounts(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE credit_payments(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE sales(id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE bank_reconciliation_matches(id BIGINT UNSIGNED PRIMARY KEY,source_kind ENUM('sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line','sale_refund_line') NOT NULL) ENGINE=InnoDB;
INSERT INTO businesses VALUES(1),(2);
INSERT INTO users VALUES(11),(22);
INSERT INTO habitual_clients VALUES(1),(2);
INSERT INTO bank_statement_entries VALUES(1),(2);
INSERT INTO credit_accounts VALUES(1),(2),(3);
INSERT INTO credit_payments VALUES(1),(2),(3);
INSERT INTO sales VALUES(1),(2);

-- Disposable QA database only. No real customers or credentials.
START TRANSACTION;
INSERT INTO businesses (id,name) VALUES (1,'QA Empresa A'),(2,'QA Empresa B');
INSERT INTO business_access_state (business_id,is_active) VALUES (1,1),(2,1);
INSERT INTO users (id,business_id,email,password_hash,role) VALUES
(11,1,'admin-a@example.invalid','QA_LOGIN_DISABLED','admin'),
(12,1,'cashier-a@example.invalid','QA_LOGIN_DISABLED','cashier'),
(21,2,'admin-b@example.invalid','QA_LOGIN_DISABLED','admin');
INSERT INTO habitual_clients (id,business_id,name,credit_enabled,credit_limit_clp) VALUES
(101,1,'Cliente QA A',1,1000000),(102,1,'Cliente QA alternativo',1,1000000),(201,2,'Cliente QA B',1,1000000);
INSERT INTO sales (id,business_id,sold_by,request_id,payment_method,total_clp,client_id,client_name_snapshot) VALUES
(1001,1,11,'10000000-0000-4000-8000-000000000001','otro',300000,101,'Cliente QA A'),
(1002,1,11,'10000000-0000-4000-8000-000000000002','otro',200000,101,'Cliente QA A'),
(1003,1,11,'10000000-0000-4000-8000-000000000003','otro',150000,101,'Cliente QA A'),
(1004,1,11,'10000000-0000-4000-8000-000000000004','otro',90000,102,'Cliente QA alternativo'),
(2001,2,21,'10000000-0000-4000-8000-000000000005','otro',250000,201,'Cliente QA B');
INSERT INTO credit_accounts (id,business_id,client_id,sale_id,created_by,request_id,payload_hash,original_total_clp,due_date) VALUES
(301,1,101,1001,11,'20000000-0000-4000-8000-000000000001',SHA2('qa-credit-301',256),300000,CURRENT_DATE + INTERVAL 30 DAY),
(302,1,101,1002,11,'20000000-0000-4000-8000-000000000002',SHA2('qa-credit-302',256),200000,CURRENT_DATE + INTERVAL 30 DAY),
(303,1,101,1003,11,'20000000-0000-4000-8000-000000000003',SHA2('qa-credit-303',256),150000,CURRENT_DATE + INTERVAL 30 DAY),
(304,1,102,1004,11,'20000000-0000-4000-8000-000000000004',SHA2('qa-credit-304',256),90000,CURRENT_DATE + INTERVAL 30 DAY),
(401,2,201,2001,21,'20000000-0000-4000-8000-000000000005',SHA2('qa-credit-401',256),250000,CURRENT_DATE + INTERVAL 30 DAY);
INSERT INTO bank_statement_entries (id,business_id,account_label,bank_reference,booked_on,direction,amount_clp,created_by,request_id,payload_hash) VALUES
(501,1,'QA-BANCO-A','QA-DEP-001',CURRENT_DATE,'in',550000,11,'30000000-0000-4000-8000-000000000001',SHA2('qa-bank-501',256)),
(502,1,'QA-BANCO-A','QA-DEP-002',CURRENT_DATE,'in',50000,11,'30000000-0000-4000-8000-000000000002',SHA2('qa-bank-502',256)),
(601,2,'QA-BANCO-B','QA-DEP-003',CURRENT_DATE,'in',250000,21,'30000000-0000-4000-8000-000000000003',SHA2('qa-bank-601',256));
COMMIT;

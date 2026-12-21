USE maderas7_ttrazabilidad;
START TRANSACTION;
INSERT INTO bank_transfer_receipts(id,business_id,client_id,bank_entry_id,bank_account_key,bank_reference,amount_clp,received_on,created_by,request_id,payload_hash) VALUES(1,1,1,1,'qa','QA001',550000,'2026-01-01',11,UUID(),REPEAT('a',64));
INSERT INTO bank_transfer_batches(id,business_id,transfer_id,created_by,request_id,payload_hash,applied_clp,remaining_clp) VALUES(1,1,1,11,UUID(),REPEAT('b',64),500000,50000);
INSERT INTO bank_transfer_allocations(business_id,transfer_id,batch_id,account_id,payment_id,created_by) VALUES(1,1,1,1,1,11),(1,1,1,2,2,11);
COMMIT;
START TRANSACTION;
INSERT INTO bank_transfer_allocations(business_id,transfer_id,batch_id,account_id,payment_id,created_by) VALUES(1,1,1,3,3,11);
ROLLBACK;

USE maderas7_ttrazabilidad;
INSERT INTO advance_dispatches(id,business_id,reservation_id,sale_id,warehouse_id,created_by,test_invoice_attempt_id,test_invoice_folio,request_id,payload_hash)
VALUES (10,1,1,100,1,11,1,1,'00000000-0000-0000-0000-000000000010',REPEAT('a',64)),
(11,1,2,101,1,11,2,2,'00000000-0000-0000-0000-000000000011',REPEAT('a',64)),
(20,2,3,200,2,22,3,3,'00000000-0000-0000-0000-000000000020',REPEAT('a',64));
INSERT INTO advance_dispatch_items(dispatch_id,business_id,sale_item_id,product_id,stock_movement_id,quantity,pending_after,serial_control)
VALUES (10,1,1001,10,1,2,3,1),(10,1,1002,20,2,2,1,1),(11,1,1011,10,3,1,0,1),(20,2,2001,10,4,1,0,1);
INSERT INTO advance_dispatch_units(dispatch_id,business_id,product_id,unit_id,serial_number)
VALUES (10,1,10,111,'A111'),(10,1,10,112,'A112'),(10,1,20,221,'B221'),(10,1,20,222,'B222'),(11,1,10,311,'C311'),(20,2,10,411,'D411');
INSERT INTO advance_reversal_plans(id,business_id,sale_id,reservation_id,created_by,request_id,payload_sha256,snapshot_json,snapshot_sha256,reason)
VALUES (1,1,100,1,11,'00000000-0000-0000-0000-000000000001',REPEAT('a',64),'{}',REPEAT('b',64),'test'),
(2,1,100,1,11,'00000000-0000-0000-0000-000000000002',REPEAT('a',64),'{}',REPEAT('b',64),'test'),
(3,2,200,3,22,'00000000-0000-0000-0000-000000000003',REPEAT('a',64),'{}',REPEAT('b',64),'test'),
(4,1,101,2,11,'00000000-0000-0000-0000-000000000004',REPEAT('a',64),'{}',REPEAT('b',64),'test'),
(5,1,100,1,11,'00000000-0000-0000-0000-000000000005',REPEAT('a',64),'{}',REPEAT('b',64),'test');

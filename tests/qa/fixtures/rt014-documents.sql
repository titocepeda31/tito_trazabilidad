-- Disposable RT014 document-reference fixtures; no provider interaction.
START TRANSACTION;
INSERT INTO dte_config_versions(id,business_id,actor_id,issuer_json,price_basis,evidence_reference,request_id,payload_hash)
VALUES (9101,1,11,'{}','gross','RT014 QA only','91000000-0000-4000-8000-000000000001',SHA2('qa-rt014-config',256));
INSERT INTO dte_documents(id,business_id,sale_id,active_sale_id,config_id,document_type,status,snapshot_json,commercial_total_clp,actor_id,request_id,payload_hash) VALUES
(9101,1,1001,1001,9101,33,'draft','{}',300000,11,'91000000-0000-4000-8000-000000000002',SHA2('qa-rt014-draft-1',256)),
(9102,1,1002,1002,9101,39,'draft','{}',200000,11,'91000000-0000-4000-8000-000000000003',SHA2('qa-rt014-draft-2',256)),
(9103,1,1003,1003,9101,34,'draft','{}',150000,11,'91000000-0000-4000-8000-000000000004',SHA2('qa-rt014-draft-3',256));
INSERT INTO dte_tax_reviews(id,business_id,document_id,actor_id,result_status,result_json,evidence_reference,request_id,payload_hash) VALUES
(9101,1,9101,11,'reconciled','{}','RT014 QA only','91000000-0000-4000-8000-000000000005',SHA2('qa-rt014-review-1',256)),
(9102,1,9102,11,'reconciled','{}','RT014 QA only','91000000-0000-4000-8000-000000000006',SHA2('qa-rt014-review-2',256));
INSERT INTO dte_original_documents(id,business_id,sale_id,draft_id,review_id,source,issuer_rut,recipient_rut,document_type,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,original_json,original_sha256,evidence_reference,actor_id,request_id,payload_hash) VALUES
(9101,1,1001,9101,9101,'external_manual','11111111-1','22222222-2',33,910001,CURRENT_DATE,252101,0,47899,300000,'{}',SHA2('{}',256),'RT014 QA only',11,'91000000-0000-4000-8000-000000000007',SHA2('qa-rt014-original-1',256)),
(9102,1,1002,9102,9102,'external_manual','11111111-1','22222222-2',39,910002,CURRENT_DATE,168067,0,31933,200000,'{}',SHA2('{}',256),'RT014 QA only',11,'91000000-0000-4000-8000-000000000008',SHA2('qa-rt014-original-2',256));
INSERT INTO dte_sale_test_attempts(id,business_id,actor_id,sale_id,source_key,request_id,idempotency_key,payload_sha256,payload_json,snapshot_json,snapshot_sha256,sandbox_rut,document_type,issue_on,status,folio) VALUES
(9101,1,11,1004,'sale:1004','91000000-0000-4000-8000-000000000009','91000000-0000-4000-8000-000000000010',SHA2('qa-rt014-sandbox',256),'{}','{}',SHA2('{}',256),'11111111-1',39,CURRENT_DATE,'provider_confirmed',910003);
COMMIT;

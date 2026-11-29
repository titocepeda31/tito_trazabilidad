-- Auditoría de solo lectura; no modifica datos ni estructura.
-- Ejecutar en phpMyAdmin después de SQL 077. No sustituye pruebas de concurrencia.
SELECT VERSION() AS motor_version;
SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad'
AND TABLE_NAME IN ('dte_commercial_attempts','dte_nc_attempts','dte_nd_attempts','dte_guide_attempts')
AND COLUMN_NAME IN ('active_slot','previous_attempt_id','retry_id')
ORDER BY TABLE_NAME,COLUMN_NAME;
-- Deben aparecer los 6 índices de operación activos y 8 de sucesión.
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',') AS columnas
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA='maderas7_ttrazabilidad'
AND TABLE_NAME IN ('dte_commercial_attempts','dte_nc_attempts','dte_nd_attempts','dte_guide_attempts')
GROUP BY TABLE_NAME,INDEX_NAME,NON_UNIQUE
ORDER BY TABLE_NAME,INDEX_NAME;
-- Todas las consultas siguientes deben devolver cero filas.
SELECT 'sale' AS origen,business_id,sale_id AS operacion,COUNT(*) AS activos
FROM maderas7_ttrazabilidad.dte_commercial_attempts WHERE active_slot=1 GROUP BY business_id,sale_id HAVING COUNT(*)>1
UNION ALL
SELECT 'nc',business_id,draft_id,COUNT(*) FROM maderas7_ttrazabilidad.dte_nc_attempts WHERE active_slot=1 GROUP BY business_id,draft_id HAVING COUNT(*)>1
UNION ALL
SELECT 'nd',business_id,draft_id,COUNT(*) FROM maderas7_ttrazabilidad.dte_nd_attempts WHERE active_slot=1 GROUP BY business_id,draft_id HAVING COUNT(*)>1
UNION ALL
SELECT 'guide',business_id,dispatch_id,COUNT(*) FROM maderas7_ttrazabilidad.dte_guide_attempts WHERE active_slot=1 GROUP BY business_id,dispatch_id HAVING COUNT(*)>1;
SELECT 'sale' AS origen,a.id FROM maderas7_ttrazabilidad.dte_commercial_attempts a
LEFT JOIN maderas7_ttrazabilidad.sales s ON s.id=a.sale_id AND s.business_id=a.business_id
LEFT JOIN maderas7_ttrazabilidad.dte_documents d ON d.id=a.draft_id AND d.business_id=a.business_id AND d.sale_id=a.sale_id
LEFT JOIN maderas7_ttrazabilidad.dte_tax_reviews r ON r.id=a.review_id AND r.business_id=a.business_id AND r.document_id=a.draft_id
WHERE s.id IS NULL OR d.id IS NULL OR r.id IS NULL
UNION ALL
SELECT 'nc',a.id FROM maderas7_ttrazabilidad.dte_nc_attempts a
LEFT JOIN maderas7_ttrazabilidad.dte_original_documents o ON o.id=a.original_id AND o.business_id=a.business_id
LEFT JOIN maderas7_ttrazabilidad.dte_credit_note_drafts d ON d.id=a.draft_id AND d.business_id=a.business_id AND d.original_id=a.original_id
LEFT JOIN maderas7_ttrazabilidad.dte_original_verifications v ON v.id=a.verification_id AND v.business_id=a.business_id AND v.original_id=a.original_id
WHERE o.id IS NULL OR d.id IS NULL OR v.id IS NULL
UNION ALL
SELECT 'nd',a.id FROM maderas7_ttrazabilidad.dte_nd_attempts a
LEFT JOIN maderas7_ttrazabilidad.dte_original_documents o ON o.id=a.original_id AND o.business_id=a.business_id
LEFT JOIN maderas7_ttrazabilidad.dte_debit_note_drafts d ON d.id=a.draft_id AND d.business_id=a.business_id AND d.original_id=a.original_id
LEFT JOIN maderas7_ttrazabilidad.dte_original_verifications v ON v.id=a.verification_id AND v.business_id=a.business_id AND v.original_id=a.original_id
WHERE o.id IS NULL OR d.id IS NULL OR v.id IS NULL
UNION ALL
SELECT 'guide',a.id FROM maderas7_ttrazabilidad.dte_guide_attempts a
LEFT JOIN maderas7_ttrazabilidad.quote_dispatches q ON q.id=a.dispatch_id AND q.business_id=a.business_id
LEFT JOIN maderas7_ttrazabilidad.dte_dispatch_guide_drafts d ON d.id=a.draft_id AND d.business_id=a.business_id AND d.dispatch_id=a.dispatch_id AND d.sale_id=q.sale_id
LEFT JOIN maderas7_ttrazabilidad.dte_tax_reviews r ON r.id=a.review_id AND r.business_id=a.business_id
LEFT JOIN maderas7_ttrazabilidad.dte_documents doc ON doc.id=r.document_id AND doc.business_id=a.business_id AND doc.sale_id=q.sale_id
WHERE q.id IS NULL OR d.id IS NULL OR r.id IS NULL OR doc.id IS NULL;

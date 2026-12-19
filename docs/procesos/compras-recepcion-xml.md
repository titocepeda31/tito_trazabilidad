# Compras y recepción XML
Fuentes: backend/private/receipts.php, receipt_xml.php, origin_catalog.php y warehouses.php, main consultado 2026-12-19. Ficha parcial.
## Flujo
Recepción manual o factura XML → proveedor → bodega → productos existentes o nuevos → cantidades, costos y series → confirmación → recepción, stock, kardex y origen documental.
XML: vista previa, identificación de proveedor, candidatos de productos y validación; alta de proveedor explícitamente confirmada si procede; registro final mediante POST /receipts.
## API y tablas
R=lectura, C=inserción, U=actualización. Rutas relativas al grupo Slim.
| Ruta | Tablas directas y helpers identificados |
|---|---|
| GET /receipts/suppliers | suppliers R |
| GET /receipts/supplier-costs | suppliers, products, receipt_supplier_snapshots, goods_receipts, goods_receipt_items R |
| GET /receipts | goods_receipts, goods_receipt_items, users, receipt_supplier_snapshots, receipt_warehouse_snapshots R |
| GET /receipts/{id} | goods_receipts, users, receipt_supplier_snapshots, receipt_warehouse_snapshots, goods_receipt_items, products, serial_units, receipt_xml_sources R |
| POST /receipts | goods_receipts R/C/U; warehouses R; receipt_warehouse_snapshots, receipt_supplier_snapshots, goods_receipt_items C; products R/C/U; serial_product_controls C; helpers de stock, series, proveedor y XML |
| POST /receipts/xml/preview | products, serial_product_controls, receipt_supplier_codes R; helpers de proveedor, receptor y duplicados |
| POST /receipts/xml/supplier | suppliers R/C; origin_catalog_events C mediante originEvent |
## Persistencia indirecta
receiptSupplierAssociate: product_suppliers C/actualización por clave duplicada.
receiptXmlPersist: receipt_xml_sources C (XML original, SHA256, emisor, receptor, tipo, folio, fecha, mapping_json); receipt_supplier_codes C.
titoReceiveLocationStock y titoApplyLocationStockCore: products y warehouse_stocks R/U. move registra kardex de recepción; revisar implementación SQL. Helpers de series registran serial_units y serial_unit_events.
## Contrato observado
POST /receipts: request_id, supplier_id, warehouse_id, document_type, document_number, received_at, items, xml_base64 opcional. No contrato exhaustivo.
POST /receipts/xml/supplier: xml_base64 y confirmed=true.
## Controles
receiptXmlParse extrae emisor, receptor, folio, fecha, neto, exento, IVA, total y líneas. receiptXmlConfirm exige esquema SQL 079, factura, folio y RUT coincidentes con proveedor y empresa; comprueba duplicado y unidades. receiptXmlManualGuard impide duplicar factura manual/XML. Vista previa no registra recepción. Alta de proveedor es una operación separada. POST /receipts usa transacción, hash de solicitud y XML para idempotencia; actualiza stock, costos/ítems y snapshots, persiste XML si corresponde y confirma o revierte. No confundir recepción de factura de proveedor con emisión DTE de venta.
## QA pendiente
Recepción manual y XML, proveedor nuevo/existente, receptor incorrecto, folio duplicado manual/XML, cantidades/unidades, mapeo de productos, costos, creación de producto, series, bodega, kardex, reintentos, aislamiento y rollback. Frontend, permisos completos, helpers y triggers pendientes. No se ejecutaron nuevas pruebas.

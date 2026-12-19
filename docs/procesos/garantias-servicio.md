# Garantías y servicio técnico
Fuentes: warranties.php, replacement_warranties.php, service_cases.php, advance_warranties.php en backend/private de main, 2026-12-19. Ficha parcial.
## Flujo
Venta → cobertura histórica por línea/unidad → fecha base y activación → consulta → caso de servicio → reparación, reemplazo o cambio gratuito según proceda → eventos y seguimiento.
## API y tablas
R=lectura, C=inserción, U=actualización. Rutas relativas al grupo Slim; matriz no exhaustiva.
| Ruta | SQL directo y helpers identificados |
|---|---|
| POST /warranties/historical-sales/{id} | sales, serial_sale_snapshots, credit_accounts, sale_warranty_coverages, warranty_coverage_events R; warranty_coverage_events C; helper de coberturas |
| GET /warranties/policies | warranty_policies, products R |
| POST /warranties/policies | warranty_policies R/C; products R |
| GET /warranties/coverages | warrantyViewSql; desglose pendiente |
| GET /warranties/coverages/{id} | warranty_coverage_events, users R; helper de cobertura |
| POST /warranties/coverages/{id}/events | sale_warranty_coverages R/U; sales, sale_items, warranty_policies R; warranty_suspensions R/C/U; warranty_coverage_events R/C |
| GET /warranties/replacements | replacement_coverage_events, warranty_free_exchanges R |
| GET /warranties/replacements/{id} | replacement_coverage_events, users R |
| POST /warranties/replacements/{id}/events | replacement_coverage_events R/C; warranty_free_exchanges R |
| GET /service/held-units | serial_unit_events R; helper |
| GET /service/held-units/{id} | warranty_hold_events, users, service_cases R |
| POST /service/held-units/{id}/events | warranty_hold_events R/C; serial_units R/U; service_cases, warehouses, products R; serial_unit_events C |
| GET /service/free-exchanges | helper freeExchangeSql |
| GET /service/free-exchange-stock | serial_units, products, warehouses R |
| POST /service/free-exchanges | warranty_free_exchanges R/C; products R; serial_units, service_cases R/U; serial_unit_events, service_case_events C |
| GET /service/replacements | helper replacementSql |
| GET /service/replacement-units | serial_sale_units, serial_units, products, sales, serial_sale_snapshots, serial_sale_reversals, customer_returns R |
| POST /service/replacements | warranty_replacements R/C; serial_sale_units, service_cases R |
| GET /service/repair-warranties | helper repairWarrantySql |
| GET /service/equipment | serial_sale_units, serial_units, serial_sale_snapshots, sales, products, product_origins, manufacturers, unit_warranties, warranty_free_exchanges, habitual_clients R |
| POST /service/warranties | unit_warranties R; comportamiento restante pendiente |
| GET /service/cases | service_cases, serial_units, products, habitual_clients R |
| GET /service/cases/{id} | service_cases, serial_units, products, habitual_clients, unit_warranties, service_case_events, users R |
| POST /service/cases | service_cases R/C; service_repair_warranties, unit_warranties R; service_case_events C |
| POST /service/cases/{id}/events | service_cases R/U; service_case_events R/C |
## Coberturas
warrantyRecordSale inserta sale_warranty_coverages para legal, satisfaction y manufacturer. Conserva política, condiciones, duración, fecha base, activación y unidad. Legal: referencia de seis meses desde recepción en código, sujeta a revisión de aplicabilidad; no es certificación jurídica. Satisfacción y fabricante dependen de política documentada. Eventos: base_date, reported, confirmed, observed, note, policy, legal_review, suspend, resume. warrantyAdjusted combina intervalos de suspensión sin duplicar solapamientos para legal/fabricante; revisión legal no reduce plazo previo.
## Venta anticipada
advanceWarrantyRecordTerms inserta advance_warranty_terms; advanceWarrantyRecordDelivery inserta sale_warranty_coverages al despacho. Revisar habilitación y alcance por entrega antes de usar en producción.
## Servicio
repairWarrantyRecord inserta service_repair_warranties. Cambios gratuitos y reemplazos son procesos distintos; revisar efectos de stock y cobertura mediante helpers. Retención de equipos y eventos de serie conservan trazabilidad. No inferir emisión de nota de crédito ni reembolso por apertura de caso.
## QA pendiente
Venta y cobertura por serie/línea, fechas base, activación fabricante, suspensión y reanudación, histórico, servicio, reparación, cambio gratuito, reemplazo, retención, despacho parcial, permisos, aislamiento, idempotencia y rollback. Frontend, dependencias transitivas, SQL de helpers y pruebas pendientes. Sin cambios funcionales.

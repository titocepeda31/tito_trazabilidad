# Dashboard gerencial y decisiones comerciales
Fuentes commit 606856d2c08100f51f6e147d04e368ed26711f08: management_dashboard.php, dashboard_profit.php, commission_monthly_report.php, product_families.php. Ficha parcial.
## API
| Ruta GET | Fuentes (lectura) |
|---|---|
| /reports/management-dashboard | sales, quotes, serial_reservations, quote_followups, sale_items, products, cash_sessions; helpers financieros, rentabilidad y ranking |
| /reports/management-operations | helpers de inventario y posventa: products, warehouses, warehouse_stocks, serial_units, serial_reservations, service_cases, sale_warranty_coverages, sales, serial_sale_reversals, serial_sale_units, warranty_free_exchanges, replacement_coverage_events |
| /credit/alerts | helper de alertas crediticias; desglose transitivo pendiente |
| /commissions/monthly | sale_commission_snapshots, sales, users |
| /reports/product-families | product_categories, products; administración POST en ficha 13 |
## Indicadores
Dashboard adminOnly, period today/week/month/all_time, default month; America/Santiago y límites UTC. Resumen financiero mediante titoCreditFinancialSummary/Period, estados de ventas, pipeline cotizaciones, tendencia siete días, caja, ranking productos/familias de ventas completed. Ranking bruto por subtotal, familia actual; no equivale a utilidad. Stock por unidad, reservado, comprometido no cubierto, disponible, bajo stock, estados de serie. Posventa: casos y activación de garantías.
## Utilidad RT009
dashboardProfit consulta sales, sale_items, serial_sale_units, serial_units, receipt_xml_sources, dte_original_documents, customer_returns, credit_accounts, credit_adjustments, warranty_free_exchanges, serial_sale_reversals. Solo ventas completas con cantidades enteras y todas las series con costo positivo respaldado por recepción XML. Excluye ventas con devoluciones, ajustes, cambios gratuitos o reversas para revisión. No usa último costo ni precio actual. Neto = neto + exento de original producción conciliado al total; si falta, escenario estimado bruto/1.19 marcado estimated_tax_sales. Utilidad bruta = ingreso neto cubierto - costo neto cubierto; margen = utilidad/ingreso neto. No es utilidad neta contable. complete solo si todas ventas cubiertas y sin impuesto estimado. Sin ventas cubiertas utilidad null. Límite 10000 líneas; error de esquema devuelve no disponible.
## Comisiones
Reporte mensual usa snapshots de comisión y ventas, identifica anulaciones y comisiones no configuradas, calcula after_voids_clp. No confundir con nómina pagada.
## QA
Períodos y zona horaria, empresa, ventas anuladas, crédito y caja, ranking por unidad, familia reasignada, costos XML y series, impuestos estimados, ventas excluidas, límites, comisiones, interfaz y reconciliación con registros reales. Sin pruebas nuevas ni cambios funcionales.

-- Auditoría de solo lectura del inventario y números de serie.
-- incidencias = 0 es esperado. Cantidades de registros contextualizan tablas vacías.
USE maderas7_ttrazabilidad;
SELECT 'productos' AS tabla,COUNT(*) AS registros FROM products
UNION ALL SELECT 'warehouse_stocks',COUNT(*) FROM warehouse_stocks
UNION ALL SELECT 'serial_units',COUNT(*) FROM serial_units
UNION ALL SELECT 'serial_sale_units',COUNT(*) FROM serial_sale_units
UNION ALL SELECT 'customer_returns',COUNT(*) FROM customer_returns
UNION ALL SELECT 'serial_reservation_items',COUNT(*) FROM serial_reservation_items;
SELECT 'stock_global_vs_bodegas' AS control,COUNT(*) AS incidencias
FROM products p LEFT JOIN (
 SELECT business_id,product_id,SUM(qty) AS qty,COUNT(*) AS n
 FROM warehouse_stocks GROUP BY business_id,product_id
) w ON w.business_id=p.business_id AND w.product_id=p.id
WHERE ABS(p.stock_qty-COALESCE(w.qty,0))>0.0005 OR p.stock_qty<0
UNION ALL
SELECT 'stock_bodega_negativo_o_ajeno',COUNT(*)
FROM warehouse_stocks ws LEFT JOIN products p ON p.id=ws.product_id AND p.business_id=ws.business_id
LEFT JOIN warehouses w ON w.id=ws.warehouse_id AND w.business_id=ws.business_id
WHERE ws.qty<0 OR p.id IS NULL OR w.id IS NULL
UNION ALL
SELECT 'serie_producto_bodega_ajenos',COUNT(*)
FROM serial_units u LEFT JOIN products p ON p.id=u.product_id AND p.business_id=u.business_id
LEFT JOIN warehouses w ON w.id=u.warehouse_id AND w.business_id=u.business_id
LEFT JOIN serial_product_controls c ON c.product_id=u.product_id AND c.business_id=u.business_id
WHERE p.id IS NULL OR w.id IS NULL OR c.product_id IS NULL
UNION ALL
SELECT 'stock_serial_vs_unidades',COUNT(*)
FROM warehouse_stocks ws JOIN serial_product_controls c ON c.product_id=ws.product_id AND c.business_id=ws.business_id
LEFT JOIN (SELECT business_id,product_id,warehouse_id,COUNT(*) AS n FROM serial_units WHERE status='in_stock' GROUP BY business_id,product_id,warehouse_id) u
ON u.business_id=ws.business_id AND u.product_id=ws.product_id AND u.warehouse_id=ws.warehouse_id
WHERE ABS(ws.qty-COALESCE(u.n,0))>0.0005
UNION ALL
SELECT 'serie_vendible_sin_fila_stock',COUNT(*)
FROM serial_units u LEFT JOIN warehouse_stocks ws ON ws.business_id=u.business_id AND ws.product_id=u.product_id AND ws.warehouse_id=u.warehouse_id
WHERE u.status='in_stock' AND ws.product_id IS NULL
UNION ALL
SELECT 'venta_serial_relaciones_invalidas',COUNT(*)
FROM serial_sale_units su LEFT JOIN serial_units u ON u.id=su.unit_id AND u.business_id=su.business_id
LEFT JOIN sales s ON s.id=su.sale_id AND s.business_id=su.business_id
LEFT JOIN sale_items si ON si.id=su.sale_item_id AND si.sale_id=su.sale_id AND si.product_id=u.product_id
LEFT JOIN warehouses w ON w.id=su.warehouse_id AND w.business_id=su.business_id
WHERE u.id IS NULL OR s.id IS NULL OR si.id IS NULL OR w.id IS NULL
UNION ALL
SELECT 'cantidad_venta_serial_inconsistente',COUNT(*)
FROM (SELECT business_id,sale_id,sale_item_id,COUNT(*) AS n FROM serial_sale_units GROUP BY business_id,sale_id,sale_item_id) su
JOIN sale_items si ON si.id=su.sale_item_id AND si.sale_id=su.sale_id
WHERE ABS(si.quantity-su.n)>0.0005
UNION ALL
SELECT 'reversa_serial_sin_venta_original',COUNT(*)
FROM serial_sale_reversals rr LEFT JOIN serial_sale_units su ON su.business_id=rr.business_id AND su.unit_id=rr.unit_id AND su.sale_id=rr.sale_id
WHERE su.unit_id IS NULL
UNION ALL
SELECT 'saldo_reserva_invalido',COUNT(*)
FROM serial_reservation_items i WHERE i.quantity<=0 OR i.dispatched_quantity<0 OR i.dispatched_quantity>i.quantity
UNION ALL
SELECT 'reserva_activa_supera_stock',COUNT(*)
FROM (
 SELECT i.business_id,i.product_id,r.warehouse_id,SUM(i.quantity-i.dispatched_quantity) AS comprometido
 FROM serial_reservation_items i JOIN serial_reservations r ON r.id=i.reservation_id AND r.business_id=i.business_id
 WHERE r.status='pending' AND (r.expires_on IS NULL OR r.expires_on>=CURRENT_DATE())
 GROUP BY i.business_id,i.product_id,r.warehouse_id
) x LEFT JOIN warehouse_stocks ws ON ws.business_id=x.business_id AND ws.product_id=x.product_id AND ws.warehouse_id=x.warehouse_id
WHERE x.comprometido>COALESCE(ws.qty,0)+0.0005
UNION ALL
SELECT 'devolucion_excede_venta',COUNT(*)
FROM (
 SELECT r.business_id,r.sale_id,ri.sale_item_id,SUM(ri.quantity) AS qty,SUM(ri.amount_clp) AS amount
 FROM customer_return_items ri JOIN customer_returns r ON r.id=ri.return_id
 GROUP BY r.business_id,r.sale_id,ri.sale_item_id
) x LEFT JOIN sales s ON s.id=x.sale_id AND s.business_id=x.business_id
LEFT JOIN sale_items si ON si.id=x.sale_item_id AND si.sale_id=x.sale_id
WHERE s.id IS NULL OR si.id IS NULL OR x.qty>si.quantity+0.0005 OR x.amount>si.subtotal_clp;
-- CURRENT_DATE usa zona horaria de MariaDB; revisar reservas alrededor de medianoche.
-- Los controles no cubren toda la historia de garantías, créditos ni reemplazos.

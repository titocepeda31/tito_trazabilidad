-- Solo lectura. Controles de aislamiento multiempresa. Incidencias esperadas: 0.
USE maderas7_ttrazabilidad;
SELECT 'empresa' AS entidad,COUNT(*) AS registros FROM businesses
UNION ALL SELECT 'usuarios',COUNT(*) FROM users
UNION ALL SELECT 'roles_personalizados',COUNT(*) FROM access_user_roles
UNION ALL SELECT 'alcances_sucursal',COUNT(*) FROM access_user_branch_scopes;
SELECT 'rol_usuario_inconsistente' AS control,COUNT(*) AS incidencias
FROM access_user_roles a
LEFT JOIN users u ON u.id=a.user_id AND u.business_id=a.business_id
LEFT JOIN access_roles r ON r.id=a.role_id AND r.business_id=a.business_id
WHERE u.id IS NULL OR r.id IS NULL OR u.role<>'cashier' OR r.is_active<>1
UNION ALL
SELECT 'alcance_sin_rol_valido',COUNT(*)
FROM access_user_branch_scopes sc
LEFT JOIN users u ON u.id=sc.user_id AND u.business_id=sc.business_id
LEFT JOIN access_user_roles ar ON ar.user_id=sc.user_id AND ar.business_id=sc.business_id
WHERE u.id IS NULL OR u.role<>'cashier' OR ar.user_id IS NULL
UNION ALL
SELECT 'sucursal_asignada_inconsistente',COUNT(*)
FROM access_user_branches a
LEFT JOIN access_user_branch_scopes sc ON sc.user_id=a.user_id AND sc.business_id=a.business_id
LEFT JOIN branches b ON b.id=a.branch_id AND b.business_id=a.business_id
WHERE sc.user_id IS NULL OR b.id IS NULL
UNION ALL
SELECT 'bodega_sucursal_ajena',COUNT(*)
FROM branch_warehouses bw
LEFT JOIN warehouses w ON w.id=bw.warehouse_id AND w.business_id=bw.business_id
LEFT JOIN branches b ON b.id=bw.branch_id AND b.business_id=bw.business_id
WHERE w.id IS NULL OR b.id IS NULL
UNION ALL
SELECT 'usuario_bodega_ajena',COUNT(*)
FROM users u LEFT JOIN warehouses w ON w.id=u.sales_warehouse_id AND w.business_id=u.business_id
WHERE u.sales_warehouse_id IS NOT NULL AND w.id IS NULL
UNION ALL
SELECT 'venta_usuario_ajeno',COUNT(*)
FROM sales s LEFT JOIN users u ON u.id=s.sold_by AND u.business_id=s.business_id
LEFT JOIN users v ON v.id=s.voided_by AND v.business_id=s.business_id
WHERE u.id IS NULL OR (s.voided_by IS NOT NULL AND v.id IS NULL)
UNION ALL
SELECT 'venta_cliente_ajeno',COUNT(*)
FROM sales s LEFT JOIN habitual_clients c ON c.id=s.client_id AND c.business_id=s.business_id
WHERE s.client_id IS NOT NULL AND c.id IS NULL
UNION ALL
SELECT 'venta_producto_ajeno',COUNT(*)
FROM sale_items si JOIN sales s ON s.id=si.sale_id
LEFT JOIN products p ON p.id=si.product_id AND p.business_id=s.business_id
WHERE p.id IS NULL
UNION ALL
SELECT 'delegacion_usuario_ajeno',COUNT(*)
FROM pos_staff_permissions p LEFT JOIN users u ON u.id=p.user_id AND u.business_id=p.business_id
WHERE u.id IS NULL;

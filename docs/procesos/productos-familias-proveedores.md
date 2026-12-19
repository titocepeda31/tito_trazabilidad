# Productos, familias y proveedores
Fuentes: backend/public/index.php, private/import_products.php, product_labels.php, origin_catalog.php, catalog_maintenance.php, product_price_drafts.php, product_creations.php. Familias verificadas explícitamente en commit 606856d2c08100f51f6e147d04e368ed26711f08 (merge PR24), product_families.php y database/105_product_categories.sql. Ficha parcial.
## Flujo
Crear/importar producto → asociar fabricante, marca, modelo y proveedores → asignar familia opcional → actualizar datos/precios con auditoría → consultar etiquetas y reportes.
## API y tablas
R lectura, C inserción, U actualización, D eliminación de vínculo. Rutas relativas a Slim.
| Ruta | Tablas y helpers |
|---|---|
| GET /products | products, serial_product_controls R |
| POST /products | products C; dependencias indirectas pendientes |
| POST /products/import | product_import_chunks R/C/U; products R/C/U; business_uf_rates, warehouses, warehouse_stocks R; product_tax_versions C |
| POST /products/{id}/update | products R/U; product_changes C |
| GET /labels/search | products, serial_units, warehouses R |
| GET /origin-catalog | manufacturers, brands, suppliers y relaciones R |
| POST /origin-catalog/{type} | manufacturers/brands/suppliers C; origin_catalog_events C |
| POST /origin-catalog/{type}/{id}/update | manufacturers/brands/suppliers U; origin_catalog_events C |
| GET /origin-catalog/products | products, product_origins, product_suppliers R |
| POST /origin-catalog/products/{id}/update | products R; product_origins R/C/U; product_suppliers R/D/C; origin_catalog_events C |
| GET /currency/product-drafts | product_price_drafts R |
| POST /currency/product-drafts/preview | products R mediante helper |
| POST /currency/product-drafts | product_price_drafts R/C; helper |
| GET /inventory/creations | product_creation_audit, products, users R |
| GET /reports/product-families | product_categories, products R |
| POST /reports/product-families | product_categories R/C; products R/U; product_changes C |
## Familias RT022
SQL105 crea product_categories, UNIQUE(business_id,name), UNIQUE(business_id,id), FK a businesses; products.category_id nullable y FK compuesta por empresa. Nombre real SQL es product_categories, no product_families. GET devuelve familias activas y productos paginados de 25, sin familia primero. POST adminOnly, acción create con name de 1–120 caracteres o assign con product_id y category_id nullable. Bloqueo de empresa y producto, valida familia activa de misma empresa, registra cambio en product_changes, rollback y duplicado 409. familyRanking agrupa sales/sale_items por categoría actual del producto, suma subtotal_clp bruto y cantidades separadas unidad/kg/litro. No afirmar clasificación histórica inmutable: usa categoría actual.
## QA pendiente
Alta manual, importación y reintento, SKU/código, precio y UF, vínculos de origen, auditoría, etiquetas, familia duplicada, asignación cruzada, desasignación, ranking y cambios históricos. Revisar contratos completos, helpers, frontend y migraciones desplegadas. No pruebas nuevas ni cambios funcionales.

# GET /products

backend/public/index.php:230

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| products | R | backend/public/index.php | 236 |
| serial_product_controls | R | backend/public/index.php | 236 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| goods_receipt_items | R | backend/private/receipt_costs.php | 66 |
| goods_receipts | R | backend/private/receipt_costs.php | 66 |
| product_commercial_prices | R | backend/private/commercial_prices.php | 56 |
| products | R | backend/private/receipt_costs.php | 66 |
| receipt_cost_snapshots | R | backend/private/receipt_costs.php | 50 |

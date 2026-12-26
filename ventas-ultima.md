# ventas-ultima — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/backend/private/sales_history.php) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/backend/private/sales_history.php.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/sales_history.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/backend/private/sales_history.php.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## saleLastCurrentId() (function) — backend/private/sales_history.php:13-16
```php
function saleLastCurrentId(PDO $db,array $u): ?int {
    $s=$db->prepare("SELECT s.id FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id AND c.cashier_id=s.sold_by WHERE s.business_id=? AND s.sold_by=? AND c.status='open' ORDER BY s.id DESC LIMIT 1");
    $s->execute([(int)$u['business_id'],(int)$u['id']]);$id=$s->fetchColumn();$s->closeCursor();return $id===false?null:(int)$id;
}
```
calls/uses: -
used by: GET /sales/{id:[0-9]+}(), GET /sales/last-current()

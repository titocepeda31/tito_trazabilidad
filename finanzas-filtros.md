# finanzas-filtros — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/backend/private/financial_movements.php) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/backend/private/financial_movements.php.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/financial_movements.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/backend/private/financial_movements.php.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## titoFinancialMovementFilters() (function) — backend/private/financial_movements.php:20-33
```php
function titoFinancialMovementFilters(array $query): array {
    if (array_diff(array_keys($query),['period','q','kind','method','page'])) fail('Filtro financiero inválido.',422);
    foreach ($query as $value) if (!is_string($value)) fail('Filtro financiero inválido.',422);
    $period=$query['period']??'today';
    titoFinancialWindow($period);
    $kind=$query['kind']??'all';
    $method=$query['method']??'all';
    $q=trim($query['q']??'');
    $page=$query['page']??'1';
    if (!in_array($kind,['all','sale','voided_sale','sale_return','immediate','credit_payment','bank_transfer','advance','refund'],true) ||
        !in_array($method,['all','efectivo','transferencia','tarjeta','debito','tarjeta_credito','cheque','credito','mixto','otro','sin_identificar'],true) ||
        mb_strlen($q)>120 || !preg_match('/^[1-9][0-9]{0,5}$/D',$page)) fail('Filtro financiero inválido.',422);
    return ['period'=>$period,'kind'=>$kind,'method'=>$method,'q'=>$q,'page'=>(int)$page];
}
```
calls/uses: titoFinancialWindow()
used by: GET /reports/financial-movements()

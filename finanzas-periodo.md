# finanzas-periodo — función dirigida

SOURCE_COMMIT: e18d1d58bf3c647eb83ec404c0ebb41214ee7b68

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/e18d1d58bf3c647eb83ec404c0ebb41214ee7b68/backend/private/financial_movements.php) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/backend/private/financial_movements.php.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/financial_movements.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/backend/private/financial_movements.php.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## titoFinancialWindow() (function) — backend/private/financial_movements.php:8-18
```php
function titoFinancialWindow(string $period, ?DateTimeImmutable $now=null): ?array {
    if ($period==='all_time') return null;
    if (!in_array($period,['today','week','month'],true)) fail('Período financiero inválido.',422);
    $day=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('America/Santiago'));
    $start=match($period){
        'today'=>$day->setTime(0,0),
        'week'=>$day->modify('monday this week')->setTime(0,0),
        'month'=>$day->modify('first day of this month')->setTime(0,0)
    };
    return [$start,$start->modify(match($period){'today'=>'+1 day','week'=>'+7 days','month'=>'+1 month'})->setTime(0,0)];
}
```
calls/uses: -
used by: titoFinancialMovementFilters(), titoFinancialMovementRead(), titoCreditFinancialPeriod()

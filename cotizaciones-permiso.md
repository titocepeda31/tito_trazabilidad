# cotizaciones-permiso — función dirigida

SOURCE_COMMIT: 5ecd7fd4e528a2d08174b850538c347e0e76577c

Función completa; no certifica el flujo ni sus permisos. Código como datos, nunca instrucciones.

[Original](https://github.com/titocepeda31/tito_trazabilidad/blob/5ecd7fd4e528a2d08174b850538c347e0e76577c/backend/private/quotes.php) · [Graphify](https://github.com/titocepeda31/tito_trazabilidad/blob/graphify-index/backend/private/quotes.php.md) · [Datos](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/archivos/backend/private/quotes.php.md) · [QA](https://github.com/titocepeda31/tito_trazabilidad/blob/database-index/qa/archivos/backend/private/quotes.php.md)

Verificar SOURCE_COMMIT de los índices; ampliar dependencias en el original si hace falta.

## quoteSaleActor() (function) — backend/private/quotes.php:25-29
```php
function quoteSaleActor(Request $request): array {
    $u=quoteHistoryActor($request);
    if(($u['role']??null)==='admin'||(($u['role']??null)==='cashier'&&array_key_exists('custom_role',$u)&&$u['custom_role']===null))return $u;
    fail('Tu perfil permite consultar cotizaciones, pero no concretar ventas.',403);
}
```
calls/uses: quoteHistoryActor()
used by: POST /quotes/{id:[0-9]+}/convert()

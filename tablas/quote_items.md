# quote_items

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_items | C | backend/private/quotes.php | 380 |
| quote_items | C | backend/private/quotes.php | 465 |
| quote_items | D | backend/private/quotes.php | 464 |
| quote_items | R | backend/private/commercial_prices.php | 37 |
| quote_items | R | backend/private/quote_mail.php | 47 |
| quote_items | R | backend/private/quotes.php | 293 |
| quote_items | R | backend/private/quotes.php | 447 |
| quote_items | R | backend/private/quotes.php | 523 |
| quote_items | R | backend/private/quotes.php | 712 |

## Rutas candidatas

- [POST /products](../procesos/index-post-products-256.md)
- [POST /quotes](../procesos/quotes-post-quotes-324.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.

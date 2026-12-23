# POST /public/quote/respond

backend/private/quote_mail.php:130

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

## Directo

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| quote_mail_deliveries | U | backend/private/quote_mail.php | 141 |
| quotes | U | backend/private/quote_mail.php | 140 |

## Funciones llamadas (aproximación transitiva)

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| businesses | R | backend/private/origin_catalog.php | 38 |
| habitual_clients | R | backend/private/quote_mail.php | 35 |
| quote_events | C | backend/private/quotes.php | 51 |
| quote_mail_deliveries | R | backend/private/quote_mail.php | 30 |
| quotes | R | backend/private/quotes.php | 55 |

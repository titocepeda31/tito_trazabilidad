# onesignal_push_subscriptions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| onesignal_push_subscriptions | C | backend/private/onesignal_push.php | 95 |
| onesignal_push_subscriptions | D | backend/private/onesignal_push.php | 107 |
| onesignal_push_subscriptions | R | backend/private/cash_register.php | 236 |
| onesignal_push_subscriptions | R | backend/private/delegated_permissions.php | 31 |
| onesignal_push_subscriptions | R | backend/private/onesignal_push.php | 65 |
| onesignal_push_subscriptions | R | backend/private/onesignal_push.php | 83 |
| onesignal_push_subscriptions | R | backend/private/onesignal_push.php | 91 |
| onesignal_push_subscriptions | R | backend/private/onesignal_push.php | 115 |
| onesignal_push_subscriptions | U | backend/private/onesignal_push.php | 87 |

## Rutas candidatas

- [POST /account/push-subscriptions/register](../procesos/onesignal_push-post-account-push-subscriptions-register-78.md)
- [POST /account/push-subscriptions/test](../procesos/onesignal_push-post-account-push-subscriptions-test-111.md)
- [POST /account/push-subscriptions/unregister](../procesos/onesignal_push-post-account-push-subscriptions-unregister-103.md)
- [POST /cash/fund-discrepancies](../procesos/cash_register-post-cash-fund-discrepancies-424.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-277.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/discount-requests](../procesos/remote_discount_requests-post-sales-discount-requests-158.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.

# pos_staff_permissions

Candidatos estáticos, no efectos de ejecución confirmados. R=lectura, C=inserción, U=actualización, D=eliminación.

Origen: candidato de literal SQL PHP; sin evidencia de migración. Verificar si es tabla real o alias.

| Tabla | CRUD | Archivo | Línea |
|---|---|---|---|
| pos_staff_permissions | C | backend/private/users_sales.php | 151 |
| pos_staff_permissions | C/U | backend/private/delegated_permissions.php | 70 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 13 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 49 |
| pos_staff_permissions | R | backend/private/delegated_permissions.php | 66 |

## Rutas candidatas

- [GET /clients](../procesos/habitual_credit-get-clients-211.md)
- [GET /credit/approvals/mine/{rid}](../procesos/credit_approvals-get-credit-approvals-mine-rid-39.md)
- [GET /credit/installment-settings](../procesos/habitual_credit-get-credit-installment-settings-271.md)
- [GET /sales/discount-requests](../procesos/remote_discount_requests-get-sales-discount-requests-193.md)
- [GET /staff/permissions](../procesos/delegated_permissions-get-staff-permissions-47.md)
- [POST /credit/approvals/mine/{rid}/cancel](../procesos/credit_approvals-post-credit-approvals-mine-rid-cancel-59.md)
- [POST /credit/sales](../procesos/habitual_credit-post-credit-sales-274.md)
- [POST /sales](../procesos/index-post-sales-310.md)
- [POST /sales/delegated-discount-approve](../procesos/delegated_permissions-post-sales-delegated-discount-approve-86.md)
- [POST /sales/mixed-payment-preview](../procesos/mixed_payments-post-sales-mixed-payment-preview-126.md)
- [POST /users](../procesos/users_sales-post-users-125.md)

## Relaciones históricas de migraciones


## Triggers declarados


## Schema Map — historial de declaraciones

No es el esquema vigente. Las declaraciones condicionales no demuestran ejecución; puede faltar la estructura base. Los valores literales se omiten.

Sin declaraciones de columnas/restricciones identificadas; consultar migraciones y esquema autorizado.

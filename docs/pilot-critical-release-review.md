# Dictamen de preparación — operaciones múltiples y OpenFactura

22-12-2026; base main ecf1c7c05a52c7cd856f0cd448e131348dac34fd. Coordinación: issue #97. Graphify/database-index SOURCE_COMMIT coinciden con esa base. Revisión acotada de sus fichas de módulos, tablas y QA; no se conectó a datos reales.

## Decisión por modalidad

| Modalidad | Implementación y evidencia | Dictamen |
|---|---|---|
| RT014: una transferencia para varias ventas | #86/#87 integrados; gate privado por empresa `TITO_BANK_TRANSFERS_ENABLED_<id>`. HTTP de tres ventas 300.000/200.000/50.000, aislamiento, permisos, reintento, concurrencia, reversa y conciliación en `tests/qa/check-schema.sh`. | Candidata a prueba controlada por empresa, con identificación/alias privado y aprobación. Falta prueba visual autenticada. No habilitada por esta revisión. |
| RT011: contado CLP efectivo + transferencia | #93 integrado; `TITO_MIXED_CASH_TRANSFER_QA_<id>` exacto `1`, resto cerrado. HTTP verifica empresa A/B, solo contado elegible y bloqueo al desactivar. Nueva prueba UI verifica revisión sin cobro, gate, edición/carrito y respuesta tardía. | Apta para continuar QA interna supervisada. No certificar emisión real ni habilitar comercialmente. Falta UI autenticada y aceptación tributaria externa si usa DTE. |
| Tarjeta por componente y pie mixto | Regresiones de deuda, devoluciones, caja/stock, permisos/reintentos en `multiple-operations.sh`; `mixedPaymentOperationalEnabled()` sigue false. No existe evidencia tributaria validada por cada componente. | No habilitar. No retirar guardas ni inferir tratamiento voucher/boleta. |
| Anticipos UF | Históricos/reversas probados; conversión con anticipos bloqueada. Notion registra decisión de Don Roberto: piloto CLP. | Fuera del alcance piloto; conservar guardas. |

## OpenFactura

La revisión local y el proveedor simulado prueban contratos internos, no aceptación del facturador. Alejandro indicó continuar con QA aislada y dejar validación externa pendiente. No se configura clave, no se realiza envío ni recuperación de documentos reales.

| Documento / operación | Cobertura actual | Pendiente de aceptación |
|---|---|---|
| Boleta 39 | `dte_receipt_preview_test.php`: precio bruto, IVA, receptor y política voucher/tarjeta. `dte_sale_test_test.php`: payload 39 y fuente de simulación. | Proveedor de desarrollo: emisión, XML/PDF y conciliación; pagos mixtos con tarjeta/boleta bloqueados. |
| Factura 33 | Cálculo y preparación por producto; `dte-mixed-sandbox.sh` simula proveedor, XML, duplicados, hash obsoleto y aislamiento; no crea DTE oficial. | Aceptación externa y documentos recuperados. Factura mixta en desarrollo no habilita emisión comercial. |
| Nota de crédito 61 | NC simulada parcial/total referencia folio y origen; integración factura mixta/NC con proveedor simulado, sin modificar caja, stock o devoluciones. | NC externa sobre documento de prueba aceptado y XML conciliado; no usar mock como aprobación. |
| Crédito comercial 30/60 días | `check-schema.sh`, bloque RT010: fecha por días corridos, deuda sin pie/cuotas, factura local con FmaPago=2 y FchVenc exacto; emisión devuelve 503, cero originales y caja intacta. `creditInstallments.test.js`: fechas cortas y año bisiesto. | Proveedor de desarrollo para factura a plazo; cobranza no equivale a emitir DTE. |
| Guía 52 | Detalle/series y guardas existentes; nueva `dte_guide_logistics_test.php`: confirmaciones, fechas, hora, líneas, origen/destino físicos y valoración. `dteGuideEmissionEnabled()` sigue false para todas las empresas. | Contrato proveedor, autorización fiscal, emisión/recuperación/conciliación y traslado integral. No prometer guía operativa en marcha blanca. |

No se comprobó una deficiencia de lógica que justifique alterar emisión, pago o stock en esta revisión. Se agregan regresiones faltantes. El endpoint de prueba de ventas admite 33/39/61 al contado efectivo/transferencia; no asumir que admite guía o crédito comercial porque el payload local existe.

## Evidencias y reproducción

- Nueva `tests/mixedRelease.browser.mjs`: Chromium escritorio/móvil, componente real con respuestas ficticias. Solo permite `/sales/mixed-payment-preview`, no confirma ventas ni dinero. Verifica que validar no llama al callback de borrador, gate cerrado lo oculta y cambios invalidan revisión aun con respuesta tardía.
- Nueva `backend/tests/dte_guide_logistics_test.php`: PHP sin base de datos ni red. Se incorpora automáticamente en Technical checks.
- `docs/qa-impact-cases.json`: RT011-UI-RELEASE y GUI-LOG-RELEASE. Los índices generados se publicarán al integrar un cambio autorizado; no editar ramas de índice manualmente.
- Workflow QA aislada en esta rama: MySQL 8.0 y MariaDB 10.11 SQL100, esquema completo y HTTP. Contenedores desechables sin credenciales ni datos reales; nunca ejecutar fixtures en hosting. Los resultados y enlaces concretos se registran en #97 y el PR.

## Dependencias restantes para marcha blanca

#88 está integrado por #94; SQL108 no aplicado por este agente y prueba visual/push real pendiente. #95 agrupa puntos de venta, #96 simplifica contraseñas; ambos requieren integración autorizada y prueba autenticada. El otro agente conserva cierre ciego/arqueo, QA general y correcciones visuales menores. No se declara el sistema completo listo para producción.

## Actualización de integración 22-12-2026
Base actual: 8c733b9c2cd1302af309ae70686304a8a757b7fa. PR #104 fusionado; factura contado y crédito 30/60 aceptadas en sandbox (folios 212068, 212070, 212071); guía HTTP 400 OF-08 sin folio antes de corrección; boleta incierta sin reintento y NC pendiente. No habilitar emisión ni operaciones múltiples. Nueva CI pendiente. Evidencia: issue #97.

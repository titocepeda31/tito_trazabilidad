# Matriz maestra QA
64 casos iniciales, no ejecutados. Referencia: fichas del manual y main 606856d2c08100f51f6e147d04e368ed26711f08; selector DTE PR39 separado. Las rutas y tablas son referencias del proceso, no un contrato exhaustivo por caso.
## Entorno y criterios
MySQL desechable con migraciones y datos sintéticos; dos empresas, administrador y vendedor, caja, bodega, productos con/sin series, clientes y XML ficticios. Nunca usar datos reales ni emitir DTE reales. Registrar commit, migraciones, fixture, solicitud/respuesta redactada, estado SQL antes/después y resultado. Cada caso debe comprobar persistencia o ausencia de cambios según expectativa. Estados: Pendiente, Aprobado, Fallido, Bloqueado. CI histórico no equivale a aprobación de estos casos.
## Casos
| ID | Proceso | Resultado esperado | API de referencia | Tablas de referencia | Estado | Evidencia |
|---|---|---|---|---|---|---|
| RT014-01 | Transferencias múltiples | Distribuir un recibo entre tres deudas; remanente correcto | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-02 | Transferencias múltiples | Rechazar exceso de saldo y duplicado | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-03 | Transferencias múltiples | Revertir aplicación y restaurar deuda | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| RT014-04 | Transferencias múltiples | Dos solicitudes concurrentes no duplican aplicación | /credit/bank-transfers | bank_transfer_receipts, bank_transfer_allocations, credit_payments | Pendiente | — |
| COT-01 | Cotizaciones | Crear y editar cotización con neto/IVA/total | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-02 | Cotizaciones | Reservar y cancelar series | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-03 | Cotizaciones | Convertir una sola vez a venta | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| COT-04 | Cotizaciones | Vencimiento y liberación de reserva | /quotes | quotes, quote_items, serial_reservations | Pendiente | — |
| POS-01 | Ventas POS | Venta contado con stock y caja correctos | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-02 | Ventas POS | Venta serializada con cliente | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-03 | Ventas POS | Rechazar stock insuficiente y serie repetida | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-04 | Ventas POS | Reintento UUID no duplica venta | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| POS-05 | Ventas POS | Pago mixto según habilitación | /sales | sales, sale_items, products, warehouse_stocks, serial_units, cash_movements | Pendiente | — |
| CRE-01 | Créditos | Crear crédito con pie y cuotas | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-02 | Créditos | Abono parcial y total | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-03 | Créditos | Calendario y mora correctos | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| CRE-04 | Créditos | Rechazar sobrepago y reversar ajuste según reglas | /credit/sales; /credit/accounts/{id}/payments | credit_accounts, credit_payments, credit_installment_plans | Pendiente | — |
| INV-01 | Inventario | Traslado conserva stock global | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-02 | Inventario | Ajuste negativo no invade reserva | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-03 | Inventario | Serie única y trazabilidad | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| INV-04 | Inventario | Rollback ante fallo intermedio | /warehouse-transfers; /stock/adjust | products, warehouse_stocks, serial_units | Pendiente | — |
| COM-01 | Compras XML | Preview sin persistencia | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-02 | Compras XML | Recepción XML incrementa stock una vez | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-03 | Compras XML | Rechazar folio duplicado o RUT incompatible | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| COM-04 | Compras XML | Recepción manual y series | /receipts; /receipts/xml/preview | goods_receipts, goods_receipt_items, receipt_xml_sources, products | Pendiente | — |
| CAJ-01 | Cajas | Abrir con fondo autorizado | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-02 | Cajas | Venta efectivo aumenta caja y tarjeta no | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-03 | Cajas | Retiro sin fondos rechazado | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| CAJ-04 | Cajas | Cierre con diferencia y motivo | /cash/sessions/open; /cash/sessions/{id}/close | cash_sessions, cash_movements, cash_drawers | Pendiente | — |
| GAR-01 | Garantías | Cobertura generada al vender | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-02 | Garantías | Suspensión y reanudación sin doble conteo | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-03 | Garantías | Caso de servicio y eventos | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| GAR-04 | Garantías | Cambio de serie conserva historial | /warranties/coverages; /service/cases | sale_warranty_coverages, service_cases | Pendiente | — |
| DEV-01 | Devoluciones y NC | Devolución parcial con stock correcto | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-02 | Devoluciones y NC | Reembolso confirmado una sola vez | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-03 | Devoluciones y NC | Borrador NC vinculado al original | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| DEV-04 | Devoluciones y NC | Rechazar devolución superior a venta | /sales/{id}/returns; /returns/{id}/confirm-refund | customer_returns, sale_refund_lines, dte_credit_note_drafts | Pendiente | — |
| GUI-01 | Guías | Preview y borrador sin emisión | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-02 | Guías | Descarte de borrador | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-03 | Guías | Bloqueo de emisión real | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| GUI-04 | Guías | Despacho anticipado bloqueado en main | /dte/dispatch-guides | quote_dispatches, dte_dispatch_guide_drafts, dte_guide_attempts | Pendiente | — |
| DTE-01 | Facturación | Revisión tributaria y totales | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-02 | Facturación | Preview sin transmisión | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-03 | Facturación | Importar XML original sin duplicar venta | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-04 | Facturación | Emisión comercial bloqueada | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| DTE-05 | Facturación | Selector OpenFactura en PR39: valor desconocido rechazado | /dte/documents; /dte/documents/{id}/provider-preview | dte_documents, dte_tax_reviews, dte_original_documents | Pendiente | — |
| BAN-01 | Conciliación | Importación preview y commit sin duplicados | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-02 | Conciliación | Conciliar monto y sentido exactos | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-03 | Conciliación | Liquidación tarjeta bruto menos comisión | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| BAN-04 | Conciliación | Reversa libera vínculo sin borrar historial | /reports/bank-reconciliation | bank_statement_entries, bank_reconciliation_matches, bank_card_settlements | Pendiente | — |
| CAT-01 | Catálogo | Alta y edición auditada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-02 | Catálogo | Importación idempotente | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-03 | Catálogo | Familia duplicada rechazada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| CAT-04 | Catálogo | Asignación de familia de otra empresa rechazada | /products; /reports/product-families | products, product_categories, product_changes, product_suppliers | Pendiente | — |
| ACC-01 | Accesos | Login válido e inválido | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-02 | Accesos | Usuario desactivado y sesión expirada | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-03 | Accesos | Rol restringido rechaza operación | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-04 | Accesos | Aislamiento entre empresas | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| ACC-05 | Accesos | Login POS sin emparejamiento obligatorio RT001 | /auth/login; /access/roles | users, sessions, access_roles, access_user_branches | Pendiente | — |
| DASH-01 | Dashboard | Totales coinciden con ventas completas | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-02 | Dashboard | Ranking familias y productos | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-03 | Dashboard | Utilidad con costo XML conocido | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-04 | Dashboard | Costo desconocido no inventa utilidad | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
| DASH-05 | Dashboard | Períodos Chile y aislamiento | /reports/management-dashboard | sales, sale_items, serial_units, receipt_xml_sources | Pendiente | — |
## Orden de ejecución
P0: accesos, inventario, compras, caja, POS, cotizaciones, créditos y RT014; P1: devoluciones, garantías, conciliación, catálogo, dashboard; DTE y guías probar bloqueos y sandbox sin habilitar producción. No aprobar piloto operativo con fallos críticos de aislamiento, dinero, stock, duplicidad o emisión. Separar QA técnico de autorización comercial. Pendiente desarrollar fixtures y automatización, verificar rutas exactas por caso y ejecutar.

## Mejoras UI/UX del piloto — casos adicionales

Se añaden dos mejoras con diez subcasos de validación, sin sustituir los 64 casos iniciales. Ejecutar sobre la rama `fix/ui-ux-piloto` o una integración que contenga ambos commits, con datos sintéticos y sin emitir DTE reales. La documentación en esta rama no implica que el código esté fusionado ni que las pruebas estén aprobadas. Referencia: [Issue #41](https://github.com/titocepeda31/tito_trazabilidad/issues/41).

### UI-001 — Cierre ciego y permisos de rendición

- **Módulos:** Vender (POS), Gestión de cajas (turnos, cierre, historial y PDF).
- **Mejora:** ocultar efectivo esperado y diferencias antes de confirmar; restringir datos de conciliación en las respuestas de caja. Después del cierre, solo el administrador consulta esperado, faltante/sobrante, movimientos y PDF; el cajero consulta su conteo y observaciones. Observaciones opcionales, sin validación dependiente de la diferencia.
- **Archivos modificados:** `src/main.jsx`, `src/CashSessionsPanel.jsx`, `backend/private/cash_register.php`, `backend/tests/cash_blind_close_test.php`.
- **Commits:** [288af99](https://github.com/titocepeda31/tito_trazabilidad/commit/288af99f7798d9e78ff76e85b2de68952ad70f5e) (cierre visual y validación); [9b529e5](https://github.com/titocepeda31/tito_trazabilidad/commit/9b529e5bb56408a013b332709bb82b10ef09e764) (permisos API, historial y prueba PHP).
- **Estado:** Pendiente de validación.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-001-01 (QA-UI-001) | Abrir turno como cajero; registrar venta en efectivo; entrar a Vender, Gestión de cajas, detalle y arqueo; repetir como administrador con turno abierto. | No se muestran esperado, faltante, sobrante ni indicador de cuadre antes de confirmar. | Pendiente de validación | — |
| UI-001-02 (QA-UI-002) | Preparar cuatro turnos independientes con esperado conocido; cerrar con conteo exacto, inferior, superior y cero; dejar observaciones vacías. | Se acepta cada conteo válido sin exigir explicación según diferencia; no se revela el resultado antes de confirmar. | Pendiente de validación | — |
| UI-001-03 (QA-UI-003) | Inspeccionar respuestas de GET /cash/current, GET /cash/history, GET /cash/sessions/{id}, POST /cash/sessions/{id}/close y /withdraw con roles autorizados; revisar red, movimientos, resúmenes, impresión y otras vías indirectas. | Los endpoints de caja no exponen conciliación de turnos abiertos; cajero tampoco recibe diferencias tras cerrar; retiros no devuelven saldo esperado. Identificar cualquier fuga indirecta como fallo. | Pendiente de validación | — |
| UI-001-04 (QA-UI-004) | Consultar turnos cerrados como cajero y administrador; intentar consultar otro cajero y otra empresa; repetir cierre propio como administrador; abrir historial y PDF. | Solo administrador de la empresa consulta esperado, diferencia, movimientos y PDF de turnos cerrados; etiquetas Caja cuadrada, Faltante o Sobrante correctas; acceso ajeno no autorizado rechazado. | Pendiente de validación | — |
| UI-001-05 (QA-UI-005) | Confirmar cierre; comprobar cash_sessions antes/después; intentar segundo cierre; simular pérdida de respuesta y consultar historial antes de reintentar. | Se conservan contado, esperado, diferencia, observaciones, usuario y fecha; no se duplica cierre ni se altera el resultado; recuperación verificable sin repetir efectos. | Pendiente de validación | — |
| UI-001-06 (QA-UI-006) | Abrir con fondo fijo; registrar ventas, abonos, anticipos, devoluciones, reembolsos y retiro administrativo; cerrar y comparar libro de caja con cálculo independiente. | Se conserva fórmula contable, permisos de operaciones y persistencia; no hay regresiones ni migración SQL requerida. | Pendiente de validación | — |

### UI-002 — Arqueo adaptable por denominaciones

- **Módulo:** Gestión de cajas → Turnos activos → Cerrar y cuadrar caja (incluido acceso desde Vender).
- **Mejora:** separar billetes y monedas en filas de valor, cantidad y subtotal; distribución adaptable a pantalla dividida y móvil, total contado visible sin comparación con esperado; mantener conteo manual.
- **Archivos modificados:** `src/CashSessionsPanel.jsx`, `src/cash-drawers.css`.
- **Commit:** [288af99](https://github.com/titocepeda31/tito_trazabilidad/commit/288af99f7798d9e78ff76e85b2de68952ad70f5e).
- **Estado:** Pendiente de validación.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-002-01 (QA-UI-007) | Abrir arqueo en escritorio completo, pantalla dividida y móvil; reducir ancho y revisar ambas agrupaciones. | Billetes y monedas separados, filas legibles, campos utilizables, sin solapamiento ni desbordamiento horizontal del formulario. | Pendiente de validación | — |
| UI-002-02 (QA-UI-008) | Ingresar 2 billetes de $20.000, 3 monedas de $500 y 1 de $100; verificar subtotales y $41.600; cambiar a manual; probar cero, vacío, negativos, decimales y límites del servidor. | Subtotales y total correctos; cambio de método no arrastra conteo anterior; cero explícito aceptado; entradas inválidas o fuera de límite no producen cierre ni cambios persistentes. | Pendiente de validación | — |
| UI-002-03 (QA-UI-009) | Navegar con teclado, comprobar etiquetas y foco; cancelar confirmación, volver a confirmar; simular petición lenta. | Controles accesibles, cancelación sin cierre, confirmación clara, estados de carga y bloqueo de acciones duplicadas. | Pendiente de validación | — |
| UI-002-04 (QA-UI-010) | Ejecutar npm run build, pruebas JS existentes y pruebas PHP existentes, incluida backend/tests/cash_blind_close_test.php; ejecutar casos funcionales UI-001/UI-002 en entorno de ensayo. | Compilación y pruebas sin errores; evidencias por caso antes de fusionar; ningún caso se aprueba únicamente por CI. | Pendiente de validación | — |

**Validación pendiente:** registrar evidencia real por subcaso, incluyendo commit probado, rol, fixture, ancho de pantalla cuando corresponda, respuesta API redactada y persistencia SQL cuando aplique. Las comprobaciones locales parciales anteriores no equivalen a aprobación integral. No se requiere migración SQL. No fusionar cambios de UI con main hasta resolver los bloqueantes.


### UI-003 — Referencias opcionales y resumen de pagos mixtos visible

- **Módulo:** Vender (POS) → Medio de pago → Pagos mixtos · vista previa.
- **Mejora:** hacer opcional la referencia de los componentes de pago en la vista previa (efectivo, débito, tarjeta de crédito, transferencia y otro), conservando los controles sobre referencias bancarias informadas; ubicar el resumen dinámico justo debajo de Total a cobrar, sin duplicar el total ni rediseñar la distribución general del POS. El saldo pendiente o exceso se distingue del estado con montos coincidentes.
- **Archivos modificados:** `src/MixedPaymentPreview.jsx`, `src/mixedPayments.js`, `src/styles.css`, `backend/private/mixed_payments.php`, `tests/mixedPayments.test.js`, `backend/tests/mixed_payments_test.php`, `docs/mixed-payments.md`.
- **Commit:** [6c341ca](https://github.com/titocepeda31/tito_trazabilidad/commit/6c341ca5affff0922286d7c292186de262c8daea) en `fix/ui-ux-piloto`.
- **Estado:** Pendiente de validación. La activación comercial RT-011 es independiente: continúa bloqueada; no se modificaron las exigencias de referencia de las operaciones reales ni la base de datos.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-003-01 (QA-UI-011) | Crear carrito de $380.000 y seleccionar pagos mixtos; ingresar efectivo $180.000 y débito $200.000; dejar referencias vacías y validar distribución. Repetir con tarjeta de crédito, transferencia y otro. | Referencias opcionales en la vista previa; con montos válidos y exactos se habilita Validar distribución (sin cobrar), la API acepta el plan y devuelve referencia nula al omitirla. | Pendiente de validación | — |
| UI-003-02 (QA-UI-012) | Introducir referencia de transferencia válida, duplicada con distinta capitalización, con espacios internos y de longitud superior a 120; probar importe cero, decimal y sumas incorrectas. | Se conservan normalización y rechazo de referencias bancarias inválidas/duplicadas cuando se informan; montos inválidos o distribución no exacta no se validan. | Pendiente de validación | — |
| UI-003-03 (QA-UI-013) | Con total $380.000, modificar pagos a $360.000, $380.000 y $400.000; modificar el carrito y el saldo a financiar; observar antes y después de cada edición. | Resumen directamente debajo del total, visible y sin repetirlo: pendiente $20.000, $0 con montos coincidentes, o exceso $20.000; pagos y crédito directo se recalculan. No confunde coincidencia con venta registrada. | Pendiente de validación | — |
| UI-003-04 (QA-UI-014) | Con permiso de crédito, proponer un pie mixto sin referencias y saldo financiado con cuotas válidas; probar cuota incorrecta, vencimiento pasado y usuario sin permiso. | Vista previa de cuotas acepta referencias vacías y conserva validaciones de suma, fechas y permisos. No se registra deuda, pago ni autorización real. | Pendiente de validación | — |
| UI-003-05 (QA-UI-015) | En entorno de ensayo, comparar ventas, stock, caja y cuentas antes/después de validar distribución; comprobar que la venta mixta real permanece bloqueada y que ventas normales y parser operativo conservan las reglas previas. | La respuesta de vista previa mantiene preview_only=true y sale_enabled=false; sin cambios persistentes; no se habilita RT-011 ni se relajan reglas de referencias de cobros reales. | Pendiente de validación | — |
| UI-003-06 (QA-UI-016) | Revisar resumen en PC (distribución POS actual), tableta/pantalla dividida y móvil; probar navegación por teclado; ejecutar pruebas JS/PHP y npm run build. | Resumen legible y adaptable sin alterar distribución general del POS; registros de evidencia en los tres tamaños y pruebas técnicas sin errores. | Pendiente de validación | — |

**Evidencia parcial:** se ejecutó localmente `node --test tests/mixedPayments.test.js` (3 pruebas correctas). Faltan PHP (runtime no disponible localmente), compilación completa, pruebas HTTP, revisión de navegador y evidencia integral. No marcar casos como aprobados.


### UI-004 — Autocompletado de proveedores

- **Módulo:** Mercadería → Nueva recepción, Historial de recepciones y Costos por proveedor.
- **Mejora:** búsqueda por nombre o RUT (con o sin formato), resultados acotados a 12 sugerencias por búsqueda, selección por identificador, limpieza y navegación por teclado; en ingreso XML se conserva la selección automática bloqueada.
- **Archivos modificados:** `src/receipts.jsx`, `src/ReceiptSupplierPicker.jsx`, `src/receiptHistoryFilters.js`, `src/styles.css`, `tests/receiptHistoryFilters.test.js`.
- **Commit:** [5b5118b](https://github.com/titocepeda31/tito_trazabilidad/commit/5b5118b915463618e63f57a1366d4732a72a103a) en `fix/ui-ux-piloto`.
- **Estado:** Pendiente de validación.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-004-01 (QA-UI-017) | Cargar proveedores activos sintéticos; buscar por nombre parcial, tildes y RUT con/sin puntos y guion; seleccionar en nueva recepción y costos; probar sin coincidencias y limpiar. | Sugerencias pertinentes y acotadas; el campo guarda el ID seleccionado, no el texto libre; limpieza y estado vacío correctos. | Pendiente de validación | — |
| UI-004-02 (QA-UI-018) | Usar flechas, Enter, Escape y Tab; comprobar con ratón y tableta; escribir sin seleccionar, intentar revisión o consulta; seleccionar y luego editar. | Navegación y foco utilizables; escritura no se confunde con proveedor válido; no se envía un ID obsoleto ni se crea un proveedor por error. | Pendiente de validación | — |
| UI-004-03 (QA-UI-019) | Preparar recepción manual, cambiar de pestaña y volver; importar XML reconocido y cancelar; verificar que selección y datos del documento se conservan y que el proveedor XML no es editable. | Se conserva borrador y proveedor seleccionado; reglas de XML/manual y validación de proveedor activo permanecen sin modificaciones. | Pendiente de validación | — |

### UI-005 — Mercadería por secciones con filtros

- **Módulo:** Mercadería.
- **Mejora:** botones independientes Nueva recepción (predeterminada), Historial de recepciones y Costos por proveedor. Mantiene ambas consultas originales. Filtra recepciones cargadas por fecha inclusiva, proveedor, bodega y documento/número de recepción; conserva proveedor/producto de costos y agrega filtro de fechas local. No descarta borradores cuando se navega entre secciones.
- **Límite:** la API actual entrega hasta 100 recepciones o 100 líneas de costo por consulta. Se informa este alcance en pantalla. No se incorpora búsqueda global ni filtro de producto en listado de recepciones, porque este no incluye sus líneas; el producto sí se filtra en Costos por proveedor.
- **Archivos modificados:** `src/receipts.jsx`, `src/receiptHistoryFilters.js`, `src/ReceiptSupplierPicker.jsx`, `src/styles.css`, `tests/receiptHistoryFilters.test.js`.
- **Commit:** [5b5118b](https://github.com/titocepeda31/tito_trazabilidad/commit/5b5118b915463618e63f57a1366d4732a72a103a) en `fix/ui-ux-piloto`.
- **Estado:** Pendiente de validación.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-005-01 (QA-UI-020) | Entrar a Mercadería en PC, tableta/pantalla dividida y móvil; pulsar las tres secciones; navegar con teclado. | Nueva recepción abre por defecto; solo una sección visible a la vez; botones legibles, estado activo claro y sin tener que desplazarse a otra función. | Pendiente de validación | — |
| UI-005-02 (QA-UI-021) | Cargar recepciones de varias fechas, proveedores y bodegas, incluidos registros históricos sin vínculo; combinar fechas, proveedor, bodega, folio y número; invertir rango, limpiar y actualizar. | Coincidencias correctas sobre registros cargados, fechas inclusivas, registros heredados accesibles, rango invertido señalizado, filtros limpios recuperan listado. Límite de 100 explícito. | Pendiente de validación | — |
| UI-005-03 (QA-UI-022) | Consultar costos por proveedor y producto; filtrar por fechas; cambiar de sección y volver, cambiar proveedor o producto y consultar de nuevo. | Costos originales de líneas, cantidades, fechas y totales no se alteran; filtros y resultados conservados al alternar; el cambio de criterio elimina resultados previos; límite de 100 informado. | Pendiente de validación | — |
| UI-005-04 (QA-UI-023) | Preparar recepción manual/XML con productos y series; cambiar de sección y volver; revisar, cancelar, simular respuesta incierta y consultar historial antes de reintentar el mismo identificador. | Borrador y revisión conservados; aviso de pendiente accesible; confirmación/reintento comerciales mantienen las reglas de stock e idempotencia sin repetir efectos. | Pendiente de validación | — |

### UI-006 — Detalle de recepción en pantalla completa

- **Módulo:** Mercadería → Historial de recepciones → Ver.
- **Mejora:** sustituir el modal por una vista dentro del módulo con botón Volver al historial; mostrar proveedor, bodega, documento, origen XML, usuario, productos, series, cantidades, costo unitario, subtotales históricos, stock anterior/posterior y total registrado en distribución adaptable.
- **Archivos modificados:** `src/receipts.jsx`, `src/styles.css`.
- **Commit:** [5b5118b](https://github.com/titocepeda31/tito_trazabilidad/commit/5b5118b915463618e63f57a1366d4732a72a103a) en `fix/ui-ux-piloto`.
- **Estado:** Pendiente de validación.

| ID de caso | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|
| UI-006-01 (QA-UI-024) | Filtrar historial y abrir una recepción; comparar detalle contra la respuesta existente de GET /receipts/{id}, incluida recepción antigua, XML y series. | Se conserva la información histórica y los importes almacenados; el detalle es de solo lectura y aparece dentro del módulo sin modal. | Pendiente de validación | — |
| UI-006-02 (QA-UI-025) | Abrir detalle en PC, tableta/pantalla dividida y móvil con nombres y series largos; volver por botón y comprobar foco, filtros y listado; abrir otro registro; simular error al consultar detalle. | Datos legibles sin desplazamiento horizontal en el detalle; regreso conserva filtros y recupera foco; sin datos cruzados ni pérdida de lista ante error. | Pendiente de validación | — |
| UI-006-03 (QA-UI-026) | Ejecutar node --test tests/receiptHistoryFilters.test.js, pruebas técnicas existentes y npm run build; validar UI-004 a UI-006 en navegador y verificar que consultas no modifican datos. | Compilación y pruebas sin errores; evidencia por caso y tamaño; ninguna API, esquema ni regla de recepción se modifica. | Pendiente de validación | — |

**Evidencia parcial:** tres pruebas JS locales de normalización, búsqueda, fechas y filtros correctas. Faltan compilación completa, validación de navegación y accesibilidad en navegador, pruebas HTTP y regresión funcional. No se requiere SQL. No marcar aprobaciones ni fusionar hasta completar comprobaciones.


### UI-007 — Estandarización de navegación interna

- **Módulos:** Gestión de cajas, Clientes, historial de cliente, DTE, Devoluciones, Garantías, Trazabilidad, Historial de inventario, Hoja de vida, Catálogos de origen, Series, Bodegas, Mercadería y ficha de Usuarios.
- **Mejora:** componente común de pestañas visuales con subrayado verde, navegación nativa por teclado, indicador de sección actual y desplazamiento horizontal en pantallas estrechas. Se conservan acciones independientes, callbacks, bloqueos y roles. Sin cambios en API, base de datos o lógica comercial.
- **Archivos modificados:** `src/ClientsPanel.jsx`, `src/ReturnsPanel.jsx`, `src/InventoryHistory.jsx`, `src/ProductLife.jsx`, `src/TraceabilityPanel.jsx`, `src/SerialsPanel.jsx`, `src/OriginCatalogPanel.jsx`, `src/ClientHistoryPanel.jsx`, `src/WarehousesPanel.jsx`, `src/receipts.jsx`, `src/main.jsx`, `src/WarrantiesPanel.jsx`, `src/DtePanel.jsx`, `src/SectionNav.jsx`, `src/section-nav.css`.
- **Commit:** [53acf51](https://github.com/titocepeda31/tito_trazabilidad/commit/53acf51506904bb0fec7322a8be4f48e74e62832) — PR #43.
- **Estado:** Pendiente de validación.

| ID de caso | Módulo | Pasos para reproducir | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|---|
| UI-007-01 (QA-UI-027) | Gestión de cajas | Cambiar Cajas y gavetas, Turnos activos e Historial con admin; repetir con cajero y pulsar Ir a vender. | La pestaña activa se subraya; se respeta visibilidad por rol y la acción Ir a vender permanece separada. | Pendiente de validación | — |
| UI-007-02 (QA-UI-028) | Clientes | Alternar Clientes, Importar clientes, Documentos por cobrar, Cheques y Transferencias; abrir alta de cliente desde venta. | Se conserva el destino de cada sección, y el formulario de alta mantiene su navegación original. | Pendiente de validación | — |
| UI-007-03 (QA-UI-029) | Historial de cliente | Abrir ficha de cliente, alternar secciones y acceder desde el resumen comercial a una sección fuera del área visible. | Se muestran los datos de la sección correspondiente; el indicador activo queda visible. | Pendiente de validación | — |
| UI-007-04 (QA-UI-030) | DTE | Alternar ventas por revisar, documentos comerciales/desarrollo, borradores y guías; abrir administración, alternar sus opciones y entrar en Nuevo borrador. | Dos grupos consistentes; una sección actual marcada por grupo; Nuevo borrador y Facturar venta son acciones separadas y respetan bloqueos. | Pendiente de validación | — |
| UI-007-05 (QA-UI-031) | Devoluciones | Alternar Nueva devolución, Historial y Evaluaciones con borrador y con registro pendiente en entorno de prueba. | Conserva comportamiento y avisos previos, sin inicios de operaciones al cambiar pestaña. | Pendiente de validación | — |
| UI-007-06 (QA-UI-032) | Garantías | Alternar Coberturas, Configurar políticas, Garantías de reparación, Cambios y reemplazos, Equipos retenidos, Garantías de sustitutos y Venta histórica. | Se marca la vista actual y conserva las consultas y bloqueos. | Pendiente de validación | — |
| UI-007-07 (QA-UI-033) | Trazabilidad | Abrir unidad y alternar todas las secciones, incluidas las fuera del ancho visible. | Cada sección consulta sus registros existentes, sin cambiar unidad ni perder el indicador. | Pendiente de validación | — |
| UI-007-08 (QA-UI-034) | Historial de inventario | Alternar Movimientos de stock, Cambios de productos y Creación de productos; comprobar filtros y Excel. | Las consultas y exportaciones mantienen sus controles originales. | Pendiente de validación | — |
| UI-007-09 (QA-UI-035) | Hoja de vida | Entrar en la hoja de vida de producto y cambiar movimientos, compras, ventas y documentos. | La sección activa corresponde a su contenido, sin modificar registros. | Pendiente de validación | — |
| UI-007-10 (QA-UI-036) | Catálogo de origen y series | Alternar Fabricantes, Marcas, Proveedores, Origen de productos, Control de productos y Unidades registradas. | Se conserva la navegación y sus estados deshabilitados durante carga. | Pendiente de validación | — |
| UI-007-11 (QA-UI-037) | Bodegas, Mercadería y Usuarios | Alternar pestañas en cada vista, preparar recepción y volver desde historial; abrir ficha de usuario y alternar sus secciones. | El estilo es idéntico al resto; se conservan borradores, foco al volver y permisos. | Pendiente de validación | — |
| UI-007-12 (QA-UI-038) | Transversal PC/tablet/móvil | Abrir las 14 vistas a 1440, 768 y 390 px; probar teclado Tab/Enter/Espacio, scroll horizontal y estados de carga; consultar acciones y filtros. | Sin desbordar la página; pestaña visible y con foco distinguible; acciones y filtros no se confunden con navegación; botones deshabilitados conservan su estado. | Pendiente de validación | — |

**No marcar aprobaciones:** comprobaciones técnicas y validación visual/funcional independientes. Los casos anteriores permanecen intactos.


## UI-008 — Filtros compactos y adaptables

Commits: `afe872c4b08ff77945eacb930158698f299bba64`, `bced3f26891c8fe35caeb8b81f6e8cc6b032c4bb`. PR #44. Archivos: `src/styles.css`, `src/receipts.jsx`, `src/CashSessionsPanel.jsx`, `src/RemoteApprovalsPanel.jsx`, `src/DtePanel.jsx`, `src/ClientsPanel.jsx`, `src/QuotesPanel.jsx`.

| Caso | Módulo | Pasos | Resultado esperado | Estado | Evidencia |
|---|---|---|---|---|---|
| UI-008-01 (QA-UI-039) | Mercadería | Filtrar por fechas, proveedor, bodega y documento; limpiar. | Campos alineados, etiqueta breve, limpieza restaura valores. | Pendiente de validación | — |
| UI-008-02 (QA-UI-040) | Mercadería / costos | Consultar proveedor y producto; cambiar fechas. | Consulta y resultados conservados; campos compactos. | Pendiente de validación | — |
| UI-008-03 (QA-UI-041) | Inventario y ventas | Cambiar búsqueda, ubicación, existencias, orden, período y estado. | Resultados y paginación sin regresión. | Pendiente de validación | — |
| UI-008-04 (QA-UI-042) | Cajas y autorizaciones | Aplicar filtros y limpiar, incluyendo estado deshabilitado. | Botón de limpieza distinguible y valores restaurados. | Pendiente de validación | — |
| UI-008-05 (QA-UI-043) | Clientes, cotizaciones, devoluciones y DTE | Buscar y cambiar filtros; limpiar DTE. | Consultas originales y acciones conservadas. | Pendiente de validación | — |
| UI-008-06 (QA-UI-044) | Bodegas, series, trazabilidad e historial | Buscar y exportar donde corresponda. | Sin pérdida de controles ni desbordamiento. | Pendiente de validación | — |
| UI-008-07 (QA-UI-045) | Transversal | Probar 1440, 768 y 390 px, teclado y sugerencias de proveedor. | Campos compactos en PC, adaptación táctil, foco y sugerencias visibles. | Pendiente de validación | — |


### UI-009 — Filtros del registro tributario comercial
- **Módulo:** Documentos tributarios → Registro tributario comercial.
- **Mejora:** selección de tipo y emisión en desplegables, filtros adaptables y acciones Buscar/Limpiar agrupadas. Se aplica el conjunto de criterios al pulsar Buscar. Se conserva el parámetro pending.
- **Archivos:** `src/DteRegistry.jsx`, `src/styles.css`.
- **Commits:** `18ac6223b912aabcca21e6e78e0d177026ad2497`, `eb2264466071382ae4610e98291b9a4632661cd7` — PR #45.
- **Estado:** Pendiente de validación.

| Caso | Pasos para reproducir | Resultado esperado | Estado |
|---|---|---|---|
| UI-009-01 (QA-UI-046) | Elegir cada tipo de documento; combinar emisión pendiente, folio, venta, RUT y fechas; pulsar Buscar y paginar. | Selecciones y parámetros existentes conservados; resultados correspondientes a los filtros aplicados. | Pendiente de validación |
| UI-009-02 (QA-UI-047) | Limpiar filtros; probar a 1440, 768 y 390 px, teclado y apertura desde una venta. | Se restaura el listado inicial sin filtros; acciones accesibles y campos sin desbordamiento; se mantiene consulta inicial por venta. | Pendiente de validación |

### UI-010 — Cheques de clientes
- **Módulo:** Clientes → Cheques.
- **Mejora:** formulario de recepción adaptable, búsqueda y selección de estado compactas; botón Limpiar filtros; jerarquía entre registro y seguimiento.
- **Archivos:** `src/CreditChequesPanel.jsx`, `src/styles.css`.
- **Commits:** `274954a129cf7245f1726247675e3f3b4e42235c`, `eb2264466071382ae4610e98291b9a4632661cd7` — PR #45.
- **Estado:** Pendiente de validación.

| Caso | Pasos para reproducir | Resultado esperado | Estado |
|---|---|---|---|
| UI-010-01 (QA-UI-048) | Buscar por cliente, cheque y venta; seleccionar cada estado; paginar y limpiar. | Búsqueda automática y estado conservan consultas originales; limpieza restaura todos y página 1. | Pendiente de validación |
| UI-010-02 (QA-UI-049) | Revisar recepción, actualización de estado, historial y reversa en PC, tablet y móvil; verificar campos y confirmación de cobro en ambiente de prueba. | Distribución legible; sin cambios de requisitos, operaciones, bloqueos ni confirmaciones comerciales. | Pendiente de validación |

### UI-011 — Transferencias bancarias
- **Módulo:** Clientes → Transferencias.
- **Mejora:** casillas de filtro de saldo y confirmación bancaria de 18 px junto a su etiqueta, área de interacción de 44 px como mínimo, resumen visible y separación de simulación y listado.
- **Archivos:** `src/CreditBankTransfersPanel.jsx`, `src/styles.css`.
- **Commits:** `93dc8c96608ebcd9547d601cc13254d18f5bb64e`, `eb2264466071382ae4610e98291b9a4632661cd7` — PR #45.
- **Estado:** Pendiente de validación.

| Caso | Pasos para reproducir | Resultado esperado | Estado |
|---|---|---|---|
| UI-011-01 (QA-UI-050) | Alternar Solo transferencias con saldo disponible mediante clic en casilla/etiqueta y teclado; comprobar paginación a 1440, 768 y 390 px. | Casilla compacta, foco visible, filtro de saldo conserva parámetro pending y reinicia página 1; totales de empresa no alterados. | Pendiente de validación |
| UI-011-02 (QA-UI-051) | Simular distribución con modo revisión deshabilitado para registro; revisar también en QA autorizado el formulario de depósito confirmado y su casilla. | Simulación no contabiliza; confirmación bancaria conserva bloqueo antes de marcar y requisitos originales; sin habilitar operaciones ni alterar importes. | Pendiente de validación |


### UI-012 — Navegación y encabezado de Autorizaciones
- **Módulo:** Supervisión → Autorizaciones.
- **Mejora:** encabezado único encima de los paneles, pestañas compartidas Descuentos y Crédito; una sola vista visible a la vez, con estado de cada panel conservado al alternar. Descuentos es la sección inicial y los avisos de descuento abren dicha sección. Crédito usa el encabezado de panel, espaciado y estados visuales del resto del sistema. Se conservan permisos y consultas.
- **Archivos:** `src/main.jsx`, `src/RemoteApprovalsPanel.jsx`, `src/CreditApprovalsPanel.jsx`, `src/styles.css`.
- **Commits:** `f2c7ef2b88d681a953976dc7c4d306c56bd77cf7`, `d4c28b78533d9a830f487f730f8547cc436af12a`, `fda18c82f8999a6b601581a2a77a510d47bcdea0`, `698667de4e5f1fbf7391f3224b68ae0f3ec73e97` — PR #45.
- **Estado:** Pendiente de validación.

| Caso | Pasos para reproducir | Resultado esperado | Estado |
|---|---|---|---|
| UI-012-01 (QA-UI-052) | Iniciar como administrador, abrir Autorizaciones, alternar Descuentos y Crédito con ratón y teclado en 1440, 768 y 390 px. | Título de módulo arriba, subrayado de sección activa, solo sección elegida visible, filtro legible y sin desbordamiento de página. | Pendiente de validación |
| UI-012-02 (QA-UI-053) | Filtrar descuentos por estado y fechas, expandir detalle; cambiar a Crédito y volver; revisar una solicitud de crédito y regresar. | Filtros, paginación y detalles conservados; actualización y estados originales; no se ejecutan decisiones al navegar. | Pendiente de validación |
| UI-012-03 (QA-UI-054) | Entrar con vendedor autorizado para descuentos y sin permisos de crédito; repetir con vendedor sin permisos y administrador; probar aviso de descuento y enlace push desde Crédito. | Solo administrador tiene Crédito; menú y permisos de descuentos conservados; aviso abre Descuentos; ajustes push solo administrador. | Pendiente de validación |
| UI-012-04 (QA-UI-055) | Con datos sintéticos, aprobar y rechazar ambos tipos, verificar motivo, expiración, bloqueo durante acción y actualización de solicitudes. | Reglas, API, notificaciones, confirmaciones y resultados comerciales originales; no se generan cobros por aprobar crédito. | Pendiente de validación |


**Evidencia técnica UI-009 a UI-012 — 19-12-2026 (Chile):** [CI #393](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/50563854105) aprobada en el commit `698667de4e5f1fbf7391f3224b68ae0f3ec73e97`: suite JavaScript existente, compilación Vite y comprobaciones PHP exitosas. [PR #45](https://github.com/titocepeda31/tito_trazabilidad/pull/45) fusionado con commit `4f50972ca7b2f1633386cb76e7edb1b931ee528d`. [Despliegue de producción](https://vercel.com/titolabs/tito_trazabilidad/sxXwMfDr5wjMkhBbP9j5MQtKEZ2B) verificado READY para ese commit y pantalla de acceso visible en navegador. No se accedió a una sesión autenticada; casos QA-UI-046–055 siguen pendientes de validación funcional/visual con datos de prueba, roles y tamaños de pantalla. No hubo modificaciones de API, BD ni rama QA.

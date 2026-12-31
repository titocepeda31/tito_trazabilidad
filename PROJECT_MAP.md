# Mapa de navegación — Tito Trazabilidad

Índice inicial verificado mediante imports y navegación de `src/main.jsx` y registros de `backend/public/index.php`. No es un grafo generado ni sustituye la revisión de código. Verificar la rama objetivo antes de editar.

Frontend: React 18/Vite; entrada `src/main.jsx`, llamadas HTTP `src/api.js` (verificar extensión si cambia), estilo global `src/styles.css`, navegación de sección `src/SectionNav.jsx`.
Backend: PHP/Slim, entrada y rutas `backend/public/index.php`; módulos en `backend/private/`. Los nombres de backend siguientes son archivos de esa carpeta, no endpoints.

| Módulo | Frontend (en src/) | Backend (en backend/private/) |
|---|---|---|
| Inicio / resumen | CashierHome.jsx, ManagementDashboard.jsx, FinancialSummary.jsx, FinancialMovements.jsx, financialMovements.js | management_dashboard.php, credit_operations.php, financial_movements.php |
| Productos / Precios | ProductsPricesPanel.jsx, ProductEditor.jsx, ProductPriceHistory.jsx, productCatalog.js, products-prices.css | catalog_maintenance.php, commercial_prices.php, inventory_reports.php; GET /products con cursor opcional |
| Inventario | main.jsx: Inventory; InventoryHistory.jsx, ProductLife.jsx | inventory_reports.php, catalog_maintenance.php, traceability.php |
| Importación | main.jsx: ImportPanel; import-utils | import_products.php, product_price_drafts.php |
| Recepción y bodegas | receipts.jsx, receiptCosts.js, receipt-costs.css, WarehousesPanel.jsx | receipts.php, receipt_costs.php, receipt_xml.php, warehouses.php |
| Etiquetas e inventario inicial | LabelsPanel.jsx, SerialOpeningPanel.jsx | product_labels.php, serial_opening.php |
| Venta POS | main.jsx: SellPanel; SaleDraftReview.jsx, MixedPaymentPreview.jsx, CreditInstallmentForm.jsx, saleDraft.js, terminalSalesGate.js | direct_commercial_sales.php, mixed_payments.php, credit_operations.php, advance_reservations.php |
| Ventas / historial | main.jsx: SalesPanel; historyFilters.js | direct_commercial_sales.php, users_sales.php, management_dashboard.php |
| Cajas y gavetas | CashSessionsPanel.jsx; navegación y validación de caja: main.jsx | cash_register.php, sales_points.php |

Cierres de caja: acceso administrativo independiente en el menú Caja y puntos de venta; `GET /cash/history?closed=1` filtra por fecha de cierre Chile, cajero, bodega y gaveta, con paginación por ID y opciones históricas de la empresa. El historial legado y el cierre ciego se mantienen. Sin SQL nuevo.

Rectificación administrativa de cierre (SQL116): `cash_register.php` POST `/cash/sessions/{id}/rectify` registra auditoría inmutable, conserva `cash_sessions` y `cash_movements`, y proyecta el recuento vigente solo a administración en historial/rendición. `CashSessionsPanel.jsx` permite recuento confirmado y motivo; `cashSessionReport.js` imprime original y corrección. Guía: `docs/cash-closure-rectification.md`.
| Cotizaciones | QuotesPanel.jsx, QuoteClientPicker.jsx, QuoteAdvancesPanel.jsx, QuoteConversionPanel.jsx, quote-module.css, QuoteMailPanel.jsx, PublicQuoteResponse.jsx, RoleQuoteForm.jsx, quoteDates.js | quotes.php, quote_mail.php, quote_commercial.php, quote_sale_commercial.php, quote_advance_uf.php |

Cotizaciones (#118/#119): cajero estándar sin rol personalizado consulta historial de su empresa y convierte al contado con su caja/sucursal. Usa búsqueda y paginación de `/quotes`. Edición, aceptación, reservas, anticipos y liquidación comercial/crédito mantienen controles administrativos; descuentos requieren delegación existente. `titoRecordSaleCommission` conserva al autor de la cotización; `sales.sold_by` y caja registran al operador. Regresiones: `tests/qa/quote-history.sh`, `tests/quoteSellerFlow.test.mjs` (sin navegador).

| Clientes / cobranza | ClientsPanel.jsx, CreditBankTransfersPanel.jsx, collections.js, PosClientCreate.jsx, PosCustomerRut.jsx | pos_clients.php, client_commercial_summary.php, habitual_credit.php, credit_operations.php, credit_cheques.php, bank_transfers.php, bank_reconciliation.php, credit_sale_documents.php |
| Correo electrónico / administración | CompanyMailPanel.jsx | company_mail.php, quote_mail.php |
| DTE | DtePanel.jsx, DteSaleTest.jsx | dte.php, dte_sale_issue.php, dte_commercial_emission.php, dte_nc_emission.php, dte_nd_emission.php, dte_guide_emission.php |
| CLP y UF | CurrencyPanel.jsx, CommercialPriceFields.jsx | currency_units.php, uf_official.php, commercial_prices.php, credit_uf.php |
| Devoluciones | ReturnsPanel.jsx | customer_returns.php, dte_return_credit.php |
| Garantías / servicio técnico | WarrantiesPanel.jsx, ServiceCasesPanel.jsx | warranties.php, replacement_warranties.php, service_cases.php, advance_warranties.php |
| Empresas y sucursales / POS | OrganizationPanel.jsx, SalesPointsPanel.jsx | organization.php, sales_points.php |
| Fabricantes y proveedores | OriginCatalogPanel.jsx, originCatalog.css | origin_catalog.php |
| Series / trazabilidad | SerialsPanel.jsx, TraceabilityPanel.jsx | serials.php, traceability.php |
| Usuarios, roles y cuenta | main.jsx: UsersPanel; RolesPanel.jsx, AccountPanel.jsx, UserFullNameForm.jsx; cabecera: SessionIdentity.jsx, userIdentity.js, session-identity.css (también RestrictedWorkspace.jsx) | users_sales.php, user_identity.php, http.php y public/index.php (login y /me), access_roles.php, delegated_permissions.php |
| Autorizaciones | RemoteApprovalsPanel.jsx, CreditApprovalsPanel.jsx; navegación en main.jsx | discount_approvals.php, remote_discount_requests.php, credit_operations.php |
| Comisiones | SellerCommissionsPanel.jsx, CommissionMonthlyReport.jsx | users_sales.php, commission_monthly_report.php |
| Puesta en marcha e incidencias | PilotSetupPanel.jsx, IncidentsPanel.jsx | pilot_setup.php, qa_incidents.php |

## Deuda técnica sin ejecutar

Issue #60: separar los componentes Inventory, ImportPanel, SellPanel, SalesPanel y UsersPanel de main.jsx. No realizar esa refactorización como parte de una corrección UX sin autorización. Las rutas del mapa son puntos iniciales, no una lista completa de dependencias.

## Cómo consultar

Para ubicar la documentación funcional/técnica de los 15 procesos y sus referencias QA, consultar el [índice de procesos](docs/procesos/README.md). Evita mantener copias paralelas de contratos o matrices.

1. Elegir módulo y abrir solo los archivos correspondientes.
2. Buscar el componente o endpoint exacto; confirmar importaciones, permisos y flujo de datos antes del cambio.
3. Consultar el grafo Graphify únicamente si se necesita explorar relaciones amplias; preferir resultados acotados.
4. Actualizar este índice si se añaden/mueven módulos. No leer credenciales, dumps ni datos reales para construir un mapa.

## Índice automático de relaciones

Consultar `SOURCE_COMMIT.txt` en la rama `graphify-index` y comprobar su vigencia respecto al código analizado. Para un archivo como `src/ManagementDashboard.jsx`, consultar `src/ManagementDashboard.jsx.md` en esa rama. Son relaciones estáticas no dirigidas de Graphify, no contratos API ni dependencias de ejecución confirmadas. Si falta el índice o está desactualizado, verificar directamente el código. La rama es generada y reemplazable; no editarla manualmente.

## Índice de impacto de datos (CRUD)

Consultar [docs/database-impact.md](docs/database-impact.md). Usar `database-index` (una vez publicado) y comprobar `SOURCE_COMMIT.txt`. Para venta consultar `procesos/venta.md`; para una tabla, `tablas/<tabla>.md` (CRUD, relaciones y Schema Map histórico de columnas/restricciones); para archivos, `archivos/`. El índice es evidencia estática aproximada: confirmar código y QA antes de modificar. No conecta a producción. Si no está disponible o está desactualizado, verificar directamente el código.


## QA Impact
El índice generado `database-index:qa/README.md` enlaza casos candidatos por ruta, tabla y archivo, incluso frontend. Consultar [docs/database-impact.md](docs/database-impact.md#qa-impact) y la matriz vigente antes de elegir regresión; una brecha requiere revisión manual.

## Validación externa de OpenFactura en GitHub Actions

Workflow manual `.github/workflows/openfactura-sandbox.yml`; runner CLI `scripts/openfactura/run.php` y librería de QA `scripts/openfactura/sandbox.php`. Reutiliza generadores y validadores DTE existentes, sin acceder a la BD de aplicación. Solo host oficial de desarrollo. Guía de Secrets, emisión controlada y recuperación sin reemisión: [docs/openfactura-actions.md](docs/openfactura-actions.md). No habilita producción ni operaciones múltiples.

Ejecución asistida sin navegador: `.github/workflows/openfactura-command.yml` y `scripts/openfactura/command.py` aceptan solo comandos exactos del propietario en issue #97; solicitan el workflow de sandbox fijo en main. No reciben Secrets de OpenFactura.

Perfil de sandbox público explícito: `scripts/openfactura/public-demo.json`, verificado contra la documentación oficial, permite ejecutar Actions sin Secrets privados. No es fallback de credenciales ni cambia los módulos productivos.

## Emisión automática de desarrollo tras operación comercial

`src/developmentEmission.js` conecta la venta confirmada en SellPanel y la devolución
registrada en ReturnsPanel con `POST /sales/{id}/dte-test/auto`. El endpoint en
`backend/private/dte_sale_test.php` reutiliza la reserva/emisión manual existente.
Administrador o vendedor estándar (solo boleta/factura de venta propia); NC vinculada a una devolución confirmada por operador autorizado; emisión libre/manual
conserva acceso administrativo. Configuración privada de desarrollo y consentimiento explícito
en la confirmación comercial; no emite documentos oficiales. Estado/PDF: DteSaleTest
y DteReturnCredit. Límites y regresiones: [docs/development-tax-automation.md](docs/development-tax-automation.md).

## Guía DTE52 y flujos de despacho

`dte_dispatch_guides.php` toma entregas de `quote_dispatches`; `dte_guide_emission.php`
prepara su payload y `dte_guide_reconciliation.php` exige evidencia para referenciar52
en la factura posterior, sin otro movimiento de stock. `advance_dispatches.php` es
un flujo distinto: factura de desarrollo previa, entregas parciales y guía interna.
No confundir sus IDs/documentos. Estado, fuentes XSD, límites y pendientes:
[docs/dte52-validation.md](docs/dte52-validation.md). CI dedicado dte52-validation.yml;
exportador/checker `scripts/check-dte52-*` no emiten al proveedor. El checker acepta
XML completo DTE o EnvioDTE con su XSD oficial; evidencia sandbox105414 en el documento.


## Devoluciones autorizadas y notas sucesivas

`return_authorizations.php` centraliza permisos específicos, solicitudes inmutables,
aprobación de terceros y consumo en la transacción comercial existente. Se registra
desde `customer_returns.php`; `catalog_maintenance.php` reutiliza la devolución del
saldo para anular ventas con documentos o devoluciones previas. Usuarios administra
las delegaciones; ReturnsPanel muestra solicitudes y ejecución. SQL109 se PREPARA,
no se aplica a entornos existentes sin autorización. Estado y límites en
[docs/return-authorizations.md](docs/return-authorizations.md). La clave fiscal de
cada devolución es `return:<id>`; notas históricas se conservan y concilian con
el historial del original. No hay emisión oficial ni reenvío de resultados inciertos.

## Historial diario y acceso del POS (#121)

`backend/private/sales_history.php` prepara límites Chile y referencias de documento/crédito/devoluciones mediante funciones existentes. GET `/sales` es administrativo, por defecto Hoy, filtros en servidor y cursor; GET `/sales/last-current` devuelve solo la última venta propia del turno abierto al operador estándar (administrador o cajero). GET `/sales/{id}` limita al cajero a esa venta. Devoluciones conservan su búsqueda y permisos independientes; cotizaciones no cambian. `src/saleHistory.js` presenta documento/modalidad/estado; FinancialSummary existente es el libro diario/resumen de ventas y cobros, por defecto Hoy, sin nuevo libro contable. QA: tests/qa/sales-history.sh y sales-history-policy.php, tests/saleHistory.test.js.

## Conversión y pagos de cotizaciones (#123)

QuoteConversionPanel reutiliza MixedPaymentPreview y CreditApprovalWait (ruta de envío configurable, sin alterar su autorización POS). QuotesPanel recibe operationScope desde main para aislar recuperación de solicitudes por empresa/operador/cotización. quotes.php reutiliza mixedPaymentPlan/Store y creditApprovalSnapshot/Assert/Check. Pago mixto conserva flag por empresa y límites POS: efectivo + transferencia, sin descuento, series, reservas, anticipos ni financiación; no se activa el piloto. Crédito interno con un medio de pie y cuotas usa el calendario existente; modalidad simple/comercial conserva vencimientos 30/60 y abono único legado. Vendedor requiere permiso y autorización individual ligada a cotización/revisión, importes, operador y turno; administrador conserva reglas previas. Crédito comprueba cupo del cliente. Comisión sigue atribuida al autor y caja al ejecutor. QA: tests/qa/quote-payments.sh y tests/quoteSellerFlow.test.mjs. Sin SQL nuevo.

La solicitud individual de crédito desde cotización conserva el pie real también en el abono legado sin calendario; la autorización muestra el saldo financiado exacto. Los reintentos de una venta ya confirmada recuperan su resultado sin volver a contabilizarla.

Ampliación autorizada #123: efectivo + débito o tarjeta de crédito usa habilitación independiente TITO_MIXED_CASH_CARD_QA_<empresa>=1; no se activa por el flag anterior de transferencias. Misma persistencia POS/cotización; solo efectivo mueve gaveta. Anulación mixta usa devolución existente para registrar reembolso por medio, sin anulación monetaria automática. Pie mixto y financiación combinada siguen bloqueados. QA: tests/qa/quote-card.sh y backend/tests/mixed_card_test.php.

Auditoría visual operativa (#134): service-workspace.css, dte-workspace.css, cash-workspace.css e inventory-sales-layout.css contienen correcciones locales de presentación. main.jsx solo importa el estilo de inventario/ventas y asigna una clase al modal existente. tests/operationsWorkspace.browser.mjs usa componentes reales y respuestas ficticias, sin escrituras, para revisar los módulos prioritarios a1920x1080,1366x768 y390x844, con ambos estados del menú. Alcance/evidencias y módulos conservados en docs/desktop-visual-audit.md.

Presentación de Cotizaciones (#130): quote-module.css delimita grillas de escritorio, formularios, tablas y adaptación móvil. Clases locales en los seis paneles; no se modifican main.jsx, estilos globales, API, permisos ni lógica comercial. QA visual de escritorio/tablet/móvil y menú retráctil en tests/quoteWorkspace.browser.mjs; regresiones PR128 conservadas.

Garantías (#132/PR133): estilos locales en warranty-module.css; pruebas de pantallas, formularios, checkboxes y menú en tests/warrantyWorkspace.browser.mjs, a1920x1080,1366x768 y390x844 con datos ficticios y cero escrituras.

## Nombre personal de sesión (#136)

`users.full_name` es opcional (SQL110 preparada: `database/110_user_full_name.sql`, no ejecutada en el negocio). `/auth/login`, `/me` y el listado administrativo exponen `full_name`; sin columna devuelven null y mantienen los clientes anteriores. `/users` también informa `full_name_ready`; solo el administrador de la empresa guarda nombres. Editar solo el nombre conserva contraseña, correo, permisos y sesiones. La cabecera usa «Nombre pendiente» cuando falta, muestra el rol personalizado o estándar y permanece fuera del menú retráctil. Al restaurar sesión se consulta `/me`. QA: `tests/userIdentity.test.js`, `tests/user_identity_test.php`, `tests/qa/user-identity.sh`, `tests/userIdentity.http.mjs`, `tests/userIdentity.browser.mjs`; workflow `user-identity.yml` usa MariaDB temporal y datos ficticios. No hay despliegue ni migración automática. Los índices generados se regeneran tras una eventual fusión autorizada.

## Infraestructura de contexto GraphSnip (#138)

`scripts/graphify_source.py` conserva y comparte el staging de código rastreado permitido del workflow Graphify; manifiesto de hashes ligado al grafo. `scripts/graphsnip_context.py` reutiliza ese grafo y los generadores Graphify/database-index existentes: valida commits/hashes, resuelve símbolos literales por archivo, elige entre ficha completa y lectura original según coste y compara con el pack sin optimizar en las mismas siete consultas de Clientes/Cotizaciones, sin red/modelos durante recuperación. Consultas/versiones verificadas: `scripts/graphsnip/`. QA sintético: `scripts/test_graphsnip.py`; doble generación byte a byte en `graphify-pilot.yml`. No modifica módulos comerciales ni conecta a la base. Artefactos en PR; publicación a rama generada `graphsnip-index` solo desde main tras fusión autorizada, sin Pages, Vercel ni despliegue. Límites/metodología: [docs/graphsnip.md](docs/graphsnip.md).

Contexto agrupado y QA conciso (#138): `scripts/graphsnip_bundles.py` combina símbolos verificados por tarea, con cabecera/referencias únicas y deduplicación por archivo/rango/hash, usando `scripts/graphsnip/bundles.json`; el índice habitual es compacto y la medición queda en `MEASUREMENTS.md`/benchmark. `scripts/qa_summary.py` consulta solo metadatos Actions y produce `QA_SUMMARY.md` acotado, con estados/errores/enlaces del mismo SHA. Workflow `qa-summary.yml`: lectura solamente; en workflow_run ejecuta código de la rama predeterminada, sin ejecutar código del PR disparador. Pruebas: `test_graphsnip_bundles.py`, `test_qa_summary.py`. No cambia ni omite pruebas existentes. Protocolo, publicación activa desde PR142 y comprobación de vigencia: [docs/context-qa.md](docs/context-qa.md).

## Movimientos del desglose financiero (#144)

GET `/reports/financial-movements` es administrativo, de solo lectura y aislado por empresa. Usa la misma ventana Chile que `/reports/financial-summary`; sus filtros por cliente/RUT/folio/referencia, tipo y medio y sus páginas de 50 filas son del servidor. Ventas/devoluciones de la cohorte y cobros/reembolsos efectivos tienen columnas separadas; las recepciones bancarias múltiples se cuentan una sola vez y las aplicaciones de anticipos no son cobros nuevos. `FinancialMovements.jsx` muestra importes, cliente, referencias y operador sin modificar pagos ni saldos. Los totales de la tabla abarcan la búsqueda completa. QA: `tests/financialMovements.test.js`, `tests/qa/financial-movements.sh`, `tests/qa/financial-movements-policy.php`. Sin SQL nuevo.

Ampliación de contexto #138: `scripts/graphsnip/tasks.json` conserva las siete consultas originales y añade siete de historial de ventas y desglose financiero; `bundles.json` evalúa tres agrupaciones nuevas. Se reutiliza el mismo grafo, aislamiento y selección por coste, sin cambios en src/backend. No certifica el flujo completo de ventas ni cálculos; lectura original obligatoria cuando falten dependencias. Evidencias en Graphify pilot / graphsnip-context-index.

El staging incorpora solo la dependencia indirecta revisada `credit_operations.php` → `financial_movements.php`, cuando ambos están rastreados y existe el require_once literal; no sigue includes arbitrarios ni modifica la denylist. Graphify y GraphSnip reutilizan el mismo staging/manifiesto.

## Catálogo comercial separado de existencias (#159)

Menú Productos/Precios solo administrativo, preservando permisos de edición/historial existentes. Usa productos activos de la empresa, incluidos stock cero, mediante paginación optativa `GET /products?after_id=`; consumidores sin cursor conservan respuesta/orden/límite previos. Precio único del producto y versiones CLP/UF existentes, sin precio por bodega. ProductEditor reutiliza CommercialPriceFields y POST /products o /products/{id}/update; crea con stock cero y edita sin cantidades. Historial compartido ProductPriceHistory combina cambios auditados filtrados por product_id (extensión compatible de GET /inventory/changes) y versiones comerciales existentes. Hoja de vida ProductLife única incorpora pestaña Precios históricos y etiqueta de retorno contextual. Inventory conserva filtros, ajustes e historial; gestión de una fila conserva su estado al regresar. Sin SQL nuevo en #159. Integrado con #117: SQL111 registra costos históricos de adquisición sin cambiar el precio de venta ni la auditoría comercial. QA: tests/productCatalog.test.js, tests/productsPrices.browser.mjs, tests/qa/products-prices.sh con MariaDB temporal, más regresiones comerciales existentes.

Complemento comercial: catálogo administrativo solicita `include_costs=1` en GET /products; devuelve última recepción por fecha/ID (solo lectura, aislada por empresa) desde `receiptCostAttachLatest`. Costo unitario efectivo y neto sin inferencias de registros históricos incompletos. Margen referencial se recalcula con precio neto vigente CLP; UF y clasificación desconocida no se comparan. El formulario reutiliza CommercialPriceFields con vista previa; no altera valorización, ventas, recepción ni historial. Sin SQL nuevo.

## Inicio personal del cajero

`CashierHome.jsx` sustituye el resumen de inventario para cajeros estándar; administrador conserva ManagementDashboard y roles personalizados conservan RestrictedWorkspace. GET `/reports/cashier-home` en management_dashboard.php devuelve exclusivamente turno propio abierto/cerrado y nombre de gaveta, cantidad de ventas completadas del operador en día Chile, y solicitudes propias de devolución pendientes (todas las fechas; no anulaciones). No entrega importes ni saldos; no sustituye la validación de venta/turno ni altera el cierre ciego. SQL109 ausente informa solicitudes no disponibles. QA: tests/qa/sales-history.sh y tests/operationsWorkspace.browser.mjs.

## Agenda comercial automática (#129)
Alertas internas del responsable: `GET /quotes/agenda-alerts` (solo lectura, empresa y administrador conectado), `AgendaAlertsIndicator.jsx` en identidad de sesión global. Consulta cada 120 s y al recuperar visibilidad/registrar gestión, sin cron ni envíos a clientes; muestra contador y aviso al aumentar; abre gestiones propias para hoy/atrasadas con `GET /quotes/followups?filter=attention&mine=1`. No es push con aplicación cerrada. Sin SQL nuevo.

`QuoteFollowupsPanel.jsx` mantiene las gestiones manuales y monta `QuoteAgendaReminders.jsx` (`quote-agenda.css`) para `GET /quotes/agenda` en `quotes.php`. Acceso directo «Agenda comercial» en Ventas y clientes (menú lateral y Más móvil), además del acceso desde Cotizar. Regreso al origen desde el detalle; si hay conversión pendiente se retoma antes de abrir otra. Solo administrador de la empresa; consulta de cotizaciones enviadas, aceptadas pendientes de venta y rechazadas; estado comercial independiente de vigencia (tres días corridos en Chile), recuentos por empresa, respuesta, motivo, último contacto y próxima acción existente. Permite iniciar una gestión manual vinculada sin crear tareas ni mensajes automáticamente. Paginación y filtros independientes de las gestiones manuales. Pruebas: `tests/qa/quote-agenda.sh`, `tests/quoteWorkspace.browser.mjs`.

## Gestión comercial manual (#161)

`QuoteFollowupsPanel.jsx` integra formulario y listado; reutiliza `QuoteClientPicker.jsx`. `backend/private/quote_manual_agenda.php` registra rutas de alta, edición y cierre independientes de cotización; SQL112 amplía `quote_followups` y registra revisiones en `quote_followup_edits`. La lectura y rutas antiguas de cotización se conservan; sin SQL112 el alta general permanece desactivada. Historial del cliente y panel operativo incluyen gestiones sin cotización. QA: `tests/qa/manual-agenda.sh` y `tests/quoteWorkspace.browser.mjs`.

## Documentos tributarios: operación, administración y desarrollo (#165)

DtePanel conserva el registro como entrada; navegación diaria: ventas por revisar, guías, consulta contextual y expedientes de emisiones. Borradores y descartados se consultan desde revisión de ventas; DteSaleIssue reutiliza el borrador y conserva revisión fiscal, snapshot y descarte. Preparación manual redundante sin acceso en la navegación; rutas y registros preservados. DteCardPolicyPanel reutilizado con mode=policy para administración y mode=sale con initialSaleId para comprobante contextual; se conservan contratos y controles de incertidumbre. Originales y emisor permanecen administrativos. ProductsPricesPanel monta TaxProductsPanel existente para clasificación masiva, vigencias y auditoría, sin duplicar lógica.

Documentos de desarrollo separados bajo Piloto; la creación manual de NC de ensayo solo está disponible bajo Herramientas técnicas. DteSaleIssue consulta DteSaleTest en readOnly; NC operativa sigue ReturnsPanel/DteReturnCredit y devolución confirmada. Laboratorio, sandbox histórico, guías internas anticipadas y reversión anticipada solo se montan tras confirmar environment=development y production_enabled=false en /dte/config, además de permisos administrativos existentes y flags privados de cada endpoint. No se crean roles técnicos ni habilitaciones nuevas. Los borradores internos no autorizan traslado ni equivalen a DTE52 conciliado. Ensayos de boletas y facturas permite recuperar la preparación manual de originales 33/39 de ventas anteriores bajo el mismo acceso técnico y controles del servidor. El registro de desarrollo permite consultar detalle, XML y todos los intentos de una venta sin preparación. La agrupación de navegación no sustituye permisos backend. QA: tests/dteWorkspace.browser.mjs y regresiones comerciales/dev-tax existentes. Sin SQL ni cambios backend.

## Diagnóstico de estructura (#88)

Actualización PR172: política privada validada por `dbManagerApprovalSettings()` (producción TOTP obligatorio; omisión solo en no-producción aislada declarada) y modo de preparación CLI local, sin habilitar HTTP. El repo tito-db-manager genera el ZIP instalable/vendor con manifest/checksum en Actions y helper privado para Cron/File Manager. Ver docs/db-manager.md y docs/db-manager-agent-handoff.md para estado implementado/pendiente, Mermaid de trazabilidad y candidato SQL113 identificado sin autorización de aplicación. Sin despliegue ni SQL productivo en esta revisión.

Gestor técnico independiente: `backend/private/db_manager.php` registra `/ops/db` únicamente al habilitarse. Runtime del paquete valida `db_manager_principals` privado con identidades `tech:`, hash de token, vencimiento y actividad; no consulta usuarios/empresas del POS. No hay menú comercial ni endpoint de estado POS. `db_manager_gate.php` y `db_manager_runtime.php` conservan mantenimiento y configuración CLI compartida. Sin cambios en tablas de usuarios. QA: backend/tests/db_manager_test.php, tests/qa/db-manager.sh y pruebas de TechnicalAccess/API en el paquete independiente. Instalación requiere nuevo ZIP, enrolamiento técnico y autorización separada. El asistente `/ops/db/setup` solo se registra con `db_manager_setup_enabled=true` y operaciones explícitamente deshabilitadas; requiere origen HTTPS privado, token técnico y grant JSON privado de un uso. QR local, confirmación inmediata y rotación no usan Cron temporales; `hosting.php service` aporta recibo CLI y delega al worker al habilitarse por separado. La política CORS del POS no se aplica al setup (mismo origen estricto). Prueba positiva real: backend/tests/db_manager_setup_integration.php con paquete revisado; no consulta tablas POS ni conecta a BD en enrolamiento.

`backend/private/schema_diagnostics.php` registra GET `/admin/diagnostics/tables` (lista paginada) y `/admin/diagnostics/schema?profile=table&table=nombre` (estructura de cualquier tabla visible), además de `/admin/diagnostics/schema?profile=cash88` en el grupo autenticado de `backend/public/index.php`. Opt-in privado por empresa y administrador; metadatos generales de estructura y comparación acotada de SQL084/085/108, sin registros ni SQL libre. Manifiesto versionado `schema_diagnostics_manifest.php`, salida JSON de solo estructura y cliente HTTPS `scripts/diagnostics/schema_snapshot.py`. No demuestra ejecución histórica ni entrega push, no publica snapshot real automáticamente. Guía: docs/schema-diagnostics.md. QA: backend/tests/schema_diagnostics_test.php y tests/qa/schema-diagnostics.sh con MariaDB desechable. Sin migración nueva.

RT003 QA: `backend/private/advance_commercial_execution.php` ejecuta propuestas
anticipadas sobre SQL 103/104 y stock de bodega, exclusivamente bajo flags
privados QA; `src/AdvanceReversals.jsx` separa guardar de ejecutar.
`dte_sale_test.php` prepara NC de ensayo referida al original y
`customer_returns.php` bloquea reembolso ordinario. `warranties.php` muestra
cantidad devuelta conservando cobertura histórica. Sin nuevas tablas; no habilita
producción, reembolso ni comisión. QA: `tests/qa/dte52-commercial.php`.

RT003 QA reembolso: `backend/private/advance_refund_qa.php` verifica NC de
ensayo conciliada, cobro original, turno y referencia, registra reembolso
idempotente en libro existente; `AdvanceReversals.jsx` recupera ejecución
e historial, `ReturnsPanel.jsx` dirige a QA. Series en
`advance_commercial_execution.php` usan restauración central; garantía y
comisión conservan históricos. Sin nueva migración; producción bloqueada.

## Recuperación automática de contraseñas (#53/PR96)

`PasswordRecoveryHelp.jsx` ofrece solicitud por correo registrado; `PasswordReset.jsx` captura/elimina fragmento y permite confirmar sin login automático. `PasswordSetup.jsx`/passwordSetup.js se reutilizan en UsersPanel/AccountPanel, preservando full_name y permisos. Rutas públicas predefinidas en backend/private/password_recovery.php, registradas aparte del grupo de sesión: POST /auth/password/forgot y /auth/password/reset. SQL113 prepara cola privada con token cifrado para entrega y hash para validación. WorkerCLI privado password_reset_worker.php reutiliza SMTP por empresa probado/habilitado, exige cron; no emite contraseñas ni DTE. Token15min de un uso, rate limits, cuenta/empresa/correo/credencial vigentes y consumo/revocación de sesiones atómicos. Guía/prerrequisitos: docs/password-access-review.md. QA PHP, HTTP/MariaDB con SMTP capturado y navegador: workflow password-recovery.yml. Sin migración ni envíos reales automáticos desde CI.

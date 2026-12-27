# Índice de documentación por procesos

Consolidación del PR #40 sobre main `4f56224e9e2f8432c5d1b073773a853853b82dfb` (27-12-2026).
No es una certificación funcional, ni un contrato API ni un esquema de la base instalada.
Este índice sirve para localizar la documentación mantenida y seleccionar las pruebas; no vuelve a copiar rutas, tablas ni matrices que pueden quedar obsoletas.

## Fuentes y orden de consulta

1. [Mapa de módulos](../../PROJECT_MAP.md) y [protocolo](../../AGENTS.md).
2. [Impacto de BD y QA](../database-impact.md): comprobar SOURCE_COMMIT de los índices generados antes de consultar rutas, CRUD, tablas y casos. [Graphify](../graphify.md) y [GraphSnip](../graphsnip.md) complementan esa lectura.
3. [Catálogo QA versionado](../qa-impact-cases.json): 144 casos candidatos (119 importados del PR #40 y 25 incorporados posteriormente). El catálogo no registra resultados. [Plan funcional integral](../qa-functional-plan.md) y checklist maestro de Notion para plan y aceptación; el plan original contiene referencias históricas a versiones del esquema, no instrucciones de instalación actual.
4. Confirmar código, permisos, guardas, esquema y pruebas del commit objetivo. Notion conserva requisitos del cliente, evidencias y pendientes de aceptación. GitHub conserva la evidencia técnica por commit. No usar datos reales ni activar integraciones por consultar este manual.

## Procesos

Las fichas de destino incluyen fases históricas; leer sus actualizaciones y verificar el código actual antes de ejecutar procedimientos.

| Proceso | Documentos y referencias vigentes para consulta |
|---|---|
| Transferencias múltiples (RT-014) | [Habilitación por empresa](../rt014-company-activation.md), [antecedentes y SQL 100 canónica](../rt014-deployment.md), [conciliación](../bank-reconciliation.md). |
| Cotizaciones | [Ciclo comercial](../quote-workflow.md), [correo y respuesta](../quote-email-response.md), [seguimiento original](../quote-followups.md), [reservas](../quote-reservations.md), [crédito comercial](../quote-commercial-credit.md). Agenda manual actual: [rutas](../../backend/private/quote_manual_agenda.php) y [panel](../../src/QuoteFollowupsPanel.jsx). |
| Ventas POS | [Cliente en POS](../pos-client-create.md), [series](../serial-sales.md), [pagos mixtos](../mixed-payments.md), [revisión de ventas DTE](../pilot-dte-sales-review.md), [comisiones](../rt-002-2a-comision-venta.md). |
| Créditos y cuotas | [Cuotas](../credit-installments.md), [autorizaciones](../credit-approvals.md), [cheques](../credit-cheques.md), [cuentas por cobrar](../commercial-receivables.md). |
| Inventario y series | [Bodegas y vistas](../warehouse-views-ux.md), [traslados](../serial-transfers.md), [trazabilidad](../traceability-unit.md), [reservas](../serial-reservations.md), [etiquetas](../product-labels.md). |
| Compras y recepción XML | [Recepción XML](../receipt-xml-qa.md), [bodegas](../receipt-warehouses.md), [proveedor](../receipt-suppliers.md), [costos](../receipt-costs-117.md). |
| Cajas y movimientos | [Acceso por usuario](../rt-001-acceso-por-usuario.md), [cajas por bodega](../rt-001-cajas-por-bodega.md), [fondo fijo](../rt-001-fondo-fijo.md), [auditoría de fondos](../rt-001-auditoria-fondos.md), [puntos comerciales](../sales-points.md). |
| Garantías y servicio | [Coberturas](../warranty-coverages.md), [servicio](../service-cases.md), [suspensiones](../warranty-review-suspensions.md), [reemplazos](../warranty-replacements.md), [garantías de reparación](../service-repair-warranties.md). |
| Devoluciones y NC | [Evaluación](../return-assessments.md), [autorizaciones](../return-authorizations.md), [series](../serial-returns.md), [NC de devolución](../dte-return-credit.md), [automatización de desarrollo](../development-tax-automation.md). |
| Guías de despacho | [Despacho parcial de cotización](../quote-partial-dispatch.md), [borradores de guía](../dte-dispatch-guide-drafts.md), [RT-003 venta facturada pendiente de entrega](../advance-fulfillment.md), [DTE52 y evidencia](../dte52-validation.md). |
| Facturación electrónica | [Workspace DTE](../dte-workspace.md), [preparación](../dte-sale-preparation.md), [registro](../dte-registry.md), [recuperación](../dte-commercial-recovery.md), [OpenFactura de desarrollo](../openfactura-actions.md). |
| Conciliación bancaria | [Conciliación](../bank-reconciliation.md), [cartolas](../bank-statement-import.md), [tarjetas](../bank-card-settlements.md), [cruce de meses](../bank-cross-month-reconciliation.md). |
| Productos, familias y proveedores | [Catálogo comercial](../../src/ProductsPricesPanel.jsx), [editor e historial](../../src/ProductEditor.jsx), [precios](../product-price-drafts.md), [orígenes](../origin-catalog.md), [contactos](../supplier-contacts.md), [familias](../../backend/private/product_families.php). |
| Empresas, sucursales y usuarios | [Organización](../organization.md), [acceso multiempresa](../business-access.md), [roles](../access-roles.md), [sucursales de usuarios](../user-branches.md). |
| Dashboard gerencial | [Dashboard](../management-dashboard.md), [comisiones mensuales](../commission-monthly-report.md), [resumen financiero](../../src/FinancialSummary.jsx), [movimientos financieros](../../src/FinancialMovements.jsx). |

## Aclaraciones respecto de la primera pasada del PR #40

- RT-014: no existe una prohibición global permanente; el servidor permite exclusivamente una empresa habilitada expresamente y por defecto está cerrado. Consultar `bankTransferOperationalEnabled(int $biz)` en [bank_transfers.php](../../backend/private/bank_transfers.php); la guía de habilitación por empresa sustituye la descripción antigua del flag en el documento histórico de SQL 100. No ejecutar ni configurar nada por esta revisión.
- RT-011: efectivo+transferencia y efectivo+tarjeta al contado CLP tienen habilitaciones de QA independientes por empresa, con referencia bancaria/tarjeta cuando corresponde. El guard general y el pie mixto siguen cerrados. [Código](../../backend/private/mixed_payments.php). No confundir vista previa, QA y cobro operativo.
- RT-003: venta facturada antes de entregar no es despacho parcial de cotización ni retiro en otra sucursal. Los guards de despacho anticipado y emisión comercial de guía siguen cerrados; los planes de reversión no habilitan ejecución. [Despacho](../../backend/private/advance_dispatches.php), [guía](../../backend/private/dte_guide_emission.php), [reversas](../../backend/private/advance_reversals.php). DTE52 cuenta con evidencia de laboratorio, no autorización de traslado real. PR #39 queda como referencia, no candidato a fusión directa.
- Productos/precios: un precio vigente por empresa, no por bodega; inventario conserva su contexto de bodegas y stock. El precio de catálogo no se modifica por recepción de un documento de compra. El IVA/costo de adquisición y el margen se interpretan conforme a [costos de recepción](../receipt-costs-117.md), no como nuevo precio de venta.
- DTE: conservar la separación operación/administración/laboratorio del #166 y los controles compactos del #72. El selector de proveedor descrito por el caso histórico DTE-05 depende del #39, no debe darse por integrado ni aprobado por esta revisión. No se habilita emisión real.
- Accesos: los PR #95 y #96 no están incorporados a la base revisada; no describir sus cambios como vigentes. Mantener sus decisiones y validaciones independientes.

## Archivo histórico y QA

La primera pasada de las 15 fichas y su matriz de 64 casos funcionales + 55 UI se conserva íntegra en el [commit original del PR #40](https://github.com/titocepeda31/tito_trazabilidad/tree/710ea9789f0974b53cdb6652614d36ee073c3fab/docs/procesos). La [matriz original](https://github.com/titocepeda31/tito_trazabilidad/blob/710ea9789f0974b53cdb6652614d36ee073c3fab/docs/procesos/matriz-qa.md) incluye los pasos de reproducción y antecedentes de CI; no ejecutar sin reconciliar contra el catálogo y código actuales. El catálogo mantiene todos los 119 identificadores originales; no crear otra copia editable de sus estados. El origen se fija al commit histórico para no depender de una rama mutable.

Esta consolidación es documental; no modifica reglas operativas, migraciones ni casos QA. La ejecución funcional y la aceptación autenticada siguen en sus tareas existentes.

# Catálogo QA (referencia, sin estados de ejecución)

Candidatos de regresión, no pruebas ejecutadas ni cobertura demostrada. Verificar código, matriz vigente y permisos; ausencia de casos no implica seguridad. P0: revisar antes de marcha blanca; sandbox: nunca emitir DTE reales.

Fuente: docs/mapa-procesos/docs/procesos/matriz-qa.md
Blob: bbf219ff6eb9cb765545906b557b2aecbdf9175d

## ACC-01 — Accesos

P0: Login válido e inválido

## ACC-02 — Accesos

P0: Usuario desactivado y sesión expirada

## ACC-03 — Accesos

P0: Rol restringido rechaza operación

## ACC-04 — Accesos

P0: Aislamiento entre empresas

## ACC-05 — Accesos

P0: Login POS sin emparejamiento obligatorio RT001

## ACC-RECOVERY-96 — Recuperación automática por correo

P0: Cuenta activa con correo registrado: cola cifrada/SMTP, enlace15min de un uso, consumo atómico, revocación sesiones, origen fijo, no enumeración y usuarios/permisos conservados

## BAN-01 — Conciliación

P1: Importación preview y commit sin duplicados

## BAN-02 — Conciliación

P1: Conciliar monto y sentido exactos

## BAN-03 — Conciliación

P1: Liquidación tarjeta bruto menos comisión

## BAN-04 — Conciliación

P1: Reversa libera vínculo sin borrar historial

## CAJ-01 — Cajas

P0: Abrir con fondo autorizado; reportar diferencia, bloquear apertura pendiente y resolver sin modificar dinero

## CAJ-02 — Cajas

P0: Venta efectivo aumenta caja y tarjeta no

## CAJ-03 — Cajas

P0: Retiro sin fondos rechazado

## CAJ-04 — Cajas

P0: Cierre con diferencia y motivo

## CAJ-05 — Cajas

P0: Administrador rectifica recuento de cierre con motivo y confirmación; conserva cierre original, caja ciega, movimientos e historial; bloquea otro actor/empresa, revisión obsoleta y doble envío.

## CAT-01 — Catálogo

P1: Alta y edición auditada

## CAT-02 — Catálogo

P1: Importación idempotente

## CAT-03 — Catálogo

P1: Familia duplicada rechazada

## CAT-04 — Catálogo

P1: Asignación de familia de otra empresa rechazada

## CAT-159 — Productos y precios

P0: Catálogo empresa con stock cero y cursor, gestión sin modal, precio único y auditoría CLP/UF, hoja de vida compartida, stock por bodega y operaciones históricas inalteradas; permisos/aislamiento y retorno contextual. Recepción #117 conserva precio y auditoría comercial; costo histórico y desglose independientes. Catálogo administrativo muestra última recepción, costo efectivo unitario, venta neta/final y margen referencial CLP; no inventa costos ni impuestos, UF sin margen comparable.

## COM-01 — Compras XML

P0: Preview sin persistencia

## COM-02 — Compras XML

P0: Recepción XML incrementa stock una vez

## COM-03 — Compras XML

P0: Rechazar folio duplicado o RUT incompatible

## COM-04 — Compras XML

P0: Recepción manual y series

## COM-COST-117 — Recepciones y costos

P1: Base, IVA y bruto manual/XML, costo recuperable/no recuperable, margen referencial solo con base comparable, descuentos XML, redondeo, idempotencia, aislamiento y precio vigente inalterado; histórico sin reinterpretar; hoja de vida y catálogo #159 conservan snapshot y precio.

## COMMISSION-RETURNS — Comisiones

P0: Reporte mensual informativo: devolución monetaria proporcional al snapshot del vendedor original, redondeo acumulado, anulación solo saldo, crédito y empresa aislados; QA anticipado y reparaciones excluidos.

## COT-01 — Cotizaciones

P0: Crear y editar cotización con neto/IVA/total

## COT-02 — Cotizaciones

P0: Reservar y cancelar series

## COT-03 — Cotizaciones

P0: Convertir una sola vez a venta

## COT-04 — Cotizaciones

P0: Vencimiento y liberación de reserva

## COT-05 — Cotizaciones

P0: Enviar cotización vigente por correo con transporte simulado; sugerir correo vigente del cliente o campo vacío, permitir otro destinatario válido sin modificar ficha ni snapshot; auditar destino real; vista no altera estado; aceptar o rechazar con token válido, impedir repetición y acceso indebido

## COT-06 — Cotizaciones

P0: Historial compartido/paginado por empresa, alerta de caja cerrada y retorno; comisión del autor al convertir con A/B/admin; sin duplicados ni movimientos ante bloqueo. Crédito/anticipos/reservas conservan autorización administrativa.

## COT-123 — Cotizaciones y pagos

P0: Conversión contado/mixto con piloto existente, crédito interno pie único/cuotas/autorización individual, suma y referencias únicas, idempotencia, comisión original y caja operador sin duplicados.

## COT-129 — Agenda comercial

P0: Seguimiento automático de cotizaciones enviadas sin respuesta y próximas a vencer/vencidas; día Chile y umbral tres días; filtros, paginación, separación de gestiones manuales, permisos/empresa y lectura sin efectos. Acceso directo administrativo y regreso desde el detalle.

## COT-161 — Agenda comercial

P0: Crear contacto o tarea sin cotización o vinculada a cliente, editar con revisión auditada, cerrar con resultado, idempotencia, permisos y empresa; continuidad SQL023 y migración SQL112.

## COT-UI-130 — Cotizaciones UI

UI: Escritorio aprovecha ancho: columnas de conversión/seguimiento y acciones de envío manual, móvil apilado y sin desbordamiento; un único correo editable en Detalle y Envío y aceptación conserva destino y pestaña, se oculta al imprimir y no aparece para vendedor. Menú retráctil; sin cambios funcionales de pagos/crédito.

## CRE-01 — Créditos

P0: Crear crédito con pie y cuotas; vendedor con crédito simple sin pie/calendario y autorización individual, sin cobro

## CRE-02 — Créditos

P0: Abono parcial y total

## CRE-03 — Créditos

P0: Calendario y mora correctos

## CRE-04 — Créditos

P0: Rechazar sobrepago y reversar ajuste según reglas

## CRE-144 — Cobranza

P0: Referencia de transferencia obligatoria, normalizada y única por empresa entre orígenes; concurrencia entre cuentas, reintento exacto, permisos y libro diario, sin duplicar venta, inventario ni caja; otros medios opcionales.

## DASH-01 — Dashboard

P1: Totales coinciden con ventas completas

## DASH-02 — Dashboard

P1: Ranking familias y productos

## DASH-03 — Dashboard

P1: Utilidad con costo XML conocido

## DASH-04 — Dashboard

P1: Costo desconocido no inventa utilidad

## DASH-05 — Dashboard

P1: Períodos Chile y aislamiento

## DBM-INTEGRATION — Gestor privado de migraciones

P0: Deshabilitado por defecto; identidades técnicas independientes con hash, vencimiento y revocación; rechazo de tokens POS; sin menú comercial; mantenimiento bloquea conexiones de negocio aun si se retira habilitación; sin consultas de usuarios/empresas POS y sin cambios comerciales en QA; conexión desde el array privado config.php con claves DB_* o db_*, aliases coherentes, puerto válido y sin exponer valores; entorno explícito y booleanos estrictos, TOTP obligatorio en producción, omisión solo en no-producción aislada y setup técnico protegido con grant privado temporal de un uso, HTTPS/origen exacto, CSRF/replay/rate limit, QR local/manual160bits, confirmación inmediata, expiración/cierre, rotación, sin Cron temporales ni autenticación POS

## DEV-01 — Devoluciones y NC

P1: Devolución parcial con stock correcto

## DEV-02 — Devoluciones y NC

P1: Reembolso confirmado una sola vez

## DEV-03 — Devoluciones y NC

P1: Borrador NC vinculado al original

## DEV-04 — Devoluciones y NC

P1: Rechazar devolución superior a venta

## DTE-01 — Facturación

sandbox: Revisión tributaria y totales

## DTE-02 — Facturación

sandbox: Preview sin transmisión

## DTE-03 — Facturación

sandbox: Importar XML original sin duplicar venta

## DTE-04 — Facturación

sandbox: Emisión comercial bloqueada

## DTE-05 — Facturación

sandbox: Selector OpenFactura en PR39: valor desconocido rechazado

## DTE-ACTIONS-SANDBOX — OpenFactura Actions

sandbox: Ejecución manual/main, host fijo, conexión, 33/39/52/61 y plazo30/60, XML/PDF, diario previo al POST, recuperación GET-only y corte ante incertidumbre sin filtrar secretos; comandos exactos del propietario en issue97 y dispatch fijo en main, sin interpolación de shell; perfil público explícito y perfil privado sin fallback de Secrets; continuar prefijo confirmado de suite sin duplicar folios, NC referencia original y GET PDF acotado sin reintentar POST; Totales boleta sin TasaIVA según SII y modo independiente sin emitir39 ni importar boleta incierta

## DTE-AUTO-DEV — Facturación

sandbox: Venta y devolución confirmadas inician solo desarrollo; permisos/empresa, fuente registrada, una reserva por origen, sin reenvío incierto ni repetición comercial; oficial bloqueado; vendedor estándar emite33/39 solo en venta propia, consulta archivos propios y no obtiene NC ni permisos administrativos; permisos de devolución/aprobación/anulación independientes, no autoaprobación, NC sucesivas acumuladas y anulación de saldo restante

## DTE-UI-165 — Documentos tributarios: navegación

UI: Operación, administración y desarrollo separados; borradores y tarjeta contextuales; NC y originales 33/39 de ensayo técnicos; historial de intentos y XML sin emisión; impuestos en catálogo; escritorio y móvil sin escrituras ni emisión

## DTE52-SCHEMA-COMMERCIAL — Guías

sandbox: Fechas en Transporte, límites60/8, XSD estructural, guía-factura referenciada sin doble stock y entrega anticipada parcial/final solo QA explícita, saldo esperado, reintento sin doble salida y guía interna referenciada

## GAR-01 — Garantías

P1: Cobertura generada al vender

## GAR-02 — Garantías

P1: Suspensión y reanudación sin doble conteo

## GAR-03 — Garantías

P1: Caso de servicio y eventos

## GAR-04 — Garantías

P1: Cambio de serie conserva historial

## GAR-UI-132 — Garantías

UI: Garantías:1920x1080,1366x768,390x844, menú expandido/contraído, formularios/checkboxes y cero escrituras.

## GUI-01 — Guías

sandbox: Preview y borrador sin emisión

## GUI-02 — Guías

sandbox: Descarte de borrador

## GUI-03 — Guías

sandbox: Bloqueo de emisión real

## GUI-04 — Guías

sandbox: Despacho anticipado bloqueado en main

## GUI-LOG-RELEASE — Guías

sandbox: Guía 52 conserva origen/destino físico, series y valoración; exige logística y no transmite

## INF-CONTEXT-QA-138 — Contexto y resúmenes de QA

P1: Paquetes de símbolos completos sin repeticiones ni mezcla de commits, medidos contra respuestas ya optimizadas e índice compacto. Resumen Actions de SHA exacto con fallos/pendientes/no ejecutados, sin logs ni falsos aprobados; workflow_run con código confiable y permisos de lectura.

## INF-GRAPHSNIP-138 — Infraestructura de contexto

P1: Staging rastreado y permitido; sin secretos/symlinks; commits y hashes vigentes; consultas offline de Clientes/Cotizaciones, cobertura explícita y límite de 2500 tokens; medición reproducible byte a byte sin editar módulos comerciales. No equivale a QA funcional del POS. Optimización dirigida sin nombres esperados como oráculo; originales contados completos; siete funciones recuperadas y sin regresiones de tokens frente al mismo pack de control.

## INV-01 — Inventario

P0: Traslado conserva stock global

## INV-02 — Inventario

P0: Ajuste negativo no invade reserva

## INV-03 — Inventario

P0: Serie única y trazabilidad

## INV-04 — Inventario

P0: Rollback ante fallo intermedio

## MAIL-01 — Configuración de correo

P0: Configuración SMTP cifrada por empresa, prueba al administrador, activación posterior, envío de cotización y revisión de enlace; sin credenciales en respuestas

## OPS-UI-134 — Auditoría visual operativa

UI: 1920x1080,1366x768,390x844 y menú expandido/contraído: pantallas prioritarias sin desbordamiento de página, controles proporcionados, formularios de servicio/DTE en columnas, arqueo ancho, importes legibles; cero escrituras ni red externa.

## POS-01 — Ventas POS

P0: Venta contado con stock y caja correctos

## POS-02 — Ventas POS

P0: Venta serializada con cliente

## POS-03 — Ventas POS

P0: Rechazar stock insuficiente y serie repetida

## POS-04 — Ventas POS

P0: Reintento UUID no duplica venta

## POS-05 — Ventas POS

P0: Pago mixto según habilitación

## QA-UI-001 — UI-001

UI: No se muestran esperado, faltante, sobrante ni indicador de cuadre antes de confirmar.

## QA-UI-002 — UI-001

UI: Se acepta cada conteo válido sin exigir explicación según diferencia; no se revela el resultado antes de confirmar.

## QA-UI-003 — UI-001

UI: Los endpoints de caja no exponen conciliación de turnos abiertos; cajero tampoco recibe diferencias tras cerrar; retiros no devuelven saldo esperado. Identificar cualquier fuga indirecta como fallo.

## QA-UI-004 — UI-001

UI: Solo administrador de la empresa consulta esperado, diferencia, movimientos y PDF de turnos cerrados; etiquetas Caja cuadrada, Faltante o Sobrante correctas; acceso ajeno no autorizado rechazado.

## QA-UI-005 — UI-001

UI: Se conservan contado, esperado, diferencia, observaciones, usuario y fecha; no se duplica cierre ni se altera el resultado; recuperación verificable sin repetir efectos.

## QA-UI-006 — UI-001

UI: Se conserva fórmula contable, permisos de operaciones y persistencia; no hay regresiones ni migración SQL requerida.

## QA-UI-007 — UI-002

UI: Billetes y monedas separados, filas legibles, campos utilizables, sin solapamiento ni desbordamiento horizontal del formulario.

## QA-UI-008 — UI-002

UI: Subtotales y total correctos; cambio de método no arrastra conteo anterior; cero explícito aceptado; entradas inválidas o fuera de límite no producen cierre ni cambios persistentes.

## QA-UI-009 — UI-002

UI: Controles accesibles, cancelación sin cierre, confirmación clara, estados de carga y bloqueo de acciones duplicadas.

## QA-UI-010 — UI-002

UI: Compilación y pruebas sin errores; evidencias por caso antes de fusionar; ningún caso se aprueba únicamente por CI.

## QA-UI-011 — UI-003

UI: Referencias opcionales en la vista previa; con montos válidos y exactos se habilita Validar distribución (sin cobrar), la API acepta el plan y devuelve referencia nula al omitirla.

## QA-UI-012 — UI-003

UI: Se conservan normalización y rechazo de referencias bancarias inválidas/duplicadas cuando se informan; montos inválidos o distribución no exacta no se validan.

## QA-UI-013 — UI-003

UI: Resumen directamente debajo del total, visible y sin repetirlo: pendiente $20.000, $0 con montos coincidentes, o exceso $20.000; pagos y crédito directo se recalculan. No confunde coincidencia con venta registrada.

## QA-UI-014 — UI-003

UI: Vista previa de cuotas acepta referencias vacías y conserva validaciones de suma, fechas y permisos. No se registra deuda, pago ni autorización real.

## QA-UI-015 — UI-003

UI: La respuesta de vista previa mantiene preview_only=true y sale_enabled=false; sin cambios persistentes; no se habilita RT-011 ni se relajan reglas de referencias de cobros reales.

## QA-UI-016 — UI-003

UI: Resumen legible y adaptable sin alterar distribución general del POS; registros de evidencia en los tres tamaños y pruebas técnicas sin errores.

## QA-UI-017 — UI-004

UI: Sugerencias pertinentes y acotadas; el campo guarda el ID seleccionado, no el texto libre; limpieza y estado vacío correctos.

## QA-UI-018 — UI-004

UI: Navegación y foco utilizables; escritura no se confunde con proveedor válido; no se envía un ID obsoleto ni se crea un proveedor por error.

## QA-UI-019 — UI-004

UI: Se conserva borrador y proveedor seleccionado; reglas de XML/manual y validación de proveedor activo permanecen sin modificaciones.

## QA-UI-020 — UI-005

UI: Nueva recepción abre por defecto; solo una sección visible a la vez; botones legibles, estado activo claro y sin tener que desplazarse a otra función.

## QA-UI-021 — UI-005

UI: Coincidencias correctas sobre registros cargados, fechas inclusivas, registros heredados accesibles, rango invertido señalizado, filtros limpios recuperan listado. Límite de 100 explícito.

## QA-UI-022 — UI-005

UI: Costos originales de líneas, cantidades, fechas y totales no se alteran; filtros y resultados conservados al alternar; el cambio de criterio elimina resultados previos; límite de 100 informado.

## QA-UI-023 — UI-005

UI: Borrador y revisión conservados; aviso de pendiente accesible; confirmación/reintento comerciales mantienen las reglas de stock e idempotencia sin repetir efectos.

## QA-UI-024 — UI-006

UI: Se conserva la información histórica y los importes almacenados; el detalle es de solo lectura y aparece dentro del módulo sin modal.

## QA-UI-025 — UI-006

UI: Datos legibles sin desplazamiento horizontal en el detalle; regreso conserva filtros y recupera foco; sin datos cruzados ni pérdida de lista ante error.

## QA-UI-026 — UI-006

UI: Compilación y pruebas sin errores; evidencia por caso y tamaño; ninguna API, esquema ni regla de recepción se modifica.

## QA-UI-027 — UI-007

UI: La pestaña activa se subraya; se respeta visibilidad por rol y la acción Ir a vender permanece separada.

## QA-UI-028 — UI-007

UI: Se conserva el destino de cada sección, y el formulario de alta mantiene su navegación original.

## QA-UI-029 — UI-007

UI: Se muestran los datos de la sección correspondiente; el indicador activo queda visible.

## QA-UI-030 — UI-007

UI: Dos grupos consistentes; una sección actual marcada por grupo; Nuevo borrador y Facturar venta son acciones separadas y respetan bloqueos.

## QA-UI-031 — UI-007

UI: Conserva comportamiento y avisos previos, sin inicios de operaciones al cambiar pestaña.

## QA-UI-032 — UI-007

UI: Se marca la vista actual y conserva las consultas y bloqueos.

## QA-UI-033 — UI-007

UI: Cada sección consulta sus registros existentes, sin cambiar unidad ni perder el indicador.

## QA-UI-034 — UI-007

UI: Las consultas y exportaciones mantienen sus controles originales.

## QA-UI-035 — UI-007

UI: La sección activa corresponde a su contenido, sin modificar registros.

## QA-UI-036 — UI-007

UI: Se conserva la navegación y sus estados deshabilitados durante carga.

## QA-UI-037 — UI-007

UI: El estilo es idéntico al resto; se conservan borradores, foco al volver y permisos.

## QA-UI-038 — UI-007

UI: Sin desbordar la página; pestaña visible y con foco distinguible; acciones y filtros no se confunden con navegación; botones deshabilitados conservan su estado.

## QA-UI-039 — UI-008

UI: Campos alineados, etiqueta breve, limpieza restaura valores.

## QA-UI-040 — UI-008

UI: Consulta y resultados conservados; campos compactos.

## QA-UI-041 — UI-008

UI: Resultados y paginación sin regresión.

## QA-UI-042 — UI-008

UI: Botón de limpieza distinguible y valores restaurados.

## QA-UI-043 — UI-008

UI: Consultas originales y acciones conservadas.

## QA-UI-044 — UI-008

UI: Sin pérdida de controles ni desbordamiento.

## QA-UI-045 — UI-008

UI: Campos compactos en PC, adaptación táctil, foco y sugerencias visibles.

## QA-UI-046 — UI-009

UI: Selecciones y parámetros existentes conservados; resultados correspondientes a los filtros aplicados.

## QA-UI-047 — UI-009

UI: Se restaura el listado inicial sin filtros; acciones accesibles y campos sin desbordamiento; se mantiene consulta inicial por venta.

## QA-UI-048 — UI-010

UI: Búsqueda automática y estado conservan consultas originales; limpieza restaura todos y página 1.

## QA-UI-049 — UI-010

UI: Distribución legible; sin cambios de requisitos, operaciones, bloqueos ni confirmaciones comerciales.

## QA-UI-050 — UI-011

UI: Casilla compacta, foco visible, filtro de saldo conserva parámetro pending y reinicia página 1; totales de empresa no alterados.

## QA-UI-051 — UI-011

UI: Simulación no contabiliza; confirmación bancaria conserva bloqueo antes de marcar y requisitos originales; sin habilitar operaciones ni alterar importes.

## QA-UI-052 — UI-012

UI: Título de módulo arriba, subrayado de sección activa, solo sección elegida visible, filtro legible y sin desbordamiento de página.

## QA-UI-053 — UI-012

UI: Filtros, paginación y detalles conservados; actualización y estados originales; no se ejecutan decisiones al navegar.

## QA-UI-054 — UI-012

UI: Solo administrador tiene Crédito; menú y permisos de descuentos conservados; aviso abre Descuentos; ajustes push solo administrador.

## QA-UI-055 — UI-012

UI: Reglas, API, notificaciones, confirmaciones y resultados comerciales originales; no se generan cobros por aprobar crédito.

## RT003-REVERSAL-QA — Inventario anticipado

sandbox: Reversión QA por entrega y serie exacta, cancelación sin stock físico, NC conciliada, medio original, reembolso de efectivo sin duplicar caja y transferencia visible como egreso, comisión histórica informativa y garantías conservadas

## RT011-UI-RELEASE — Pagos mixtos

P0: Empresa cerrada no pasa a confirmación; borrador/PDF antes de cobrar sin referencia; referencia obligatoria al confirmar; edición/carrito y respuesta tardía invalidan revisión

## RT014-01 — Transferencias múltiples

P0: Distribuir un recibo entre tres deudas; remanente correcto

## RT014-02 — Transferencias múltiples

P0: Rechazar exceso de saldo y duplicado

## RT014-03 — Transferencias múltiples

P0: Revertir aplicación y restaurar deuda

## RT014-04 — Transferencias múltiples

P0: Dos solicitudes concurrentes no duplican aplicación

## SALE-121 — Ventas e historial diario

P0: Hoy Chile, filtros y paginación administrativa completa; cajero sin historial ni agregados, solo última venta del turno abierto; preservar devoluciones y cotizaciones; documento, pago, estado y cobros separados.

## SALE-174 — Ventas y cuadratura

P1: Bodega, cajero, turno y medio aplicados en servidor antes de totales/paginación; abonos históricos distinguen operador y turno receptor, aplicaciones no duplican cobros; separación empresa y cierre ciego.

## SCHEMA-88 — Diagnóstico estructural

P0: Solo administrador/empresa habilitados, estructura de cualquier tabla visible con paginación y perfil SQL084/085/108, metadatos sin registros/defaults, diferencias reales y sin DDL o SQL libre

## UI-CLIENT-HISTORY-139 — Historial comercial de clientes

UI: Inicio en cuentas por cobrar; 16 vistas agrupadas visibles en PC y móvil, navegación conserva destino y selección, paginación, reintento, acceso a cuenta y cuotas, retorno y enlaces del resumen. QA de interfaz con API ficticia, sin mutaciones ni cambios de deuda.

## UI-HEADER-145 — Identidad de sesión y cabecera

UI: Empresa y módulo actual en cabecera; desplegable de avatar y nombre con rol, conexión, actualizar, alertas y cierre de sesión; indicador visible en reposo para alertas existentes, sondeo preservado con panel cerrado. Acciones según permisos PC/móvil, Escape y clic exterior, recuperación y sesión expirada, rol restringido conservado.

## USR-NAME-136 — Usuarios e identidad

P1: Nombre personal: login/me antes y después de SQL110 idempotente; crear/editar sin alterar permisos, contraseña ni sesiones; aislamiento multiempresa; cabecera admin/vendedor/rol personalizado y Nombre pendiente en PC/móvil con menú contraído.

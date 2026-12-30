# RT-003 · Venta facturada y pendiente de despacho
## Alcance confirmado 11-12-2026
Roberto: factura inmediatamente, guía al despachar, inventario no negativo, reserva hasta recibir stock, sin autorización adicional. No exigir compra previa. No confundir venta con entrega. Mantener permisos normales de POS.
## Auditoría de integración actual (main c59d887)
- POST /sales en backend/public/index.php exige stock global y series por unidad y registra salida, pago y comisión en la misma operación. No basta eliminar validación de stock: separar reconocimiento comercial de cumplimiento físico.
- serial_reservations / serial_reservation_items (012,020,021,022) soportan cantidades y saldo, pero serialReservedQuantity suma todo el saldo vigente como reserva física y las rutas de cancelación/despacho actuales no conocen compromisos facturados. No reutilizar directamente el despacho genérico ni dejar expirar una venta facturada. Revisar cada guardia de stock, vistas y mutaciones.
- quote_dispatches (021) vincula cada entrega parcial a una venta distinta (sale_id único). No sirve tal cual para una factura única y múltiples entregas. Mantener comportamiento anterior; distinguir cumplimiento de venta facturada, relación uno a muchos, sin fabricar cotizaciones.
- dte_dispatch_guide_drafts (058) FK a quote_dispatches y unicidad de guía activa por venta; dte_dispatch_guides.php usa líneas completas de venta. dteGuideInvoiceState y flujo 069/070 contemplan guía previa a factura, no factura previa con entregas parciales. Revisar modelo y referencias, recuperación/idempotencia, contrato OpenFactura y requisitos SII antes de habilitar. No emitir documento real con este cambio.
- Recepción existente debe asignar solo unidades recibidas físicamente, en transacción y por empresa/bodega/producto. Factura de compra ingresada antes de recepción no crea stock ficticio.
## Propuesta de reglas
Por línea: cantidad vendida, entregada, asignada físicamente y pendiente sin cobertura. Stock disponible = físico menos reservas ordinarias y asignaciones físicas. Mantener compromisos facturados sin vencimiento; prioridad FIFO entre compromisos como propuesta (no confirmada). Reutilizar identidad/cliente/producto/venta/reserva actuales cuando sea posible; no crear otro maestro. Series reales solo al asignar/despachar según diseño. Cantidades en milésimas, sin stock negativo.
Ejemplo: facturar 4 sin stock -> físico 0, pendientes 4; recibir 10 -> físico 10, asignadas 4, libre 6; entregar 2 -> físico 8, asignadas 2, libre 6; entregar 2 -> físico 6, pendiente 0. No cobrar ni facturar nuevamente al entregar. Pagos, impuestos, costo histórico, comisión, devoluciones y anulación necesitan decisiones y guardas explícitas; no inferir cobro inmediato de factura inmediata.
## Entrega de esta rama
advance_fulfillment.php y advance_fulfillment_test.php: funciones puras de balance, asignación y salida; sin rutas, cambios de tablas ni activación en POS. No es implementación funcional del flujo completo. La integración deberá ser atómica, con bloqueo de empresa, filas, aislamiento y reintentos. Verificar BD real y esquema antes de elegir migración; SQL 088 apartada, no ejecutar. No fusionar ni desplegar.
## Fases de implementación
1. Inventario de rutas/guardas/triggers y esquema real; diseño persistente mínimo compatible, estados de venta facturada y entrega pendiente, manejo emisión incierta. Mantener funcionalidad actual.
2. Registro de venta anticipada desde POS con cliente real, precios, permiso normal y factura (modo demo primero), vínculo a compromiso duradero; sin descuento físico por lo no entregado.
3. Recepción parcial/asignación, disponibilidad, series, lista de despachos pendientes, pruebas concurrencia y reintentos.
4. Guía referenciada a factura original y entrega parcial sin doble venta; validar contrato/tributación, recuperación, anulaciones/devoluciones y costos. Pruebas integradas antes de despliegue.

## Implementación de protección de stock (11-12-2026)
Se reutilizan serial_reservations y serial_reservation_items, sin SQL adicional: marcador propuesto de compromiso anticipado = pending, sale_id vinculado, quote_id NULL, expires_on NULL. advanceReserveRecordedSale es un adaptador interno transaccional, sin ruta ni invocación en POS todavía; verifica venta/cliente real/operador/sin movimientos físicos y solicitud repetida. No usar para reclasificar ventas previas. Las asignaciones se calculan de forma determinista sobre stock actual y reservas vigentes bajo bloqueo, primero reservas físicas ordinarias, después compromisos facturados por ID ascendente (FIFO aprobado por Alejandro); no duplicar cantidades en otra tabla. Al ingresar stock, se recalcula la cobertura automáticamente; solo el excedente se libera. Guardas centrales bloquean salida libre, ajustes y traslados por cantidades comprometidas y permiten a reserva física ordinaria retirar su saldo, no a reserva anticipada desde el flujo viejo. API de existencias añade physical_reserved_locations, uncovered_locations y available_locations, mantiene reserved_locations como demanda total; dashboard separa faltante de inconsistencias de reserva ordinaria. POS verifica stock libre también al escanear y confirmar; reserva facturada no puede convertirse de nuevo ni cancelarse por ruta ordinaria. Anulación y devolución antiguas bloqueadas para compromisos pendientes (no devolver stock ficticio). No se habilita la venta anticipada hasta integrar facturación, pagos, salida/series y guía. No se han probado transacciones MySQL ni todos los movimientos/lecturas; validar regresión, triggers y flujo de caja antes de integrar. No desplegar.

Consulta de reservas anticipadas muestra cobertura por cliente y producto (lectura orientativa; la decisión de salida debe revalidarse bajo bloqueo); interfaz de traslado usa stock libre en lugar del físico. Prueba de copia local del módulo puro y casos de PHPUnit no requeridos: php -l y ejecución directa advance_fulfillment_test.php OK (FIFO, reserva previa, ingreso parcial, fracciones y bloqueo). No equivale a CI ni pruebas MySQL/DOM del repositorio. Pendiente conectar la creación de venta anticipada a POS y facturación, persistencia de entrega/guía y pruebas integradas. No activar ni instalar 088.

## Conexión POS de prueba
Se conecta POST /sales con advanceReserveRecordedSale en la misma transacción que ventas, líneas, caja y comisión. Modalidad explícita deferred_delivery=true, toda la venta queda pendiente (incluye unidades ya disponibles), no exige series ni realiza movimiento físico; protección por bodega y FIFO existente. Se activa exclusivamente por TITO_ADVANCE_SALES_DEV_<business_id>=1 más flags DTE de desarrollo y sin emisión comercial habilitada. Consulta /sales/advance-settings; vendedores estándar, sin autorización adicional por stock; pago contado efectivo/transferencia, RUT real, no crédito ni descuento remoto en esta fase. El hash directo incluye modalidad; reintento devuelve la misma venta/reserva, nunca repite cobro. No iniciar garantía al vender sin entrega. El POS selecciona modo antes de agregar productos y permite ingresar cantidades sin stock; alerta expresa de entrega posterior. Factura tipo 33 de desarrollo con el mecanismo de prueba existente y su fixture (no factura real del cliente), emisión manual por administrador desde resumen/menú DTE; no se declara emitida. dteSaleSnapshot y dteSaleTestBuild impiden boleta para compromiso pendiente. Falta factura comercial real, guías, salida física parcial, garantías y costos al entregar, forma de pago crédito y autorizaciones de descuentos, pruebas integradas; no habilitar en ambiente real. No se agrega SQL. No desplegar.

La modalidad verifica que SQL 080 esté disponible y aplica el límite del emisor sandbox ($1.000.000 CLP). El límite es únicamente de la prueba, no regla comercial definitiva. Los tests de advance_sale_request_test.php cubren modo explícito, cliente, medio de pago, series y no combinar con reserva previa. CI por verificar, no se han realizado pruebas funcionales de BD ni emisión.


## Simulación de entrega parcial (16-12-2026)
El panel existente Reservas y despacho permite preparar cantidades de productos cubiertos por el compromiso. POST /sales/reservations/{id}/advance-dispatch-preview valida empresa, bodega autorizada, venta completada, compromiso pendiente sin cotización, cantidades exactas y cobertura FIFO bajo bloqueo de empresa, reserva y stock. Solo devuelve proyección de existencias y cantidades pendientes, exige enteros para unidades/series e identifica líneas que requerirán selección de series reales. Termina con rollback. No persiste una entrega ni factura/guía, no crea otro cobro ni modifica inventario, costos o garantías. Revalidar todo al construir la futura ruta de confirmación. Sin SQL nueva. PR #24 permanece borrador con base antigua; resolver conflictos con main antes de integrar. Pruebas funcionales aplazadas; CI del cambio por verificar.

### Validación previa de series (solo lectura)

La simulación parcial acepta opcionalmente `serial_numbers` por línea. Si se omiten para un equipo serializado, solo valida cantidades y devuelve `series_validated=false`. Cuando se indican, exige exactamente una serie por unidad, normaliza el listado y verifica bajo bloqueo que cada unidad exista en la empresa, producto y bodega de la entrega con estado `in_stock`. No permite reutilizar la misma unidad ni seleccionar series en productos no serializados. La respuesta diferencia cantidades y series validadas; se revierte la transacción y no se reserva ni descuenta ninguna unidad.

La revisión del borrador POS incluye explícitamente la modalidad de entrega posterior y el tipo de documento previsto. La confirmación física, el historial de entregas, los costos, las garantías y los DTE asociados siguen fuera de la simulación.

## Persistencia preparada del despacho parcial (17-12-2026)

SQL 101 (borrador, **no instalar aún**) propone tres tablas InnoDB: cabecera de entrega, líneas vinculadas a la línea de venta y movimiento físico original, y unidades serializadas de cada entrega. Preflight y verificación independientes en `docs/rt003-sql101-*.sql`. Se debe verificar los tipos reales, tablas, índices y triggers antes de instalar; no se ha ejecutado en MySQL/MariaDB.

El adaptador `advancePersistDispatch` utiliza una transacción y bloqueo de empresa, autoriza la bodega, normaliza las cantidades y series, y aplica idempotencia por empresa + solicitud, vinculada a actor, compromiso, bodega y contenido. Requiere la factura **de prueba** 33 confirmada y XML recuperado. Valida las líneas contra la venta original; revalida cobertura FIFO en la ruta central de stock y concilia series. Registra un movimiento por línea, actualiza los saldos exactos y cierra el compromiso solo al completar todas las cantidades. Un reintento de la entrega devuelve su resultado histórico, incluso si el compromiso se cerró. No duplica venta, DTE, pago ni comisión. El costo neto se registra únicamente si la serie proviene de una recepción XML con costo conocido; para otros orígenes y productos no serializados queda sin determinar (no se inventa un costo).

**La ruta POST de confirmación está cerrada por un interruptor fijo en código.** Instalar la migración o activar las banderas actuales no bastará para activarla. Falta integrar coberturas de garantía con fecha y cantidad específicas de cada entrega (el modelo actual agrupa por línea/serie), guía por entrega y factura original, devoluciones/anulaciones, y QA real de transacciones/concurrencia/triggers. Mientras tanto, los flujos antiguos tampoco podrán revertir una venta con entregas registradas. El panel conserva la simulación; no ofrece confirmación. No fusionar con main ni ejecutar SQL 088/101 todavía.

## Garantías por entrega (17-12-2026)

Se añade SQL 102 en borrador, dependiente de SQL 101. La tabla `advance_warranty_terms` congela las condiciones de las tres coberturas por línea al crear la venta anticipada (sin crear coberturas aún). La venta de prueba exige ambas migraciones; no se completan de forma retrospectiva términos faltantes con políticas actuales. La entrega registra las coberturas específicas en la misma transacción de inventario y series. Las unidades serializadas reciben una cobertura de cada tipo por unidad; los productos sin serie se agrupan por la cantidad realmente entregada y su despacho. Dos entregas de la misma línea tienen ámbitos independientes; una suspensión anotada en una no altera la otra. La consulta de garantías muestra el número, fecha y cantidad de entrega y las fichas por serie conservan sus vinculaciones.

La cobertura legal mantiene la referencia configurada en el sistema desde recepción física. Las coberturas comerciales conservan el evento de inicio de la política pactada (venta, recepción o instalación); instalación y condiciones desconocidas quedan pendientes de evidencia. Las fechas se calculan con la zona America/Santiago. Para las primeras entregas serializadas se registra el cliente histórico original con el hash de la venta, y los reintentos de venta o entrega no replican coberturas. Se bloquea la importación histórica genérica de una venta anticipada.

SQL 102 amplía `sale_warranty_coverages` con ámbito de entrega, cantidad y fecha. El índice único existente se identifica por sus columnas y se sustituye en una sola ALTER que conserva las columnas originales y añade el ámbito (0 para registros antiguos). Los preflight y controles de salida requieren inspección real del índice, columnas, claves foráneas, motores y total histórico. No se ejecutó ninguna migración ni se probó en MySQL; no inferir compatibilidad a partir de CI. La interfaz conserva las ventas normales sin SQL 102. Permanece el bloqueo duro del despacho efectivo: falta integrar guía por entrega, devoluciones/cambios/ajustes y QA de concurrencia y rollback antes de habilitar una marcha blanca. No ejecutar SQL 088/101/102 ni fusionar todavía.

## Anulaciones pendientes y devoluciones por entrega (SQL 103)

Las verificaciones compartidas por Alejandro confirman SQL 101 y 102 en `maderas7_ttrazabilidad`: tablas InnoDB, 12 FK de entregas, 6 columnas de guía, 4 de garantía y su índice. No se modifican estas migraciones. SQL 103 añade únicamente el registro de propuestas internas, no un ledger de reversiones ejecutadas.

En Documentos de desarrollo → Reversión de ventas anticipadas, un administrador puede consultar por ID de venta, elegir cantidades pendientes a cancelar o cantidades efectivamente entregadas a devolver, y seleccionar las series históricas exactas por entrega. El servidor contrasta venta, compromiso y entregas bajo el mismo bloqueo de empresa; rechaza históricos incoherentes y devoluciones ordinarias preexistentes. No utiliza propuestas anteriores como cantidades ejecutadas. La simulación revierte su transacción; el guardado requiere una huella de la simulación vigente, solicitud UUID e idempotencia; el historial verifica integridad antes de mostrar cada propuesta. SQL 103 puede omitirse durante simulación, pero es requisito para guardar.

**No ejecuta** liberación de compromiso, restitución física, cambios de garantía, devolución de dinero, ajuste de comisiones ni NC. El despacho físico permanece bloqueado. Antes de habilitar la reversión efectiva deben existir ledger de cantidades ejecutadas, integración de stock y series, garantías, devolución de dinero y factura/NC originales, con pruebas de transacción. Pendientes QA: acceso cruzado entre empresas, dos entregas del mismo producto, series ajenas o repetidas, anulación parcial, devolución parcial, duplicado de solicitud, saldo que cambia entre simulación y guardado, fallo/rollback y regresión de ventas normales. Validar SQL 103 en copia de BD antes de instalarlo; no fusionar PR 24 hasta revisar.

## SQL 103 y 104 instaladas y validadas (17-12-2026)

Alejandro confirmó los controles de salida en `maderas7_ttrazabilidad`, MariaDB 10.11.20: SQL 103 = 1 tabla InnoDB, 11 columnas, 4 FK y 1 índice único; SQL 104 = 3 tablas InnoDB, 10 FK, 8 índices padre exactos y 5 índices únicos antiduplicado. El preflight de 104 coincidió 8/8 tablas y 25/25 columnas, sin tablas ni índices preexistentes. No volver a ejecutar ni editar las migraciones instaladas. El CI 50109549331 validó el esquema de 104 en MySQL 8.0 y MariaDB 10.11 sobre fixtures aislados.

Integración de lectura: los saldos de propuestas, cobertura FIFO, listado de reservas y confirmación interna de despacho consideran exclusivamente cancelaciones ejecutadas en SQL 104, vinculadas a empresa, venta, compromiso y producto. Se conserva la cantidad vendida original, la cantidad entregada histórica y la devolución física por separado. El cierre se deriva de todas las líneas; un compromiso totalmente cancelado no ocupa stock ni habilita reversión por rutas antiguas. El contexto de reversión reconstruye las ejecuciones en orden, verifica el compromiso y la huella de cabecera, y rechaza inconsistencias, series repetidas y cabeceras sin detalle. Sin SQL 104 completo no se preparan nuevas propuestas ni despachos físicos; las instalaciones sin esa migración conservan la protección de reservas ordinarias. Añadidas pruebas puras de reconstrucción, cierre parcial/total y estados inválidos.

**Pendiente**: escritura transaccional del ledger, devolución física real y conciliación de series con posventa, caja, NC, comisión y garantías. La presencia de devoluciones ordinarias sigue siendo un bloqueo conservador en el contexto de reversión. El despacho efectivo y la ejecución de reversión permanecen deshabilitados; no habilitar por cambios de configuración. Las pruebas puras no sustituyen la QA de transacción con stock real, dobles solicitudes concurrentes, rollback, permisos y DTE. No fusionar todavía el PR #24.


## Estimación comercial de reversión (17-12-2026)
La vista previa separa importes brutos estimados de anulación pendiente y devolución física, usando cantidades originales, subtotales históricos y total de venta conciliado. Distribución proporcional acumulada en pesos enteros con redondeo half-up y aritmética sin overflow; los pesos residuales se asignan al completar cantidades. Las cantidades ya registradas en SQL 104 se consideran exclusivamente como base de la estimación, no como evidencia de reembolso previo. Si no coincide el total de líneas, no se muestra importe. No altera el hash ni el esquema de propuestas existentes; la estimación no queda aprobada ni persistida al guardar. Debe recalcularse y conciliarse con cobros, ajustes previos y documento original antes de cualquier escritura financiera.
Pruebas de cálculo puro, importes límite, redondeo y consulta con datos ficticios en el fixture SQL 104. La ejecución previa 50184489663 aprobó backend y frontend con pruebas de anulaciones y protección de devoluciones. Nuevas pruebas de finanzas pendientes de CI. Sigue bloqueada la ejecución efectiva: falta conciliación de pagos (incluido medio y caja), garantías, comisiones y DTE/NC, prueba de concurrencia y rollback integral. No se modifica ni repite SQL 104, no se fusiona ni despliega.

## Retoma RT-003 (27-12-2026) — despacho explícito de QA y guía 52 interna

Reimplementación dirigida del PR #39 sobre main; no importar el cambio de transporte
DTE antiguo ni abrir las reversiones comerciales. Sin migración nueva: requiere
estructura 101, 102, 104 y pruebas de factura ya existentes (verificar esquema antes
de configurar). Solo administrador estándar y empresa de ensayo explícitamente
habilitada con `TITO_ADVANCE_DISPATCH_QA_<business_id>=1`, además de las banderas
existentes de venta anticipada y DTE de desarrollo; deshabilitado por defecto. No
configurar en hosting compartido ni con datos reales.

1. Desde el POS de ensayo, registrar venta anticipada y recuperar factura 33 de
   desarrollo. Recibir existencias en la misma bodega.
2. Abrir Reservas y despacho, preparar entrega, seleccionar cantidades y series
   reales y validar. La simulación no escribe. La confirmación exige el saldo
   exacto de la última validación; el servidor revalida factura, empresa, bodega,
   FIFO y series dentro de la transacción.
3. Registrar entrega de prueba. Cada solicitud conserva UUID y carga completa
   durante el reintento de una respuesta incierta en la vista abierta. No genera
   segunda venta, cobro ni comisión; registra salida y garantías de esa entrega.
   Si cambia el saldo con otra operación, volver a validar. Tras recargar la
   página, revisar historial antes de iniciar otra solicitud.
4. En Documentos tributarios > Piloto y herramientas técnicas > Guías internas
   anticipadas, elegir la entrega. La vista previa usa líneas de la factura 33
   original, cantidades parciales, referencia y fecha de salida dentro de
   Transporte. Se guarda/recupera JSON interno sin folio oficial, sin envío al
   proveedor ni permiso de transporte. Diferencias tributarias o precios
   unitarios no representables bloquean el borrador.

Pendiente: factura y guía comercial reales, ejecución de cancelación/devolución
con conciliación integral de garantía, reembolso, comisión y NC; confirmar reglas
financieras y QA real antes de abrirlas. No se habilita retiro en una bodega
distinta (requerimiento aparte). La prueba de DB de DTE52 utiliza datos sintéticos
y respuesta de proveedor ficticia; no acredita emisión ni transporte real.

## Reversión efectiva aislada de QA — RT003

- Requiere los flags privados de despacho QA y ventas de desarrollo, además de
  `TITO_ADVANCE_REVERSALS_QA_<empresa>=1`. Solo administrador estándar en
  bodega asignada, y sin emisión comercial habilitada. No activar en marcha
  blanca ni en empresas con datos reales.
- En el panel Reversión de ventas anticipadas, consultar venta, calcular y
  guardar propuesta; seleccionar la confirmación específica de QA y ejecutar.
  Reintentar la misma propuesta si hay respuesta incierta.
- Cancelar pendiente libera reserva sin movimiento físico; devolver entregado
  exige mercadería apta para venta y repone por el servicio de stock existente.
  No se admite reversión con series todavía, ni mezclar cancelación y devolución
  del mismo producto en una sola propuesta. La propuesta desactualizada falla.
- Se registra devolución pendiente y ledger SQL 104 en una única transacción.
  Cualquier error del cálculo de la NC de ensayo revierte todos los cambios.
  La NC de prueba debe referir la factura 33 conciliada; no se invoca proveedor
  al ejecutar. Para una reversión posterior debe conciliarse el XML de la NC
  anterior. No se permite convertir la devolución de QA en NC comercial.
- Se preservan las coberturas originales, mostrando cantidad devuelta y saldo
  entregado para revisión. No se presupone extinción automática de garantía.
- No se devuelve dinero; la ruta ordinaria de reembolso queda bloqueada para
  ventas anticipadas. Comisión histórica y ajuste mensual siguen pendientes:
  no se ha definido mes de ajuste ni prorrateo de devoluciones parciales.
- Reutiliza SQL 103/104 y tablas existentes; no requiere nueva migración.
  Validación: tests/qa/dte52-commercial.php sobre MariaDB desechable, con
  factura/NC de ensayo y mock local; no acredita emisión ni pagos reales.

### Continuación QA: reembolso, series y comisión

En Reversión anticipada, consulta la propuesta ejecutada (puede recuperarse
del historial tras recargar). Emite la NC de ensayo desde Devoluciones y
recupera su XML. Vuelve a la propuesta y consulta NC/reembolso QA. El importe
y medio se obtienen de la venta y su devolución; no se editan. Confirma solo
un registro simulado, en empresa aislada y con turno propio autorizado.

- Efectivo: verifica el ingreso original y saldo de gaveta, registra un
  único egreso vinculado a la devolución. Transferencia: exige referencia
  de cobro original y comprobante de egreso único; no toca efectivo, queda
  disponible como egreso en conciliación bancaria. No ejecuta transferencias.
- Una NC pendiente, XML inconsistente, medio distinto, importe mayor
  al cobro o turno inválido bloquean. Reintento con el mismo medio y
  comprobante recupera resultado, nunca repone stock ni paga otra vez.
- Series: selecciona exclusivamente unidades históricas de esa entrega,
  recibidas y aptas para venta. Se bloquean cambios gratuitos y casos
  técnicos abiertos. Se registra reversa serial y se concilia stock.
- Garantía: cantidad neta entregada y unidad devuelta visibles, sin eliminar
  coberturas; revisión contractual/legal de los derechos sigue pendiente.
- Comisión: estimación acumulada contra el vendedor y comisión originales,
  conservando redondeo y totalidad; no altera el reporte mensual ni registra
  desembolsos. Falta confirmar prorrateo parcial y período de imputación.

El registro ordinario de reembolso permanece bloqueado para anticipos.
No se requiere SQL nueva; las migraciones previas y flags QA son requisitos.
No activar en empresas con datos reales. Pruebas MariaDB desechable en
tests/qa/dte52-commercial.php; no equivalen a emisión ni dinero real.

### Aceptación de interfaz de reversión (datos ficticios)

La regresión `tests/advanceReversal.browser.mjs` monta el componente real
con API simulada: propuesta por serie, guardado, confirmación de ejecución,
bloqueo de reembolso sin NC, efectivo/transferencia, referencia obligatoria,
respuesta incierta y recuperación desde historial sin repetir escrituras.
El botón de consulta del reembolso se oculta si se desactiva el permiso QA.
La prueba de navegador no acredita pagos reales ni sustituye la prueba
transaccional de MariaDB o la aceptación autenticada de Alejandro.

Antes de activar: confirmar la regla de comisión parcial y el mes de ajuste;
no gestionar remuneraciones ni pagos. Mantener coberturas históricas y no
extinguir derechos por defecto. La política de garantías requiere validación
del negocio y normativa aplicable; no se cambia en esta etapa.

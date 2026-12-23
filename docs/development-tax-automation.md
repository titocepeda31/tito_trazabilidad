# Automatización tributaria de desarrollo

Issue #107 / PR #108. Base revisada: main3fb8440, Graphify/database-index con
SOURCE_COMMIT coincidente. Consulta previa de Notion y #97; acceso NC y cantidades
ya integrados en PR105/106. No se duplica ese desarrollo.

## Venta

Administrador o vendedor/cajero estándar, sobre su propia venta: al elegir boleta39 o factura33 y confirmar el resumen comercial,
se registra la venta por la ruta habitual. Después se llama una vez al emisor de
desarrollo. El resumen explica emisor/receptor ficticios e IVA19% supuesto del
ensayo. Sin documento seleccionado, roles personalizados restringidos, crédito, tarjeta,
mixtos o entrega posterior conservan sus flujos y restricciones actuales.
No se amplía la elegibilidad de medios de pago. Los datos tributarios se reconstruyen
en servidor; no se acepta un payload fiscal aportado por el cliente.

## Devolución

La confirmación indica que se solicitará NC de desarrollo si resulta elegible.
Una vez registrada, se consulta su contexto y se recupera el XML del original de
prueba si hace falta; luego se usa el ID de devolución, líneas e importes persistidos.
No hay cantidades simuladas, un nuevo reembolso ni escrituras de stock/caja.
Original comercial, ajuste de crédito, original ausente/no conciliado, cambio,
reparación, nota previa o cualquier restricción del generador conservan su bloqueo.
Se admite una NC por devolución registrada (`return:<id>`), incluidas devoluciones
parciales sucesivas en distintas fechas, con cantidades/importes acumulados del
original. Los registros históricos `note:<sale>` no se modifican: se reconocen por
su snapshot. Una nota simulada o incierta previa requiere conciliación; no reenvío.

## Resultado y recuperación

La ruta `/sales/{id}/dte-test/auto` admite vendedor estándar solo para boleta39 o
factura33 de su venta (sold_by), empresa y contado efectivo/transferencia. La NC requiere devolución autorizada específica;
preview/emisión manual y listados globales siguen exclusivos del administrador.
El vendedor consulta estado/XML/PDF de sus documentos33/39; la pantalla no ofrece
preparar ni reemitir manualmente. Roles personalizados no obtienen permisos nuevos.
Comparte generador,
validadores, transacción/bloqueo por empresa, clave source_key única y reserva
anterior al POST con la emisión manual. Repeticiones recuperan el intento compatible;
reservado o incierto nunca se transmite nuevamente. Otro tipo/devolución devuelve
conflicto. Se mantiene también el bloqueo global de pruebas inciertas.

Los errores fiscales se muestran separados de la confirmación comercial. El resumen
de la venta conserva su estado y ofrece los controles existentes de consulta y PDF.
La devolución muestra el resultado y el registro de la NC cuando corresponde.
No se programa reenvío, polling ni recuperación de emisión al montar la pantalla.
Una recarga tras corte se resuelve consultando los registros existentes.

Los bloqueos previos a reserva se registran en el log PHP existente como
`DTE_AUTO_BLOCKED`, con IDs técnicos y código HTTP, sin payload/credenciales ni
datos de clientes. El intento de emisión sí persiste en SQL080 existente. No se
agrega tabla de bloqueos ni cola: el resultado visual de devolución no es un registro
fiscal persistente. Debe consultarse el log y el contexto si se cierra esa vista.

La ruta manual conserva preview/hash/confirmación para acciones fuera del checkout.
La emisión oficial continúa deshabilitada. Sin cambios de BD, migraciones nuevas,
guías, proveedor, operaciones múltiples, despliegues o emisiones externas.

## Validación

- `tests/developmentEmission.test.js`: boleta/factura, devolución ligada a su ID,
  contexto ajeno, respuesta no desarrollo, timeout e incertidumbre sin retry.
- `tests/qa/dte-auto.sh`: HTTP con roles reales y MariaDB desechable; proveedor
  sustituido solo en checkout CI. Ventas/repeticiones, carreras entre dos procesos,
  boleta/factura, NC total/parcial, origen no elegible, error/timeout e invariantes
  de venta, devoluciones, stock, caja y reembolsos; guard oficial cerrado.
- `tests/developmentReturn.browser.mjs`: ReturnsPanel real, doble clic, una sola confirmación y solicitud de NC, timeout sin perder el resultado comercial, recarga sin reenvío.
- CI técnica general incluye PHP, unitarias, build y regresiones Chromium existentes.
- No confundir mocks aprobados con aceptación de OpenFactura, SII o producción.

Tras una fusión autorizada, verificar regeneración y SOURCE_COMMIT de los dos
índices. En PR se revisan artefactos generados, sin publicar las ramas de main.

## Permiso de vendedor — issue112

Sin nuevas tablas, delegaciones ni migraciones: alcance específico del rol cashier
estándar para sus propias ventas, nunca acceso administrativo. QA HTTP simula proveedor
y verifica boleta/factura propias, repetición sin segundo envío, XML propio, rechazo
de otra venta/empresa y NC/emisión manual, con stock/caja/venta conservados.

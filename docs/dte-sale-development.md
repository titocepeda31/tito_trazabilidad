# OpenFactura de desarrollo desde ventas (080)

## Habilitación
- Solo empresa de pruebas. Ejecutar database/080_dte_sale_test.sql después de respaldar; verificar SELECT final = 1.
- En configuración PHP privada por empresa, conservar clave TITO_OPENFACTURA_DEV_KEY_<id> y ficha TITO_OPENFACTURA_DEV_FIXTURE_<id> autorizadas para desarrollo. La ficha debe indicar test_only:true, emisor con branch_code y receptor con contact. No copiar claves a GitHub, Notion, navegador ni chat.
- Habilitar TITO_OPENFACTURA_DEV_EMIT_<id>=1 y TITO_OPENFACTURA_DEV_SALES_<id>=1 solo en empresa de prueba. Se comprueba organización de la clave contra emisor. API de envío exclusivamente https://dev-api.haulmer.com/v2/dte/document. Producción no cambia.
- Desplegar backend y frontend.

## Prueba funcional
1. Registrar una venta de hoy al contado, efectivo o transferencia. La venta interna sí disminuye stock: usar mercadería de prueba. Para primera prueba, usar un producto a $1.190 y cantidad 2, total $2.380, IVA incluido. No usar ventas comerciales ni datos reales.
2. Ventas > detalle > Preparar factura o boleta > OpenFactura · desarrollo. Seleccionar tipo 33 o 39. Preparar y comprobar montos, emisor/receptor de desarrollo, detalle y total. Confirmar emisión de prueba. No genera original oficial.
3. Recuperar XML y comprobar su conciliación; luego descargar PDF. Ver folio en el registro de prueba de la venta.
4. Desde la misma venta, elegir nota de crédito simulada: cantidad 1 para parcial o Acreditar todo para total. Confirmar vista previa y emisión 61. Referencia original obligatoria con XML conciliado. Para probar las dos opciones, usar dos ventas distintas: primera versión admite una nota por original.
5. Confirmar que la emisión 61 no cambia stock, caja, venta, devolución, crédito ni saldo de cliente. No crear devolución física para emitir la NC de prueba.
6. Ver hoja de vida > DTE de prueba, separado de Documentos de venta. La NC se muestra asociada a la venta; no prueba que cada producto haya sido acreditado.
7. Probar duplicado, RUT/clave incorrectos, cantidades excesivas, redondeos que no concilian y empresa cruzada. Si estado reservado/incierto, no reemitir: requiere soporte. No se ha implementado recuperación automática del nuevo registro.
 
## Alcance
33, 39, 61; venta CLP al contado, precios brutos, productos de prueba afectos al 19% por hipótesis explícita (sin modificar clasificación fiscal oficial), máximo $1.000.000 y 80 líneas, una NC parcial o total por original. No se envían datos del cliente real; nombres de producto de prueba se prefijan PRUEBA. No se registran devoluciones ni reembolsos para notas. Verificación local no sustituye contrato real con proveedor. Pruebas automáticas no invocan OpenFactura; pendiente prueba autenticada y base real.

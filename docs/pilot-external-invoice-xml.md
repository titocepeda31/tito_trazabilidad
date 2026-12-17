# Piloto: registrar facturas emitidas fuera de Tito

Este flujo no emite, timbra, ni envía DTE al SII: permite vincular una factura emitida por otro sistema a una venta ya registrada en Tito. La aceptación del SII y firma no se verifican automáticamente.

## Prerrequisitos de desarrollo

- Esquema existente 052 y dependencias DTE ya instaladas; no se agrega migración.
- Perfil tributario emisor, cliente con RUT y datos tributarios, y clasificación de IVA versionada de productos.
- Venta completada, borrador de factura 33/34, revisión fiscal conciliada. No duplicar ventas, pagos ni documentos.
- Solo datos de prueba en esta etapa; no emitir documentos reales durante pruebas.

## Flujo en pantalla

1. Registrar venta y seleccionar la venta desde Ventas o Documentos tributarios.
2. Preparar borrador del tipo que corresponda y registrar revisión tributaria conciliada.
3. En «Registrar documento ya emitido fuera de Tito», cargar última revisión tributaria y seleccionar XML de factura externa.
4. Revisar folio, RUT, fecha, totales y líneas. Confirmar únicamente si se trata de un documento externo ya emitido y efectivamente corresponde a la venta; el registro no verifica autenticidad.
5. En «Documentos originales registrados», consultar y descargar el XML archivado. Mantener su verificación pendiente hasta comprobar evidencia autorizada. No volver a emitir desde Tito.

## Alcance inicial

Facturas 33/34 de caso simple CLP, de la misma fecha de venta y con cantidades, precios, nombres, forma de pago y totales coincidentes. Crédito solo cuenta fija íntegramente pendiente y vencimiento coincidente; sin plan/cuotas, saldo parcialmente pagado ni pagos mixtos. Rechazar referencias, ajustes especiales o globales, moneda alternativa e impuestos adicionales. Otras situaciones se deben revisar por separado.

El archivo se conserva con bytes originales y SHA-256 dentro de original_json; el origen se registra como externo. La operación no emite una factura ni altera inventario, cuenta, caja o venta.

## Aceptación pendiente (antes de producción)

- Usar factura de ensayo representativa, con permisos sobre empresa/receptor, sin enviar documentos al SII.
- Confirmar previsualización no persistente, coincidencias, XML original descargable y huella, rechazo de discrepancias, XML múltiple, descuentos especiales, tipo distinto, fecha distinta, venta ajena y folio duplicado.
- Reintentar exactamente la misma solicitud tras respuesta incierta; verificar que no duplica original, venta ni importe.
- Probar factura exenta, crédito simple y límites no soportados. Verificar el listado y estado de verificación pendiente.
- Confirmar que el módulo no envía a proveedor ni modifica stock, pagos o saldos. Activación y validación de emisión oficial son un alcance distinto.

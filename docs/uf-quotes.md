# Cotizaciones comerciales CLP/UF (041)
## Instalación
1. Respaldo de MySQL. No realizar operaciones durante la migración. Actualizar backend de esta versión primero (es compatible con 040; continúa bloqueando UF legacy).
2. Importar database/041_quote_commercial_versions.sql en phpMyAdmin. El SQL instala dos protecciones antes de quitar solamente tito_uf_catalog_block_quote_item. Mantiene trigger de venta y de precio del 040. Comprobar protecciones_instaladas=4. Si falla, no repetir a ciegas ni retirar triggers.
3. Actualizar frontend/reiniciar sesión. GET /currency/settings anuncia quote_commercial_enabled solo cuando 041 está completo; hasta entonces solo se cotiza CLP legacy.
## Operación
En Cotizaciones > Nueva cotización elegir unidad habilitada, agregar productos de cualquiera de las dos unidades. Si es UF o contiene producto UF, revisar importes; servidor calcula con UF almacenada de hoy, no con precio CLP de referencia del catálogo. Confirmación incluye hash de la vista previa y se recalcula bajo bloqueo; ante cambio de tasa/precio hay que revisar de nuevo. Registro, historial y detalle son persistentes. Se conserva fecha, tasa, unidad, líneas, precio de lista original, versión, subtotales y totales. No cambia el stock.
CLP acordado significa precio en CLP fijo; UF acordada significa importe en UF fijo y pesos referenciales a la fecha indicada. El cálculo redondea el precio unitario CLP al peso y el equivalente UF a seis decimales, luego cada subtotal y suma; por ello pequeñas diferencias de equivalencia son posibles. Política de liquidación a definir/validar antes de venta. PDF/correo y detalle muestran moneda principal y referencia.
El borrador comercial puede editarse mediante nueva revisión explícita de importes del día, conservando versiones previas; no cambia su unidad. Cotizaciones ya enviadas/aceptadas no se reprecian. No habilita descuentos, reservas, anticipos, conversiones, crédito ni DTE de las comerciales. CLP tradicional conserva comportamiento. Las cotizaciones históricas no se migran.
## Pruebas pendientes
- SQL 041 en cPanel, cuatro triggers; fallo parcial; disponibilidad 040 sin migración; aislamiento empresa.
- 15 UF y 35000 CLP en misma cotización; probar CLP y UF; comprobar valores, PDF, correo, editar y consultar versión, cambio de UF/precio entre revisión y guardado, reintento, expiración de token con tasa existente.
- Rechazo de UF en rutas CLP directas, venta/reserva/anticipo bloqueados, cotización CLP previa y conversión tradicional sin cambios.
- No considerar ventas UF operativas. Verificar la política de conversiones y descuentos antes de quitar protecciones.

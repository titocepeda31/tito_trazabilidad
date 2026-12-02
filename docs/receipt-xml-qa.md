# Recepción de mercadería mediante XML (SQL 079)
 
## Prueba funcional inicial
1. Confirmar las dos tablas nuevas con el SELECT final de 079.
2. Utilizar una empresa de prueba cuyo RUT coincida con RUTRecep y un proveedor activo chileno cuyo RUT coincida con RUTEmisor. No modificar el RUT de una empresa comercial para una prueba.
3. Abrir Ingreso de mercadería > Importar factura XML. Cargar una factura de ejemplo 33 o 34, con un único DTE y unidades UN/KG/LT compatibles.
4. Verificar que la vista previa no escribe stock ni crea productos. Comparar folio, cantidades, costo neto e IVA.
5. Confirmar las equivalencias de catálogo. Los productos nuevos que requieren serie deben crearse antes con control de serie activo. Para no serializados indicar precio de venta explícito.
6. Preparar recepción completa, seleccionar bodega, completar series y confirmar recepción física. Comprobar cantidades y costos, XML conservado y equivalencias en historial.
7. Volver a cargar la misma factura: debe bloquearse incluso si cambia el formato del XML. Probar también otro receptor, proveedor inexistente, unidad incompatible, códigos conflictivos y una referencia a guía de despacho.
8. Cargar otra factura del mismo proveedor con los mismos códigos; verificar sugerencias aprendidas. Probar fallo de confirmación sin duplicar stock.
 
## Alcance
Factura 33/34, 512 KiB, 80 líneas, una recepción completa, costos unitarios netos enteros CLP. Los casos de impuestos especiales, ajustes globales, guías referenciadas, recepciones parciales y XML con varios DTE requieren tratamiento posterior. No certifica firma ni aceptación del SII. No incorpora aún consulta automática OpenFactura. La migración 079 fue reportada instalada por el usuario; comprobar tablas y pruebas funcionales después del despliegue. No modificar los datos existentes para preparar una demostración.

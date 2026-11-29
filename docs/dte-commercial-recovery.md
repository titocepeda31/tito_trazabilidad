# Recuperación de intentos comerciales inciertos

SQL 063 crea dte_commercial_queries (historial por empresa, intento, actor, página, resultado, HTTP y evidencia sanitizada). No modifica ni libera intentos al instalar.

GET /dte/commercial-attempts/{id}/queries muestra las últimas 20 consultas. POST en la misma ruta busca por página en POST /v2/dte/document/issued (consulta, no emisión), filtrando tipo, fecha y RUT receptor históricos. Valida organización y huella de la solicitud. Compara tipo, receptor, fecha, montos y token exacto. Solo un intento uncertain con coincidencia de token en la página y folio no vinculado a otro intento/original puede pasar a provider_confirmed, dentro de transacción. Después se requiere conciliación XML de la etapa 062. Los estados reserved y rejected_review no se promueven automáticamente. Sin token, sin coincidencias, errores o conflictos, se mantiene el bloqueo y se informa al administrador. No se exponen tokens ni datos ajenos en respuesta o historial; no hay reintento de emisión.

Interfaz: Buscar documento en OpenFactura desde venta o registro central, candidatos, paginación, historial y actualización tras recuperación. No equivale a aceptación SII.

Fuente: https://docsapi-openfactura.haulmer.com/ (POST/document/issued, token y paginación hasta 30 documentos).

Pendientes: flujo administrativo de resolución con evidencia verificable del proveedor cuando falta token, rechazo definitivo, guardas de mutaciones comerciales concurrentes, pruebas de contrato real, paginación y conflictos entre páginas, permisos, concurrencia, transacción e integración. No liberar intento por ausencia de coincidencias ni por coincidencia de monto/fecha/receptor. Emisión oficial deshabilitada. Pruebas diferidas; rama sin merge ni despliegue manual.

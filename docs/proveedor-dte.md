# Proveedor de facturación del POS

El servidor de la API lee `TITO_DTE_PROVIDER`. Si la variable no está definida, usa `openfactura`. Es el único adaptador instalado. Un valor vacío o desconocido detiene la operación con HTTP 503 antes de cualquier conexión. La selección es global para la instancia de la API. Mantener las credenciales existentes de cada empresa en el servidor.

La selección no activa emisión comercial. El borrador de guía de entrega anticipada se conserva como vista previa. No hay intercambio de archivos con otro facturador.

## Para incorporar otro proveedor

1. Implementar el contrato de transporte, traducir las solicitudes y respuestas, y aislar sus credenciales. Registrar la implementación en la API. No recibir clases, URL ni secretos del navegador.
2. Validar autenticación, folios, referencias, estados, XML, PDF, errores y reintentos con el entorno de pruebas del nuevo proveedor. No reenviar automáticamente un documento tras un fallo.
3. Antes de cambiar, asociar los intentos históricos a su proveedor original y conciliar los pendientes. Conservar el acceso histórico y no mezclar las credenciales.
4. Solo después de validar el adaptador y la compatibilidad de los datos, cambiar la configuración del servidor. No modificar ventas, inventario, caja ni la interfaz del POS para seleccionar proveedor.

## Verificación de esta versión

Ejecutar `bash scripts/check-backend.sh`. La prueba de transporte comprueba la selección, el rechazo de proveedores desconocidos y el bloqueo comercial sin tráfico externo.

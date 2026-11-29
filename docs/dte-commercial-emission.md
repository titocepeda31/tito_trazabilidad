# Emisión comercial de facturas y boletas — etapa de desarrollo

SQL 061 crea dte_commercial_attempts, con una única reserva por empresa/venta y por borrador, UUID de idempotencia único y folio fiscal único. Guarda payload exacto enviado, SHA-256, actor, revisión, identidad, importe, estado, HTTP y código de proveedor. No guarda claves en BD ni expone tokens en navegador. No ejecuta emisión al instalar.

POST /dte/documents/{id}/emit reconstruye y valida la revisión vigente y la huella de la solicitud, verifica organización y empresa, reserva en transacción antes de llamar al proveedor, solicita solamente FOLIO y recibe TOKEN/FOLIO. No reenvía automáticamente; un nuevo llamado para una venta con intento retorna el registro existente. Los estados son reserved, provider_confirmed (no aceptación SII), uncertain y rejected_review (error de validación con revisión requerida). Una respuesta ambigua no autoriza reemitir. El contrato de OpenFactura documenta vigencia de 24 h para Idempotency-Key: https://docsapi-openfactura.haulmer.com/. No hay liberación automática del intento ni reintento fuera de esa ventana.

GET /sales/{id}/dte-emission y contexto dte-preparation exponen intento y estado, y registro DTE incorpora folio confirmado sin duplicar borrador. El flujo de venta muestra botón Emitir documento oficial bloqueado. dteOriginalGuard impide preparar otro, descartar o declarar manualmente un original mientras haya intento.

## Bloqueo de liberación
dteCommercialEmissionEnabled retorna false de forma incondicional en esta versión; no basta una variable de entorno para activar la transmisión. No se realizó emisión. Antes de abrir: implementar reconciliación por token y folio, cotejar XML completo con payload histórico, consolidar original con origen proveedor compatible con SQL 052 y relaciones NC/ND, proteger mutaciones comerciales concurrentes (devoluciones, anulaciones, cobros y ajustes relevantes), resolver intentos sin token con evidencia administrativa y una ruta controlada de rechazo definitivo; revisar guardas, contrato real, permisos, SII, retención, multiempresa, concurrencia, fallos de DB y red. Integrar estados y acceso a recuperación desde detalle. No declarar listo para producción sin pruebas.

## Instalación
Archivo database/061_dte_commercial_attempts.sql. Aplicar después de 060 con respaldo, cuando se coordine el despliegue de la rama. No requiere aplicar ahora para continuar desarrollando. La tabla no contiene datos de prueba. Pruebas funcionales diferidas al cierre por decisión del usuario.

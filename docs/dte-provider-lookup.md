# Consulta por folio en OpenFactura

GET /dte/provider/lookup?type=33&folio=123 consulta el estado del documento emitido por la empresa autenticada. Solo administrador; el RUT se obtiene de business_profiles.tax_id y se coteja con GET /v2/dte/organization. Configuración privada por empresa: TITO_OPENFACTURA_PROD_KEY_<business_id> y TITO_OPENFACTURA_PROD_READ_<business_id>=1. No se habilita emisión ni se usa clave de desarrollo como respaldo.

GET /dte/sandbox/lookup?type=33&folio=123 usa exclusivamente la clave DEV existente y exige que el folio esté confirmado en dte_sandbox_attempts de la empresa activa. No permite explorar documentos de terceros con credenciales sandbox compartidas. Intentos inciertos conservan recuperación anterior.

Se utiliza GET /v2/dte/document/{rut}/{type}/{folio}/status. Tipos permitidos 33,34,39,41,52,56,61. El proveedor informa aceptado, pendiente, rechazado o aceptado con reparo. Se distinguen respuestas no reconocidas, HTTP 404, autorización, límite y comunicación. No se guardan estados automáticamente ni se interpreta un 404 como permiso para reemitir. No se modifican registros comerciales. Sin SQL nuevo.

Contrato: https://docsapi-openfactura.haulmer.com/ (GET/document/{rut}/{type}/{document-number}/{value}).

## Pruebas finales pendientes
- Confirmar respuesta real y normalización de cada estado (incluido folio string).
- Credenciales, aislamiento multiempresa, organización no coincidente, folio inexistente, error HTTP, timeout y sandbox sin intento confirmado.
- Comprobar acceso directo desde documento registrado y formulario independiente.
- Verificar que ninguna consulta emita ni actualice ventas, stock o cobranza.
- Implementar recuperación comercial PDF/XML y persistencia de evidencias en etapa posterior.

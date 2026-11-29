# Recuperación de archivos comerciales DTE

Desde el registro tributario, abrir Consultar proveedor o ingresar tipo y folio en Consultar en OpenFactura. Tras una respuesta de estado reconocida (o respuesta no reconocida de un folio consultado), se habilitan Visualizar PDF, Descargar PDF y Descargar XML. La impresión se realiza desde el PDF original descargado.

GET /dte/provider/files/{xml|pdf}?type=33&folio=123. Solo admin de empresa activa, con clave de producción privada y TITO_OPENFACTURA_PROD_READ_<business_id>=1. Se coteja RUT de organización con ficha de empresa en cada solicitud. Solo GET a host fijo; no usa credencial de pruebas. Descarga XML primero, preserva bytes ISO-8859-1 y verifica un DTE único con emisor, tipo y folio coincidentes; sin DTD ni entidades externas. Para PDF, después recupera representación por mismo identificador y verifica formato. Archivos hasta 2 MiB, SHA-256 y tamaño cotejados en navegador; respuesta privada sin caché. Visualización con PDF.js local, sin evaluación de código ni anotaciones interactivas. No verifica firma XML ni concordancia visual del PDF. No certifica aceptación SII.

No hay migración SQL ni persistencia comercial en esta etapa: recuperación bajo demanda, sin vincular automáticamente el archivo a una venta ni alterar registros. El almacenamiento privado permanente y envío comercial por correo se mantienen como funcionalidades pendientes. Sandbox conserva su flujo aislado. Emisión productiva permanece deshabilitada.

Referencia: https://docsapi-openfactura.haulmer.com/ (GET/document/{rut}/{type}/{document-number}/{value}).

## Pruebas diferidas al cierre
- XML real ISO-8859-1 y PDF por cada tipo DTE; PDF de múltiples páginas y descarga en móvil.
- Rechazar XML malformado, DTD, emisor/folio/tipo incorrecto, varios DTE, bytes excedidos, PDF incorrecto y huella discrepante.
- Credencial faltante, empresa diferente, errores HTTP, cuota, respuesta inesperada; comprobar no exposición de claves ni archivos.
- Verificar build frontend y disponibilidad del visor PDF.js; ningún cambio de inventario, venta, cobro o emisión.

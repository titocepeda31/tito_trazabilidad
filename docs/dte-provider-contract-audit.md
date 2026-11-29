# Auditoría del contrato OpenFactura — 29-11-2026

Fuente revisada: https://docsapi-openfactura.haulmer.com/ (documentación pública; historial incluye cambios del 14-10-2026). Comparación estática, no ejecución del servicio.

- Coinciden destinos separados de producción y desarrollo, endpoint POST /v2/dte/document, cabecera apikey e Idempotency-Key, consulta POST /v2/dte/document/issued con filtros y paginación 30, GET /v2/dte/document/{rut}/{type}/{folio}/{status|xml|pdf}. XML base64 conserva codificación original.
- Idempotencia del proveedor dura 24 horas y error OF-06 puede devolver token original. No se debe interpretar como ausencia de emisión. Mantener estado incierto y recuperar mediante búsqueda/cotejo. No reintentar automáticamente ni generar otra clave para resolver incertidumbre. Pendiente mecanismo específico de reenvío de misma solicitud dentro de ventana, con margen de seguridad y prueba autorizada.
- Cambios: dteProviderResponseToken conserva token de respuesta sin elegir entre tokens contradictorios; emisión comercial rechaza éxito con campo error, no clasifica como rechazo revisable respuesta con token ambiguo; consulta de estado y archivos rechazan respuestas contradictorias. Regresión dte_provider_contract_test.php. El formato exacto del token dentro de OF-06 requiere comprobarse con respuesta real de desarrollo; los alias son defensivos.
- Factura: documentación marca Contacto en receptor; fixture actual omite este campo y CdgSIISucur de los ejemplos públicos. Validar y completar configuración privada de prueba sin inventar valores ni cambiar payloads históricos.
- Boletas: verificar formato específico del emisor, medios de pago, identidad receptor y umbral 135 UF; no confirmar valores de códigos a partir de tabla genérica.
- Guías: verificar campos incorporados en octubre, orden/estructura Transporte, plazos y XML; notas 56/61 verificar referencias y montos. No se validaron ejemplos completos por tipo ni reglas tributarias vigentes.
- Límites publicados: 3 consultas/segundo y 100/minuto; revisar control coordinado de 429 y evitar ráfagas. No asumir ventana de idempotencia local indefinida.
- PDF y XML: recuperar por folio, cotejar identidad y conservar bytes; no equivale a firma válida o aceptación SII. Desarrollo utiliza CAF simulado. 
- CI del commit 26b5a4e pendiente al registrar. No se emitió documento, consultó API autenticada, modificó claves ni desplegó. Sin SQL nuevo. Emisión oficial, asociación administrativa y reemisión efectiva continúan bloqueadas.

# Bandeja de ventas por revisar (piloto)

Documentos tributarios → Ventas por revisar. El centro gerencial de pendientes también abre esta bandeja; el detalle de venta abre su preparación tributaria directamente.

La consulta es de solo lectura y distingue las ventas vigentes de la empresa que no tienen original comercial local. Incluye ventas sin borrador, con borrador, con historial de intentos y tarjetas con comprobante externo/voucher o evidencia por revisar. No es una lista de infracciones tributarias ni prueba que deba emitirse un nuevo DTE. No omite históricas por fecha; filtros opcionales de venta y fecha Chile, 25 por página.

La desaparición de la lista significa que se registró un original comercial (o se dejó de tener una venta vigente), no que el SII lo aceptó. Para consultar documentos y su verificación usa el registro comercial. Las pruebas de desarrollo no se consideran originales comerciales. Un intento previo o comprobante externo requiere revisión antes de preparar otro documento.

Sin nueva SQL: utiliza tablas existentes. Si faltan fuentes, expresa que la revisión no está disponible. Solo administradores pueden consultar. No modifica ventas, stock, caja, cobranza ni emite DTE.

## Pruebas pendientes del servidor de desarrollo
- Ventas vigentes sin/con borrador, anuladas, con original 33/34/39/41, con prueba DEV, con intento incierto/anterior y tarjeta externa/voucher/sin evidencia: revisar estados y exclusiones.
- Búsqueda por número, filtros de fecha Chile, paginación con 26+ filas, rango inválido, sesiones sin permisos y dos empresas. Confirmar que la consulta no hace escrituras.
- Navegar desde dashboard, abrir revisión y volver al registro de una venta. Registrar XML externo de ensayo con el flujo ya existente, verificar que deja la bandeja sin cambiar stock/caja/cobranza.
- No usar documentos fiscales reales durante la aceptación de desarrollo; emisión oficial sigue deshabilitada.

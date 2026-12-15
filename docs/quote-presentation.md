# RT-020 — Presentación de cotizaciones

La ficha de empresa de Organización suministra nombre comercial, razón social, RUT, dirección, ciudad, correo y teléfono. El autor original y la revisión provienen de la cotización. Los valores acordados se conservan; el IVA puede ser referencial cuando no consta la afectación histórica.

## Configuración opcional sin SQL
La API obtiene únicamente los valores de la empresa autenticada, desde variables del entorno PHP del servidor (no del frontend ni de solicitudes del usuario):
- TITO_QUOTE_PRESENTATION_<business_id>: objeto JSON con bank (holder, rut, bank, account_type, account_number, email) y conditions.
- TITO_QUOTE_LOGO_<business_id>: data URI de PNG o JPEG, hasta 75 KB decodificados y 1200 x 1200 px. No se aceptan URL externas ni SVG.

Los datos son opcionales. Si faltan campos esenciales de transferencia se omite toda la sección bancaria. No configurar números de cuenta de ejemplo en producción; verificar autorización del titular y cuenta receptora antes de publicar. La configuración es de servidor, no editable en interfaz y no versionada por cotización: una reimpresión usa identidad y condiciones actuales. No se alteran precios, autor, revisión ni documentos tributarios. No se incluyen secretos bancarios.

## Validación antes del piloto
1. Configurar identidad y, si se autorizan, logo y datos de transferencia de la empresa de prueba.
2. Comprobar vista, PDF compartido y correo: mismos importes, estado, revisión y datos de cliente, neto/IVA/total, CLP/UF y descuentos.
3. Verificar cotización extensa, páginas, texto largo, logo ausente y cuenta incompleta; verificar aislamiento entre empresas.
4. Confirmar impresión y descarga en escritorio y móvil; no enviar correo ni WhatsApp automáticamente.

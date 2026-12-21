# Cotizaciones: correo y respuesta del cliente

- SQL 106 agrega historial de entrega y respuesta, sin modificar tablas previas. Ejecutar solo con autorización y respaldo.
- Variables privadas por empresa: `TITO_QUOTE_MAIL_ENABLED_<id>=1`, `TITO_QUOTE_MAIL_FROM_<id>` (remitente autorizado), `TITO_QUOTE_PUBLIC_URL_<id>` (URL HTTPS del frontend, sin query ni fragmento). Requiere transporte PHP mail operativo y dominio remitente autorizado. No registrar credenciales.
- El destinatario proviene del correo histórico de la cotización. El email contiene detalle en CLP y enlace personal; la descarga y envío manual de PDF se mantienen. El transporte local puede aceptar sin garantía de entrega. Un intento por revisión; ante fallo o resultado incierto revisar el historial antes de reabrir y crear una nueva revisión. Sin reenvío automático.
- El enlace no cambia estados al abrirse; exige respuesta explícita, motivo si rechaza, token aleatorio de 256 bits guardado como hash y revisión vigente. El cliente no inicia sesión; quien posee el enlace puede responder, por eso no se debe compartir. Los eventos `customer_link` distinguen respuesta de cliente, con actor interno responsable por FK existente.
- QA: `tests/qa/quote-mail.sh` en MariaDB temporal, captura mail sin red ni cliente real. Pendiente prueba de entrega y navegador en instalación autorizada.

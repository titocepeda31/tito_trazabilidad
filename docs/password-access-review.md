# Accesos y recuperación automática — PR96 / #53

Revisión actualizada desde main4f56224. Conserva el generador local de contraseñas y límites vigentes12–72bytes, confirmación, gestores y espacios. Preserva nombre completo y permisos de crédito/devolución añadidos después de la rama original. El PR ahora implementa recuperación automática, incluido el único administrador, mediante el correo registrado de cuentas activas. No cambia roles ni permite elegir otro destinatario.

## Flujo de usuario

1. En login, «¿Olvidaste tu contraseña?» solicita el correo registrado. Respuesta202 uniforme para cuenta desconocida, inactiva, empresa suspendida, correo no configurado, cooldown o solicitud aceptada. No se revela si existe la cuenta.
2. La API limita solicitudes por IP y dirección, y por cuenta bajo bloqueo. Solo se puede crear un máximo de3 solicitudes por hora/cuenta, separadas60segundos. No se cambia la contraseña al pedir el enlace.
3. El worker privado envía un enlace HTTPS con un token aleatorio de32bytes. Se usa el SMTP de la empresa configurado, probado y habilitado (SQL107 y clave privada existente). No se usa el Host de la petición, ni un callback/URL aportado por el solicitante. TITO_PASSWORD_RESET_PUBLIC_URL, si se configura, debe ser raíz HTTPS y pertenecer a allowed_origins; valor predeterminado https://titotrazabilidad.vercel.app.
4. El enlace vence15minutos después de solicitarlo. Fragmento `#password-reset=…`, no query: se elimina del historial al abrir el formulario. No se guarda en sessionStorage/localStorage, no se consume con un GET y no inicia sesión automáticamente.
5. Tras confirmar y guardar una nueva contraseña, la transacción comprueba cuenta/empresa activas, correo sin cambios, credencial original, envío confirmado, vigencia y ausencia de uso/revocación. Actualiza el hash, invalida todos los enlaces de esa cuenta y revoca todas sus sesiones. Dos confirmaciones concurrentes solo pueden completar un cambio.
6. Si el enlace venció o ya se usó, se puede solicitar otro desde la misma pantalla. No se necesita intervención del administrador ni del responsable técnico en el flujo normal.

## Contratos y almacenamiento

- POST `/auth/password/forgot`, cuerpo `{email}`. Público, no autenticado, no SQL ni destinatarios adicionales.
- POST `/auth/password/reset`, cuerpo `{token,password}`. Público, autorizado por posesión de un token de propósito exclusivo. No usa tokens de sesión/cotización ni los devuelve en API.
- SQL113 añade password_reset_tokens; no modifica usuarios/sesiones al instalarse. Se prepara y prueba dos veces solo en QA; no aplicar al negocio sin respaldo y autorización.
- La tabla guarda solo hash del token de validación y huella de la credencial vigente. Para el envío asíncrono conserva temporalmente el token cifrado en delivery_box, mediante el cifrado existente con clave derivada por empresa y propósito. Ese contenido se elimina al enviar/fallar/vencer. Nunca guarda contraseña nueva ni token en claro.
- Un enlace se vuelve inválido al cambiar/restablecer la contraseña por cualquier vía, cambiar el correo, desactivar cuenta/empresa, vencer o consumirse. Restablecer una cuenta no cambia cuentas de otra empresa.
- Envío fuera de la respuesta pública: evita una diferencia de tiempo grande por conexión SMTP en función de la existencia del correo. No se afirma tiempo constante para las consultas locales. Los fallos de infraestructura se registran sin direcciones, credenciales o enlaces.
- Worker único por host mediante flock. Reserva el trabajo antes de contactar SMTP; un estado sending abandonado no se reenvía automáticamente para evitar duplicaciones inciertas. Se puede pedir un nuevo enlace al terminar el cooldown. SMTP aceptado no demuestra que el proveedor haya depositado el correo en inbox.
- Limpieza: borra ciphertext vencido y elimina solicitudes expiradas hace más de7días, solo de la tabla privada de recuperación. Nunca borra usuarios, ventas o datos comerciales.

## Puesta en marcha (una vez)

1. Respaldar y aplicar SQL113 después de107. Backend, frontend y worker corresponden al mismo despliegue; no exponer el flujo como operativo antes de completar los requisitos.
2. SMTP por empresa en Correo electrónico: guardar, probar al correo del administrador y habilitar. Se reutiliza TITO_MAIL_CONFIG_KEY; no crear ni solicitar claves en chat ni incluirlas en cliente/Git. Sin esa configuración no se promete envío automático.
3. El despliegue PHP actual incluye password_recovery.php y password_reset_worker.php en private; el worker no está expuesto por HTTP. Requiere PHP8.3, PDO MySQL, mbstring, cURL SMTP/SMTPS y sodium como el correo existente.
4. Programar cada minuto en cPanel, desde la raíz pública (ver comando corregido en la sección Operación del Cron), la ejecución de `/opt/cpanel/ea-php83/root/usr/bin/php /home/maderas7/tito-trazabilidad-privado/api/private/password_reset_worker.php`, con salida a un log privado en runtime (solo conteos/errores genéricos). Programar cron es necesario: el PR no lo instala en el hosting ni afirma que ya exista.
5. Validar envío a una cuenta de prueba autorizada, abrir enlace, cambiar, reintentar/repetir/expirar y comprobar cierre de sesiones. No usar correos ni cuentas reales en QA automatizada. Un correo registrado incorrectamente requiere corrección administrativa; no se envía a direcciones alternativas introducidas en recuperación.

## Operación del Cron de recuperación de contraseña (cPanel)

**Registro del 30-12-2026:** el responsable confirma haber actualizado el backend y creado este Cron permanente, antes inexistente. SQL113 fue autorizada y su tabla se verificó por DB Manager (12 columnas, dos claves foráneas y restricciones/índices previstos). El estado final del ledger y la restauración del respaldo no se han certificado. El responsable confirma que el Cron se actualizó tras corregir su ruta de ejecución; entrega SMTP y restablecimiento real pendientes de prueba.

Frecuencia: cada minuto (`* * * * *`). En cPanel, configurar la frecuencia por separado y colocar solo el comando en el campo Command:

```bash
cd /home/maderas7/public_html && /opt/cpanel/ea-php83/root/usr/bin/php /home/maderas7/tito-trazabilidad-privado/api/private/password_reset_worker.php >> /home/maderas7/tito-trazabilidad-privado/api/runtime/password-reset-worker.log 2>&1
```

- Cuando un usuario solicita recuperar el acceso, la API añade una solicitud a `password_reset_tokens`; el Cron ejecuta el worker CLI privado, que procesa hasta 20 solicitudes vigentes por ejecución y envía los enlaces por el SMTP autorizado de cada empresa. No cambia contraseñas por sí mismo: el usuario debe completar el formulario de recuperación.
- Si no hay solicitudes, no envía correos. El bloqueo `password-reset-worker.lock` evita ejecuciones simultáneas en el mismo host. El worker limpia tokens cifrados vencidos y elimina solicitudes expiradas hace más de siete días, exclusivamente en la tabla de recuperación.
- Es independiente del Cron del DB Manager, que gestiona migraciones. Mantener una sola tarea por worker; no añadir otra en cada despliegue.
- Registro privado: `api/runtime/password-reset-worker.log`. La salida normal contiene contadores JSON `processed` y `sent`; ambos en cero no bastan para demostrar conectividad o entrega. `password_recovery worker_unavailable` indica fallo genérico. Revisar permisos y rotación/crecimiento del log, sin registrar tokens, direcciones ni enlaces.
- Si se elimina o detiene el Cron, las solicitudes pueden quedar sin envío y vencer después de 15 minutos; no se afectan ventas, inventario ni sesiones existentes por detenerlo.
- Dependencias: SQL107 y SQL113, SMTP configurado, probado y habilitado por empresa, backend y URL pública autorizada. Validar con una cuenta de prueba: solicitud, entrega, enlace, cambio de contraseña, rechazo de reutilización y cierre de sesiones. No certificar producción solo por haber creado la tarea.

### Incidencia de ruta y solución (30-12-2026)

Síntoma: el Cron arrancaba cada minuto, pero el log repetía `password_recovery worker_unavailable`; el usuario no recibió los primeros enlaces. Al anteponer `cd /home/maderas7/public_html &&`, el responsable confirmó que se actualizó correctamente. La entrega SMTP y el cambio de contraseña aún requieren evidencia funcional.

Hipótesis respaldada por revisión estática: `dbManagerGuardConnection()` en `backend/private/db_manager_gate.php` calcula la raíz con `realpath($_SERVER['DOCUMENT_ROOT'] ?? '/nonexistent')`. En CLI, DOCUMENT_ROOT puede ser vacío y resolver el directorio de trabajo, confundiendo la raíz del usuario cPanel con la raíz pública. El gate rechaza el estado privado situado debajo de esa ruta. Se corrige el directorio de trabajo del Cron sin deshabilitar el guard, cambiar permisos ni mover archivos privados. La excepción concreta no fue registrada; no se certifica la causa interna exacta. Pendiente robustecer el cálculo de raíz CLI en código si se elimina la dependencia del cwd.

### Traslado a otro servidor

No copiar las rutas absolutas de la cuenta actual sin adaptarlas. Identificar y verificar en el nuevo hosting:

| Concepto | Servidor actual | Nuevo servidor |
| --- | --- | --- |
| Raíz pública real | `/home/maderas7/public_html` | `PUBLIC_ROOT` |
| Directorio privado de API | `/home/maderas7/tito-trazabilidad-privado/api` | `API_PRIVATE_ROOT` |
| PHP CLI (8.3 o posterior) | `/opt/cpanel/ea-php83/root/usr/bin/php` | `PHP_CLI` |
| Runtime y log | `API_PRIVATE_ROOT/runtime/password-reset-worker.log` | Ruta privada, escribible por el usuario de PHP |

Plantilla del comando (sustituir las tres variables por rutas absolutas verificadas, no pegar literalmente):

```bash
cd "PUBLIC_ROOT" && "PHP_CLI" "API_PRIVATE_ROOT/private/password_reset_worker.php" >> "API_PRIVATE_ROOT/runtime/password-reset-worker.log" 2>&1
```

- Mantener la API privada, los logs, respaldos y el estado del DB Manager fuera de la raíz pública. Actualizar también `db_manager_public_root`, la ruta de autoload del paquete y el comando del Cron permanente del Manager, por separado; no desactivar controles para adaptarse al nuevo hosting.
- Confirmar la base de destino, migraciones y permisos de usuario, conservar las claves privadas necesarias (sin copiarlas a Git/Notion), validar SMTP y adaptar URL pública de recuperación/allowed_origins si cambia el dominio.
- Crear una única tarea cada minuto en destino; coordinar el apagado del worker anterior durante el traspaso para evitar envíos duplicados. Comprobar diagnóstico, envío y restablecimiento con cuenta de prueba antes de cerrar el servidor anterior. Verificar restauración de respaldo en entorno aislado.

## Pruebas y límites

- Generador/UTF8: tests/passwordSetup.test.js. Política existente conservada; esta entrega no evalúa ni cambia la política general de contraseñas/MFA.
- Navegador: tests/passwordRecovery.browser.mjs y fixture real de componentes. PC/móvil, correo, hash eliminado, confirmación, resultado genérico, doble clic, enlace inválido y retorno al login sin sesión automática; alta conserva full_name y permisos iniciales. Se retira la aserción histórica del modal de Inventario reemplazado por el catálogo.
- PHP unidad: origenHTTPS aprobado y contrato de cola. No envía correos.
- HTTP/MariaDB: tests/qa/password-recovery.sh con proveedor SMTP capturado localmente, SQL113idempotente, administrador y cajero, respuesta uniforme, deduplicación, tokens de propósito propio, expiración/repetición/concurrencia, cierre de sesiones, invalidez tras reset administrativo, fallo SMTP y datos comerciales inalterados.
- main se incorporó sin descartar cambios recientes; CI se verifica para el SHA exacto. No se reutilizan resultados de la rama antigua. No hay emisión tributaria, migraciones ni correo real en esta implementación/QA. El despliegue y SMTP real deben verificarse por separado.

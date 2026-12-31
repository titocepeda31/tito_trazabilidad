## Actualización #3: asistente TOTP sin Cron temporales

Paquete requerido: `ee82a55fa686d1d3316d8fc7fe14dbb6fe436fc0` ([PR4](https://github.com/titocepeda31/tito-db-manager/pull/4)), actualizado sobre main con PR1/PR2 integrados. [Guía vigente](https://github.com/titocepeda31/tito-db-manager/blob/ee82a55fa686d1d3316d8fc7fe14dbb6fe436fc0/docs/setup-wizard.md). Sustituye las instrucciones antiguas de provision/enable por Cron; no rehace la instalación ni el motor. El ZIP88d2742 instalado no incluye este cambio.

Mantener `db_manager_enabled=false`; activar únicamente `db_manager_setup_enabled=true`, `db_manager_setup_origin` (origen HTTPS exacto de API, sin ruta/slash final) y `db_manager_setup_grant_file` (JSON privado0600 fuera de público). Abrir `/tito-trazabilidad-api/ops/db/setup`, escribir identidad/token técnico y generar propuesta de autorización local. Guardar el JSON de hash/actor/operación/15min una sola vez mediante Administrador de archivos; canjear y confirmar QR/manual de32Base32 inmediatamente, sin sincronizar Cron. Rotar semilla expuesta; no compartir capturas. Factores confirmados se conservan en modo Alta. Rotación reemplaza solo tras confirmar e invalida aprobaciones del factor anterior. Grant/sesión se consumen, expiran y cierran; nonce y rate limit impiden CSRF/repetición. La pantalla genérica no concede autoridad. Al terminar, apagar bandera de setup y retirar grant privado.

Un solo Cron permanente `hosting.php service --config=/RUTA_PRIVADA/private/db_manager_runtime.php` registra estado CLI mientras operaciones estén deshabilitadas y después delega al worker existente en un proceso separado. No crear Cron temporales. Diagnóstico verifica web, paquete y alcance de esquema; recibo CLI sin validar todavía aparece pendiente. Binario de respaldo disponible no significa restauración certificada. Enrolamiento no conecta a MySQL; diagnóstico sí consulta metadatos. Respaldos/restauración solo en ensayo aislado antes de autorización productiva. El asistente no escribe config.php, configura Cron, habilita operaciones ni ejecuta SQL.

Conservar la corrección de raíz pública de PR178 y ledger/clave/backup existentes. No tocar tablas de usuarios ni módulos comerciales. La CI de integración comprueba el adaptador real con configuración sintética y paquete fijado por SHA. Limitaciones históricas de trazabilidad esperada/real permanecen pendientes.

Paquete requerido por esta corrección: `88d274248bd44d95562187c7164f615c25dd8574` ([PR2](https://github.com/titocepeda31/tito-db-manager/pull/2), apilado sobre PR1). La dependencia del panel se retira del frontend; instalar backend desde el ZIP de ese commit aprobado, nunca desde el ZIP0401 anterior.

> Corrección de arquitectura: autenticación técnica independiente. Este apartado sustituye referencias históricas a usuarios/empresas/roles, `db_manager_owners`, actor `tito:` y menú POS. La configuración privada usa `db_manager_principals` (actor `tech:IDENTIDAD`, `token_sha256`, `expires_at` entero y `active` booleano), validada por TechnicalAccess del paquete actualizado. No hay fallback a sesión POS. Se reutilizan únicamente conexión privada, motor y gate. Ver guía `docs/technical-auth.md` del paquete y PR de corrección. Se requiere ZIP nuevo; el ZIP0401 es anterior a esta corrección. Mantener deshabilitado hasta instalación, enrolamiento nuevo y pruebas aisladas. No se migran tablas ni se despliega con este PR.

La API técnica sigue en `/ops/db`; el endpoint de estado POS y el montaje comercial se retiran. Los tokens técnicos se generan con 32bytes aleatorios, solo se persiste su SHA256, tienen caducidad y revocación privadas. El worker verifica de nuevo identidad y TOTP antes/después del backup. Rotar token no cancela aprobaciones del mismo actor: desactivar actor/factor para revocarlas. Las aprobaciones antiguas de actores POS no pasan a identidades técnicas. La trazabilidad esperada/real pendiente sigue pendiente.

# Integración de Tito DB Manager

Traspaso para el agente con acceso al servidor/API: [conexión existente, tareas pendientes y contrato operativo](db-manager-agent-handoff.md).

Paquete independiente: https://github.com/titocepeda31/tito-db-manager . Versión fijada en esta integración: `0401ff218122c4d3a6ec5fcb286b3a8a5f555373`. El frontend importa solo el panel y CSS mediante una dependencia por SHA; el backend se instala separadamente fuera de la carpeta pública. No se copian semillas TOTP, SQL reales, respaldos ni credenciales al repositorio.

## Qué incorpora el PR

- Pantalla «Base de datos» en Administración, visible solo si el servidor confirma sesión de administrador integrado y propietario explícitamente habilitado. No usa el rol admin de una empresa como autorización global por sí solo.
- `GET /admin/db-manager/status`, dentro de la autenticación actual. Deshabilitado devuelve `{enabled:false,can_manage:false}` sin cargar el paquete.
- Rutas privadas del paquete bajo `/ops/db`: estructura de BD, carga/revisión y autorización de SQL con TOTP. Todas vuelven a autenticar con `authUser`, `accessIdentity`, `accessEnforce` y la lista privada de propietarios.
- `dbManagerCanExecute` vuelve a comprobar actividad, rol y empresa antes del SQL, incluso después del respaldo. El paquete también comprueba vigencia del factor y archivo/estructura exactos.
- `db()` adquiere una exclusión compartida antes de conectar con la BD y la conserva hasta finalizar la petición/proceso. Protege también procesos CLI que usan el bootstrap, incluido el worker de recuperación de contraseña cuando se incorpore PR96. El ejecutor privado de migraciones posee su exclusión propia y una marca CLI explícita para consultar permisos durante mantenimiento; no hay bypass de usuario/HTTP.
- El protocolo comparte `runtime/db-manager/requests.lock` y `maintenance.flag` con el paquete. La bandera sigue bloqueando escritores aunque después se retire el flag de habilitación. Las rutas de operación siguen autenticadas y accesibles para seguir el estado. Un fallo parcial no reabre el negocio automáticamente.

No modifica el diagnóstico de solo estructura #88 ni aplica migraciones. **Fusionar o desplegar este PR no activa el gestor.** No se ha configurado ni ejecutado contra la BD del negocio.

## Activación privada inicial

1. Revisar/respaldar el entorno y ensayar el ciclo completo en staging. Detener los procesos anteriores durante esta primera instalación; procesos externos que escriban sin usar `db()` deben incorporarse al protocolo o detenerse durante las migraciones.
2. Instalar el repo independiente en una carpeta privada y hacer checkout del SHA anterior. Ejecutar `composer install --no-dev --no-interaction --prefer-dist` allí con PHP8.3 y PDO SQLite/MySQL/sodium. No se cambian las dependencias Composer del backend actual. No colocar el paquete ni su vendor dentro de `public_html`.
3. Añadir en el **config.php privado existente**, por canal seguro, estas claves. Los valores de este ejemplo son marcadores:

```php
'db_manager_enabled' => false, // true solo al terminar instalación y QA
'db_manager_environment' => 'production', // development/staging/production explícito
'db_manager_require_totp' => true, // booleano estricto, obligatorio en producción
'db_manager_isolated_environment' => false, // true solo en desarrollo/staging realmente aislados
'db_manager_autoload' => '/ruta/privada/tito-db-manager/vendor/autoload.php',
'db_manager_public_root' => '/home/ACCOUNT/public_html',
'db_manager_installation_id' => 'IDENTIFICADOR_ESTABLE_PROPIO_MINIMO_16_CARACTERES',
'db_manager_key_base64' => 'CLAVE_ALEATORIA_PRIVADA_DE_32_BYTES_EN_BASE64',
'db_manager_owners' => [['business_id' => EMPRESA_AUTORIZADA, 'user_id' => ADMIN_AUTORIZADO]],
'db_manager_dump_binary' => '/usr/bin/mysqldump',
// Opcionales: cuenta dedicada, limitada exactamente a esta BD, sin permisos globales.
'db_manager_db_user' => 'USUARIO_PRIVADO',
'db_manager_db_password' => 'CLAVE_PRIVADA',
```

Sin los campos opcionales se usa la conexión privada existente. El worker rechaza una cuenta con permisos globales, roles o patrones de otras bases. En nombres con `_`, comprobar el GRANT exacto escapado según la guía del paquete. No crear usuarios/permisos de BD desde un endpoint HTTP. No reutilizar claves de sesión/SMTP como semilla o clave del gestor.

La conexión del gestor se toma del array del `config.php` que ya carga la API desde su propia carpeta `private/`; no es un archivo `.env`. Acepta las claves `db_host`, `db_port`, `db_user`, `db_password`, `db_name`, o sus variantes `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`, sin distinguir mayúsculas. No cambia las claves originales de la API ni necesita conocer el nombre de la cuenta del hosting: la ruta se resuelve con `__DIR__`. Si hay aliases duplicados con valores diferentes, falla sin elegir otra BD silenciosamente. El puerto ausente usa3306; contraseñas y espacios se conservan exactamente. No se muestran ni se registran los valores y no se añaden a Git. Esta compatibilidad corresponde al gestor; la configuración habitual del backend conserva su contrato existente.

4. Los datos de control quedan en el `runtime/db-manager` privado del backend y los respaldos en `backups/db-manager`. Comprobar espacio, privacidad, propietario/permisos y retención. El proveedor incluido solo soporta MySQL local y tablas InnoDB; para otro entorno implementar y verificar un proveedor `Backup` en el paquete antes de habilitar.
5. Tras poner `db_manager_enabled=true`, los comandos privados del paquete deben usar `TITO_DB_MANAGER_CONFIG=/ruta/privada/api/private/db_manager_runtime.php`. Este archivo construye la misma configuración que la API, a partir del config privado existente; no contiene credenciales en Git.
6. Configurar y confirmar TOTP del actor exacto `tito:EMPRESA:USUARIO` con `bin/manager.php provision` y `enable` del paquete. El URI de enrolamiento contiene la semilla: solo terminal/dispositivo privados. Consultar la guía del paquete para pérdida/revocación; no hay bypass público.
7. Programar una vez por minuto el `bin/worker.php` del paquete, con la misma variable anterior y PHP8.3. El despliegue actual copia los adaptadores del backend, pero **no instala el repo externo, el cron, las extensiones ni estas claves privadas**. No declara la herramienta operativa hasta completarlo.
8. Comprobar en staging: propietario autorizado, terceros/cajero rechazados, archivo cargado sin ejecución, revisión/código, respaldo restaurable, ejecución de una migración sintética, caducidad/repetición/fallo parcial y recuperación controlada. Luego realizar aceptación productiva con autorización específica para cada migración.

## Límites operativos

### Hosting sin Terminal y política actualizada

La entrega del [PR1 del paquete](https://github.com/titocepeda31/tito-db-manager/pull/1) produce un artefacto instalable con vendor/Composer, licencias, manifest y SHA256 solo después de aprobar QA. Seguir [la guía de ZIP/File Manager/Cron del paquete](https://github.com/titocepeda31/tito-db-manager/blob/0401ff218122c4d3a6ec5fcb286b3a8a5f555373/docs/cpanel-installation.md). No usar Download source como runtime: no incluye dependencias. Verificar el commit exacto y el checksum de la ejecución confiable, extraer el ZIP interior fuera de public_html y conservar config/runtime/backups existentes.

`dbManagerPackageConfig()` continúa leyendo el mismo `config()`. El adaptador admite preparación con `TITO_DB_MANAGER_SETUP` solo en CLI local, para diagnosticar/enrolar mediante Cron mientras `db_manager_enabled=false`; no habilita HTTP ni autoriza SQL. El worker no usa ese modo de setup y sigue requiriendo la habilitación normal. El PHP web y CLI deben verificarse por separado, además de PDO SQLite/MySQL, sodium, mysqldump y Cron Jobs.

La política privada exige entorno explícito conocido. `db_manager_require_totp` es true por defecto; rechaza cadenas/null y false en producción. Solo development/staging realmente separados permiten false, junto con `db_manager_isolated_environment=true`. Esa declaración no crea aislamiento. Las peticiones no pueden cambiar el entorno ni el requisito. En ambos modos se conservan sesión Bearer, propietario global, hash/esquema, APPLY, respaldo, gate, auditoría y comprobación de actividad. Cambiar la política invalida la cola anterior. El ledger privado SQLite añade su huella de política; no es una migración de MySQL y no acredita ejecuciones históricas.

Para hosting sin Terminal, `bin/hosting.php check`, `provision`, `enable` y `worker` se ejecutan como Cron privado con `--config=/RUTA_PRIVADA/api/private/db_manager_runtime.php`. El enrolamiento guarda URI/clave manual temporal en `api/runtime/db-manager/setup/` con permisos0600; stdout solo contiene estado/nombres. La confirmación se escribe en un archivo privado consumible, no en argv ni en chat. El helper no responde por HTTP; mantener setup Cron solo hasta confirmar y limpiar. Si no hay Cron o respaldo ejecutable, el gestor sigue deshabilitado.

### Trazabilidad GitHub, índices y estructura real

Este es el flujo objetivo; las flechas no significan que toda la sincronización esté implementada:

```mermaid
flowchart TD
 A["GitHub: SQL versionado y PR"] --> B["Graphify y database-index: impacto estático"]
 B --> C["DB Manager: metadatos reales y revisión SQL"]
 C --> D["Autorización por entorno y respaldo"]
 D --> E["Worker privado: ejecución"]
 E --> F["Verificación de estructura real"]
 F --> G["Historial del gestor y evidencia GitHub/Notion"]
 G --> H["Comparación de estructura esperada y real"]
```

| Evidencia | Estado real de esta entrega |
| --- | --- |
| Nombre de archivo, SHA256 exacto, instalación opaca, huella inicial, actor, fechas, estado, última sentencia confirmada, auditoría y hash de backup | Implementados en el ledger privado; no prueba de origen Git ni de restauración por sí solos |
| Entorno/política y aprobación TOTP o modo aislado | Configuración privada validada; huella vinculada a la aprobación y evento distintivo sin TOTP |
| Tablas/columnas/índices/FK y detección de cambio desde la revisión | Metadatos reales y hash; revalidación antes/después de backup. No incluye lectura de filas |
| Ruta SQL de Git, commit/PR de origen verificados por ejecución | Pendiente de contrato de procedencia. El nombre enviado por el cliente no certifica origen Git |
| Huella posterior persistida y verificación completa esperada vs real | Pendientes. El éxito actual confirma las sentencias del job, no una comparación automática integral |
| Generar esquema esperado en BD desechable y detectar drift detallado | Pendiente. Reutilizar diagnóstico88 para perfiles conocidos; no afirmar soporte de cualquier migración histórica |
| Publicar evidencia sanitizada y enlazarla automáticamente con GitHub/Notion/índices | Pendiente de autorización y mecanismo; sin commits automáticos a main |

Comprobar SOURCE_COMMIT de Graphify/database-index contra el código: el primero representa dependencias de código y el segundo CRUD/relaciones estáticas; ninguno prueba estructura productiva ni ejecución histórica. Una estructura coincidente puede existir sin evidencia de haber ejecutado ese SQL. Comparaciones futuras deben probar coincidencia, divergencia, contenido/hash distinto, fallo parcial, reintento bloqueado y aislamiento, sin publicar snapshots completos o datos comerciales.

### Migración identificada para revisión

El DB Manager no necesita un SQL de MySQL para instalarse. La migración de negocio generada en el trabajo anterior es `database/113_password_reset_tokens.sql`, [PR96](https://github.com/titocepeda31/tito_trazabilidad/pull/96), commit `a6a3bf44b86e73ac3ea263da59b0c66bdbe6cd55`, SHA256 `6461972ca43729f0369813ca51c1992014736a1a8368ccc61d5a5d3c8c8894e6`. Es para recuperación de contraseñas y depende de SQL107/correo y de las claves/tipos de users/businesses. El paquete incluye una fixture con bytes exactos y una prueba de hash/parser sin ejecución. El PR96 sigue separado: no se ha elegido ni autorizado ese SQL para producción, y su aplicación real es desconocida. Comprobar dependencias/estructura y coordinar su versión antes de proponerlo; no confundirlo con instalar el gestor.

Una sola instalación/almacén de control por BD. SQLite y el lock son locales al servidor: no usar varias réplicas sin un protocolo compartido. La cuenta elegida gobierna toda esta BD; no ofrecer el gestor a administradores comunes de los negocios.

Admite un subconjunto explícito de SQL de migración, hasta256KiB/100 sentencias; no se garantiza que un SQL histórico con PREPARE/DELIMITER/comentarios ejecutables pueda cargarse sin adaptar. No acepta PHP ni paquetes ejecutables subidos. Parsear un SQL no certifica su seguridad ni sus efectos.

MySQL hace commits implícitos con DDL. Ante fallo parcial se mantiene mantenimiento; no reintentar ni restaurar automáticamente. Revisar y reparar/restaurar antes de los comandos locales `resolve` y `resume`. El checkpoint no prueba que una sentencia interrumpida no se ejecutara. No publicar el almacén, los respaldos ni snapshots reales.

## Verificación

La matriz QA añade DBM-INTEGRATION. Unidad: `backend/tests/db_manager_test.php`; API/MariaDB desechable: `tests/qa/db-manager.sh`, ejecutada con `QA_DB_MANAGER=1` dentro de `check-schema.sh`. Comprueba deshabilitación por defecto, autenticación/roles, bandera persistente, bloqueo real de mutaciones y checksum comercial inalterado. El paquete tiene sus propias pruebas de ejecución/backup/restore y navegador; revisar Actions para ambos SHA. No atribuir resultados del paquete a esta integración antes de que su CI finalice.

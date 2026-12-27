# Integración de Tito DB Manager

Traspaso para el agente con acceso al servidor/API: [conexión existente, tareas pendientes y contrato operativo](db-manager-agent-handoff.md).

Paquete independiente: https://github.com/titocepeda31/tito-db-manager . Versión fijada en esta integración: `b5f2632ef7caeb474a5a808ca73c4a1500e9de8a`. El frontend importa solo el panel y CSS mediante una dependencia por SHA; el backend se instala separadamente fuera de la carpeta pública. No se copian semillas TOTP, SQL reales, respaldos ni credenciales al repositorio.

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

Una sola instalación/almacén de control por BD. SQLite y el lock son locales al servidor: no usar varias réplicas sin un protocolo compartido. La cuenta elegida gobierna toda esta BD; no ofrecer el gestor a administradores comunes de los negocios.

Admite un subconjunto explícito de SQL de migración, hasta256KiB/100 sentencias; no se garantiza que un SQL histórico con PREPARE/DELIMITER/comentarios ejecutables pueda cargarse sin adaptar. No acepta PHP ni paquetes ejecutables subidos. Parsear un SQL no certifica su seguridad ni sus efectos.

MySQL hace commits implícitos con DDL. Ante fallo parcial se mantiene mantenimiento; no reintentar ni restaurar automáticamente. Revisar y reparar/restaurar antes de los comandos locales `resolve` y `resume`. El checkpoint no prueba que una sentencia interrumpida no se ejecutara. No publicar el almacén, los respaldos ni snapshots reales.

## Verificación

La matriz QA añade DBM-INTEGRATION. Unidad: `backend/tests/db_manager_test.php`; API/MariaDB desechable: `tests/qa/db-manager.sh`, ejecutada con `QA_DB_MANAGER=1` dentro de `check-schema.sh`. Comprueba deshabilitación por defecto, autenticación/roles, bandera persistente, bloqueo real de mutaciones y checksum comercial inalterado. El paquete tiene sus propias pruebas de ejecución/backup/restore y navegador; revisar Actions para ambos SHA. No atribuir resultados del paquete a esta integración antes de que su CI finalice.

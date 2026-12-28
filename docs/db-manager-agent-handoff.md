## Actualización #3: asistente TOTP sin Cron temporales

Paquete requerido: `ee82a55fa686d1d3316d8fc7fe14dbb6fe436fc0` ([PR4](https://github.com/titocepeda31/tito-db-manager/pull/4)), actualizado sobre main con PR1/PR2 integrados. [Guía vigente](https://github.com/titocepeda31/tito-db-manager/blob/ee82a55fa686d1d3316d8fc7fe14dbb6fe436fc0/docs/setup-wizard.md). Sustituye las instrucciones antiguas de provision/enable por Cron; no rehace la instalación ni el motor. El ZIP88d2742 instalado no incluye este cambio.

Mantener `db_manager_enabled=false`; activar únicamente `db_manager_setup_enabled=true`, `db_manager_setup_origin` (origen HTTPS exacto de API, sin ruta/slash final) y `db_manager_setup_grant_file` (JSON privado0600 fuera de público). Abrir `/tito-trazabilidad-api/ops/db/setup`, escribir identidad/token técnico y generar propuesta de autorización local. Guardar el JSON de hash/actor/operación/15min una sola vez mediante Administrador de archivos; canjear y confirmar QR/manual de32Base32 inmediatamente, sin sincronizar Cron. Rotar semilla expuesta; no compartir capturas. Factores confirmados se conservan en modo Alta. Rotación reemplaza solo tras confirmar e invalida aprobaciones del factor anterior. Grant/sesión se consumen, expiran y cierran; nonce y rate limit impiden CSRF/repetición. La pantalla genérica no concede autoridad. Al terminar, apagar bandera de setup y retirar grant privado.

Un solo Cron permanente `hosting.php service --config=/RUTA_PRIVADA/private/db_manager_runtime.php` registra estado CLI mientras operaciones estén deshabilitadas y después delega al worker existente en un proceso separado. No crear Cron temporales. Diagnóstico verifica web, paquete y alcance de esquema; recibo CLI sin validar todavía aparece pendiente. Binario de respaldo disponible no significa restauración certificada. Enrolamiento no conecta a MySQL; diagnóstico sí consulta metadatos. Respaldos/restauración solo en ensayo aislado antes de autorización productiva. El asistente no escribe config.php, configura Cron, habilita operaciones ni ejecuta SQL.

Conservar la corrección de raíz pública de PR178 y ledger/clave/backup existentes. No tocar tablas de usuarios ni módulos comerciales. La CI de integración comprueba el adaptador real con configuración sintética y paquete fijado por SHA. Limitaciones históricas de trazabilidad esperada/real permanecen pendientes.

Paquete requerido por esta corrección: `88d274248bd44d95562187c7164f615c25dd8574` ([PR2](https://github.com/titocepeda31/tito-db-manager/pull/2), apilado sobre PR1). La dependencia del panel se retira del frontend; instalar backend desde el ZIP de ese commit aprobado, nunca desde el ZIP0401 anterior.

> Corrección de arquitectura: autenticación técnica independiente. Este apartado sustituye referencias históricas a usuarios/empresas/roles, `db_manager_owners`, actor `tito:` y menú POS. La configuración privada usa `db_manager_principals` (actor `tech:IDENTIDAD`, `token_sha256`, `expires_at` entero y `active` booleano), validada por TechnicalAccess del paquete actualizado. No hay fallback a sesión POS. Se reutilizan únicamente conexión privada, motor y gate. Ver guía `docs/technical-auth.md` del paquete y PR de corrección. Se requiere ZIP nuevo; el ZIP0401 es anterior a esta corrección. Mantener deshabilitado hasta instalación, enrolamiento nuevo y pruebas aisladas. No se migran tablas ni se despliega con este PR.

La API técnica sigue en `/ops/db`; el endpoint de estado POS y el montaje comercial se retiran. Los tokens técnicos se generan con 32bytes aleatorios, solo se persiste su SHA256, tienen caducidad y revocación privadas. El worker verifica de nuevo identidad y TOTP antes/después del backup. Rotar token no cancela aprobaciones del mismo actor: desactivar actor/factor para revocarlas. Las aprobaciones antiguas de actores POS no pasan a identidades técnicas. La trazabilidad esperada/real pendiente sigue pendiente.

# Traspaso al agente que opera la API — Tito DB Manager

## Objetivo y estado recibido

### Actualización del agente de API (PR172, comentarios 27/12)

El agente informó despliegue de `5e890e70` en cPanel: status ahora exige inicio de sesión, existe private/db_manager.php y `db_manager_enabled` quedó false. Informó ausencia de Terminal y falta de paquete/vendor adicionales; una búsqueda por nombre no prueba ausencia de otra instalación. Es información del traspaso, no una comprobación productiva independiente de esta revisión.

La nueva entrega mantiene PR172 abierto y prepara [PR1 del paquete](https://github.com/titocepeda31/tito-db-manager/pull/1): ZIP con dependencias fijadas, manifest/checksum y setup privado por Cron/File Manager, además de TOTP por entorno. El pin actualizado aparece en package.json y docs/db-manager.md. No habilitar, desplegar o aplicar SQL productivo desde esta revisión; coordinar con el agente que continúa comisiones/devoluciones para preservar su trabajo.

Usar la [guía sin Terminal](https://github.com/titocepeda31/tito-db-manager/blob/0401ff218122c4d3a6ec5fcb286b3a8a5f555373/docs/cpanel-installation.md): diagnóstico privado, mismo config.php, enrolamiento en archivo temporal privado y confirmación consumible. El modo local de setup permite preparar con gestor deshabilitado; no es un bypass HTTP ni autoriza ejecutar migraciones. El worker usa la habilitación normal.

`db_manager_environment` debe ser development/staging/production explícito y `db_manager_require_totp` booleano true por defecto. Producción rechaza false. Desarrollo/staging solo lo permiten si están realmente aislados y se declara `db_manager_isolated_environment=true`. Se conservan todas las demás autorizaciones y controles. Las instrucciones posteriores de TOTP se aplican cuando la política lo exige; ver la matriz actualizada de docs/db-manager.md.

Flujo objetivo autorizado, con integración automática y comparación integral aún pendientes según la matriz técnica:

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

Se identifica SQL113 del PR96 como candidato de recuperación de contraseña, con commit/hash/dependencias y prueba estática en la guía técnica. No es requisito de instalación del gestor y su estado productivo no está verificado. Falta seleccionar/autorización de un archivo concreto antes de cualquier ejecución real. No inferir ejecución histórica por una coincidencia de esquema.

Habilitar carga, revisión y ejecución autorizada de migraciones por HTTPS a la API existente, para evitar trasladar cada SQL por cPanel. Este PR deja el traspaso al agente con acceso al servidor; no ejecuta SQL, instala paquetes ni modifica configuración privada.

- PR [#170](https://github.com/titocepeda31/tito_trazabilidad/pull/170) ya fusionado en `main`: `5e890e70d918724f8fe54518deafb481ca59a20f`.
- Paquete independiente: [tito-db-manager](https://github.com/titocepeda31/tito-db-manager), versión fijada por la integración: `0401ff218122c4d3a6ec5fcb286b3a8a5f555373`.
- La implementación del PR170 (`43c236101fc0a224cd74687e9570eb87b7025eba`) aprobó sus10 workflows. El paquete tiene QA independiente de PHP, TOTP, navegador, ejecución y backup/restauración en BD desechable. Eso no acredita despliegue productivo.
- Última observación antes de este traspaso: `GET https://maderasyferreteriasmuena.cl/tito-trazabilidad-api/health` devolvió200 y `ok=true`; `GET /admin/db-manager/status` sin sesión devolvió405. Revalidar artefacto/routing en el servidor: el405 no acredita instalación ni habilitación del gestor.
- No se ha seleccionado ningún archivo SQL para producción, emitido TOTP de producción, configurado acceso del asistente ni ejecutado una migración real en este trabajo.

## Punto de partida: la conexión que ya existe

El usuario confirmó que los datos de conexión están en un **archivo PHP privado que devuelve un array**, `api/private/config.php`. Usar la ruta real que ya conoce el agente; las transcripciones de voz del nombre de la cuenta/carpeta no son una ruta verificada. Resolver respecto de los archivos que ya usa la API.

| Archivo versionado | Responsabilidad que se debe reutilizar |
| --- | --- |
| [private/bootstrap.php](../backend/private/bootstrap.php) | `config()` carga `__DIR__.'/config.php'`; `db()` mantiene la conexión PDO de la aplicación y llama al gate antes de conectar |
| [private/db_manager.php](../backend/private/db_manager.php) | `dbManagerDatabaseParameters(config())` transforma las claves del mismo array; `dbManagerPackageConfig()` construye la configuración del paquete |
| [private/db_manager_runtime.php](../backend/private/db_manager_runtime.php) | Factoría privada y exclusivamente CLI para `TITO_DB_MANAGER_CONFIG`; reutiliza bootstrap/autenticación y `dbManagerPackageConfig()` |
| [private/db_manager_gate.php](../backend/private/db_manager_gate.php) | Protocolo compartido de mantenimiento: `requests.lock`, `maintenance.flag`, escrituras por `db()` y excepción del worker privado |
| [deploy-cpanel.sh](../scripts/deploy-cpanel.sh) | Despliegue existente de la API; copia/valida los adaptadores PHP, pero no instala el paquete externo ni su cron |

**No crear otro archivo con una copia de las credenciales.** La conexión controlada del motor de migraciones usa Doctrine DBAL con parámetros obtenidos del mismo `config()`. Es una conexión dedicada deliberada: mantiene el lock exclusivo de migración, las restricciones del driver y la comprobación de permisos. No sustituirla por consultas SQL arbitrarias sobre el PDO de negocio ni quitar el gate.

El adaptador del gestor admite `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`, con guion bajo y sin distinguir mayúsculas. También admite los actuales `db_host`, `db_port`, `db_user`, `db_password`, `db_name`. Detecta aliases contradictorios, valida el puerto y conserva la contraseña exactamente.

**Límite importante:** el `db()` del backend y su validación de despliegue conservan el contrato actual de claves `db_*` minúsculas; la compatibilidad adicional `DB_*` está en el adaptador del gestor. Verificar la configuración efectiva en el servidor sin imprimirla ni cambiar la conexión de negocio. No asumir que la denominación verbal del usuario implica que haya que renombrar sus claves.

## Ubicación del código y de los secretos

- `main` es la rama donde ya está la integración versionada.
- Los adaptadores y la factoría CLI corresponden a `api/private/`.
- El paquete externo, su `vendor/`, el almacén de control y los respaldos deben estar fuera del directorio público. Configurar el autoload de esa instalación en el array privado existente.
- Solo el punto de entrada público de la API y los recursos de interfaz que ya se compilan para Vercel quedan expuestos.
- No publicar ni adjuntar el `config.php` real, claves, sesiones, semillas/URI TOTP, SQL con datos de clientes, respaldos o respuestas completas que contengan esos datos. Verificar configuración por resultados sanitizados.

## Trabajo pendiente para el agente con acceso

1. Identificar la versión de backend realmente servida y el punto de entrada privado efectivo. Coordinar con su trabajo en curso sobre la API; no sustituir archivos locales o configuración por una copia del repositorio sin comprobar cambios concurrentes. El frontend desplegado no demuestra la versión del backend.
2. Instalar el paquete externo fijado por SHA en una ruta privada y comprobar PHP8.3, PDO MySQL/SQLite, sodium, autoload y el ejecutable de respaldo. Reutilizar el flujo de despliegue existente para los adaptadores del PR170. Revisar [la guía de integración](db-manager.md) y el README del paquete para los requisitos específicos.
3. Completar únicamente las opciones `db_manager_*` necesarias en el array privado existente: autoload, raíz pública real, identificador estable, clave propia, propietarios explícitos y respaldo. Los datos de BD se obtienen de `config()`; una cuenta dedicada es opcional y debe conservar el destino aprobado. Mantener el gestor cerrado hasta completar la preparación y validar la configuración.
4. Confirmar los propietarios reales con acceso global a esta BD. No usar los IDs de fixtures de QA ni otorgar autoridad global automáticamente a todos los administradores de empresas. Comprobar la sesión existente y los permisos limitados a la BD desde el servidor, sin exponer resultados sensibles.
5. Verificar que los escritores HTTP y CLI cooperan con el gate; coordinar/detener escritores externos que no lo hagan durante las migraciones. Los procesos anteriores a la instalación inicial también deben quedar coordinados. El worker de migraciones tiene su propia marca CLI; no habilitar ese bypass para otras peticiones o procesos.
6. Configurar TOTP mediante el CLI privado del paquete, confirmar enrolamiento y programar su worker con la misma configuración. `TITO_DB_MANAGER_CONFIG` debe apuntar a la factoría privada ya provista en `api/private/db_manager_runtime.php`. No crear una factoría alternativa con credenciales duplicadas.
7. Probar primero en staging el acceso del propietario, denegaciones, consulta de estructura, carga sin ejecución, aprobación por archivo, respaldo/restauración, ejecución, caducidad, reuso y fallo parcial. La consulta de estructura usa metadatos; no necesita recorrer filas de negocio.
8. Habilitar el acceso autenticado del cliente/asistente a la API por un canal seguro. La ruta del archivo y las credenciales MySQL no autentican peticiones HTTP. El cliente debe usar la autorización existente; no abrir endpoints públicos ni introducir un bypass para el agente.
9. Elegir con el usuario el archivo/número de migración y el destino, comprobar estado real, dependencias y respaldo, y presentar el contenido/hash que se va a autorizar. Ese permiso corresponde al archivo concreto. No elegir automáticamente SQL088, SQL113 u otro archivo a partir del historial de la conversación.

## Contrato operativo para el cliente del agente

Prefijo externo: `/tito-trazabilidad-api/ops/db`. Todas las rutas del paquete requieren HTTPS, Bearer verificado y propietario permitido.

| Operación | Contrato |
| --- | --- |
| Consultar disponibilidad/estructura | `GET /database`, `GET /tables`, `GET /tables/{nombre}`; solo estructura, sin registros |
| Cargar archivo para revisión | `POST /migrations` con `{filename,sql}`; devuelve `id`, `sha256`, `schema_hash`, `state=pending`; no ejecuta |
| Revisar contra estructura actual | `POST /migrations/{id}/review` con `{}`; volver a revisar el archivo y la nueva huella |
| Autorizar el archivo | `POST /migrations/{id}/approve` con `{sha256,schema_sha256,code,confirm:"APPLY"}`; `schema_sha256` toma la huella `schema_hash` de la revisión; deja en cola |
| Seguir resultado | `GET /migrations/{id}`; el worker privado hace respaldo/ejecución, no la petición HTTP |

`GET /admin/db-manager/status` usa la sesión de la API. Una vez desplegado, sin sesión debe exigir autenticación; con un administrador y el gestor deshabilitado devuelve `{enabled:false,can_manage:false}`. El rol de cajero no puede gestionar. Con habilitación y propietario correctos debe confirmar disponibilidad; no deducirlo de un200 de `/health`.

El paquete admite un subconjunto de SQL, hasta256KiB y100 sentencias. SQL dinámico, `PREPARE`, `DELIMITER` y comentarios ejecutables requieren adaptación/revisión según la guía; no se garantiza compatibilidad automática de todos los SQL históricos.

## Resultado esperado del traspaso

El usuario podrá pedir al agente revisar la estructura y enviar una migración por API; la autorización del archivo conservará TOTP. El agente receptor debe devolver evidencia sanitizada de: versión desplegada, endpoint autenticado disponible, misma fuente de configuración privada, respaldo/restauración probado, worker operativo y estado final del archivo autorizado.

Si hay fallo parcial, conservar mantenimiento y coordinar reparación/restauración; no reintentar, marcar como aplicado ni abrir escrituras por cuenta propia. MySQL DDL puede hacer commit implícito. Si se vuelve privado el repo del paquete, adaptar primero el acceso de instalación/Vercel a la dependencia fijada por SHA.

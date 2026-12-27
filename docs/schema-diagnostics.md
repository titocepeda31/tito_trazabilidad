# Diagnóstico de estructura de la API — #88

Primera entrega: descubrimiento de cualquier tabla visible y perfil `cash88` para comparar SQL084/085/108. Solo estructura por decisión de Alejandro; sin lectura de registros. Se prepara en rama propia desde main67c55fe, sin migración nueva, despliegue, apertura de caja ni envío push. No es una consola SQL, un registro de migraciones ejecutadas ni acceso a datos comerciales.

## Endpoint y habilitación privada

- `GET /tito-trazabilidad-api/admin/diagnostics/tables?limit=50`: lista tablas/vistas con cursor `next_after`; siguiente página mediante `after` (máximo100).
- `GET /tito-trazabilidad-api/admin/diagnostics/schema?profile=table&table=sales`: estructura de cualquier tabla visible en la BD actual. El nombre se enlaza como parámetro, nunca se interpola en SQL.
- `GET /tito-trazabilidad-api/admin/diagnostics/schema?profile=cash88`: compara084/085/108.

La ruta usa el mismo grupo autenticado (Bearer de sesión, caducidad, usuario activo, empresa activa y permisos existentes). Además requiere `role=admin`, ausencia de rol personalizado y coincidencia exacta de los identificadores configurados privadamente en el servidor:

- `TITO_SCHEMA_DIAGNOSTICS_BUSINESS_ID`: empresa propietaria que autoriza la revisión.
- `TITO_SCHEMA_DIAGNOSTICS_ADMIN_ID`: usuario administrador concreto autorizado.

Ambas variables ausentes/malformadas deniegan el acceso (403). No configurarlas en Vercel ni en código cliente, ni crear una URL pública con token. No se implementa un token global, otro inicio de sesión, delegación de permisos o acceso autónomo desde ChatGPT. Las variables limitan una sesión existente; no autentican por sí solas. Revocación: cerrar/revocar la sesión o retirar las variables y reiniciar el proceso PHP según el hosting.

Para usar desde una herramienta asistida hay que proporcionar una sesión por un canal seguro disponible y una URL alcanzable. El código por sí solo NO conecta ChatGPT al hosting, y no evita la autorización del usuario. No pegar contraseñas o tokens en el chat. No se cambia la configuración de acceso real en este PR.

## Qué consulta

La lista general consulta únicamente TABLE_NAME/TABLE_TYPE/ENGINE/TABLE_COLLATION con paginación por nombre y límite máximo100. Para el detalle hay cuatro SELECT estáticos, preparados y acotados en `information_schema`, siempre filtrados por `DATABASE()` y nombres enlazados. El perfil `table` acepta cualquier tabla/vista visible; `cash88` usa cash_drawers, cash_sessions, cash_drawer_fund_history y cash_fund_discrepancies. No acepta nombre de base, SQL ni condiciones arbitrarias. Un nombre inexistente/no visible devuelve404, parámetros inválidos422 y cualquier error de lectura503.

Cuerpo GET o parámetros adicionales se rechazan. No hay POST. Las consultas de detalle se limitan a4 tablas,500 columnas,500 filas de índices y100 filas de relaciones; excederlos devuelve503 sin un diagnóstico parcial engañoso. Para tablas excepcionalmente grandes habrá que ampliar explícitamente esos límites.

Comprueba columnas/tipos/nulabilidad/autoincremento/defaults especificados, collations, motor de las tablas nuevas, PK, índices ordenados/únicos sin prefijo, claves foráneas locales y reglas restrictivas. Normaliza el ancho de visualización de enteros y default CURRENT_TIMESTAMP/NULL entre MySQL y MariaDB. Los valores de DEFAULT solo se comparan internamente y no se exportan. Nombres de base/host, conteos de registros, comentarios, SQL de vistas/triggers, credenciales, nombres/correos de personas y datos de caja no se consultan ni exportan. Se devuelve estructura, no contenido.

`schema_diagnostics_manifest.json` expresa exclusivamente los requisitos de esos tres archivos; pruebas comparan sus hashes con los SQL fuente para detectar desactualización. No se analiza ni ejecuta un SQL subido, no se aplica DDL y no se rellena una tabla de historial. Nuevas migraciones requieren ampliar explícitamente manifiesto/perfil/pruebas.

## Cómo interpretar

- `complete`: la estructura comprobada cumple los requisitos definidos de ese archivo.
- `incomplete`: existen requisitos pero faltan o difieren otros; `issues` identifica tabla/campo/tipo de incompatibilidad, sin revelar defaults reales.
- `missing`: no hay evidencia de los objetos/columnas requeridos bajo los permisos del usuario de BD.
- `dependencies_not_complete`: SQL085 requiere084; SQL108 requiere084 y085. `structure_complete` solo es verdadero cuando las tres estructuras y sus dependencias cumplen.
- `migration_execution_history_verified=false`: una estructura compatible no demuestra quién/cuándo ejecutó el archivo ni que la aplicación esté desplegada.

Los objetos invisibles para la cuenta MySQL pueden parecer ausentes: verificar privilegios del servidor antes de aplicar una migración. DDL concurrente puede invalidar una fotografía; repetir fuera de mantenimiento. 503 significa evidencia no disponible, nunca migración ausente/completa. Esta entrega no diagnostica SQL111/112 ni certifica notificaciones push, permisos del dispositivo o regularización física de dinero.

## Fotografía para Git y Graphify

`scripts/diagnostics/schema_snapshot.py` usa solo HTTPS verificado y la ruta fija; rechaza redirecciones y no imprime respuestas de error/secretos. Recibe URL base y sesión desde `TITO_DIAGNOSTICS_API_URL` y `TITO_DIAGNOSTICS_SESSION_TOKEN`, en el entorno privado de un cliente autorizado. Sin argumentos comprueba cash88; `--list-tables` lista nombres (usar `--after` con el cursor recibido), y `--table sales` consulta una tabla. Su stdout es JSON para revisión local; no crea un commit ni transmite automáticamente a GitHub. El token no se guarda en archivo ni argumento.

La respuesta lleva `observed_at` y `schema_sha256` determinista sobre metadatos exportables, además del hash de las migraciones esperadas. Antes de publicar un snapshot, revisar el destino y excluir cualquier contenido de negocio. Los esquemas también son información interna; este repositorio es público, por lo que no se publican fotografías reales por defecto. Se documenta contrato/manifiesto en Git, y Graphify/database-index vinculan el código con las tablas esperadas. Un índice del repositorio nunca sustituye una observación del servidor real.

## Pruebas y despliegue pendiente

- `backend/tests/schema_diagnostics_test.php`: requisitos, hashes, tipos/defaults, índices, FKs, dependencias, ocultación de defaults y gates.
- Workflow `Schema diagnostics QA`: ejecuta esas pruebas y `QA_SCHEMA_DIAGNOSTICS=1 bash tests/qa/check-schema.sh` sobre MariaDB desechable y datos ficticios.
- `tests/qa/schema-diagnostics.sh`: sesión ausente, deshabilitado, empresa/rol incorrectos, rol personalizado, listado paginado, detalle general de users sin registros, nombres enlazados frente a inyección, defaults privados no exportados, estructura correcta, columna/índice/tabla faltante, rechazo de SQL/parámetros/cuerpo/POST, cabeceras no-store y checksums comerciales inalterados.

PHP/MariaDB no están disponibles en el ejecutor local; evidencia funcional procede de Actions para el SHA exacto. No afirmar que SQL108 está instalada en el negocio hasta consultar su API después de un despliegue y habilitación autorizados. Actualizar backend/public/index.php y los dos archivos schema_diagnostics de private en un mismo despliegue; no se necesita ejecutar SQL. Cerrar después el circuito real #88 con bandeja/roles/push, sin crear diferencias en una caja productiva para ensayar.

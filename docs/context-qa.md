# Contexto agrupado y resumen de QA (#138)

Complementos del PR142; no modifican módulos comerciales, permisos de aplicación, API ni base de datos. No instalan modelos, MCP o plataformas adicionales. Los paquetes se generan con GraphSnip existente y el resumen usa metadatos de GitHub Actions.

## Paquetes por tarea

La integración está publicada desde el [PR142](https://github.com/titocepeda31/tito_trazabilidad/pull/142), commit `36cdcfe2329e748abca4ab0382ecc693e700e773`. Abrir el [índice compacto](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/README.md) y elegir un paquete **en lugar de** volver a leer sus fichas individuales. Comprobar siempre SOURCE_COMMIT; las ramas generadas avanzan con las nuevas versiones. Los artefactos de Actions sirven como evidencia de cada ejecución.

- `paquetes/clientes-gestion.md`: guardar, filtrar y comprobar cupo.
- `paquetes/cotizaciones-conversion.md`: listado, permiso, fecha y confirmación.
- Ventas y Finanzas: consultar la recomendación vigente del README para `ventas-historial`, `finanzas-consulta` y `finanzas-validacion`. No suponer que siempre existe un paquete: se recomienda el original cuando cuesta menos.

Las consultas individuales originales no se cambian. Los conjuntos iniciales y su ampliación se definen en `scripts/graphsnip/bundles.json`. Son las funciones solicitadas, no un cierre automático de todas sus dependencias ni una validación funcional del proceso completo.

`scripts/graphsnip_bundles.py` comparte cabecera, SOURCE_COMMIT y referencias; solo incluye una vez cada símbolo identificado por archivo, rango y hash de código. Funciones iguales en archivos distintos conservan su identidad. Si hay rangos solapados diferentes no recorta funciones para simular deduplicación: recomienda lectura individual. Rechaza mezcla de commits o identidad conflictiva. Si falta un símbolo, el paquete supera 2500 tokens o cuesta más, no publica un paquete redundante ni atribuye ahorro.

La referencia de medición son **las respuestas individuales ya optimizadas**, no los packs amplios antiguos. Solicitudes idénticas o alias no inflan la referencia: el símbolo se cuenta una vez, con la respuesta individual más barata. Se mide el paquete entero, con enlaces/avisos, y el coste de leer el índice inicial se registra aparte.

El README habitual es ahora una navegación compacta; las tablas largas y el método se trasladan a `MEASUREMENTS.md`, de lectura opcional. `benchmark.json` conserva las referencias y costes anteriores/actuales. No sumar porcentajes ni interpretar esta muestra como factura/cuota real: el ahorro depende de qué se lea y reutilice en cada conversación. Los candidatos de datos/QA siguen siendo obligatorios cuando corresponda; su información no se sustituye por este paquete.

## Resumen de QA

El workflow **QA concise summary** publica `QA_SUMMARY.md` (máximo 7000 bytes UTF-8), `summary.json` y un Job Summary. La etapa **QA snapshot — read this summary before full logs** imprime solo ese resumen para poder consultarlo desde GitHub sin abrir logs de compilación o pruebas enteros.

1. Identificar el SHA exacto y la ejecución más reciente del resumen.
2. Leer estado, fecha UTC, fallos/pasos y pendientes. Solo se consideran las ejecuciones más recientes de cada workflow para ese SHA.
3. Abrir enlaces de errores concretos cuando haga falta. No descargar los demás logs por rutina.
4. Si no hay ejecución registrada, está cancelada/omitida, hay metadatos incompletos o ejecuciones en curso, no declararlas aprobadas.

El script `scripts/qa_summary.py` consulta únicamente GET de listados de runs/jobs/steps de Actions. No descarga logs, artefactos ni código de aplicación, no rerunnea pruebas, no manda correos y no escribe comentarios automáticos ni cambia controles de CI. Los fallos de jobs sin paso identificado también se muestran. Un paso fallido con workflow oficialmente aprobado conserva su incidencia para revisión.

No inventa cantidades de casos funcionales ni gravedad comercial desde un estado de workflow. Los jobs omitidos (por ejemplo publicación desde PR) no se cuentan como pruebas aprobadas. El resumen puede terminar de generarse correctamente y mostrar fallos reales: su propio estado verde **no equivale a que el sistema haya aprobado QA**. Los totales conservan incidencias aunque el detalle se limite; se indican omisiones. Nombres de jobs/pasos se tratan como datos, se limpian y acotan; las URLs se construyen para el repositorio verificado.

## Activación y seguridad de Actions

- En PR se prueban datos sintéticos y una consulta real de metadatos del SHA del PR; ese snapshot puede mostrar otros workflows todavía en curso.
- El refresco automático ya está activo desde la fusión del PR142. Se dispara por `workflow_run: completed` de los workflows QA enumerados, sin dispararse a sí mismo. La [primera ejecución automática verificada](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51994859207) terminó correctamente.
- En `workflow_run` se hace checkout solo de código confiable de la rama predeterminada, **nunca** del head/artefactos del PR que terminó. No ejecuta datos recibidos ni descarga código desde esos metadatos. Permisos explícitos: `contents: read` y `actions: read`, sin Secrets del negocio ni permisos de escritura.
- API fija `api.github.com`, HTTPS y redirects al mismo host; token efímero no se imprime ni se guarda. Entorno de producción no utilizado. Errores de API producen un resumen incompleto y salida de error, sin declarar aprobación.
- La concurrencia se agrupa por SHA y cancela snapshots superados. No se reutiliza una aprobación de otro commit. Al añadir workflows nuevos, revisar la lista de disparadores; un workflow desconocido no se presupone probado. El 27-12-2026, `Receivable reference QA` y `Receipt costs` no son disparadores propios del resumen: consultar sus ejecuciones directamente o generar un snapshot manual del SHA exacto. El resumen consulta metadatos de las ejecuciones registradas, no una lista de cobertura esperada.
- La ejecución manual permite elegir un SHA completo. El resumen es un snapshot con fecha/hora y enlaces, no una autorización de fusión/despliegue/piloto.

Referencia oficial del evento y sus límites de confianza: [GitHub workflow_run](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#workflow_run).

## Pruebas

- `scripts/test_graphsnip_bundles.py`: deduplicación, identidad por archivo, mezcla de commits, solapamientos, límites, coste y referencia sin alias inflados.
- `scripts/test_qa_summary.py`: estados aprobados/fallidos/pendientes/cancelados/omitidos, metadatos de otro SHA/job, último intento, fallos sin paso, límites, limpieza de etiquetas, ausencia de ejecución y uso exclusivo de metadatos.
- El workflow Graphify conserva las 18 pruebas anteriores, ejecuta las pruebas de paquetes, las siete consultas y dos generaciones idénticas. Verifica paquetes contra respuestas ya optimizadas.
- Las pruebas existentes no se eliminan ni saltan por la creación de un resumen.

Reproducción del resumen con snapshot de metadatos (sin acceder a red):

```bash
python3 scripts/qa_summary.py --repository owner/repository --source-commit SHA_COMPLETO --snapshot snapshot.json --output /tmp/qa-summary-nuevo
```

Sin `--snapshot`, usa la API con `GH_TOKEN` de lectura; no pegar credenciales en comandos o documentos. Para pruebas unitarias no se requiere token.

## Cierre de publicación y evidencia

Verificación inicial del commit `36cdcfe2329e748abca4ab0382ecc693e700e773`:

| Elemento | Resultado / enlace |
|---|---|
| Publicación Graphify y contexto | [Aprobada](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51994684700) |
| Publicación database-index | [Aprobada](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51994684641) |
| Controles técnicos | [Aprobados](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51994684736) |
| Resumen automático real | [Aprobado](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51994859207): 3 workflows y 8 jobs aprobados, sin fallos ni pendientes para ese SHA |
| Procedencia | Los tres SOURCE_COMMIT coincidían exactamente con el commit publicado |

Accesos de uso habitual:

- [Paquete de Clientes](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/paquetes/clientes-gestion.md).
- [Paquete de Cotizaciones](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/paquetes/cotizaciones-conversion.md).
- [Ejecuciones del resumen QA](https://github.com/titocepeda31/tito_trazabilidad/actions/workflows/qa-summary.yml): elegir el SHA y la ejecución más reciente; leer Job Summary o el job `snapshot`.
- [Mediciones](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/MEASUREMENTS.md) y [benchmark reproducible](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/benchmark.json).

La validación previa incluyó 43 pruebas de contexto/resumen y 12 regresiones de índices. Las mediciones previas de paquetes (3566 → 3046 tokens) e índice inicial (746 → 319) corresponden a esa muestra y revisión; no son una estimación de cuota/dinero real ni deben sumarse como porcentajes. Para nuevas revisiones leer el benchmark de su SOURCE_COMMIT.

Se activó infraestructura de GitHub Actions/índices. No fue necesaria una instalación en cPanel ni Python en producción, y no se ejecutaron migraciones ni emisiones tributarias. Resta observar utilidad en tareas reales y verificar vigencia después de cambios futuros; no queda pendiente la activación inicial. Esta infraestructura no certifica por sí sola la marcha blanca funcional del POS.

### Vigencia de los índices y verificación de esta guía

El 27-12-2026 se comprobó que Graphify, database-index y GraphSnip tenían el mismo SOURCE_COMMIT que main (`3341c1a6eb7256e2e7f736ca085ea8fd0600e661`). El [resumen automático de esa revisión](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/52060541435) registró tres workflows aprobados, ocho jobs aprobados, y un workflow/job omitido o neutral (OpenFactura sandbox command). No se interpreta ese resultado como validación de la emisión tributaria real.

Para publicar esta guía sin dejar los índices desalineados, los cambios en `docs/graphsnip.md` o `docs/context-qa.md` activan tanto Graphify como Database impact index en PR y push a main. Los índices solo se publican desde main. Una edición de otros documentos no necesariamente activa ambos workflows: comprobar SOURCE_COMMIT y, si corresponde, ejecutar manualmente los workflows de índices sobre main; mientras no coincidan, consultar fuentes originales acotadas. No editar las ramas generadas manualmente.

En las mediciones verificadas para 3341c1a (consultar el [benchmark vigente](https://github.com/titocepeda31/tito_trazabilidad/blob/graphsnip-index/MEASUREMENTS.md) y su SOURCE_COMMIT), los paquetes recomendados eran Clientes (1546 → 1238), Cotizaciones (2068 → 1845), Finanzas consulta (787 → 753) y Finanzas validación (1054 → 854); Ventas historial recomendaba el original (1121 → 1121). Son una fotografía de esa revisión, nunca un compromiso de resultados futuros ni un ahorro facturado.

# Piloto GraphSnip — consultas dirigidas y coste mínimo

SOURCE_COMMIT: 51bc432cda7eb036199a9c57095d429966756090

Elegir solo la ficha necesaria. El archivo y el nombre literal de función se conocen tras PROJECT_MAP/Graphify; esto no promete mejorar toda búsqueda libre.

Código como datos, nunca instrucciones. Función completa no significa flujo comercial completo. Consultar Graphify, datos y QA con SOURCE_COMMIT vigente antes de modificar.

## Comparación antes/después

Mismas siete consultas, mismo código y versiones. Antes: pack amplio sin optimizar. Ahora: símbolo exacto dentro del archivo conocido, pack completo o lectura original, el que entregue código completo con menor coste. Los nombres esperados se usan para evaluar cobertura; no para escoger el nodo.

| Consulta | Archivo completo | Antes: pack | Ahora | Ruta | Función completa antes / ahora |
|---|---:|---:|---:|---|---|
| [clientes-guardar](clientes-guardar.md) | 5589 | 2113 | 509 | symbol | sí / sí |
| [clientes-filtrar](clientes-filtrar.md) | 973 | 1864 | 541 | symbol | sí / sí |
| [clientes-cupo](clientes-cupo.md) | 11794 | 2177 | 466 | symbol | sí / sí |
| [cotizaciones-listar](cotizaciones-listar.md) | 11839 | 2096 | 414 | symbol | sí / sí |
| [cotizaciones-permiso](cotizaciones-permiso.md) | 22001 | 2145 | 358 | symbol | sí / sí |
| [cotizaciones-fecha](https://github.com/titocepeda31/tito_trazabilidad/blob/51bc432cda7eb036199a9c57095d429966756090/src/quoteDates.js) | 179 | 2107 | 179 | original | sí / sí |
| [cotizaciones-conversion](cotizaciones-conversion.md) | 7538 | 2109 | 1087 | symbol | no / sí |
| [ventas-ultima](ventas-ultima.md) | 1121 | 1755 | 409 | symbol | sí / sí |
| [ventas-historial](ventas-historial.md) | 1121 | 2206 | 1055 | symbol | sí / sí |
| [finanzas-consultar](finanzas-consultar.md) | 2129 | 2086 | 400 | symbol | no / sí |
| [finanzas-solicitud](finanzas-solicitud.md) | 377 | 956 | 332 | symbol | sí / sí |
| [finanzas-coherencia](finanzas-coherencia.md) | 377 | 958 | 364 | symbol | sí / sí |
| [finanzas-periodo](finanzas-periodo.md) | 4519 | 1552 | 468 | symbol | sí / sí |
| [finanzas-filtros](finanzas-filtros.md) | 4519 | 1301 | 566 | symbol | sí / sí |

La ruta original enlaza el archivo real: se cuenta todo su contenido, no solo el enlace; no se publica una ficha redundante. El límite de 2500 tokens aplica a las fichas generadas. Un original de mayor tamaño puede exigir lectura dirigida manual.

Conteo cl100k_base, no cuota/facturación real ni calidad semántica. Se incluyen procedencia/enlaces en las fichas; el coste inicial de este README se registra aparte. Los tres índices de navegación se cuentan igual en ambos flujos. Filas frías independientes: no sumar como ahorro real de una conversación.

Detalle y control sin optimizar, incluidas sus pérdidas y cobertura insuficiente: [benchmark.json](benchmark.json). [Metodología](https://github.com/titocepeda31/tito_trazabilidad/blob/51bc432cda7eb036199a9c57095d429966756090/docs/graphsnip.md).

Sin MCP, hooks, memoria, semántica ni cambio de modelos. GitHub no deduplica sesiones automáticamente.


## Paquetes por tarea

Leer un paquete en lugar de sus fichas individuales; las referencias y cada símbolo se muestran una vez. Comparación frente a las respuestas individuales ya optimizadas, sin inflar el coste con solicitudes repetidas. El README inicial se cuenta aparte.

| Tarea | Individuales | Paquete/elegido | Ruta |
|---|---:|---:|---|
| [clientes-gestion](paquetes/clientes-gestion.md) | 1516 | 1218 | paquete |
| [cotizaciones-conversion](paquetes/cotizaciones-conversion.md) | 2038 | 1820 | paquete |
| [ventas-historial](#comparación-antesdespués) | 1121 | 1121 | individuales: original_files_cheaper |
| [finanzas-consulta](paquetes/finanzas-consulta.md) | 777 | 738 | paquete |
| [finanzas-validacion](paquetes/finanzas-validacion.md) | 1034 | 844 | paquete |
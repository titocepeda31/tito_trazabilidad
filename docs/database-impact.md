# Índice de impacto de procesos y base de datos

Tarea [#65](https://github.com/titocepeda31/tito_trazabilidad/issues/65). Complementa Graphify; no lo reemplaza.

## Uso por asistentes

1. Abrir la rama generada `database-index`, leer `SOURCE_COMMIT.txt` y comprobar el commit analizado.
2. Consultar `procesos/venta.md` para POST /sales; para otras rutas, buscar en README.md.
3. Invertir la consulta con `tablas/<tabla>.md`: CRUD, rutas candidatas, FKs y triggers declarados.
4. Consultar `archivos/backend/private/<archivo>.php.md` o `matriz-crud.md` para evidencia.
5. Validar archivo/línea, requisitos, permisos y matriz QA antes de cambiar código. No confundir posibilidades con efectos efectivamente observados.

## Generación local (checkout limpio)

```sh
python3 -m unittest discover -s scripts -p test_database_impact.py
python3 scripts/database_impact.py
```

Salida: `database-impact-output/`. El generador exige un directorio de salida nuevo. No usa librerías externas ni se conecta a MySQL. Solo inspecciona PHP de backend y migraciones SQL numeradas (incluyendo sufijos como 043b); no analiza volcados, datos reales, credenciales ni archivos de configuración. No despliega ni ejecuta migraciones.

## Automatización

GitHub Actions genera el artefacto al cambiar backend, migraciones o generador. Solo desde main se publica la rama de índice dedicada, sin modificar main ni forzar push. No ejecutar trabajos programados. La rama de índice no contiene código de aplicación ni datos reales.

## Alcance y QA

Análisis heurístico de literales SQL, rutas Slim y funciones PHP llamadas por nombre. C/U indica upsert. Las relaciones de migraciones son históricas, no necesariamente vigentes. Se normalizan nombres calificados (base.tabla) y se incluyen tablas referenciadas por claves foráneas; los candidatos detectados únicamente en literales SQL PHP se identifican por separado con su procedencia y pueden incluir alias o CTE. El resumen distingue ambos grupos; no representa un inventario de producción. No detecta todo el SQL dinámico, fragmentado, llamadas dinámicas, triggers ejecutados, cascadas, ni todos los módulos frontend. Confirmar impacto real con pruebas de venta normal, pagos mixtos, stock/series, caja, comisiones, reservas, garantías y rollback en entorno QA aislado. No afirmar que todas las operaciones de una ruta ocurren en cada venta. Las pruebas unitarias del generador no sustituyen las pruebas funcionales de venta.

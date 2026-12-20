# Índice de impacto de procesos y base de datos

Tarea [#65](https://github.com/titocepeda31/tito_trazabilidad/issues/65). Complementa Graphify; no lo reemplaza.

## Uso por asistentes

1. Abrir la rama generada `database-index`, leer `SOURCE_COMMIT.txt` y comprobar el commit analizado.
2. Consultar `procesos/venta.md` para POST /sales; para otras rutas, buscar en README.md.
3. Invertir la consulta con `tablas/<tabla>.md`: CRUD, rutas candidatas, FKs y triggers declarados; sección Schema Map con columnas, tipos, claves e índices declarados.
4. Consultar `archivos/backend/private/<archivo>.php.md` o `matriz-crud.md` para evidencia.
5. Validar archivo/línea, requisitos, permisos y matriz QA antes de cambiar código. No confundir posibilidades con efectos efectivamente observados.

## Generación local (checkout limpio)

```sh
python3 -m unittest discover -s scripts -p test_database_impact.py
python3 -m unittest discover -s scripts -p test_schema_map.py
python3 scripts/database_impact.py
```

Salida: `database-impact-output/`. El generador exige un directorio de salida nuevo. No usa librerías externas ni se conecta a MySQL. Solo inspecciona PHP de backend y migraciones SQL numeradas (incluyendo sufijos como 043b); no analiza volcados, datos reales, credenciales ni archivos de configuración. No despliega ni ejecuta migraciones.

## Automatización

GitHub Actions genera el artefacto al cambiar backend, migraciones o generador. Solo desde main se publica la rama de índice dedicada, sin modificar main ni forzar push. No ejecutar trabajos programados. La rama de índice no contiene código de aplicación ni datos reales.

## Alcance y QA

Análisis heurístico de literales SQL, rutas Slim y funciones PHP llamadas por nombre. C/U indica upsert. Las relaciones de migraciones son históricas, no necesariamente vigentes. Se normalizan nombres calificados (base.tabla) y se incluyen tablas referenciadas por claves foráneas; los candidatos detectados únicamente en literales SQL PHP se identifican por separado con su procedencia y pueden incluir alias o CTE. El resumen distingue ambos grupos; no representa un inventario de producción. No detecta todo el SQL dinámico, fragmentado, llamadas dinámicas, triggers ejecutados, cascadas, ni todos los módulos frontend. Confirmar impacto real con pruebas de venta normal, pagos mixtos, stock/series, caja, comisiones, reservas, garantías y rollback en entorno QA aislado. No afirmar que todas las operaciones de una ruta ocurren en cada venta. Las pruebas unitarias del generador no sustituyen las pruebas funcionales de venta.

## Schema Map (historial DDL)

El índice por tabla incluye declaraciones identificadas en CREATE TABLE, ALTER TABLE (ADD, MODIFY, CHANGE, DROP y RENAME de columna) y CREATE/DROP INDEX. Registra tipos, nulabilidad explícita, presencia de DEFAULT, AUTO_INCREMENT y claves primarias/únicas, índices, CHECK y FK con columnas. Conserva el archivo y la línea de cada declaración, también para literales DDL completos de migraciones condicionales como SQL 105. Los triggers declarados se mantienen en su sección separada. No publica valores literales ni expresiones CHECK.

Es un historial estático de declaraciones, no una reconstrucción del esquema efectivo: no ejecuta SQL, no determina si una condición se cumplió, no reconstruye el esquema base no versionado ni interpreta todas las formas de SQL dinámico, cambios de índice/tabla o expresiones complejas. Las columnas o restricciones omitidas NO implican ausencia. Verificar la migración y el esquema autorizado antes de modificar una tabla. Los contadores schema_map_tables y schema_map_declarations reflejan cobertura declarativa, no el inventario real.

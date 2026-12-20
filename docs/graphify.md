# Graphify — piloto de navegación sin IA externa

Versión fijada: graphifyy 0.9.131. Referencia: https://github.com/Graphify-Labs/graphify y https://docs.graphify.com/open-source/configuration/cli.

## Para asistentes que trabajan desde ChatGPT

Leer primero `AGENTS.md` y `PROJECT_MAP.md` directamente en GitHub. No se requiere instalar nada en el teléfono. El conector GitHub no ejecuta automáticamente Graphify ni asegura acceso directo al JSON de un artifact; usar el mapa Markdown como entrada inicial. Con una terminal y el artefacto descargado se puede consultar el grafo con `graphify query "SellPanel" --graph graphify-out/graph.json --budget 1000`.

## Ejecución en GitHub Actions

El workflow Graphify pilot genera un artefacto temporal (7 días) en la rama piloto. Una vez que el workflow esté disponible en la rama predeterminada se podrá ejecutar manualmente desde Actions. No hace commits automáticos ni despliegues. El artefacto contiene solo el JSON y reporte de Graphify, no el repositorio.

Instalación aislada en runner con Python 3.12. Se copia únicamente código rastreado de src (JS/JSX/TS/TSX, sin configuraciones o archivos ocultos) y la entrada Slim con los módulos PHP que declara directamente, excluyendo configuración/bootstrap, credenciales y archivos de datos. La fase de análisis no recibe secretos, usa modo solo código y desactiva backends LLM. No utiliza la base de datos ni requiere claves Graphify/OpenAI. No ejecutar la aplicación.

## Criterios de aceptación

- La ejecución produce graph.json y GRAPH_REPORT.md no vacíos, con nodos del código.
- El grafo incluye módulos frontend y backend (comprobar una vez generado).
- Comparar navegación de ventas, caja y proveedores mediante el índice y el grafo.
- Revisar el resultado antes de adoptar actualizaciones automáticas.
- Medir ahorro real en búsquedas y uso de modelos con varias tareas equivalentes; no asumir un porcentaje.

No es una prueba funcional del POS. El mapa inicial permanece utilizable incluso si falla el runner. La actualización automática a largo plazo y el almacenamiento de un grafo versionado se decidirán después de validar tamaño, exactitud y utilidad; no se ha habilitado un servicio Graphify Cloud.

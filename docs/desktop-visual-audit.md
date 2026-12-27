# Auditoría visual PC — #132 / #134

Base main `dae57c21e4c399a4538ca9a06094fe57361b3fab`. AGENTS, PROJECT_MAP,
Graphify y database-index consultados; SOURCE_COMMIT de ambos índices coincide
con esta base. No se edita manualmente ninguna rama generada.

## Alcance y decisiones

| Prioridad / módulo | Evidencia y decisión |
|---|---|
| Garantías | Se continúa PR133/#132. Formularios, filtros, historial, controles y subpaneles existentes; navegación envuelve en PC. Pruebas y evidencia independientes. |
| Servicio técnico | Formularios apilados y paneles sin separación. Se corrigen columnas de campos, separación y ficha/avance en paralelo en pantalla grande; historial completo debajo. |
| Documentos tributarios | Opciones administrativas quedaban fuera de vista horizontal en PC; configuración en una columna. Navegación envuelve y configuración usa dos columnas. Registro/filtros ya adaptables: conservados. No integra ni duplica los cambios de controles/etiquetas del PR72. |
| Devoluciones / notas de crédito | Formulario de devolución y consulta de NC de desarrollo: sin defectos operativos observados. Conservados. No se emite ni recupera documento externo. |
| Cajas / gavetas | Arqueo limitado a 580 px: billetes y monedas apilados con espacio vacío a la derecha. El formulario usa el ancho existente y separa ambas denominaciones en PC. Cierre ciego, cálculos y permisos intactos. Listado/filtros de gavetas: conservados. |
| Inventario / recepción | Inventario y recepción ya aprovechan escritorio. Checkbox de generación de SKU en Nuevo producto tenía 42 px de alto y texto separado; se ajusta el modal localmente. Recepción, sus líneas e historial se conservan. Costos/impuestos de #117 quedan fuera de esta tarea visual. |
| Ventas / historial | Total se partía en dos líneas a 1366 px. Se mantiene indivisible en su celda; desplazamiento interno de tabla conservado. POS, detalle y demás filtros se conservan. |
| Clientes / cheques / transferencias | Formularios y filtros ya adaptables en los escenarios revisados. Conservados; no se activa transferencia múltiple ni se registran pagos. |
| Roles / usuarios | Matriz, formularios y controles existentes conservados. No se cambian permisos ni valores predeterminados (#122). |

## Pruebas

`tests/operationsWorkspace.browser.mjs` carga los componentes productivos mediante
Vite. Para los componentes que viven en main.jsx, un transform **solo de pruebas**
expone Inventory, SalesPanel, SellPanel y UsersPanel y omite el arranque de App,
OneSignal y service worker. No copia su lógica ni cambia la compilación productiva.

- 1920×1080,1366×768 y390×844; menú expandido y contraído mediante las clases reales.
- 15 escenarios: servicio, DTE, devolución, NC, turno, gavetas, inventario, recepción,
POS, historial de ventas, clientes, cheques, transferencias, roles y usuarios.
- Estados adicionales: avance/reparación, configuración DTE, arqueo, modal de producto,
producto recibido/historial, carrito, detalle de venta, cliente y rol nuevos.
- Comprobaciones de desbordamiento, tamaño de controles, columnas de servicio/DTE,
billetes/monedas y ausencia de esperado durante el arqueo abierto.
- Los fixtures rechazan toda escritura y las solicitudes de navegador fuera del
servidor local. Datos ficticios, sin conexión al negocio, proveedor ni correo.
- El workflow `operations-ux.yml` adjunta PNG y reportes JSON por módulo; ejecuta
regresiones JS/componentes existentes de pagos y crédito, además de compilación.
- Las primeras fallas fueron rutas/selecciones incompletas del fixture. Se corrigió
la prueba; no se cambió la aplicación para satisfacer mocks incompletos.

Los artefactos y la ejecución final se enlazan en el PR135 y en la incidencia134.
Garantías usa `warranty-ux.yml` en PR133, con 60 capturas de 10 pantallas y estados.

## Límites y pendientes

La evidencia corresponde a componentes con respuestas simuladas y shell de QA,
no a una sesión real instalada ni a todos los estados comerciales posibles.
Quedan revisión de Alejandro, autorización de fusión y comprobación de la
instalación actualizada. No se certifican aquí reglas jurídicas ni operación
tributaria. Sin API/BD/migraciones, cambios comerciales, activación de operaciones
múltiples, correos, documentos externos, fusión o despliegue.

Tras una fusión autorizada, verificar publicación de ambos índices y coincidencia
de sus SOURCE_COMMIT con main. No confundir el índice validado en PR con publicación.

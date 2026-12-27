# Documentos tributarios: navegación por tarea (#165)

Base de implementación: main efb9fe2. Graphify y database-index verificaban ese mismo SOURCE_COMMIT al comenzar. No se amplía GraphSnip. PR72 (política visual) y PR39 (despacho anticipado) siguen independientes; no se integran sus ramas. #97 mantiene la validación externa pendiente.

## Dónde realizar cada tarea

| Tarea | Acceso |
|---|---|
| Consultar folio, venta, RUT, fecha y estado SII informado | Documentos comerciales, entrada predeterminada |
| Preparar desde venta confirmada | Ventas por revisar → Revisar venta; reutiliza el borrador existente |
| Ver snapshot, revisión fiscal o descarte motivado | Ver borrador desde registro/revisión; Consultar borradores y descartados desde ventas |
| Consultar proveedor sin reemitir | Consulta contextual del registro o Consultar en OpenFactura |
| Revisar intento reservado/incierto/rechazado | Revisión de emisiones, conserva expedientes y cotejo |
| Preparar guía por entrega existente | Guías de despacho; no confundir propuesta interna y DTE52 conciliado |
| Ver y cotejar un original externo | Administración → Originales registrados |
| Versionar emisor/base de precios | Administración → Configuración tributaria |
| Versionar política de tarjeta | Administración → Política de pagos con tarjeta |
| Registrar comprobante de tarjeta | Revisar venta → Registrar comprobante; vuelve a esa venta |
| Clasificación masiva con vigencia/evidencia | Productos / Precios → Impuestos por producto; conserva filtros al regresar |
| Estado, PDF y XML de desarrollo | Piloto → Documentos de desarrollo |
| Boleta/factura manual de ensayo de venta anterior | Herramientas técnicas → Ensayos de boletas y facturas; solo original 33/39, no repite un original registrado |
| NC manual de ensayo | Herramientas técnicas → Ensayos de notas de crédito |
| Laboratorio y sandbox DTE33 anterior | Herramientas técnicas → Laboratorio; las pruebas anteriores se conservan por falta de equivalencia funcional demostrada |
| Guía JSON anticipada y reversión de ensayo | Herramientas técnicas, accesos separados; flags privados existentes |

## Contratos y límites

DteCardPolicyPanel conserva modo `all` como compatibilidad; `policy` muestra solo configuración y `sale` carga el comprobante de una venta mediante initialSaleId. Las escrituras siguen usando los mismos endpoints, expected_id/policy_id y request_id. Una respuesta incierta bloquea navegación interna y vuelta contextual; el reintento usa el mismo cuerpo. El retorno de la clasificación tributaria también se bloquea mientras guarda o hay resultado incierto.

El DteSaleTest dentro de la preparación comercial pasa a consulta `readOnly`. El flujo de boleta/factura de desarrollo del POS y la automatización existente no se modifican. La NC operativa continúa ligada a una devolución confirmada en ReturnsPanel/DteReturnCredit; no se introduce otra devolución ni reposición. La NC de ensayo con cantidades manuales se conserva exclusivamente en el acceso técnico. La preparación manual 33/39 para una venta existente también permanece en un acceso técnico separado, sin ampliar elegibilidad. El registro de desarrollo ofrece Ver detalle y XML para cada documento confirmado y consulta de todos los intentos de la venta, incluidas NC parciales sucesivas, sin preparar ni emitir desde esa vista.

Las herramientas técnicas requieren la respuesta explícita environment=development y production_enabled=false de /dte/config. No es un permiso nuevo: DtePanel y el catálogo conservan acceso administrativo desde main; el backend conserva adminOnly, empresa y habilitaciones privadas. Cajero estándar mantiene su flujo contextual autorizado en POS; encargado con rol personalizado no gana acceso administrativo. El agrupamiento visual no sustituye estos controles.

Sin cambios de backend, esquema, precios, stock, pagos, elegibilidad automática ni recuperación de emisiones. Emisión oficial deshabilitada. No hay llamadas de emisión externa en estas pruebas. Se retira el acceso manual «Nuevo borrador» de navegación diaria, con alternativa comprobada en revisión de ventas; endpoints y código histórico permanecen. No se borran tablas, historial, rutas ni capturas anteriores.

## Matriz de QA

| Verificación | Evidencia |
|---|---|
| Navegación diaria, borrador/detalle/descarte visible, originales, guía, incertidumbre, tarjeta contextual/política, separación NC y regreso de impuestos | tests/dteWorkspace.browser.mjs, datos ficticios, cero escrituras en recorridos de navegación |
| Política con respuesta incierta bloquea navegación y reintenta cuerpo idéntico | Mismo test, POST ficticio rechazado localmente, sin red externa |
| 1920×1080, 1366×768, 390×844, menú abierto/cerrado | Mismo test, capturas en artifact operations-desktop-screenshots/dte-workspace; comprobación de desbordamientos y errores de página |
| Configuración emisora y layout vigente | tests/operationsWorkspace.browser.mjs (caso dte) |
| Catálogo/editor/hoja de vida, precio y resultado incierto | tests/productsPrices.browser.mjs |
| NC técnica, original incierto/sin XML/duplicado, confirmar una vez | tests/sandboxCreditNote.browser.mjs; fixture de registro indica technical explícitamente |
| Ventas, tarjeta, crédito, NC parciales sucesivas, aislamiento y permisos | Regresiones existentes tests/qa/check-schema.sh, dte-auto.sh, return-authorizations.sh; workflow dev-tax-automation activado por estos archivos |
| Guía52 y conciliación sin emisión | Workflow dte52-validation, payload/XSD y regresión comercial |

Resultados Actions se registran en PR/#165 para el SHA exacto; no inferir aprobación por esta matriz. PHP/MariaDB no están instalados en el ejecutor local: QA HTTP/SQL se ejecuta en Actions con base desechable y proveedor simulado. La prueba de navegación usa los componentes reales y respuestas ficticias; no certifica una sesión real del negocio, al proveedor OpenFactura ni emisión SII. El worker PDF se representa por URL inerte en esta prueba de navegación; no se ensaya allí renderizar PDF. Conserva las pruebas existentes de archivos/recuperación. Aceptación funcional autenticada y validación externa permanecen pendientes. Sin migración, fusión ni despliegue en esta entrega.

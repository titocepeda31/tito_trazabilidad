# DTE 52: esquema y conexión comercial

Issue #109 / PR #110. Base revisada: main e05c458. AGENTS/PROJECT_MAP e índices
Graphify/database-index coincidentes. #104 ya integrado; #97 conserva el rechazo
histórico. Se encontró PR39 en borrador con antecedentes de despacho anticipado,
no una implementación nueva para integrar automáticamente. Trabajo reservado en #109.

## Fuentes y hallazgos comprobados

- [Esquema oficial SII](https://www.sii.cl/servicios_online/3532-formato_xml-3811.html),
  ZIP `https://www.sii.cl/factura_electronica/factura_mercado/schema_dte.zip`.
  SHA256 `59429e27879824e9eecb0942cee733f7cf93cb61f8b80d5f5a34bcd22b6c5bee`.
  DTE_v10.xsd: Encabezado/Transporte contiene FchSalida/HraSalida/FchLlegada;
  IdDoc no los admite. #104 conserva esa corrección.
- El mismo XSD limita Detalle a60 y Patente/PatenteCarro a8 caracteres. El código
  aceptaba80 y10. Se corrigen guía comercial, laboratorio y controles de formulario.
  La guía fija del laboratorio exige salida/llegada del día, como su alcance actual.
- [Resolución SII144/2026](https://www.sii.cl/normativa_legislacion/resoluciones/2026/reso144.pdf),
  resolutivo7.4: hora de salida opcional. No se convierte en dato obligatorio.
  No se agregan transporte tercerizado ni traslados prolongados; siguen fuera del piloto.
- [OpenFactura oficial](https://docsapi-openfactura.haulmer.com/), colección pública
  RztfvrGa: OF-08 es validación de esquema. API POST de documentos de desarrollo
  `/v2/dte/document`; respuesta y archivos mediante las rutas ya implementadas.
  Hay muestra DTE52 con IndTraslado3/TipoDespacho2: es un ejemplo de otra operación,
  no una regla para sustituir IndTraslado1 (venta) del proyecto.

Rechazo histórico: Actions51107651894, guía sin folio, UUID
4a3e8d87 (prefijo del marcador). El diario guardó HTTP400/OF-08, no el detalle crudo.
Se confirmó la ubicación errónea de fechas del payload. No se puede concluir que
fuera el único error remoto; límites60/8 adicionales tampoco explican aquel caso
único de una línea y patente BBBB12. Mantenerlo sin reenvío ni alteración de diario.

## Qué verifica el XSD y qué sigue pendiente

`scripts/check-dte52-payload.php` usa los generadores comercial/laboratorio reales
con datos sintéticos, sin cargar configuración de aplicación. El verificador Python
extrae las declaraciones ORIGINALES de Encabezado/Detalle del XSD, con todos sus
tipos/imports locales, y valida proyecciones XML en el orden del esquema. El JSON
API no tiene orden semántico. No se demuestra cómo serializa OpenFactura ese JSON.

Folio0 del request se sustituye por1 SOLO en la proyección de prueba: el folio real
lo asignará el proveedor. No se fabrica un TED ni una firma. Las proyecciones NO
son una guía completa ni validan firma, timbre, recepción SII o PDF. Controles
negativos: fechas en IdDoc y patentes/carros9 caracteres deben ser rechazados.

El ZIP se descarga solo del SII, con tamaño y SHA fijados. Si cambia, CI exige
revisión explícita. `--xml <archivo>` permite validar el XML completo recuperado
contra el XSD ORIGINAL seleccionado por raíz: DTE_v10 para DTE y EnvioDTE_v10
para EnvioDTE (que incluye DTE_v10), sin quitar requisitos ni extraer el documento
para omitir el sobre. Rechaza otras raíces/espacios de nombres, red, entidades y DOCTYPE.
La validación completa de la guía105414 y la recuperación se detallan al final.

## Dos flujos existentes, sin fusionarlos implícitamente

| Flujo | Origen | Orden actual | Efectos comerciales |
|---|---|---|---|
| Guía comercial | quote_dispatches + venta de cada entrega | Venta/despacho registrado → guía conciliada → factura con referencia52 | Guía y preparación de factura no descuentan stock ni cobran otra vez |
| Entrega anticipada de desarrollo | advance_dispatches + reserva de venta | Factura33 de prueba con XML → entrega parcial/final → guía interna referida a esa factura | Una salida por entrega, saldo pendiente exacto y garantías por lo recibido |

La fuente de guía comercial verifica empresa, cliente/RUT histórico, bodega,
productos, cantidades y series no revertidas. Su factura posterior exige guía
confirmada, XML conciliado, hash, identidad, totales, detalle, series y mismo período.
Se toma folio/fecha desde evidencia de servidor, nunca del formulario. La factura
usa Referencia/TpoDocRef52/FolioRef/FchRef. Un intento incierto o no conciliado bloquea.

La entrega anticipada conserva su gate HTTP cerrado. Las pruebas de dominio invocan
la transacción existente SOLO en base desechable sin habilitar el endpoint. Su guía
interna JSON NO es XML fiscal ni autoriza transporte. Invertir este orden para
facturar después del despacho anticipado requeriría decisión de negocio y diseño
de asociación/conciliación; no se cambia ni se inventa una segunda venta o factura.

## Pruebas y límites operativos

- Regresión PHP: fechas/conciliación,60/61 líneas,8/9 caracteres, hora opcional.
- CI XSD: payloads reales de generadores, controles negativos y reporte sin datos reales.
- Regresión comercial con MariaDB desechable: vínculo despacho/cliente/bodega/líneas,
  aislamiento, intento incierto/duplicado, referencia52 de factura posterior,
  manipulación de receptor/series y stock/caja sin repetición. Las filas de resultado
  del proveedor son FIXTURES de evidencia histórica, no una emisión o conciliación real.
- Regresión de dominio anticipado: prueba faltante de factura no mueve stock;
  entregas parcial/final, replay y rechazo de sobreentrega con movimientos reales
  del motor en base temporal y sin reabrir el gate HTTP.
- Se ejecutan además las regresiones existentes de boleta/factura/NC y automatización.

Nuevo comando exacto `/openfactura-sandbox public-guide`: prepara UNA guía52 aislada,
no suite, con UUID/diario previo y límites del runner existente. Se ejecutó una vez
con autorización específica de Alejandro, después de integrar #110.
Una recuperación posterior debe leer XML/PDF del MISMO folio; no repetir POST ante
incertidumbre. No usar el comando para eludir conciliación del intento histórico.

Sin migraciones, producción, activación de operaciones múltiples ni despliegue.
No declarar guía lista para uso fiscal/transporte por el éxito de estas pruebas.


## Emisión única autorizada y archivos comprobados

PR #110 integrado con autorización en `395929070e86895c4aa13cd7883189eea805aa73`.
Technical checks51224104608, Graphify51224105093 y database-index51224104495
aprobados; ambos SOURCE_COMMIT publicados coinciden con ese commit.

- [Emisión51224144728](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51224144728):
  una sola solicitud POST de guía52, HTTP200, folio105414 confirmado. GET XML200;
  primer GET PDF400. El run falla por descarga, no por emisión. No se repite POST.
- [Recuperación51224385889](https://github.com/titocepeda31/tito_trazabilidad/actions/runs/51224385889):
  solo GET del mismo folio, resultado passed/files_validated. Artefacto17617690858.
- XML11763bytes, SHA256 `051a56c5aca2b7fc559868c41bb3ff02463f83a6addbd2371ee6fca4377dc01f`.
  PDF107510bytes, SHA256 `aff1579c1b5f80b50e03340ae98ab24af32df21b6f64d86b1ec533e6fa1bc3ea`.
  Descargas GET independientes coinciden con los hashes del diario de Actions.
- XML completo con raíz EnvioDTE pasa EnvioDTE_v10 oficial y sus imports/includes
  sin quitar firma/TED ni otros elementos. El checker inicialmente usaba DTE_v10
  para cualquier raíz y rechazó el sobre; se corrige selección estricta de raíz.
  Regresión local del checker: DTE extraído válido aceptado; raíz desconocida, espacio\n  de nombres ajeno, DOCTYPE y documento interno sin IdDoc rechazados. PDF parseado\n  con pdftotext: folio105414, guía de despacho, marcador PRUEBA TITO y patenteBBBB12\n  presentes. No se valida criptográficamente la firma ni se certifica aceptación SII.
- El intento histórico OF08 sin folio queda intacto y sin reenvío. Esta guía nueva
  demuestra aceptación actual del payload fijo de laboratorio; no establece la causa
  única del rechazo antiguo ni prueba una entrega comercial en la base de la aplicación.

Validación funcional pendiente: prueba de usuario en la versión instalada con
datos de QA para el flujo comercial. Integración del checker y evidencia final de
CI se registran en issue109/PR111. Emisión oficial y
el gate de despacho anticipado continúan deshabilitados. No hay autorización para
nuevas emisiones externas ni para modificar el orden de los dos flujos existentes.

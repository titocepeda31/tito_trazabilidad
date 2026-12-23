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
contra DTE_v10 ORIGINAL sin quitar requisitos, con red/entidades/DOCTYPE bloqueados.
No se dispone aún de un XML52 confirmado del caso actual: validación completa,
XML/PDF del proveedor y aceptación externa pendientes de autorización de sandbox.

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
no suite, con UUID/diario previo y límites del runner existente. No se ejecutó.
Requiere autorización específica de emisión e integración autorizada del PR.
Una recuperación posterior debe leer XML/PDF del MISMO folio; no repetir POST ante
incertidumbre. No usar el comando para eludir conciliación del intento histórico.

Sin migraciones, producción, activación de operaciones múltiples, deploy ni merge.
Los índices publicados de main se verifican al terminar; regenerar/publicar este
cambio solo después de una integración autorizada. No declarar guía lista para
uso fiscal/transporte por el éxito de estas pruebas locales/simuladas.

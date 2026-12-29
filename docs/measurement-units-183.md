# #183 — fase1: unidades base controladas

Base de desarrollo: main de7e4e1a2122375b71d2ced0a9bec5d6cea3b832, índices Graphify/database-index/GraphSnip del mismo SHA. No se ha conectado al hosting ni modificado datos reales.

## Contrato

`measurement_units.php` centraliza normalización y política fraccionaria API; `measurementUnits.js` hace lo mismo para UI/importación/XML, con vectores compartidos de prueba para detectar divergencias. `decimalQuantity` sigue siendo el validador existente de milésimas: no se reescribe el motor de stock, importes, monedas ni redondeo CLP.

| Código base | Aliases admitidos | Precisión | Documento |
| --- | --- | --- | --- |
| unidad | UN, UND, U, unidad/unidades | Enteros | UN |
| kg | KG, kilo/kilos, kilogramo/kilogramos | 3 decimales | KG |
| litro | LT, L, litro/litros | 3 decimales | LT |
| metro | MT, M, MTR, metro/metros | 3 decimales | MT |

No convertir automáticamente g/cm, cajas, paquetes, rollos, CLP ni UF. m²/m³ quedan evaluados pero diferidos: necesitan la misma propagación documental, política de precisión/snapshots y pruebas antes de ampliar el enum. No añadirlos libremente al catálogo.

Productos nuevos, importación y alta en recepción comparten validación. Recepción XML compara la medida canónica del documento con el producto; no convierte cantidades por un alias. POS, cotizaciones, recepción, traslados y previews comerciales conservan `decimalQuantity` y consultan la política central de fracciones. Los controles de series siguen exigiendo unidad/enteros. Las comparaciones enteras específicas de devoluciones/crédito permanecen con su contrato existente; su regresión HTTP se ejecuta en el harness.

La API `/products/units` expone el catálogo disponible para la empresa; alta y recepción lo usan con fallback a las tres unidades heredadas cuando el backend no soporta el endpoint. La edición existente no admite cambiar sale_unit. El ranking por familias añade metros como columna separada, nunca suma cantidades de medidas diferentes. La guía anticipada reutiliza el código documental central. La propagación general de documentos e historial pertenece a la fase3; no se declara lista para operación real.

## Habilitación y migración

Por defecto metro no se ofrece ni se puede crear. Solo para empresa sintética aislada: `TITO_MEASURE_UNITS_QA_<id>=1` y migración114 completa. El flag controla admisión de productos nuevos; no es un interruptor para reinterpretar existencias ya creadas. No usarlo en Don Roberto ni en datos de negocio. El contrato legado de unidad/kg/litro funciona sin SQL114.

SQL114 inspecciona primero metadata real de las dos columnas `products.sale_unit` y `quote_items.sale_unit`: solo acepta enum heredado o enum ampliado conocidos, NOT NULL y default unidad. Rechaza tipos, unidades o defaults desconocidos. Luego añade metro a ambos enums y crea un trigger que conserva la unidad base de los productos existentes, consistente con la API actual. No rellena historial, no convierte stock, no cambia precios ni recalcula operaciones anteriores.

El DDL base inspeccionado fue exclusivamente el fixture QA versionado, no prueba del esquema real. SQL114 requiere respaldo y revisión de metadata/permisos reales antes de autorización de ejecución. MySQL/MariaDB DDL hace commits implícitos: no prometer rollback ni reejecutar a ciegas tras fallo parcial. El ensayo valida reejecución sobre ambos estados esperados. La migración usa procedimiento/trigger con DELIMITER; el subconjunto SQL del DB Manager revisado (commit18e67fa39436c64798950ca423bf32b7f3a0a4fd) los rechaza. No reducir esa política para aplicarla automáticamente: la vía de ejecución deberá revisarse/autorizarse aparte. No se ha ejecutado SQL en hosting.

## Historial y dependencias

La fase1 no infiere unidad histórica de sale_items: el esquema legado no la guarda. Se mantiene el bloqueo de edición y se refuerza en DB si se instala114. Snapshots inmutables de unidad/factor/cantidad base y comercial/precios son prerrequisito de las presentaciones (fase2); no habilitar presentaciones ni conversiones sin esos snapshots. Conserva quote_items.sale_unit existente.

Las presentaciones tendrán un único saldo base por producto/bodega y precio explícito por empresa, no otro stock ni precio por bodega. Quedan pendientes dos decisiones consultadas al usuario: presentaciones completas versus fraccionables y formato explícito versus coma decimal de cantidades importadas. No decidir esas políticas por defecto: afectan precio y existencias. El importador conserva por ahora la interpretación textual heredada (por ejemplo, «1,250» puede significar1250); las pruebas de kg/litro fraccionario usan cantidades numéricas inequívocas JSON/hoja de cálculo. No se presenta esa ambigüedad textual como resuelta.

## QA

- PHP: aliases válidos/rechazos, mapa documental, precisión3, enteros, límites, negativos y feature off.
- JS: mismos vectores y las regresiones existentes; build.
- UI: creación kg/metro controlada en escritorio/móvil, stock inicial0, catálogo ampliado visible solo tras respuesta habilitada del servidor; regresión Productos/Precios.
- HTTP/MariaDB desechable: SQL114 dos veces; catálogo por empresa, admisión cerrada en otra empresa, recepción y venta1.25kg/litro,2.5m y enteros, redondeo CLP, devolución parcial, reintento sin doble stock, stock insuficiente, series y bloqueo histórico. Se ejecuta con `QA_MEASUREMENT_UNITS=1 bash tests/qa/check-schema.sh`, junto a regresiones comerciales del piloto.
- No se emiten DTE reales. La validación integral de boleta/factura/NC/guía por unidad/presentación y XSD se completa en fase3. No se certifica despliegue ni esquema productivo.

# Apertura interna de cajas — #183

Dos productos existentes (SKU caja y SKU unidad), cada uno con precio independiente.
La relación fija cuántas unidades contiene una caja, sin convertir stock al crearla.
Bodegas → Abrir caja permite revisar y confirmar una conversión en una misma ubicación.
Ejemplo: 1 caja de 6 → 0 cajas y 6 sueltas; vender 2 por el POS deja 4 sueltas.
No es una venta fraccionada de caja ni una recepción de mercadería.

## Alcance y habilitación

Administrador autenticado de la empresa, productos activos `sale_unit=unidad` y sin
series. No se habilitan kg/litro/metro, armado inverso, anulación automática ni apertura
automática durante el cobro. La relación no se puede editar/eliminar mediante API;
se rechazan ciclos/cadenas. Varios tamaños de caja pueden compartir un SKU de unidad.

La función viene apagada. Requiere revisar e instalar `database/115_pack_openings.sql`
en la BD seleccionada (después de SQL111, bodegas, series y reservas) y configurar
`TITO_PACK_OPENING_QA_<business_id>=1` en el entorno privado del proceso PHP.
No instalar SQL114 ni fusionar PR184 es necesario para esta fase independiente.
SQL115 usa solo CREATE TABLE IF NOT EXISTS; no contiene rutinas ni triggers nuevos.
La compatibilidad y autorización de instalación por DB Manager se revisan al desplegar.
Este PR no instala, activa, despliega ni fusiona nada en hosting.

## Costo y procedencia

Se exige una línea de recepción del mismo SKU caja y de la misma bodega, con costo
efectivo documentado en SQL111. El operador debe confirmar que son esas cajas físicas.
No se infiere costo desde el precio de venta ni se usa silenciosamente la última compra.
Recepciones anteriores sin desglose o con IVA recuperable desconocido quedan bloqueadas.
Una caja trasladada a otra bodega no puede usar la recepción de su ubicación original;
la trazabilidad de lotes entre bodegas queda pendiente de una fase posterior.

Se guarda el costo total de la línea, cantidad recibida, cantidad ya abierta y costo
proporcional total/por unidad como fracciones CLP exactas (numerador/denominador).
4000 CLP entre 6 unidades se conserva como 2000/3 por unidad, sin acumular redondeos.
No se cambia el costo histórico de recepción ni se agrega una compra ficticia.
El costo documentado de conversión no reemplaza el cálculo de última adquisición,
el margen de venta ni un método de valoración FIFO/promedio que el sistema no posee.

El saldo de recepción pendiente de apertura limita las asignaciones de costo y NO
representa lotes remanentes: las ventas/traslados ordinarios no se imputan a lotes.
La correspondencia física requiere la confirmación del operador. También se verifican
stock físico conciliado y reservas vigentes; no se abre una caja comprometida.

## Contrato API

- GET /warehouses añade `pack_opening_available` y `pack_opening_business_id`.
- GET /pack-openings: últimas 200 relaciones y últimas 100 aperturas de la empresa.
- POST /pack-links: `box_product_id`, `unit_product_id`, `units_per_box` (2..1000000).
  Repetir la misma relación devuelve la existente. Cambiar factor/destino se rechaza.
- GET /pack-openings/sources?product_id=...&warehouse_id=...: últimas 200 líneas
  candidatas con costo y saldo pendiente; siempre revalidadas al ejecutar.
- POST /pack-openings/preview: `link_id`, `warehouse_id`, `receipt_line_id`, `boxes`
  (entero positivo), devuelve `preview` y `preview_hash`; no persiste movimientos.
- POST /pack-openings: mismo cuerpo más `request_id` UUID, `preview_hash` y
  `confirm_receipt_origin: true`. Devuelve 201; mismo UUID/cuerpo devuelve 200;
  UUID con otro cuerpo, saldos cambiados, falta de stock/costo/reservas → 409.

Cada ejecución usa transacción, bloqueo de empresa, productos ordenados y balances.
Se respeta el trigger existente que sincroniza `products.stock_qty` con local:
una apertura en otra bodega conserva los saldos del local y de las demás ubicaciones.
Se verifica la conciliación completa antes de confirmar. Cualquier error revierte
ambos movimientos y el registro. No hay cambios en precios, caja, crédito ni DTE.
Dos movimientos `adjustment` quedan vinculados en el snapshot de apertura, con
nombres/SKU, factor, costo, balances antes/después, fecha, correo/ID del responsable.
El historial es de solo lectura por API; no pretende impedir cambios directos de un DBA.

El navegador conserva UUID/cuerpo pendiente en sessionStorage por empresa y permite
reintentar el mismo comando tras perder la respuesta. Antes de descartarlo se debe
resolver su estado en historial/inventario. Nunca se crea automáticamente otro UUID.

## QA

- `php backend/tests/pack_openings_test.php`: cantidades, fracciones exactas,
  costo cero, overflow y campos/consentimiento.
- `QA_PACK_OPENING=1 bash tests/qa/check-schema.sh`: MariaDB desechable, API real,
  instalación repetida, permisos/opt-in, relación fija/cadenas/series, vista previa,
  unidades enteras, stock insuficiente, costo y ubicación, idempotencia, respuesta
  concurrente con dos procesos PHP, rollback de ambos movimientos ante fallo del
  segundo producto, reservas, bodega distinta de local y venta POS posterior.
- `node --test tests/packOpenings.browser.mjs`: vista previa, consentimiento,
  respuesta perdida y recarga/reintento exacto a 1366 y 390 px.
- `npm run build`; regresiones existentes en el workflow y Technical checks.

Las pruebas usan solamente fixtures sintéticos. No certifican valoración por lotes,
recuperación de producción ni despliegue real. La #183 continúa abierta por las demás
fases de unidades/presentaciones y snapshots comerciales.

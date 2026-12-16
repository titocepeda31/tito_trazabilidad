# RT-011 — Pagos mixtos

## Fase 1: distribución

POS de vista previa y API autenticada sin escrituras. Permite hasta 12 componentes de efectivo, transferencia, débito, tarjeta de crédito y otro. Referencias no efectivo obligatorias (regla inicial propuesta). Montos CLP enteros positivos, suma exacta de pagos más saldo financiado. El crédito directo no es una tarjeta ni un pago recibido. El total en vista previa es referencial; no autoriza crédito ni garantiza stock/precio.

## Fase 2: registro de venta y gaveta (implementado, no habilitado)

El usuario confirmó que existe la tabla SQL 093 sale_payment_lines; definición truncada, entorno y restricciones completos aún por verificar. No repetir la migración. La ruta POST /sales admite la estructura de pago mixto y calcula el hash canónico con todos los componentes, importe esperado y datos de la venta. Para nuevas ventas, mixedPaymentOperationalEnabled() devuelve false deliberadamente: NO aceptar cobros reales ni habilitar sin terminar fases siguientes. La interfaz continúa en vista previa. Si en una fase posterior se habilita, solo se permite venta directa sin deuda, sin reservas ni descuento delegado/remoto; se usa la validación de precios/stock/cliente/turno existente. El total calculado en servidor debe coincidir con el revisado; se conservan las validaciones de inventario, series y comisión. La persistencia de líneas y único movimiento de caja por la suma de efectivo ocurren en la misma transacción de venta. La venta usa el marcador legacy otro; la fuente explícita de sus medios son las líneas. Reintento vincula mismos datos/actor/UUID; restricciones únicas de venta y líneas se conservan. No se crean cuentas por cobrar en esta fase. Los cobros no efectivos no ingresan a gaveta.

Rendición de caja agrega los componentes por método y excluye la fila legacy de las ventas con líneas, evitando sumar dos veces. Una venta puede aparecer en varios métodos; no sumar cantidades de ventas por medio. La lectura del detalle y comprobante interno muestra los componentes con montos y referencias. No se almacenan datos de tarjeta.

Pruebas PHP de contrato con PDO simulado: inserciones por componente, efectivo agregado en una sola fila, ausencia de movimiento para tarjeta, rechazo por total cambiado o falta de turno, exigencia de transacción. Pruebas reales MySQL pendientes para rollback, reintentos/concurrencia, stock, comisiones, sesiones, restricciones y reporte. No implica que el flujo esté listo para cobrar.

## Pendientes antes de activar
- Conciliación bancaria por componente, liquidación de tarjetas, informes y cierres mensuales; clasificar y evitar duplicados.
- Reembolsos por medio, devoluciones, anulaciones, notas de crédito y compatibilidad DTE/política voucher tarjeta.
- Crédito directo con pie mixto: reutilizar credit_accounts y credit_payments, cupo, cuotas y autorización RT-010, sin duplicar cobros.
- UI de cierre y recuperación, validación real de MySQL/navegador, revisar integración de PR #29–31. La activación requerirá un cambio revisado, no un parámetro del cliente.

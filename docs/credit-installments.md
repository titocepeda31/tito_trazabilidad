# RT-010 — Pie inicial y calendario de cuotas, fase 1

Migración aditiva database/091_credit_installment_plans.sql. Reutiliza una cuenta por venta (credit_accounts) y el libro real de pagos (credit_payments). Guarda calendario original y vínculo al pago inicial; no genera otro saldo ni otra venta. Revisar esquema real y respaldo antes de instalar, primero en pruebas. No se modifica el historial de créditos existentes.

## Alcance
POS directo, administrador, deuda fija CLP. Seleccionar Crédito y modalidad con pie/cuotas. Pie positivo menor al total, medio y referencia obligatoria para transferencias, 1–36 cuotas positivas con fechas crecientes y suma exacta al saldo. La fecha sugerida es mensual, ajustada al último día del mes; se puede editar. No agrega intereses. La confirmación de borrador no cobra; venta confirmada registra venta, cuenta, pie y calendario en una transacción. Solo efectivo recibido entra como abono de caja. Se controla límite sobre saldo financiado más deuda previa. Reintento conserva UUID y contenido.

Vista Clientes > Documentos por cobrar: proyección del plan original a partir del saldo y abonos existentes. Propuesta de imputación: abonos posteriores cubren primero cuotas más antiguas; ajustes reducen últimas cuotas. El pie no se aplica dos veces. Saldos vencidos excluyen cuotas futuras. Anulación conserva calendario y cierra cuotas; reembolso conserva flujo existente. Confirmar esta política con Roberto antes de uso comercial.

## Pendiente
Autorización específica del administrador para cada venta del cajero, integración de cuotas en conversiones y despachos de cotización, alertas automáticas, historial detallado de imputaciones y aprobación de reglas de ajustes. No habilita cuotas UF reajustables, cobros automáticos ni DTE oficial. Los flujos heredados de crédito siguen disponibles, incluso el permiso general delegado de cajero, que todavía NO equivale a autorización por venta.

## Pruebas integradas pendientes
Instalar 091 en entorno de prueba; verificar FK y coexistencia con créditos históricos. Venta de 1.000.000, pie 400.000, 3 cuotas de 200.000. Confirmar que solo entra 400.000 al libro de pagos/caja cuando corresponde; deuda 600.000, al abonar 200.000 deuda 400.000. Probar efectivo y transferencia, falta de referencia, límite crediticio, repetición de UUID, concurrencia, stock/series, comisión, ajuste parcial, anulación, reembolso, fechas, aislamiento, navegación y reporte gerencial. Validar cuotas y saldos en MySQL real; CI no sustituye prueba integrada. No fusionar ni desplegar antes de autorización.
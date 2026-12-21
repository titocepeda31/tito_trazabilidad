# DTE — revisión de pagos mixtos (fase interna)
No habilita emisión ni modifica caja, deuda, inventario o referencias. No certifica tratamiento tributario. Se conserva el bloqueo general de operaciones múltiples.
- GET /sales/{id}/dte-mixed-review: administrador, desglose histórico con IDs de abono/medio/importe/referencia, política vigente a fecha de venta, importe inicialmente pagado/financiado, razones de bloqueo, documento original y borrador si existen. No equivale a saldo actual de crédito.
- Solo una venta vigente al contado con efectivo y transferencia conciliados, sin devoluciones ni evidencia de tarjeta, puede preparar borrador interno (sigue sujeto a controles comunes de configuración, identidad, política y duplicados).
- El snapshot conserva el desglose original; la revisión fiscal local revalida el snapshot. La preparación de envío al proveedor y transmisión quedan explícitamente bloqueadas para todo borrador mixto.
- Tarjetas, otros instrumentos, pie mixto y devoluciones/reversas: revisar evidencia por componente, política del proveedor, DTE original y NC; no se habilita ninguna emisión.
- No se agregan tablas. Pruebas en MariaDB temporal con datos ficticios; ninguna petición al proveedor.

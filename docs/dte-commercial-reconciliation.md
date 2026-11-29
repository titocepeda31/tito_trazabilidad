# Conciliación comercial OpenFactura

SQL 062 amplía source de originales a external_manual/openfactura y añade dte_commercial_reconciliations para evidencia XML privada (hasta 2 MiB, huella SHA-256), intento y original únicos por empresa.

POST /dte/commercial-attempts/{id}/reconcile: solo administrador de la empresa activa. Exige intento provider_confirmed con folio y token. Recupera XML por identidad histórica con clave productiva autorizada, valida DTE único, identidad, receptor, fecha, totales, condiciones de pago, detalle y ausencia de ajustes no previstos. Reconstituye solicitud a partir de revisión y snapshot históricos, sin recalcular precios actuales. Si coincide, registra original con source=openfactura y XML en la misma transacción. Repetir conciliación reutiliza original; conflictos o XML no coincidente no habilitan reemisión. La interfaz ofrece Conciliar documento y vincular a venta. Registro central diferencia emitido/XML conciliado y declaración externa.

La conciliación no certifica firma electrónica ni aceptación SII, ni modifica inventario, ventas o cobros. SII permanece sin consultar. Las restricciones conservadoras pueden requerir ajustes ante XML legítimos con campos omitidos o normalizados por proveedor; validar con casos reales. No se recuperan automáticamente intentos sin folio/token; siguiente etapa de recuperación. La emisión productiva permanece bloqueada.

## Pendientes de pruebas
Aplicar 062 después de 061 y probar migración con originales anteriores, contrato XML real de los cuatro tipos, cambios históricos de UF, concordancia de campos, rechazo de ajustes inesperados, concurrencia, rollback de la transacción, repetición, aislamiento multiempresa, visualización y enlace a devoluciones. Verificar consumidores del original y guardas de mutación comercial antes de liberar envío. No se ha probado ni desplegado esta rama.

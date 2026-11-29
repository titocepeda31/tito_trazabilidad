# Conciliación de notas de crédito

SQL 065 añade origen openfactura al registro de notas (SQL 055) y crea dte_nc_reconciliations con evidencia XML privada, huella y relación única entre intento y nota registrada. Conserva las NC externas anteriores.

POST /dte/nc-attempts/{id}/reconcile: solo administrador, empresa activa, intento con folio y token confirmados. Comprueba huella, identidad de organización, XML DTE 61, receptor, fecha, impuestos, detalle y referencia exacta (tipo, folio, fecha, código y razón). Reconstruye la solicitud histórica a partir del original y propuesta, coteja verificación histórica y saldo. Registra NC y evidencia XML en una transacción; repetir devuelve el registro previo. No duplica importes, movimientos de inventario, reembolsos ni deuda. El registro central diferencia NC externa y emitida/XML conciliado.

No certifica firma ni aceptación SII. Los XML con normalizaciones legítimas de proveedor pueden requerir ajustes de comparación. No hay recuperación NC sin folio todavía. Emisión oficial bloqueada. Pruebas diferidas: instalación SQL, contrato XML, saldo y referencias, reversión transaccional, concurrencia, identidad multiempresa, folio duplicado, navegación y build. Pendiente caso boletas receptor genérico y recuperación de intento incierto. No se ha desplegado ni integrado a main.

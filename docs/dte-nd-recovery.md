# Conciliación y recuperación de notas de débito

SQL 068 añade dte_nd_reconciliations y dte_nd_queries. Requiere 067. Conserva XML original privado con SHA-256, relación única por intento, historial de consultas y actor. No transmite ni modifica operaciones comerciales.

POST /dte/nd-attempts/{id}/reconcile verifica empresa, identidad de organización, folio/token confirmado, huella de payload, receptor, fecha, impuestos, detalle y referencia. Reconstruye solicitud histórica a partir de factura y propuesta ND, verifica respaldo histórico y registra evidencia en transacción. Repetir devuelve la conciliación previa. GET/POST /dte/nd-attempts/{id}/queries busca documentos 56 por datos históricos y token exacto; recupera folio solo si coincide y el intento es uncertain, sin duplicar folio. Ausencia de token, conflictos o sin resultados mantienen bloqueo. UI desde propuesta y registro central indica emitida/XML conciliado.

Se mantiene una propuesta activa por factura; convivencia NC/ND, otras causales, efecto comercial en cobros y resolución administrativa sin token quedan pendientes. No certifica firma ni aceptación SII. Pruebas diferidas: contrato real, referencias, XML, saldos, migración, permisos, concurrencia, recuperación y build. Emisión oficial bloqueada; rama sin merge/despliegue. Próximo desarrollo: guía de despacho electrónica.

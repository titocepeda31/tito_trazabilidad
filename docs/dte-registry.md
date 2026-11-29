# Registro tributario comercial unificado

Primera etapa del rediseño del módulo DTE. El panel inicial presenta facturas, boletas, NC, ND y guías, además de pendientes de emisión. GET /dte/registry exige adminOnly y limita todos los orígenes a business_id autenticado. Unión paginada de registros existentes; no crea tablas ni duplica originales y propuestas vinculadas. Excluye documentos sandbox. No modifica ventas, stock, caja o cobranza. La consulta local por folio no contacta OpenFactura.

Filtros: kind (all/invoice/receipt/credit/debit/guide), state (all/pending/declared/discarded), folio, sale_id, rut (receptor), from, to y page. Fecha de registro: emisión declarada o creación de propuesta. SII: última verificación manual, no respuesta en vivo. Monto de propuestas de venta y guía es comercial informativo. Desde venta administrativa se abre registro filtrado; los detalles reutilizan formularios originales y notas. Pruebas DTE quedan en Administración dentro del módulo.

## Validación pendiente
- Ejecutar checks de backend y build frontend antes de integrar a main.
- En una BD con migraciones hasta 060, revisar todos los tipos, paginación, filtros combinados, estados, borradores sustituidos por originales/NC externas, aislamiento entre empresas, acceso sin rol admin, y exclusión de sandbox.
- Confirmar navegación desde historial de venta, original y propuestas de NC/ND y despachos.
- Probar despliegue coordinado de backend y frontend. No hay SQL nuevo.

## Siguiente etapa
Consulta real por folio y tipo al proveedor con credenciales privadas, normalización de estados de emisión/SII, recuperación de archivos comerciales, integración de emisión desde ventas/devoluciones, laboratorio multiformato. No se habilita emisión productiva en esta etapa.

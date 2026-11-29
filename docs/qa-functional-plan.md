# Plan de pruebas funcionales integrales — Tito Trazabilidad

Estado: plan pendiente de ejecución. CI 46291434608 exitoso (lint/tests existentes y build), no demuestra integración real. Rama feature/registro-dte-unificado, PR borrador #2.

## Preparación segura
- Crear base MariaDB independiente para QA, esquema hasta 077 y datos sintéticos. No ejecutar migraciones que contienen nombres de base de producción sin adaptar y revisar todas las referencias. No copiar claves, sesiones, clientes ni documentos tributarios reales.
- Instancia PHP privada separada, URL de API QA y frontend preview apuntando únicamente a QA. Comprobar nombre de base y URL antes de cualquier escritura. No activar producción DTE, mail comercial, notificaciones ni integraciones bancarias.
- Dos empresas ficticias A/B; A con administrador, vendedor limitado a sucursal A1, dos bodegas A1/A2, cliente, proveedor, fabricante y marca de prueba. B con administrador y vendedor. Crear con interfaz o rutas autorizadas, no por inserts directos de ventas/stock.
- Productos: cocina serializada COC-QA con series QA-COC-001/002/003; freidora serializada FRE-QA con QA-FRE-001/002; accesorio ACC-QA sin serie con 10 unidades. Precios CLP fijos definidos al ejecutar; conservar capturas del estado inicial y del resultado de cada prueba.
- Verificar rutas disponibles en backend; ejecutar desde UI primero. Para pruebas negativas HTTP utilizar sesión de prueba propia y recursos de ambas empresas. No registrar tokens en evidencia.

## Matriz de casos (todos pendientes)
| ID | Acción | Resultado esperado |
|---|---|---|
| QA-01 | Crear empresas, usuarios, sucursales, bodegas y catálogos | Datos asociados solo a empresa propietaria |
| QA-02 | Recepcionar 3 cocinas, 2 freidoras y 10 accesorios en A1 | Stock global y por bodega coherente; unidades in_stock, eventos de recepción |
| QA-03 | Repetir recepción con misma solicitud; probar serie duplicada | Idempotencia cuando aplique, no duplicar unidad ni stock |
| QA-04 | Trasladar QA-COC-001 de A1 a A2 | A1=2 cocinas, A2=1, global=3; origen/destino en historial |
| QA-05 | Reservar QA-COC-002 en A1 y tratar de venderla fuera de reserva | Bloqueo; inventario físico no cambia |
| QA-06 | Cancelar o consumir reserva mediante flujo autorizado | Saldo comprometido coherente, no doble consumo |
| QA-07 | Vender QA-COC-001 en A2 al contado | Unidad sold, global 2; venta y serie vinculadas |
| QA-08 | Enviar dos ventas concurrentes de una misma unidad disponible en A1, con solicitudes distintas | Solo una operación confirmada, sin stock negativo |
| QA-09 | Vender dos accesorios con descuento autorizado | Stock disminuye 2, subtotal y total correctos |
| QA-10 | Evaluar devolución de accesorio, devolver una unidad apta y confirmar reembolso | Una unidad reingresa, importe proporcional; repetir solicitud no duplica |
| QA-11 | Intentar devolver más de la cantidad disponible para devolución | Rechazo sin cambios |
| QA-12 | Devolver equipo por falla y registrar diagnóstico | warranty_hold; fuera de stock vendible; trazabilidad preservada |
| QA-13 | Servicio técnico, reparación y entrega | Cronología válida; fecha anterior al origen rechazada |
| QA-14 | Reemplazo gratuito con otra unidad elegible | Serie sustituta vinculada, anterior retenida, sin stock fantasma |
| QA-15 | Intentar liberar equipo retenido sin evidencia o caso cerrado | Bloqueo, no suma existencias |
| QA-16 | Liberar unidad apta con resolución y respaldo | Estado y stock conciliados, historial completo |
| QA-17 | Usuario B intenta leer/modificar venta, bodega, producto, serie y DTE de A | 403/404 o ausencia de datos; sin cambios en A |
| QA-18 | Vendedor A restringido intenta usar A2 y rutas administrativas | Operación fuera de alcance rechazada |
| QA-19 | Cambiar/revocar rol y probar sesión antigua; intentar retirar rol con alcance residual | Sesión revocada, restricción no desaparece implícitamente |
| QA-20 | Preparar factura de venta QA sin emitir; verificar impuestos, descuentos y referencias | Vista previa coincide con venta; producción bloqueada |
| QA-21 | Laboratorio OpenFactura DEV: 33,34,39,41,52,56,61; NC/ND con facturas distintas confirmadas y XML | Cada tipo obtiene folio, XML cotejado y PDF, o error documentado sin reintento automático |
| QA-22 | Simular timeout/rechazo y respuesta OF-06 con token en pruebas controladas | Estado incierto preservado, sin duplicación, recuperación por evidencia |
| QA-23 | Preparar devolución con DTE pendiente de resolución | Evaluación permitida; mutación definitiva bloqueada según guarda |
| QA-24 | Repetir diagnósticos SQL sobre QA tras operaciones | Cero incidencias y conteos no vacíos para series/roles; adaptar nombres de base |
| QA-25 | Cotización, reserva, conversión a venta y despacho | Una sola venta y consumo correcto, trazabilidad de cotización a despacho |

## Evidencia y salida
Registrar por caso: commit, ambiente, fecha, rol, ID de operación y unidad, estado antes/después, resultado esperado/observado, código HTTP si aplica, capturas sin credenciales. Estados pendiente/aprobado/fallido/bloqueado. No marcar casos por inspección de código. Priorizar QA-01–19 y 24 antes de DEV; QA-20–23 solo con configuración de prueba autorizada, jamás documentos reales. Reemisión comercial efectiva, reenvíos, casos tributarios especiales y pruebas de concurrencia/seguridad siguen pendientes. No fusionar PR ni publicar por el mero éxito de CI.

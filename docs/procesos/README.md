# Manual técnico por procesos
Estado: inicial, no constituye certificación de producción.
Cada ficha identifica interfaz, método y ruta API, archivos y funciones, entradas, tablas leídas/escritas, transacciones, permisos, dependencias, errores y evidencia QA. Distinguir SQL directo de dependencias transitivas; no inferir tablas por nombres. Registrar commit de referencia y actualizar con cada cambio.
## Índice
| Proceso | Estado |
|---|---|
| [RT-014 Transferencias múltiples](rt-014-transferencias.md) | Documentado parcialmente desde código |
| Empresas, usuarios y sucursales | Pendiente |
| Productos, familias, proveedores | Pendiente |
| Compras y XML | Pendiente |
| Inventario y series | Pendiente |
| Cotizaciones | Pendiente |
| Ventas POS | Pendiente |
| Cajas | Pendiente |
| Crédito y cuotas | Pendiente |
| Conciliación bancaria | Pendiente |
| Garantías | Pendiente |
| Devoluciones y NC | Pendiente |
| Guías de despacho | Pendiente |
| DTE | Pendiente |
| Dashboard y reportes | Pendiente |

## Plantilla
1. Objetivo y pantalla.
2. Secuencia interfaz → API → funciones → tablas → respuesta.
3. Contrato de API, permisos y errores.
4. Matriz CRUD por tabla y ruta, con referencias al código.
5. Reglas, transacciones, idempotencia y dependencias.
6. Casos QA, evidencia, pendientes y estado operativo.

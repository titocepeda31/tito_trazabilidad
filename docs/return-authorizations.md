# Devoluciones y anulaciones delegadas — issue114

Base main2566b7b, índices Graphify/database-index coincidentes. Sin ejecución de
SQL109 en negocio, despliegue, producción o emisiones externas. Preparación y QA
con proveedor simulado únicamente. No cambia crédito ni operaciones múltiples.

## Política

Cajero estándar solicita operaciones. Permisos administrados en Usuarios:
- can_return_without_approval: confirmar devoluciones propias o ajenas sin otra aprobación.
- can_approve_returns: aprobar/rechazar solicitudes de devolución ajenas.
- can_approve_cancellations: aprobar/rechazar solicitudes de anulación ajenas.
  Ninguno permite ejecutar solicitudes propias por ese solo permiso.
- can_cancel_without_approval: anular sin aprobación, incluidas ventas propias.

Roles personalizados no obtienen acceso nuevo. Cuenta/empresa activa y aislamiento
se conservan. Los permisos nuevos empiezan deshabilitados. El endpoint existente
de descuentos/fiados se mantiene; los permisos de devolución usan su propio endpoint.
SQL109 agrega tablas de permisos, auditoría de cambios y solicitudes. Reemplaza
únicamente tito_prevent_void_after_return: mantiene el bloqueo salvo devolución
acumulada completa de cantidades/importes y autorización void consumida por el
ejecutor registrado. Las demás guardas de la base permanecen intactas. Si falta,
los nuevos permisos están cerrados y el administrador conserva sus rutas anteriores.

Solicitar y aprobar NO modifica venta, inventario ni dinero. El ejecutor confirma
recepción y usa exactamente el payload autorizado. La autorización se consume en
la misma transacción/bloqueo de la operación. No puede ejecutarla otro usuario que
no sea solicitante o aprobador. Aprobaciones pendientes de ejecución vencen a24h y
se comprueba vigencia del aprobador. Se revalidan stock/series/cantidades vigentes.
Una solicitud incompatible por devoluciones posteriores debe reemplazarse por otra.

La auditoría conserva quién solicitó, decidió, ejecutó y el motivo. En ejecución
directa el usuario autorizado queda como solicitante/decisor/ejecutor; eso representa
el permiso explícito sin aprobación, no autoaprobación de una solicitud ajena.

## Operación comercial y fiscal

Devoluciones usan las transacciones existentes de customer_returns. Reembolso es
un paso separado e idempotente; no equivale a una reversa bancaria. Solo retorna a
stock vendible mercadería recibida, inspeccionada y apta para reventa.

Anulación sin antecedente tributario/devolución usa la ruta histórica. Con un
original o devoluciones previas, devuelve únicamente cantidades restantes y marca
la venta anulada en la misma transacción. Si ya no quedan cantidades, bloquea y
remite al historial, sin nueva NC ni reembolso. Crédito y flujos anticipados conservan
sus controles y bloqueos. Documentos oficiales pendientes/no conciliados conservan
el bloqueo tributario existente; no se quitan controles.

NC de desarrollo nace exclusivamente de devolución registrada y autorizada. Una
clave return:<return_id> por operación evita duplicados; registros note:<sale_id>
históricos se reconocen por snapshot, sin modificarlos. Notas previas confirmadas
se acumulan mediante dteNcBuild; cantidad, neto, IVA y total no superan el original.
El saldo final tras notas parciales usa código3, no anulación íntegra del documento
original. Una simulación anterior, incertidumbre o diferencia de redondeo bloquea la
emisión y mantiene la devolución comercial. No se programa reenvío automático.

Estado y archivos corresponden a la devolución elegida, no a la primera NC de la
venta. Operador autorizado puede consultar original/NC de su operación, sin acceso
a configuración ni emisión manual/libre. Producción sigue deshabilitada.

## QA

check-schema.sh aplica SQL109 exclusivamente en MariaDB desechable y verifica dos
aplicaciones idempotentes. return-authorizations.sh valida permisos separados,
solicitudes sin efectos, autoaprobación, empresa, revocación, alteración de payload,
replay, dos NC parciales y saldo final anulado, referencias y reembolso único.
La política pura mantiene22 comprobaciones; UI prueba cajero solicitante y encargado
que revisa antes de aprobar/ejecutar. La QA verifica concurrencia, caducidad, rol
restringido, identidad histórica de NC y fechas distintas en la regresión unitaria.
DTE AUTO conserva regresiones de concurrencia, timeout/error, conservación comercial
y bloqueo oficial. Las pruebas no certifican SII ni emiten documentos externos.

Evidencias y resultados de Actions se registran en el PR115 y la incidencia114.
Integración, instalación SQL109 y despliegue requieren autorización separada. No inferir autorización de esos
pasos a partir de la preparación de esta funcionalidad.

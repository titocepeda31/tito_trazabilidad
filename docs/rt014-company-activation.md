# RT-014 — habilitación controlada por empresa

El registro de depósitos, las imputaciones a varias ventas a crédito en pesos del mismo cliente y sus reversas están bloqueados por defecto. La consulta, el historial y la simulación no dependen del permiso. El cobro individual conserva la referencia obligatoria y las reglas de duplicados.

## Preparación (no ejecutar en producción sin autorización)

- Verificar QA del PR de habilitación, SQL 100 y conciliación bancaria/liquidaciones disponibles. No se agrega ninguna migración con este cambio.
- Identificar el ID interno de la empresa y comprobar que el usuario sea administrador de esa empresa.
- Configurar en el entorno privado del proceso PHP `TITO_BANK_ACCOUNT_ALIASES_<business_id>` como objeto JSON que relaciona el nombre exacto de la cuenta en cartola con una clave estable opaca. No incluir números de cuenta ni secretos en GitHub o frontend.
- Solo una vez autorizado, establecer `TITO_BANK_TRANSFERS_ENABLED_<business_id>` con valor exacto `1`. Ejemplo sintético: `TITO_BANK_TRANSFERS_ENABLED_123=1`. No hay interruptor global o editable por la aplicación. Cualquier otro valor o ausencia mantiene el bloqueo. Reiniciar/recargar el proceso PHP según el hosting y comprobar el estado de la empresa; no cambiar las variables de otras empresas.

## Validación funcional autorizada

En Clientes → Transferencias bancarias, comprobar que el administrador vea Registrar depósito confirmado. Seleccionar cliente con cuentas vigentes, consultar cartola, seleccionar depósito recibido y no conciliado, confirmar y registrar. Elegir la transferencia registrada, simular montos por venta y confirmar los abonos. Verificar el saldo de cada cuenta, total recibido/aplicado/disponible, historial, caja sin alteración y conciliación, incluyendo referencia duplicada y permisos. Validar otra empresa no autorizada y un cajero. No usar datos reales para la prueba de habilitación.

## Desactivación

Quitar la variable o establecer `0` y recargar el proceso PHP. Esto bloquea nuevas recepciones, imputaciones y reversas, pero no elimina historial ni modifica saldos. Si hay una operación incierta o una reversa necesaria, conciliar antes de cerrar el acceso; reactivar exclusivamente mediante autorización. Nunca cambiar o borrar registros para simular una reversa.

El entorno CI habilita empresas ficticias temporalmente mediante variables de proceso; no parchea el guard de transferencias y no utiliza una base de producción.

# RT-001 — Acceso por usuario, sin QR
- Login y sesiones existentes; desactivar usuario revoca sesiones. No se modifica contraseña ni se relajan roles.
- La sucursal operativa se determina por asignación explícita de usuario, turno propio o una única sucursal de gavetas propias activas. Ambigüedad bloquea operación y exige asignación. Sin Local 1 implícito.
- La caja física/gaveta y el turno siguen siendo obligatorios. Crear caja y gaveta en una transacción, conserva identidad lógica en pos_terminals para puntos comerciales. No se emiten credenciales de dispositivo. Se ignoran cabeceras antiguas. Datos y vínculos históricos se conservan.
- Requiere esquemas existentes de caja, 081 y 083; no incluye migración nueva. Revisar datos reales, usuarios sin sucursal o con varias, gavetas sin caja histórica y asignaciones de puntos de venta antes de producción.
- Frontend y backend se deben actualizar coordinadamente. No desplegar por separado. Los endpoints antiguos de activación/pairing/enforcement devuelven 410.
- Validación pendiente de integración: usuario nuevo sin QR desde dos navegadores, desactivación de sesión vigente, vendedor sin sucursal, caja sin turno, otra empresa/sucursal, asignación con turno abierto, creación/edición de caja, venta contado/crédito, cierres, puntos comerciales y reversas. Probar con base de ensayo. No modificar ni borrar tablas históricas.

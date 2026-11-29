# Auditoría inicial DTE — 29-11-2026

Alcance: revisión estática focalizada de rama feature/registro-dte-unificado, base main, commit inicial 84d2d8f62f2e8d6ac2d224528f88aba858f12fa8. Comparación GitHub: 191 commits por delante, 0 detrás, 97 archivos cambiados. Estado Vercel de ese commit: failure por build-rate-limit (no evidencia de compilación ejecutada). SQL 077 reportado instalado por usuario, sin acceso directo para verificar MariaDB.

## Hallazgos y correcciones
- Sandbox: dteSandboxResult podía confirmar HTTP 2xx con token/folio y objeto error simultáneo, o folio mayor de 10 dígitos. Corregido y agregadas dos regresiones al test existente. No ejecutadas.
- Historial: asociación y solicitud de reintento no comprobaban explícitamente active_slot. Añadida guarda en ambos contextos, compatible con esquema anterior.
- Enrutamiento: inspección de index.php confirma carga y registro de módulos DTE, incluidas rutas de historial. Helpers dteText, dteTaxRound, dteSandboxUuid, dteMailAddress y dteLookupIdentity localizados; no es validación exhaustiva de símbolos.
- Correo: consulta de habitual_clients y sales coincide con campos utilizados en dteSaleSnapshot. Entrega SMTP, remitente, archivos y estados siguen sin probar.
- Reemisión: SQL 077 prepara índices e historial; vista previa simula retiro y revierte transacción; falta sustitución atómica persistente y auditoría de guardas sobre intentos históricos. No habilitar.
- Dependencias de guía/factura: una guía por venta y mismo período; múltiples despachos, fechas, transporte y contrato proveedor pendientes. Revisar coherencia de selección y guarda de guía histórica.
- Laboratorio: casos por tipo y archivos disponibles en código; falta verificar fixtures, contrato y bloqueo UI tras respuesta perdida. Aún no se prueba emisión.
- CI: scripts/check-backend.sh hace lint PHP y ejecuta *_test.php; no hay ejecución verificada en esta auditoría. Build frontend pendiente. Escaneo global automatizado de símbolos no se completó por límite del conector.

## Prioridades de salida
1. Completar revisión de dependencias/guardas y ejecutar lint, tests unitarios y build en CI aislada, sin desplegar a producción.
2. Validar SQL 077 en copia de base: índices únicos activos, FKs, históricos, reejecución y rollback.
3. Auditar transacciones de venta, devolución, despacho, crédito y permisos multiempresa; luego reemisión real y reenvíos.
4. Probar laboratorio por tipo, consulta, XML, PDF, recuperación y correo. Validar OpenFactura y datos tributarios.
5. Revisar interfaz, despliegue de pruebas y habilitar solo tras aprobación.

No merge, despliegue ni emisión real. No hay SQL nuevo en esta fase. Auditoría parcial, no certificación de funcionamiento o seguridad.

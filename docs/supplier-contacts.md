# RT-006 — Contactos comerciales por proveedor

Migración aditiva: database/090_supplier_contacts.sql, posterior a 007. Verificar previamente el esquema real, respaldar y ejecutar primero en pruebas. No elimina ni copia los campos históricos del proveedor ni modifica stock, compras, ventas o facturación.

La ficha original mantiene el contacto principal heredado. Desde Fabricantes, marcas y proveedores > Proveedores > Contactos se gestionan representantes adicionales (nombre, cargo, correo o teléfono y estado). Los cambios se auditan en origin_catalog_events. No hay borrado físico; desactivar conserva el registro. Admin y ámbito de empresa en todas las rutas; FK compuesta de empresa/proveedor; revisión optimista y UUID de creación para reintentos. Sin migración, la vista indica que falta SQL 090 y el catálogo anterior sigue funcionando.

Validación pendiente en base de pruebas: importar 090 y repetir importación sin perder datos, crear dos contactos, editar/desactivar uno sin alterar el otro ni la ficha, comprobar aislamiento entre empresas, proveedor inactivo, reintentos de creación y conflicto de revisión. Verificar eventos y permisos. No desplegar hasta aprobación.

## Estado de integración 15-12-2026
El usuario confirmó en phpMyAdmin que existe supplier_contacts; no repetir la instalación en esa base. La captura de SHOW CREATE TABLE acredita existencia, no verifica todas las columnas o restricciones. PR #25 integrado y PR #26 reorientado a main. Validar CI y pruebas funcionales antes de considerar cerrado RT-006.

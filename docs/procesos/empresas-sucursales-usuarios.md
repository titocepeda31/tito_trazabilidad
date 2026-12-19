# Empresas, sucursales, usuarios y permisos
Fuentes commit main 606856d2c08100f51f6e147d04e368ed26711f08: backend/public/index.php, private/users_sales.php, access_roles.php, warehouses.php, bootstrap.php. Ficha parcial.
## Flujo
Autenticación → empresa activa y usuario activo → sesión → identidad y rol → permisos y alcance → operación autorizada. Sucursal administrativa y bodega/local de venta no son necesariamente equivalentes.
## API y tablas
R lectura, C inserción, U actualización, D eliminación.
| Ruta | Tablas y helpers |
|---|---|
| POST /auth/login | users, businesses, business_access_state R; sessions C |
| GET /me | identidad autenticada |
| POST /auth/logout | sessions D |
| GET /users | users R |
| POST /users | users C |
| POST /users/{id}/update | users R/U; access_user_roles, access_user_branch_scopes R; sessions D |
| GET /users/commissions | users, seller_commission_history R |
| GET /users/{id}/commission-history | users, seller_commission_history R |
| POST /users/{id}/commission | users, seller_commission_history R; seller_commission_history C; helpers de comisiones |
| GET /access/roles | access_roles, access_role_permissions, access_user_roles, users, branches, access_user_branch_scopes, access_user_branches R |
| POST /access/roles | access_roles C; access_role_permissions C; access_role_events C |
| POST /access/roles/{id}/update | access_roles R/U; access_role_permissions D/C; access_role_events C; sesiones según helper |
| POST /access/users/{id}/role | users, access_user_roles, access_user_branch_scopes R; access_user_roles D/C/U; sessions D |
| POST /access/users/{id}/branches | users, access_user_roles, branches R; access_user_branch_scopes D/C; access_user_branches C y dependencias; sessions D |
| GET /access/branch-inventory | access_user_branches, access_user_branch_scopes, branches, branch_warehouses, warehouses, warehouse_stocks, products R |
| GET /account/sales-location | warehouses R |
| POST /users/{id}/sales-location | users R/U; warehouses, cash_sessions R; sessions D |
| GET /warehouses/locations; GET /warehouses | warehouses R |
| POST /warehouses | businesses, warehouses, products, warehouse_stocks R; warehouses C |
| POST /warehouses/{id}/configuration | warehouses R/U; cash_sessions, users, cash_drawers, pos_terminals, serial_reservations R |
| POST /warehouses/{id}/rename | businesses, warehouses R; warehouses U |
## Seguridad
Login verifica password_verify, revalida usuario activo bajo bloqueo y guarda hash de token con expiración 4 horas. No devuelve password_hash. Logout elimina sesión. Roles personalizados solo para cashier, permisos de catálogo permitido, acceso denegado por defecto a rutas no autorizadas. Crear cotizaciones requiere ver cotizaciones e inventario. Alcance selected restringe permisos a inventory.view y ruta /access/branch-inventory salvo cuenta propia. Valida sucursales activas de misma empresa. Cambios de asignación invalidan sesiones. No retirar rol con alcance residual; no desactivar rol asignado.
## Terminales heredados
warehouses.php conserva rutas /terminals, /terminals/pair, /account/terminal-status, /account/terminal-activate, /account/terminal-revoke-self, /terminals/{id}/revoke, /terminals/{id}/drawer, /terminals/{id}/update, /terminals/{id}/archive, /terminals/enforcement. Presencia no implica obligatoriedad de emparejamiento. Revisar RT001 y comportamiento efectivo del frontend. Tablas pos_terminals, pos_terminal_pairings, cash_drawers, sales_point_terminals, cash_sessions.
## Pendientes
No se localizaron en archivos revisados rutas completas de alta de empresas/sucursales administrativas; no afirmar inexistencia. Verificar administración multiempresa, middleware completo, permisos por ruta, interfaz, restricciones SQL, sesión expirada, revocación, aislamiento, usuario desactivado y caja abierta. Sin cambios funcionales ni pruebas nuevas.

import {test} from 'node:test';
import assert from 'node:assert/strict';
import {userDisplayName,userRoleLabel} from '../src/userIdentity.js';
test('nombre personal Unicode; nunca utiliza el correo como respaldo',()=>{
 assert.equal(userDisplayName({full_name:'  María José Muñoz  ',email:'secret@example.invalid'}),'María José Muñoz');
 for(const full_name of [undefined,null,'','   ',3])assert.equal(userDisplayName({full_name,email:'secret@example.invalid'}),'Nombre pendiente');
 assert.equal(userDisplayName(null),'Nombre pendiente');
});
test('etiquetas de administrador, vendedor y roles personalizados',()=>{
 assert.equal(userRoleLabel({role:'admin'}),'Administrador');
 assert.equal(userRoleLabel({role:'cashier'}),'Vendedor / cajero');
 assert.equal(userRoleLabel({role:'cashier',custom_role:{name:' Encargada de bodega '}}),'Encargada de bodega');
 assert.equal(userRoleLabel({}),'Rol pendiente');
});

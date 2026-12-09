import test from 'node:test';
import assert from 'node:assert/strict';
import {drawerStatus,drawerFilterOptions,filterDrawerGroups,drawerTurnId} from '../src/cashDrawerFilters.js';
const rows=[
{id:1,warehouse_id:3,warehouse_name:'Bodega Sur',name:'Gaveta número 1',terminal_label:'Caja 01',code:'GAV-01',is_active:1,assigned_cashier_id:7,assigned_email:'vendedor@example.test',active_sessions:0},
{id:2,warehouse_id:4,warehouse_name:'Bodega Norte',name:'Gaveta 02',code:'GAV-02',is_active:'1',assigned_cashier_id:8,assigned_email:'caja@example.test',active_sessions:'1',active_session_id:90},
{id:3,warehouse_id:4,warehouse_name:'Bodega Norte',name:'Gaveta 03',code:'GAV-03',is_active:0,active_sessions:0},
{id:4,warehouse_id:3,warehouse_name:'Bodega Sur',name:'Gaveta 04',is_active:1,active_sessions:0},
{id:5,warehouse_id:3,warehouse_name:'Bodega Sur',name:'Gaveta 05',is_active:1,assigned_cashier_id:9,assigned_email:'inactive@example.test',assigned_user_active:0,active_sessions:0}
];
test('groups by warehouse ID and prioritizes open sessions',()=>{
 const g=filterDrawerGroups(rows);
 assert.deepEqual(g.map(x=>x.name),['Bodega Norte','Bodega Sur']);
 assert.deepEqual(g[0].drawers.map(x=>x.id),[2,3]);
 assert.equal(drawerFilterOptions(rows).warehouses.length,2);
});
test('combined filters and accent insensitive search',()=>{
 assert.deepEqual(filterDrawerGroups(rows,{warehouse:'3',status:'available',cashier:'7',query:'numero'})[0].drawers.map(x=>x.id),[1]);
 assert.equal(filterDrawerGroups(rows,{query:'GAV-02'})[0].drawers[0].id,2);
 assert.equal(filterDrawerGroups(rows,{warehouse:'4',cashier:'7'}).length,0);
});
test('open, inactive and missing/inactive owner states are distinct',()=>{
 assert.deepEqual(rows.map(d=>drawerStatus(d).key),['available','open','inactive','unassigned','unassigned']);
 assert.equal(drawerStatus({...rows[1],is_active:0}).key,'open');
 assert.equal(filterDrawerGroups([{...rows[1],is_active:0}],{status:'inactive'}).length,1);
});
test('uses exact turn id, never a matching name or other drawer',()=>{
 assert.equal(drawerTurnId(rows[1]),90);
 assert.equal(drawerTurnId({...rows[1],active_session_id:null},[{id:77,status:'open',drawer_id:1},{id:78,status:'open',drawer_id:2}]),78);
 assert.equal(drawerTurnId({...rows[1],active_session_id:null},[{id:80,status:'open',drawer_name:'Gaveta 02'}]),null);
 assert.equal(drawerTurnId(rows[0],[{id:78,status:'open',drawer_id:1}]),null);
});

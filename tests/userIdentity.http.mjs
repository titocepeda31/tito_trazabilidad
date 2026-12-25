import {test} from 'node:test';
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {readFileSync} from 'node:fs';
const container=process.env.QA_IDENTITY_CONTAINER;
assert.match(container||'',/^tito-identity-qa-\d+$/);
const sql=(query)=>execFileSync('docker',['exec','-i',container,'mariadb','-uroot','-pqa_fixture_only','-N','-B','--default-character-set=utf8mb4','tito_qa'],{input:query,encoding:'utf8'}).trim();
const base='http://127.0.0.1:8765/tito-trazabilidad-api';
async function request(path,token,body,status=200){
 const res=await fetch(base+path,{method:body===undefined?'GET':'POST',headers:{'Content-Type':'application/json',...(token?{Authorization:'Bearer '+token}:{})},...(body===undefined?{}:{body:JSON.stringify(body)})});
 const data=await res.json();assert.equal(res.status,status,JSON.stringify({path,data}));return data;
}
const login=(email)=>request('/auth/login',null,{email,password:'QA-only-password-2026'});
const create=(full_name,email='new@example.invalid')=>({email,password:'QA-only-password-2026',role:'cashier',full_name,can_sell_credit:false,can_return_without_approval:false});
test('SQL110 compatibility, authentication, creation, editing, sessions and tenant isolation',async(t)=>{
 const original=sql('SELECT id,business_id,email,password_hash,role,is_active,sales_warehouse_id FROM users ORDER BY id;');
 let a=await login('admin-a@example.invalid'),c=await login('cashier-a@example.invalid'),b=await login('admin-b@example.invalid');
 await t.test('unmigrated accounts login and /me return null; name write blocked with no mutation',async()=>{
  assert.equal(a.user.full_name,null);assert.equal((await request('/me',c.token)).user.full_name,null);
  assert.equal((await request('/users',a.token)).full_name_ready,false);
  await request('/users/12/update',a.token,{full_name:'María José'},503);
  await request('/users',a.token,create('Ana'),503);
  assert.equal(sql('SELECT id,business_id,email,password_hash,role,is_active,sales_warehouse_id FROM users ORDER BY id;'),original);
 });
 await t.test('legacy clients can create and update without name before migration',async()=>{
  const body=create(null,'legacy@example.invalid');delete body.full_name;
  const r=await request('/users',a.token,body,201);assert.ok(r.user_id||r.id);
  const id=sql("SELECT id FROM users WHERE email='legacy@example.invalid'");
  await request('/users/'+id+'/update',a.token,{is_active:false});
 });
 await t.test('SQL110 twice is additive and retains historical users and relationships',async()=>{
  const before=sql('SELECT id,business_id,email,password_hash,role,is_active,sales_warehouse_id FROM users ORDER BY id;');
  const sales=sql('SELECT id,business_id,sold_by,total_clp FROM sales ORDER BY id;');
  sql(readFileSync('database/110_user_full_name.sql','utf8'));sql(readFileSync('database/110_user_full_name.sql','utf8'));
  assert.equal(sql('SELECT id,business_id,email,password_hash,role,is_active,sales_warehouse_id FROM users ORDER BY id;'),before);
  assert.equal(sql('SELECT COUNT(*) FROM users WHERE full_name IS NOT NULL;'),'0');
  assert.equal(sql('SELECT id,business_id,sold_by,total_clp FROM sales ORDER BY id;'),sales);
  assert.equal((await request('/users',a.token)).full_name_ready,true);
 });
 await t.test('administrator fills existing seller/admin names; same sessions and email password remain valid',async()=>{
  const before=sql('SELECT id,password_hash,role,is_active FROM users ORDER BY id;');
  const sessions=sql('SELECT id,user_id,token_hash FROM sessions ORDER BY id;');
  await request('/users/12/update',a.token,{full_name:'  María   José Muñoz '});
  await request('/users/11/update',a.token,{full_name:'Alejandro QA'});
  assert.equal((await request('/me',c.token)).user.full_name,'María José Muñoz');
  assert.equal((await request('/me',a.token)).user.full_name,'Alejandro QA');
  assert.equal(sql('SELECT id,password_hash,role,is_active FROM users ORDER BY id;'),before);
  assert.equal(sql('SELECT id,user_id,token_hash FROM sessions ORDER BY id;'),sessions);
  assert.equal((await login('cashier-a@example.invalid')).user.full_name,'María José Muñoz');
  await request('/auth/login',null,{email:'María José Muñoz',password:'QA-only-password-2026'},401);
 });
 await t.test('seller denied user writes; different company cannot read or edit target',async()=>{
  await request('/users',c.token,undefined,403);
  await request('/users/12/update',c.token,{full_name:'Malicioso'},403);
  await request('/users/12/update',b.token,{full_name:'Otra empresa'},404);
  assert.equal((await request('/users',b.token)).users.some(u=>Number(u.id)===12),false);
  assert.equal((await request('/me',c.token)).user.full_name,'María José Muñoz');
 });
 await t.test('create seller/admin; validate Unicode limit and reject malformed names atomically',async()=>{
  await request('/users',a.token,create('Ángela Núñez'),201);
  await request('/users',a.token,{...create('Administradora QA','new-admin@example.invalid'),role:'admin'},201);
  assert.equal((await login('new@example.invalid')).user.full_name,'Ángela Núñez');
  const before=sql('SELECT COUNT(*) FROM users;');
  for(const full_name of [[],42,'X'.repeat(161),'Ana\nPérez']){
   await request('/users',a.token,create(full_name,'bad@example.invalid'),422);
   await request('/users/12/update',a.token,{full_name},422);
  }
  assert.equal(sql('SELECT COUNT(*) FROM users;'),before);
  await request('/users/12/update',a.token,{full_name:'Á'.repeat(160)});
  assert.equal((await request('/me',c.token)).user.full_name,'Á'.repeat(160));
  await request('/users/12/update',a.token,{full_name:'   '});
  assert.equal((await request('/me',c.token)).user.full_name,null);
 });
 await t.test('custom role retains exact permissions and receives personal name',async()=>{
  sql("INSERT INTO access_roles (id,business_id,name,is_active) VALUES (901,1,'Bodega QA',1); INSERT INTO access_role_permissions (business_id,role_id,permission_code) VALUES (1,901,'inventory.view'); INSERT INTO access_user_roles (business_id,user_id,role_id) VALUES (1,12,901);");
  const before=(await request('/me',c.token)).user;
  await request('/users/12/update',a.token,{full_name:'Encargada QA'});
  const after=(await login('cashier-a@example.invalid')).user;
  assert.equal(after.full_name,'Encargada QA');assert.equal(after.custom_role.name,'Bodega QA');
  assert.deepEqual(after.permissions,before.permissions);assert.deepEqual(after.custom_role,before.custom_role);
  await request('/users/12/update',c.token,{full_name:'Intento propio'},403);
  await request('/users/12/update',a.token,{full_name:null});
  assert.equal((await request('/me',c.token)).user.full_name,null);
 });
});

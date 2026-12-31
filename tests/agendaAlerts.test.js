import {test} from 'node:test';
import assert from 'node:assert/strict';
import {parseAgendaAlerts,shouldNotifyAgenda} from '../src/agendaAlerts.js';
test('avisos de agenda: conteos válidos, primer aviso, aumento y cambio de fecha; no repetir ni avisar al resolver',()=>{
 const r=(today_count,overdue_count,today='2026-12-30')=>parseAgendaAlerts({today,today_count,overdue_count});
 assert.equal(shouldNotifyAgenda(null,r(0,0)),false);
 assert.equal(shouldNotifyAgenda(null,r(1,0)),true);
 assert.equal(shouldNotifyAgenda(r(1,0),r(1,0)),false);
 assert.equal(shouldNotifyAgenda(r(1,0),r(2,0)),true);
 assert.equal(shouldNotifyAgenda(r(1,0),r(0,1)),true);
 assert.equal(shouldNotifyAgenda(r(2,1),r(1,0)),false);
 assert.equal(shouldNotifyAgenda(r(0,1),r(0,1,'2026-12-31')),true);
 assert.throws(()=>parseAgendaAlerts({today:'2026-12-30',today_count:'1',overdue_count:0}));
 assert.throws(()=>parseAgendaAlerts({today:'2026-12-30',today_count:1,overdue_count:-1}));
});

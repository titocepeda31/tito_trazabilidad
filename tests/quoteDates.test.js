import test from 'node:test';
import assert from 'node:assert/strict';
import {quoteDateInChile,defaultQuoteDate} from '../src/quoteDates.js';
test('vigencia de siete días desde el día comercial de Chile',()=>{assert.equal(defaultQuoteDate(new Date('2026-12-11T01:30:00Z')),'2026-12-17');assert.equal(defaultQuoteDate(new Date('2026-12-11T03:30:00Z')),'2026-12-18');});
test('vigencia atraviesa cambio de mes y año',()=>{assert.equal(defaultQuoteDate(new Date('2026-12-29T15:00:00Z')),'2027-01-05');assert.equal(defaultQuoteDate(new Date('2027-02-25T12:00:00Z')),'2027-03-04');});
test('días calendario sin depender del cambio horario',()=>{assert.equal(quoteDateInChile(new Date('2026-04-04T12:00:00Z'),7),'2026-04-11');assert.throws(()=>quoteDateInChile(new Date('invalid')));assert.throws(()=>quoteDateInChile(new Date(),-1));});

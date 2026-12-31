import {test} from 'node:test';
import assert from 'node:assert/strict';
import {generatePassword,passwordSetupError} from '../src/passwordSetup.js';
test('setup preserves existing PHP UTF-8 byte limits and spaces',()=>{
 assert.equal(passwordSetupError('a'.repeat(12)),'');assert.equal(passwordSetupError('a'.repeat(72)),'');
 assert.ok(passwordSetupError('a'.repeat(11)));assert.ok(passwordSetupError('a'.repeat(73)));
 assert.equal(passwordSetupError('á'.repeat(36)),'');assert.ok(passwordSetupError('á'.repeat(37)));
 assert.equal(passwordSetupError('  una frase larga  '),'');
});
test('generated password uses browser crypto, twenty ASCII bytes and no weak fallback',()=>{
 let called=0;
 const result=generatePassword({getRandomValues(bytes){called++;assert.equal(bytes.length,20);bytes.set(Array.from({length:20},(_,i)=>i+64));return bytes;}});
 assert.equal(called,1);assert.equal(result,'ABCDEFGHIJKLMNOPQRST');assert.equal(passwordSetupError(result),'');
 assert.throws(()=>generatePassword(null),/navegador/);
 assert.match(generatePassword(),/^[A-Za-z0-9_-]{20}$/);
});

// Independent pilot PRs share this runner so their CI edits merge cleanly.
import {existsSync} from 'node:fs';
import {spawnSync} from 'node:child_process';
const files=['tests/developmentReturn.browser.mjs','tests/salesPoints.browser.mjs','tests/passwordSetup.browser.mjs','tests/mixedRelease.browser.mjs','tests/sandboxCreditNote.browser.mjs'].filter(existsSync);
if(files.length){
 const result=spawnSync(process.execPath,['--test',...files],{stdio:'inherit'});
 if(result.error)throw result.error;
 process.exit(result.status??1);
}

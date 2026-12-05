// Requires an existing MySQL/MariaDB server; only named disposable DBs are used.
import {spawn,spawnSync} from 'node:child_process';
import {setTimeout as delay} from 'node:timers/promises';
const env={...process.env,VIZO_RUN_DB_TESTS:'1'};
if(env.DB_NAME!=='vizo_ui_test'||!['local','test'].includes(env.APP_ENV)||!process.argv.includes('--reset-test-database')){
 console.error('Use APP_ENV=local DB_NAME=vizo_ui_test and pass --reset-test-database. This resets disposable test fixtures.');process.exit(2);
}
// PHP uses local-mode cookies for this explicitly disposable integration harness.
env.APP_ENV='local';
const python=env.PYTHON_BINARY||'python3',php=env.PHP_BINARY||'php';
for(const args of [['database/setup_db.py','--reset-test-database','--seed'],['tests/migrations.py']]){
 const r=spawnSync(python,args,{env,stdio:'inherit'});if(r.status!==0)process.exit(r.status||1);
}
const port=Number(env.TEST_PORT||8080);
if(!Number.isInteger(port)||port<1024||port>65535)throw Error('Invalid TEST_PORT');
const origin=`http://127.0.0.1:${port}`;
const server=spawn(php,['-S',`127.0.0.1:${port}`,'-t','public','public/router.php'],{env,stdio:['ignore','ignore','ignore']});
let startError=null;server.on('error',e=>startError=e);
const stop=()=>server.kill('SIGTERM');process.on('SIGINT',()=>{stop();process.exit(130)});process.on('SIGTERM',()=>{stop();process.exit(143)});
try{
 let ready=false;
 for(let i=0;i<50;i++){
  await delay(200);
  if(startError||server.exitCode!==null)throw Error('PHP did not start; check PHP_BINARY and a free TEST_PORT.');
  try{const r=await fetch(origin+'/api/session',{signal:AbortSignal.timeout(1000)});const j=await r.json();if(r.ok&&j.contract_version==='0.2.0'){ready=true;break}}catch{}
 }
 if(!ready)throw Error('PHP readiness timed out.');
 const r=spawnSync(process.execPath,['tests/api.mjs'],{env:{...env,PHP_BINARY:php,PYTHON_BINARY:python,TEST_BASE_URL:origin},stdio:'inherit'});
 process.exitCode=r.status??1;
}finally{stop();}

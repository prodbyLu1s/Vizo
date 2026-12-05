import assert from 'node:assert/strict';
import {spawnSync} from 'node:child_process';
import {writeFileSync} from 'node:fs';
if(process.env.DB_NAME!=='vizo_ui_test')throw Error('Only run against an explicitly configured vizo_ui_test database.');
const origin=process.env.TEST_BASE_URL||'http://127.0.0.1:8080';let passed=0;const checks=[];
const pass=(name,fn=()=>{})=>{fn();checks.push(name);passed++;console.log('PASS',name)};
class Client{
 cookie='';csrf='';
 async call(path,body,status=200,headers={}){const r=await fetch(origin+path,{method:body===undefined?'GET':'POST',headers:{Cookie:this.cookie,'Content-Type':'application/json','X-CSRF-Token':this.csrf,...headers},body:body===undefined?undefined:JSON.stringify(body)});const c=r.headers.get('set-cookie');if(c)this.cookie=c.split(';')[0];const raw=await r.text();let j;try{j=JSON.parse(raw)}catch{throw Error(raw)}assert.equal(r.status,status,JSON.stringify(j));return j.data??j.error;}
 async init(){const d=await this.call('/api/session');this.csrf=d.csrf;}
 async login(email){await this.init();const d=await this.call('/api/login',{email,password:'password'});this.csrf=d.csrf;return d.user;}
}
const sql=statement=>{const r=spawnSync(process.env.PHP_BINARY||'php',['-r',"require 'app/bootstrap.php'; Vizo\\Core\\Database::run($argv[1]);",statement],{env:process.env,encoding:'utf8'});assert.equal(r.status,0,r.stdout+r.stderr)};
const guest=new Client();await guest.init();await guest.call('/api/overview',undefined,401);pass('Unauthenticated overview rejected');
await guest.call('/api/register',{full_name:'Invalid admin',email:'admin2@example.test',password:'ExamplePass!2026',role:'admin'},422);pass('Public registration cannot create admins');
const newTeacher=new Client();await newTeacher.init();const registered=await newTeacher.call('/api/register',{full_name:'Teacher sample',email:'new.teacher@example.test',password:'ExamplePass!2026',role:'teacher'},201);newTeacher.csrf=registered.csrf;pass('Teacher can self-register with the schema default of 20 credits',()=>{assert.equal(registered.user.role,'teacher');assert.equal(registered.user.credits,20)});
const teacher=new Client(),student=new Client(),other=new Client();await teacher.login('gv.an@vizo.vn');await student.login('sv.cuong@vizo.vn');await other.login('sv.dung@vizo.vn');
await student.call('/api/classes',{name:'No',description:''},403);pass('Student cannot create teacher classes');
await teacher.call('/api/classes',{name:'No',description:''},419,{'X-CSRF-Token':'wrong'});pass('CSRF enforced for mutations');
const overview=await student.call('/api/overview');pass('Repository schema and seed resolve to the student lobby',()=>{assert.equal(overview.assignments.length,1);assert.equal(overview.assignments[0].room_code,'VIZO-PHP01')});
const draft=await student.call('/api/room?code=VIZO-DRAFT01',undefined,404);pass('Draft exams do not become public rooms');
const room=await student.call('/api/room?code=VIZO-PHP01');const a=await student.call('/api/attempts',{class_exam_id:room.id},201);pass('Started exam never returns the answer key',()=>assert(a.exam.questions.every(q=>q.options.every(o=>!Object.hasOwn(o,'is_correct')))));
const resumed=await student.call('/api/attempts',{class_exam_id:room.id},201);const currentTeacher=await teacher.call('/api/session');pass('Resume reuses the attempt and charges a single credit',()=>{assert.equal(a.id,resumed.id);assert.equal(currentTeacher.user.credits,49)});
await other.call(`/api/attempts/${a.id}`,undefined,403);pass('A different student cannot read an attempt');
await newTeacher.call(`/api/attempts/${a.id}`,undefined,403);pass('A different teacher cannot read another teacher attempt');
await student.call(`/api/attempts/${a.id}/answers`,{answers:[{question_id:1,option_id:5}]},422);pass('Options are checked against their question and exam');
const answers=[2,5,11,16,18].map((option_id,i)=>({question_id:i+1,option_id}));await student.call(`/api/attempts/${a.id}/answers`,{answers});const duplicate=await student.call(`/api/attempts/${a.id}/answers`,{answers});pass('Answer upserts use the existing unique key without duplicate rows',()=>assert.equal(duplicate.answers.length,5));
const result=await student.call(`/api/attempts/${a.id}/submit`,{});const again=await student.call(`/api/attempts/${a.id}/submit`,{});pass('Server grades weighted answers once on a scale of 10',()=>{assert.equal(Number(result.score),10);assert.equal(again.score,result.score);assert.equal(result.status,'submitted');assert(result.exam.questions.every(q=>q.options.every(o=>Object.hasOwn(o,'is_correct'))))});
await student.call(`/api/attempts/${a.id}/answers`,{answers},409);pass('Submitted attempts are read-only');
const a2=await student.call('/api/attempts',{class_exam_id:room.id},201);sql(`UPDATE exam_attempts SET end_time=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE attempt_id=${a2.id}`);const late=await student.call(`/api/attempts/${a2.id}/answers`,{answers},409);pass('Server deadline rejects late offline answers and finalizes the attempt',()=>{assert.equal(late.code,'ATTEMPT_CLOSED');assert.equal(late.attempt.status,'submitted');assert.equal(late.attempt.answers.length,0)});
const dashboard=await teacher.call('/api/overview');pass('Teacher dashboard uses all submitted persisted attempts',()=>{assert.equal(dashboard.attempts.filter(a=>a.status==='submitted').length,3);assert.equal(dashboard.members.length,2)});
const created=await teacher.call('/api/classes',{name:"Toán '; DROP TABLE users; --",description:'Demo'},201);pass('PDO treats SQL punctuation as class-name data',()=>assert(created.class_name.includes('DROP TABLE')));
const e=await newTeacher.call('/api/exams',{title:'Extra exam',duration_minutes:5,questions:[{content:'1 + 1 = ?',options:['1','2','3','4'],correct:1}]},201);pass('Question creation uses the actual repository columns',()=>assert(e.exam_code.startsWith('VIZO-')));
await teacher.call('/api/classes',{name:'a'.repeat(151)},422);pass('Class-name length matches the actual SQL column');
const ownClass=await newTeacher.call('/api/classes',{name:'Lớp minh họa liên kết',description:'Integration fixture'},201);await student.call('/api/classes/join',{code:ownClass.class_code});
const assigned=await newTeacher.call('/api/assignments',{class_id:ownClass.id,exam_id:e.id,opens_at:new Date(Date.now()-60000).toISOString(),closes_at:new Date(Date.now()+3600000).toISOString()},201);
const linkedRoom=await student.call('/api/room?code='+assigned.room_code);pass('Teacher-created class, exam and assignment connect through a generated room code',()=>{assert.equal(linkedRoom.exam_id,e.id);assert(assigned.room_code.length>12)});
const linkedAttempt=await student.call('/api/attempts',{class_exam_id:assigned.id},201);await newTeacher.call(`/api/attempts/${linkedAttempt.id}/answers`,{answers:[]},403);pass('Teacher can inspect an attempt but cannot write student answers');
const second=new Client();await second.login('sv.cuong@vizo.vn');await student.call('/api/overview',undefined,401);pass('active_session_id invalidates the previous login');
writeFileSync('docs/test-results.json',JSON.stringify({baseCommit:'ff4c9f0e462df8166d240635e53d8048c93f5ccf',runtime:'PHP 8.4 / MariaDB 11.8',executedAt:new Date().toISOString(),passed,checks},null,2));console.log(`${passed} API checks passed.`);

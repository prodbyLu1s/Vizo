'use strict';
class VizoAutosave {
 constructor({attempt,userId,api,storage,onChange=()=>{},online=()=>navigator.onLine}){
  Object.assign(this,{attempt,api,storage,onChange,online});this.key=`vizo.answers.repo.v1.${userId}.${attempt.id}`;this.pending={};this.inflight=null;this.busy=false;this.cached=true;this.error='';this.submitRequested=false;
  try{const d=JSON.parse(storage?.getItem(this.key)||'null');if(d&&d.userId===userId&&d.attemptId===attempt.id){this.pending=d.pending||{};this.submitRequested=!!d.submitRequested;}}catch{this.cached=false;}this.userId=userId;if(attempt.status!=='in_progress')this.clear();
 }
 answers(){return {...Object.fromEntries(this.attempt.answers.map(a=>[a.question_id,a.option_id])),...this.pending};}
 persist(){try{if(!this.storage)throw Error();this.storage.setItem(this.key,JSON.stringify({userId:this.userId,attemptId:this.attempt.id,pending:this.pending,submitRequested:this.submitRequested}));this.cached=true;}catch{this.cached=false;}}
 clear(){this.pending={};this.inflight=null;this.submitRequested=false;try{this.storage?.removeItem(this.key);}catch{this.cached=false;}}
 state(){return {phase:this.attempt.status!=='in_progress'?'closed':!this.online()?'offline':this.error?'error':this.busy?'saving':Object.keys(this.pending).length?'pending':'saved',pending:Object.keys(this.pending).length,cached:this.cached,error:this.error,submitRequested:this.submitRequested};}
 notify(){this.onChange(this.state(),this.attempt);}
 select(qid,oid){if(this.attempt.status!=='in_progress')return;this.pending[qid]=oid;this.error='';this.persist();this.notify();void this.flush();}
 requestSubmit(){this.submitRequested=true;this.persist();this.notify();}
 async flush(){
  if(this.busy||!this.online()||this.attempt.status!=='in_progress'){this.notify();return;}
  if(!Object.keys(this.pending).length){this.error='';this.notify();return;}
  this.busy=true;this.error='';const sent=Object.entries(this.pending).map(([question_id,option_id])=>({question_id:Number(question_id),option_id}));this.notify();
  try{this.attempt=await this.api(`/api/attempts/${this.attempt.id}/answers`,{answers:sent});for(const a of sent)if(this.pending[a.question_id]===a.option_id)delete this.pending[a.question_id];this.persist();}
  catch(e){this.error=e.message||'Chưa lưu được đáp án.';if(e.code==='ATTEMPT_CLOSED'){this.attempt=e.attempt;this.clear();}}
  finally{this.busy=false;this.notify();}
  if(!this.error&&Object.keys(this.pending).length)await this.flush();
 }
}
if(typeof module!=='undefined')module.exports=VizoAutosave;

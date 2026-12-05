<?php
declare(strict_types=1);
namespace Vizo\Models;
use Vizo\Core\{Database as DB,Http};
final class Assessment {
 public static function stamp(?string $date):?string{return $date?str_replace(' ','T',$date).'Z':null;}
 private static function owned(string $table,int $id,int $uid):array {
  $pk=['classes'=>'class_id','exams'=>'exam_id'][$table]??throw new \LogicException('Unknown table');
  return DB::one("SELECT * FROM $table WHERE $pk=? AND user_id=?",[$id,$uid])??Http::fail(404,'NOT_FOUND','Không tìm thấy nội dung bạn quản lý.');
 }
 public static function createClass(array $u,array $d):array {
  $id=DB::insert('INSERT INTO classes(user_id,class_name,class_code,description) VALUES(?,?,?,?)',[$u['id'],Http::text($d,'name',150),'CLS-'.strtoupper(bin2hex(random_bytes(4))),substr((string)($d['description']??''),0,4000)]);
  return ['id'=>$id,...self::owned('classes',$id,(int)$u['id'])];
 }
 public static function join(array $u,array $d):array {
  $c=DB::one('SELECT * FROM classes WHERE class_code=? AND is_active=1',[strtoupper(Http::text($d,'code',20))])??Http::fail(404,'CODE_NOT_FOUND','Không tìm thấy lớp đang mở. Kiểm tra mã với giáo viên.');
  $m=DB::one('SELECT status FROM class_members WHERE class_id=? AND user_id=?',[$c['class_id'],$u['id']]);
  if($m&&$m['status']!=='active')Http::fail(403,'MEMBERSHIP_PENDING','Thành viên này cần giáo viên xác nhận trước khi tham gia lại.');
  if(!$m)DB::run('INSERT INTO class_members(class_id,user_id) VALUES(?,?)',[$c['class_id'],$u['id']]);return ['id'=>$c['class_id'],'name'=>$c['class_name']];
 }
 public static function createExam(array $u,array $d):array {
  $title=Http::text($d,'title',255);$duration=Http::int($d,'duration_minutes',1,180);$items=$d['questions']??[];
  if(!is_array($items)||count($items)<1||count($items)>200)Http::fail(422,'VALIDATION','Đề cần từ 1 đến 200 câu.');
  foreach($items as $q){if(!is_array($q))Http::fail(422,'VALIDATION','Câu hỏi không hợp lệ.');Http::text($q,'content',5000);$opts=$q['options']??[];if(!is_array($opts)||count($opts)!==4)Http::fail(422,'VALIDATION','Mỗi câu cần bốn phương án.');foreach($opts as $o)if(!is_string($o)||trim($o)===''||strlen($o)>8000)Http::fail(422,'VALIDATION','Điền đủ bốn phương án.');Http::int($q,'correct',0,3);}
  return DB::transaction(function()use($u,$title,$duration,$items){
   $id=DB::insert('INSERT INTO exams(user_id,exam_code,title,duration_minutes,is_published) VALUES(?,?,?,?,1)',[$u['id'],'VIZO-'.strtoupper(bin2hex(random_bytes(4))),$title,$duration]);
   foreach($items as $q){$qid=DB::insert('INSERT INTO questions(exam_id,content,points) VALUES(?,?,1)',[$id,trim($q['content'])]);foreach($q['options'] as $i=>$o)DB::run('INSERT INTO question_options(question_id,option_label,option_content,is_correct) VALUES(?,?,?,?)',[$qid,'ABCD'[$i],trim($o),(int)($q['correct']===$i)]);}
   return ['id'=>$id,...self::owned('exams',$id,(int)$u['id'])];
  });
 }
 public static function assign(array $u,array $d):array {
  $cid=Http::int($d,'class_id',1,PHP_INT_MAX);$eid=Http::int($d,'exam_id',1,PHP_INT_MAX);$c=self::owned('classes',$cid,(int)$u['id']);$e=self::owned('exams',$eid,(int)$u['id']);
  if(!$c['is_active']||!$e['is_published'])Http::fail(422,'NOT_READY','Chọn lớp đang hoạt động và đề đã xuất bản.');
  $dates=[];foreach(['opens_at','closes_at'] as $key){$value=$d[$key]??null;if(!$value){$dates[$key]=null;continue;}if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{3})?Z$/',$value))Http::fail(422,'VALIDATION','Ngày giờ cần theo chuẩn ISO UTC.');try{$date=new \DateTimeImmutable($value);}catch(\Exception){Http::fail(422,'VALIDATION','Ngày giờ không hợp lệ.');}$dates[$key]=$date->format('Y-m-d H:i:s');}
  if($dates['closes_at']&&(strtotime($dates['closes_at'].' UTC')<=time()||($dates['opens_at']&&$dates['opens_at']>=$dates['closes_at'])))Http::fail(422,'VALIDATION','Hạn kết thúc phải ở tương lai và sau giờ mở.');
  try{$id=DB::insert('INSERT INTO class_exams(class_id,exam_id,open_time,close_time) VALUES(?,?,?,?)',[$cid,$eid,$dates['opens_at'],$dates['closes_at']]);}catch(\PDOException $e){if($e->getCode()==='23000')Http::fail(409,'ALREADY_ASSIGNED','Đề đã được giao cho lớp này.');throw $e;}
  return ['id'=>$id,'room_code'=>$e['exam_code']];
 }
 public static function assignment(array $u,int $id=0,?string $code=null):array {
  $query='SELECT ce.class_exam_id AS id,ce.class_id,ce.exam_id,ce.open_time,ce.close_time,e.exam_code AS room_code,e.title,e.duration_minutes,e.user_id AS teacher_id,e.is_published,c.class_name,c.is_active,(SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.exam_id) AS question_count FROM class_exams ce JOIN exams e ON e.exam_id=ce.exam_id JOIN classes c ON c.class_id=ce.class_id WHERE '.($code?'e.exam_code=?':'ce.class_exam_id=?');
  $args=[$code?:$id];if($u['role']==='teacher'){$query.=' AND e.user_id=?';$args[]=$u['id'];}else{$query.=" AND EXISTS(SELECT 1 FROM class_members m WHERE m.class_id=c.class_id AND m.user_id=? AND m.status='active')";$args[]=$u['id'];}
  $ce=DB::one($query.' ORDER BY ce.class_exam_id LIMIT 1',$args)??Http::fail(404,'NOT_FOUND','Không tìm thấy phòng thi trong lớp bạn được phép tham gia.');
  if(!$ce['is_active']||!$ce['is_published'])Http::fail(403,'NOT_PUBLISHED','Lớp hoặc đề thi chưa mở.');
  $ce['opens_at']=self::stamp($ce['open_time']);$ce['closes_at']=self::stamp($ce['close_time']);unset($ce['open_time'],$ce['close_time']);
  $ce['attempts']=DB::rows('SELECT attempt_id AS id,status,start_time,end_time FROM exam_attempts WHERE exam_id=? AND user_id=? ORDER BY attempt_id',[$ce['exam_id'],$u['id']]);return $ce;
 }
 public static function start(array $u,array $d):array {
  $ce=self::assignment($u,Http::int($d,'class_exam_id',1,PHP_INT_MAX));
  $id=DB::transaction(function()use($u,$ce){
   DB::one('SELECT user_id FROM users WHERE user_id=? FOR UPDATE',[$u['id']]);
   $active=DB::one("SELECT * FROM exam_attempts WHERE user_id=? AND exam_id=? AND status='in_progress' ORDER BY attempt_id DESC LIMIT 1 FOR UPDATE",[$u['id'],$ce['exam_id']]);
   if($active){if(time()<strtotime($active['end_time'].' UTC'))return (int)$active['attempt_id'];self::gradeLocked($active,true);}
   if($ce['opens_at']&&time()<strtotime($ce['opens_at']))Http::fail(409,'NOT_OPEN','Phòng thi chưa đến giờ mở.');if($ce['closes_at']&&time()>=strtotime($ce['closes_at']))Http::fail(409,'CLOSED','Phòng thi đã đóng.');
   $teacher=DB::one('SELECT credits FROM users WHERE user_id=? FOR UPDATE',[$ce['teacher_id']]);if((int)$teacher['credits']<1)Http::fail(409,'NO_CREDITS','Giáo viên chưa đủ credit để mở lượt mới. Hãy liên hệ giáo viên.');
   if(!(int)$ce['question_count'])Http::fail(409,'EMPTY_EXAM','Đề chưa có câu hỏi.');
   $deadline=time()+(int)$ce['duration_minutes']*60;if($ce['closes_at'])$deadline=min($deadline,strtotime($ce['closes_at']));
   $id=DB::insert("INSERT INTO exam_attempts(exam_id,user_id,start_time,end_time,status) VALUES(?,?,?,?,'in_progress')",[$ce['exam_id'],$u['id'],gmdate('Y-m-d H:i:s'),gmdate('Y-m-d H:i:s',$deadline)]);
   DB::run('UPDATE users SET credits=credits-1 WHERE user_id=?',[$ce['teacher_id']]);return $id;
  });return self::get($u,$id);
 }
 private static function lock(int $id):array{return DB::one('SELECT * FROM exam_attempts WHERE attempt_id=? FOR UPDATE',[$id])??Http::fail(404,'NOT_FOUND','Không tìm thấy lượt thi.');}
 private static function requireOwner(array $u,array $a):void {
  if($u['role']==='student'&&$u['id']==$a['user_id'])return;
  if($u['role']==='teacher'&&DB::one('SELECT 1 FROM exams WHERE exam_id=? AND user_id=?',[$a['exam_id'],$u['id']]))return;
  Http::fail(403,'FORBIDDEN','Bạn không có quyền xem lượt thi này.');
 }
 private static function gradeLocked(array $a,bool $expired=false):void {
  $scores=DB::one('SELECT COALESCE(SUM(q.points),0) AS total,COALESCE(SUM(CASE WHEN o.is_correct=1 THEN q.points ELSE 0 END),0) AS earned FROM questions q LEFT JOIN student_answers sa ON sa.question_id=q.question_id AND sa.attempt_id=? LEFT JOIN question_options o ON o.option_id=sa.option_id AND o.question_id=q.question_id WHERE q.exam_id=?',[$a['attempt_id'],$a['exam_id']]);
  $score=(float)$scores['total']>0?round((float)$scores['earned']/(float)$scores['total']*10,2):0;
  DB::run("UPDATE exam_attempts SET status='submitted',submitted_at=?,score=? WHERE attempt_id=?",[$expired?$a['end_time']:gmdate('Y-m-d H:i:s'),$score,$a['attempt_id']]);
 }
 public static function get(array $u,int $id):array {
  DB::transaction(function()use($u,$id){$a=self::lock($id);self::requireOwner($u,$a);if($a['status']==='in_progress'&&time()>=strtotime($a['end_time'].' UTC'))self::gradeLocked($a,true);});
  $a=DB::one('SELECT a.*,e.title FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id WHERE a.attempt_id=?',[$id]);
  $qs=DB::rows('SELECT question_id AS id,content,points FROM questions WHERE exam_id=? ORDER BY question_id',[$a['exam_id']]);
  foreach($qs as &$q){$q['options']=DB::rows('SELECT option_id AS id,option_content AS content,option_label,is_correct FROM question_options WHERE question_id=? ORDER BY option_label',[$q['id']]);if($a['status']!=='submitted')foreach($q['options'] as &$o)unset($o['is_correct']);unset($o);}unset($q);
  return ['id'=>(int)$a['attempt_id'],'user_id'=>(int)$a['user_id'],'exam_id'=>(int)$a['exam_id'],'status'=>$a['status'],'started_at'=>self::stamp($a['start_time']),'deadline_at'=>self::stamp($a['end_time']),'submitted_at'=>self::stamp($a['submitted_at']),'score'=>$a['status']==='submitted'?$a['score']:null,'attempt_number'=>(int)(DB::one('SELECT COUNT(*) n FROM exam_attempts WHERE exam_id=? AND user_id=? AND attempt_id<=?',[$a['exam_id'],$a['user_id'],$id])['n']),'exam'=>['title'=>$a['title'],'class_name'=>'Đề '.$a['exam_id'],'questions'=>$qs],'answers'=>DB::rows('SELECT question_id,option_id FROM student_answers WHERE attempt_id=?',[$id])];
 }
 public static function save(array $u,int $id,array $d):array {
  $items=$d['answers']??null;if(!is_array($items)||count($items)>200)Http::fail(422,'VALIDATION','Danh sách đáp án không hợp lệ.');
  $closed=DB::transaction(function()use($u,$id,$items){$a=self::lock($id);self::requireOwner($u,$a);if($a['status']!=='in_progress')return true;if(time()>=strtotime($a['end_time'].' UTC')){self::gradeLocked($a,true);return true;}
   foreach($items as $item){if(!is_array($item))Http::fail(422,'INVALID_ANSWER','Đáp án không hợp lệ.');$qid=Http::int($item,'question_id',1,PHP_INT_MAX);$oid=Http::int($item,'option_id',1,PHP_INT_MAX);if(!DB::one('SELECT 1 FROM questions q JOIN question_options o ON o.question_id=q.question_id WHERE q.exam_id=? AND q.question_id=? AND o.option_id=?',[$a['exam_id'],$qid,$oid]))Http::fail(422,'INVALID_ANSWER','Phương án không thuộc câu hỏi của lượt này.');DB::run('INSERT INTO student_answers(attempt_id,question_id,option_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)',[$id,$qid,$oid]);}return false;});
  if($closed)Http::fail(409,'ATTEMPT_CLOSED','Lượt thi đã kết thúc. Phần đến sau hạn không được nhận.',['attempt'=>self::get($u,$id)]);return self::get($u,$id);
 }
 public static function submit(array $u,int $id,array $d):array {
  DB::transaction(function()use($u,$id){$a=self::lock($id);self::requireOwner($u,$a);if($a['status']==='locked')Http::fail(409,'ATTEMPT_LOCKED','Lượt thi đã bị khóa. Liên hệ giáo viên.');if($a['status']==='in_progress')self::gradeLocked($a,time()>=strtotime($a['end_time'].' UTC'));});return self::get($u,$id);
 }
 public static function overview(array $u):array {
  $uid=(int)$u['id'];$teacher=$u['role']==='teacher';
  $scope=$teacher?'c.user_id=?':"EXISTS(SELECT 1 FROM class_members m WHERE m.class_id=c.class_id AND m.user_id=? AND m.status='active')";
  $classes=DB::rows("SELECT c.class_id AS id,c.class_name AS name,c.class_code AS code,c.description,c.is_active,(SELECT COUNT(*) FROM class_members m WHERE m.class_id=c.class_id AND m.status='active') member_count FROM classes c WHERE $scope ORDER BY c.class_id DESC",[$uid]);
  $assignments=DB::rows("SELECT ce.class_exam_id AS id,ce.class_id,ce.exam_id,ce.open_time,ce.close_time,c.class_name,e.title,e.exam_code AS room_code,e.duration_minutes,(SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.exam_id) question_count FROM class_exams ce JOIN classes c ON c.class_id=ce.class_id JOIN exams e ON e.exam_id=ce.exam_id WHERE $scope AND c.is_active=1 AND e.is_published=1 ORDER BY ce.close_time",[$uid]);
  foreach($assignments as &$ce){$ce['opens_at']=self::stamp($ce['open_time']);$ce['closes_at']=self::stamp($ce['close_time']);unset($ce['open_time'],$ce['close_time']);}unset($ce);
  $ids=DB::rows("SELECT a.attempt_id FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id WHERE ".($teacher?'e.user_id=?':'a.user_id=?')." AND a.status='in_progress' AND a.end_time<=UTC_TIMESTAMP()",[$uid]);foreach($ids as $a)DB::transaction(function()use($a){$r=self::lock((int)$a['attempt_id']);if($r['status']==='in_progress'&&time()>=strtotime($r['end_time'].' UTC'))self::gradeLocked($r,true);});
  $attempts=DB::rows('SELECT a.attempt_id AS id,a.user_id,a.exam_id,a.status,a.start_time,a.end_time,a.submitted_at,a.score,u.full_name,e.title FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id JOIN users u ON u.user_id=a.user_id WHERE '.($teacher?'e.user_id=?':'a.user_id=?').' ORDER BY a.attempt_id DESC',[$uid]);
  foreach($attempts as &$a){$a['deadline_at']=self::stamp($a['end_time']);$a['submitted_at']=self::stamp($a['submitted_at']);$a['class_name']='Thống kê theo đề';$a['attempt_number']=(int)(DB::one('SELECT COUNT(*) n FROM exam_attempts WHERE user_id=? AND exam_id=? AND attempt_id<=?',[$a['user_id'],$a['exam_id'],$a['id']])['n']);}unset($a);
  $exams=$teacher?DB::rows('SELECT e.exam_id AS id,e.title,e.exam_code,e.duration_minutes,e.is_published,(SELECT COUNT(*) FROM questions q WHERE q.exam_id=e.exam_id) question_count FROM exams e WHERE e.user_id=? ORDER BY e.exam_id DESC',[$uid]):[];
  $members=$teacher?DB::rows("SELECT m.class_id,m.user_id FROM class_members m JOIN classes c ON c.class_id=m.class_id WHERE c.user_id=? AND m.status='active'",[$uid]):[];return compact('classes','assignments','attempts','exams','members');
 }
}

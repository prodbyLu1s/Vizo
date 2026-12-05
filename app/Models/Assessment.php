<?php
declare(strict_types=1);
namespace Vizo\Models;

use Vizo\Core\{Database as DB,Http};

final class Assessment {
    public static function stamp(?string $date):?string {
        return $date ? str_replace(' ','T',$date).'Z' : null;
    }

    private static function owned(string $table,int $id,int $uid):array {
        $pk=['classes'=>'class_id','exams'=>'exam_id'][$table]??throw new \LogicException('Unknown table');
        return DB::one("SELECT * FROM $table WHERE $pk=? AND user_id=?",[$id,$uid])
            ??Http::fail(404,'NOT_FOUND','Không tìm thấy nội dung bạn quản lý.');
    }

    public static function createClass(array $u,array $d):array {
        $id=DB::insert('INSERT INTO classes(user_id,class_name,class_code,description) VALUES(?,?,?,?)',[
            $u['id'],Http::text($d,'name',150),'CLS-'.strtoupper(bin2hex(random_bytes(4))),$d['description']??'',
        ]);
        $row=self::owned('classes',$id,(int)$u['id']);$row['created_at']=self::stamp($row['created_at']);
        return ['id'=>$id,...$row];
    }

    public static function join(array $u,array $d):array {
        return DB::transaction(function()use($u,$d){
            $c=DB::one('SELECT * FROM classes WHERE class_code=? AND is_active=1 FOR UPDATE',[strtoupper(Http::text($d,'code',20))])
                ??Http::fail(404,'CODE_NOT_FOUND','Không tìm thấy lớp đang mở. Kiểm tra mã với giáo viên.');
            $m=DB::one('SELECT status FROM class_members WHERE class_id=? AND user_id=?',[$c['class_id'],$u['id']]);
            if($m&&$m['status']!=='active')Http::fail(403,'MEMBERSHIP_PENDING','Thành viên này cần giáo viên xác nhận trước khi tham gia lại.');
            if(!$m)DB::run('INSERT INTO class_members(class_id,user_id) VALUES(?,?)',[$c['class_id'],$u['id']]);
            return ['id'=>$c['class_id'],'name'=>$c['class_name']];
        });
    }

    public static function createExam(array $u,array $d):array {
        $title=Http::text($d,'title',255);$duration=Http::int($d,'duration_minutes',1,180);$items=$d['questions']??[];
        if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>200)Http::fail(422,'VALIDATION','Đề cần từ 1 đến 200 câu.');
        foreach($items as $q){
            if(!is_array($q))Http::fail(422,'VALIDATION','Câu hỏi không hợp lệ.');
            Http::text($q,'content',5000);$opts=$q['options']??[];
            if(!is_array($opts)||!array_is_list($opts)||count($opts)!==4)Http::fail(422,'VALIDATION','Mỗi câu cần bốn phương án.');
            foreach($opts as $o)if(!is_string($o)||trim($o)===''||strlen($o)>8000)Http::fail(422,'VALIDATION','Điền đủ bốn phương án.');
            Http::int($q,'correct',0,3);
        }
        return DB::transaction(function()use($u,$title,$duration,$items){
            $id=DB::insert('INSERT INTO exams(user_id,exam_code,title,duration_minutes,is_published) VALUES(?,?,?,?,1)',[$u['id'],'VIZO-'.strtoupper(bin2hex(random_bytes(4))),$title,$duration]);
            foreach($items as $q){
                $qid=DB::insert('INSERT INTO questions(exam_id,content,points) VALUES(?,?,1)',[$id,trim($q['content'])]);
                foreach($q['options'] as $i=>$o)DB::run('INSERT INTO question_options(question_id,option_label,option_content,is_correct) VALUES(?,?,?,?)',[$qid,'ABCD'[$i],trim($o),(int)($q['correct']===$i)]);
            }
            $exam=self::owned('exams',$id,(int)$u['id']);
            $version=ExamVersions::captureLocked($exam);$exam['created_at']=self::stamp($exam['created_at']);
            return ['id'=>$id,...$exam,'version_id'=>(int)$version['id'],'version_number'=>(int)$version['version_number']];
        });
    }

    public static function assign(array $u,array $d):array {
        $cid=Http::int($d,'class_id',1,PHP_INT_MAX);$eid=Http::int($d,'exam_id',1,PHP_INT_MAX);
        $dates=[];
        foreach(['opens_at','closes_at'] as $key){
            $value=$d[$key]??null;
            if($value===null){$dates[$key]=null;continue;}
            if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{3})?Z$/',$value))Http::fail(422,'VALIDATION','Ngày giờ cần theo chuẩn ISO UTC.');
            $normalized=preg_replace('/\.\d{3}Z$/','Z',$value);
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$normalized,new \DateTimeZone('UTC'));
            $errors=\DateTimeImmutable::getLastErrors();
            if(!$date||($errors&&($errors['warning_count']||$errors['error_count'])))Http::fail(422,'VALIDATION','Ngày giờ không hợp lệ.');
            $dates[$key]=$date->format('Y-m-d H:i:s');
        }
        return DB::transaction(function()use($u,$cid,$eid,$dates){
            $c=DB::one('SELECT * FROM classes WHERE class_id=? AND user_id=? FOR UPDATE',[$cid,$u['id']])??Http::fail(404,'NOT_FOUND','Không tìm thấy lớp bạn quản lý.');
            $e=self::owned('exams',$eid,(int)$u['id']);
            if(!$c['is_active']||!$e['is_published'])Http::fail(422,'NOT_READY','Chọn lớp đang hoạt động và đề đã xuất bản.');
            $now=DB::now();
            if($dates['closes_at']&&(strtotime($dates['closes_at'].' UTC')<=$now||($dates['opens_at']&&$dates['opens_at']>=$dates['closes_at'])))Http::fail(422,'VALIDATION','Hạn kết thúc phải ở tương lai và sau giờ mở.');
            $v=DB::one('SELECT version_id,question_count FROM exam_versions WHERE exam_id=? ORDER BY version_number DESC LIMIT 1',[$eid]);
            if(!$v||!(int)$v['question_count'])Http::fail(422,'NOT_READY','Xuất bản phiên bản có câu hỏi trước khi giao bài.');
            $code='ROOM-'.strtoupper(bin2hex(random_bytes(4)));
            $id=DB::insert('INSERT INTO class_exams(class_id,exam_id,version_id,room_code,open_time,close_time) VALUES(?,?,?,?,?,?)',[$cid,$eid,$v['version_id'],$code,$dates['opens_at'],$dates['closes_at']]);
            return ['id'=>$id,'room_code'=>$code,'version_id'=>(int)$v['version_id']];
        });
    }

    public static function assignment(array $u,int $id=0,?string $code=null):array {
        $query='SELECT ce.class_exam_id AS id,ce.class_id,ce.exam_id,ce.version_id,ce.room_code,ce.open_time,ce.close_time,v.title,v.duration_minutes,v.question_count,v.version_number,e.user_id AS teacher_id,e.is_published,c.class_name,c.is_active FROM class_exams ce JOIN exams e ON e.exam_id=ce.exam_id JOIN exam_versions v ON v.version_id=ce.version_id JOIN classes c ON c.class_id=ce.class_id WHERE '.($code!==null?'ce.room_code=?':'ce.class_exam_id=?');
        $args=[$code??$id];
        if($u['role']==='teacher'){$query.=' AND e.user_id=? AND c.user_id=?';array_push($args,$u['id'],$u['id']);}
        else{$query.=" AND EXISTS(SELECT 1 FROM class_members m WHERE m.class_id=c.class_id AND m.user_id=? AND m.status='active')";$args[]=$u['id'];}
        $ce=DB::one($query,$args)??Http::fail(404,'NOT_FOUND','Không tìm thấy phòng thi trong lớp bạn được phép tham gia.');
        foreach(['id','class_id','exam_id','version_id','duration_minutes','question_count','version_number','teacher_id','is_published','is_active'] as $key)$ce[$key]=(int)$ce[$key];
        if(!$ce['is_active']||!$ce['is_published'])Http::fail(403,'NOT_PUBLISHED','Lớp hoặc đề thi chưa mở.');
        $ce['opens_at']=self::stamp($ce['open_time']);$ce['closes_at']=self::stamp($ce['close_time']);unset($ce['open_time'],$ce['close_time']);
        $ce['attempts']=DB::rows('SELECT attempt_id AS id,status,start_time,end_time FROM exam_attempts WHERE class_exam_id=? AND user_id=? ORDER BY attempt_id',[$ce['id'],$u['id']]);
        foreach($ce['attempts'] as &$a){$a['started_at']=self::stamp($a['start_time']);$a['deadline_at']=self::stamp($a['end_time']);unset($a['start_time'],$a['end_time']);}unset($a);
        return $ce;
    }

    public static function start(array $u,array $d):array {
        $assignmentId=Http::int($d,'class_exam_id',1,PHP_INT_MAX);
        $id=DB::transaction(function()use($u,$assignmentId){
            DB::one('SELECT user_id FROM users WHERE user_id=? FOR UPDATE',[$u['id']]);
            DB::one('SELECT class_exam_id FROM class_exams WHERE class_exam_id=? FOR UPDATE',[$assignmentId]);
            $ce=self::assignment($u,$assignmentId);
            $member=DB::one('SELECT status FROM class_members WHERE class_id=? AND user_id=? FOR UPDATE',[$ce['class_id'],$u['id']]);
            if(!$member||$member['status']!=='active')Http::fail(403,'FORBIDDEN','Bạn chưa có quyền làm bài trong lớp này.');
            $now=DB::now();
            $active=DB::one("SELECT * FROM exam_attempts WHERE user_id=? AND class_exam_id=? AND status='in_progress' ORDER BY attempt_id DESC LIMIT 1 FOR UPDATE",[$u['id'],$assignmentId]);
            if($active){
                if($now<strtotime($active['end_time'].' UTC'))return (int)$active['attempt_id'];
                self::gradeLocked($active,true);
            }
            if($ce['opens_at']&&$now<strtotime($ce['opens_at']))Http::fail(409,'NOT_OPEN','Phòng thi chưa đến giờ mở.');
            if($ce['closes_at']&&$now>=strtotime($ce['closes_at']))Http::fail(409,'CLOSED','Phòng thi đã đóng.');
            ExamVersions::load((int)$ce['version_id']);
            $teacher=DB::one('SELECT credits FROM users WHERE user_id=? FOR UPDATE',[$ce['teacher_id']]);
            if((int)$teacher['credits']<1)Http::fail(409,'NO_CREDITS','Giáo viên chưa đủ credit để mở lượt mới. Hãy liên hệ giáo viên.');
            if(!(int)$ce['question_count'])Http::fail(409,'EMPTY_EXAM','Đề chưa có câu hỏi.');
            $deadline=$now+(int)$ce['duration_minutes']*60;
            if($ce['closes_at'])$deadline=min($deadline,strtotime($ce['closes_at']));
            $id=DB::insert("INSERT INTO exam_attempts(exam_id,user_id,class_exam_id,version_id,attribution_status,start_time,end_time,status) VALUES(?,?,?,?,'linked',?,?,'in_progress')",[$ce['exam_id'],$u['id'],$assignmentId,$ce['version_id'],gmdate('Y-m-d H:i:s',$now),gmdate('Y-m-d H:i:s',$deadline)]);
            DB::run('UPDATE users SET credits=credits-1 WHERE user_id=?',[$ce['teacher_id']]);
            return $id;
        });
        return self::get($u,$id);
    }

    private static function lock(int $id):array {
        return DB::one('SELECT * FROM exam_attempts WHERE attempt_id=? FOR UPDATE',[$id])??Http::fail(404,'NOT_FOUND','Không tìm thấy lượt thi.');
    }

    private static function requireOwner(array $u,array $a):void {
        if($u['role']==='student'&&$u['id']==$a['user_id'])return;
        if($u['role']==='teacher'&&DB::one('SELECT 1 FROM exams WHERE exam_id=? AND user_id=?',[$a['exam_id'],$u['id']]))return;
        Http::fail(403,'FORBIDDEN','Bạn không có quyền xem lượt thi này.');
    }

    private static function gradeLocked(array $a,bool $expired=false):void {
        $snapshot=ExamVersions::load((int)$a['version_id']);
        $answers=array_column(DB::rows('SELECT question_id,option_id FROM student_answers WHERE attempt_id=?',[$a['attempt_id']]),'option_id','question_id');
        $total=0.0;$earned=0.0;
        foreach($snapshot['questions'] as $q){
            $points=(float)$q['points'];$total+=$points;
            foreach($q['options'] as $o)if($o['is_correct']&&($answers[$q['id']]??null)===$o['id'])$earned+=$points;
        }
        $score=$total>0?round($earned/$total*10,2):0;
        DB::run("UPDATE exam_attempts SET status='submitted',submitted_at=?,score=? WHERE attempt_id=?",[$expired?$a['end_time']:gmdate('Y-m-d H:i:s',DB::now()),$score,$a['attempt_id']]);
    }

    /** Used both by the CLI scheduler and the read-side expiry fallback. */
    public static function expireDue(?array $user=null,int $limit=100):int {
        $limit=max(1,min(1000,$limit));$where="a.status='in_progress' AND a.end_time<=UTC_TIMESTAMP()";$args=[];
        if($user){$where.=$user['role']==='teacher'?' AND e.user_id=?':' AND a.user_id=?';$args[]=$user['id'];}
        $ids=DB::rows("SELECT a.attempt_id FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id WHERE $where ORDER BY a.end_time,a.attempt_id LIMIT $limit",$args);
        $count=0;
        foreach($ids as $row)$count+=DB::transaction(function()use($row){
            $a=self::lock((int)$row['attempt_id']);
            if($a['status']!=='in_progress'||DB::now()<strtotime($a['end_time'].' UTC'))return 0;
            self::gradeLocked($a,true);return 1;
        });
        return $count;
    }

    public static function get(array $u,int $id):array {
        DB::transaction(function()use($u,$id){
            $a=self::lock($id);self::requireOwner($u,$a);
            if($a['status']==='in_progress'&&DB::now()>=strtotime($a['end_time'].' UTC'))self::gradeLocked($a,true);
        });
        $a=DB::one('SELECT a.*,v.version_number,c.class_name FROM exam_attempts a JOIN exam_versions v ON v.version_id=a.version_id LEFT JOIN class_exams ce ON ce.class_exam_id=a.class_exam_id LEFT JOIN classes c ON c.class_id=ce.class_id WHERE a.attempt_id=?',[$id]);
        $snapshot=ExamVersions::load((int)$a['version_id']);
        $legacy=$a['attribution_status']==='legacy_unattributed';
        $questions=$legacy&&$a['status']==='submitted'?[]:$snapshot['questions'];
        foreach($questions as &$q){
            $q['points']=(float)$q['points'];
            if($a['status']!=='submitted')foreach($q['options'] as &$o)unset($o['is_correct']);unset($o);
        }unset($q);
        $number=DB::one('SELECT COUNT(*) AS n FROM exam_attempts WHERE exam_id=? AND user_id=? AND class_exam_id<=>? AND attempt_id<=?',[$a['exam_id'],$a['user_id'],$a['class_exam_id'],$id]);
        return [
            'id'=>(int)$a['attempt_id'],'user_id'=>(int)$a['user_id'],'exam_id'=>(int)$a['exam_id'],
            'class_exam_id'=>$a['class_exam_id']===null?null:(int)$a['class_exam_id'],'version_id'=>(int)$a['version_id'],'version_number'=>(int)$a['version_number'],
            'attribution_status'=>$a['attribution_status'],'review_available'=>!$legacy&&$a['status']==='submitted',
            'history_notice'=>$legacy?'Bài làm trước nâng cấp: giữ điểm đã có; chưa xác minh lần giao và nội dung đề lịch sử.':null,
            'status'=>$a['status'],'started_at'=>self::stamp($a['start_time']),'deadline_at'=>self::stamp($a['end_time']),'submitted_at'=>self::stamp($a['submitted_at']),
            'score'=>$a['status']==='submitted'&&$a['score']!==null?(float)$a['score']:null,'attempt_number'=>(int)$number['n'],
            'exam'=>['title'=>$snapshot['title'],'class_name'=>$a['class_name']??'Lịch sử chưa xác định lớp','questions'=>$questions],
            'answers'=>DB::rows('SELECT question_id,option_id FROM student_answers WHERE attempt_id=?',[$id]),
        ];
    }

    public static function save(array $u,int $id,array $d):array {
        $items=$d['answers']??null;
        if(!is_array($items)||!array_is_list($items)||count($items)>200)Http::fail(422,'VALIDATION','Danh sách đáp án không hợp lệ.');
        $closed=DB::transaction(function()use($u,$id,$items){
            $a=self::lock($id);self::requireOwner($u,$a);
            if($a['status']!=='in_progress')return true;
            if(DB::now()>=strtotime($a['end_time'].' UTC')){self::gradeLocked($a,true);return true;}
            $snapshot=ExamVersions::load((int)$a['version_id']);$valid=[];$seen=[];$args=[];
            foreach($snapshot['questions'] as $q)$valid[$q['id']]=array_column($q['options'],'id');
            foreach($items as $item){
                if(!is_array($item))Http::fail(422,'INVALID_ANSWER','Đáp án không hợp lệ.');
                $qid=Http::int($item,'question_id',1,PHP_INT_MAX);$oid=Http::int($item,'option_id',1,PHP_INT_MAX);
                if(isset($seen[$qid])||!in_array($oid,$valid[$qid]??[],true))Http::fail(422,'INVALID_ANSWER','Phương án không thuộc câu hỏi hoặc câu hỏi bị lặp.');
                $seen[$qid]=true;array_push($args,$id,$qid,$oid);
            }
            if($items)DB::run('INSERT INTO student_answers(attempt_id,question_id,option_id) VALUES '.implode(',',array_fill(0,count($items),'(?,?,?)')).' ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)',$args);
            return false;
        });
        if($closed)Http::fail(409,'ATTEMPT_CLOSED','Lượt thi đã kết thúc. Phần đến sau hạn không được nhận.',['attempt'=>self::get($u,$id)]);
        return self::get($u,$id);
    }

    public static function submit(array $u,int $id,array $d):array {
        DB::transaction(function()use($u,$id){
            $a=self::lock($id);self::requireOwner($u,$a);
            if($a['status']==='locked')Http::fail(409,'ATTEMPT_LOCKED','Lượt thi đã bị khóa. Liên hệ giáo viên.');
            if($a['status']==='in_progress')self::gradeLocked($a,DB::now()>=strtotime($a['end_time'].' UTC'));
        });
        return self::get($u,$id);
    }

    public static function overview(array $u):array {
        $uid=(int)$u['id'];$teacher=$u['role']==='teacher';
        self::expireDue($u);
        $scope=$teacher?'c.user_id=?':"EXISTS(SELECT 1 FROM class_members own WHERE own.class_id=c.class_id AND own.user_id=? AND own.status='active')";
        $classes=DB::rows("SELECT c.class_id AS id,c.class_name AS name,c.class_code AS code,c.description,c.is_active,COALESCE(m.n,0) AS member_count FROM classes c LEFT JOIN (SELECT class_id,COUNT(*) n FROM class_members WHERE status='active' GROUP BY class_id) m ON m.class_id=c.class_id WHERE $scope ORDER BY c.class_id DESC",[$uid]);
        $assignments=DB::rows("SELECT ce.class_exam_id AS id,ce.class_id,ce.exam_id,ce.version_id,ce.room_code,ce.open_time,ce.close_time,c.class_name,v.title,v.duration_minutes,v.question_count,v.version_number,COUNT(DISTINCT m.user_id) AS member_count,COUNT(DISTINCT CASE WHEN a.status='submitted' THEN m.user_id END) AS completed_count FROM class_exams ce JOIN classes c ON c.class_id=ce.class_id JOIN exams e ON e.exam_id=ce.exam_id JOIN exam_versions v ON v.version_id=ce.version_id LEFT JOIN class_members m ON m.class_id=c.class_id AND m.status='active' LEFT JOIN exam_attempts a ON a.class_exam_id=ce.class_exam_id AND a.user_id=m.user_id WHERE $scope AND c.is_active=1 AND e.is_published=1 GROUP BY ce.class_exam_id,ce.class_id,ce.exam_id,ce.version_id,ce.room_code,ce.open_time,ce.close_time,c.class_name,v.title,v.duration_minutes,v.question_count,v.version_number ORDER BY ce.close_time,ce.class_exam_id",[$uid]);
        foreach($assignments as &$ce){$ce['opens_at']=self::stamp($ce['open_time']);$ce['closes_at']=self::stamp($ce['close_time']);unset($ce['open_time'],$ce['close_time']);}unset($ce);
        $attempts=Reporting::attempts($u);$statistics=Reporting::summary($u);
        $exams=$teacher?DB::rows('SELECT e.exam_id AS id,e.title,e.exam_code,e.duration_minutes,e.is_published,COALESCE(q.n,0) AS question_count,COALESCE(v.n,0) AS version_number FROM exams e LEFT JOIN (SELECT exam_id,COUNT(*) n FROM questions GROUP BY exam_id) q ON q.exam_id=e.exam_id LEFT JOIN (SELECT exam_id,MAX(version_number) n FROM exam_versions GROUP BY exam_id) v ON v.exam_id=e.exam_id WHERE e.user_id=? ORDER BY e.exam_id DESC',[$uid]):[];
        foreach($classes as &$row)foreach(['id','is_active','member_count'] as $key)$row[$key]=(int)$row[$key];unset($row);
        foreach($assignments as &$row)foreach(['id','class_id','exam_id','version_id','duration_minutes','question_count','version_number','member_count','completed_count'] as $key)$row[$key]=(int)$row[$key];unset($row);
        foreach($exams as &$row)foreach(['id','duration_minutes','is_published','question_count','version_number'] as $key)$row[$key]=(int)$row[$key];unset($row);
        return compact('classes','assignments','attempts','exams','statistics');
    }
}

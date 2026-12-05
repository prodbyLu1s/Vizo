<?php
declare(strict_types=1);
namespace Vizo\Models;

use Vizo\Core\Database as DB;

/** All consumers use the same persisted-attempt definitions. */
final class Reporting {
    public static function summary(array $user):array {
        $scope=$user['role']==='teacher'?'e.user_id=?':'a.user_id=?';
        $r=DB::one("SELECT COUNT(CASE WHEN a.status='submitted' THEN 1 END) AS submitted_count,COUNT(CASE WHEN a.status='in_progress' THEN 1 END) AS active_count,COUNT(CASE WHEN a.status='submitted' AND a.score IS NOT NULL THEN 1 END) AS scored_submitted_count,COUNT(CASE WHEN a.status='submitted' AND a.score IS NULL THEN 1 END) AS unscored_submitted_count,COUNT(CASE WHEN a.status='submitted' AND a.attribution_status='legacy_unattributed' THEN 1 END) AS legacy_submitted_count,".
            implode(',',array_map(fn($i)=>"COUNT(CASE WHEN a.status='submitted' AND a.score>=".($i*2)." AND a.score".($i===4?'<=10':'<'.(($i+1)*2))." THEN 1 END) AS b$i",range(0,4))).
            " FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id WHERE $scope",[$user['id']]);
        return ['submitted_count'=>(int)$r['submitted_count'],'active_count'=>(int)$r['active_count'],'legacy_submitted_count'=>(int)$r['legacy_submitted_count'],'scored_submitted_count'=>(int)$r['scored_submitted_count'],'unscored_submitted_count'=>(int)$r['unscored_submitted_count'],'histogram'=>array_map(fn($i)=>(int)$r['b'.$i],range(0,4)),'counting_policy'=>'all_submitted_attempts'];
    }

    public static function attempts(array $user):array {
        $scope=$user['role']==='teacher'?'e.user_id=?':'a.user_id=?';
        $rows=DB::rows("SELECT a.attempt_id AS id,a.user_id,a.exam_id,a.class_exam_id,a.version_id,a.attribution_status,a.status,a.end_time,a.submitted_at,CASE WHEN a.status='submitted' THEN a.score ELSE NULL END AS score,u.full_name,v.title,COALESCE(c.class_name,'Lịch sử chưa xác định lớp') AS class_name,ROW_NUMBER() OVER(PARTITION BY a.user_id,a.exam_id,a.class_exam_id ORDER BY a.attempt_id) AS attempt_number FROM exam_attempts a JOIN exams e ON e.exam_id=a.exam_id JOIN users u ON u.user_id=a.user_id JOIN exam_versions v ON v.version_id=a.version_id LEFT JOIN class_exams ce ON ce.class_exam_id=a.class_exam_id LEFT JOIN classes c ON c.class_id=ce.class_id WHERE $scope ORDER BY a.attempt_id DESC",[$user['id']]);
        foreach($rows as &$r){
            foreach(['id','user_id','exam_id','version_id'] as $key)$r[$key]=(int)$r[$key];
            $r['class_exam_id']=$r['class_exam_id']===null?null:(int)$r['class_exam_id'];
            $r['deadline_at']=Assessment::stamp($r['end_time']);$r['submitted_at']=Assessment::stamp($r['submitted_at']);unset($r['end_time']);
            $r['score']=$r['score']===null?null:(float)$r['score'];$r['attempt_number']=(int)$r['attempt_number'];
        }unset($r);
        return $rows;
    }
}

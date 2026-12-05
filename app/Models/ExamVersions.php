<?php
declare(strict_types=1);
namespace Vizo\Models;

use Vizo\Core\{Database as DB,Http};

/** Immutable published payloads; only this service creates application versions. */
final class ExamVersions {
    public static function publish(array $user, int $examId):array {
        return DB::transaction(function()use($user,$examId){
            $exam=DB::one('SELECT * FROM exams WHERE exam_id=? AND user_id=? FOR UPDATE',[$examId,$user['id']])
                ??Http::fail(404,'NOT_FOUND','Không tìm thấy đề bạn quản lý.');
            $version=self::captureLocked($exam);
            DB::run('UPDATE exams SET is_published=1 WHERE exam_id=?',[$examId]);
            return $version;
        });
    }

    /** Caller must hold the exam row lock in its transaction. */
    public static function captureLocked(array $exam):array {
        $questions=DB::rows('SELECT question_id AS id,content,points FROM questions WHERE exam_id=? ORDER BY question_id',[$exam['exam_id']]);
        $options=DB::rows('SELECT o.question_id,o.option_id AS id,o.option_content AS content,o.option_label,o.is_correct FROM question_options o JOIN questions q ON q.question_id=o.question_id WHERE q.exam_id=? ORDER BY o.question_id,o.option_label',[$exam['exam_id']]);
        $grouped=[];
        foreach($options as $option){
            $qid=(int)$option['question_id'];unset($option['question_id']);
            $option['id']=(int)$option['id'];$option['is_correct']=(int)$option['is_correct'];
            $grouped[$qid][]=$option;
        }
        if(!$questions)Http::fail(422,'EMPTY_EXAM','Đề cần có câu hỏi trước khi xuất bản.');
        foreach($questions as &$q){
            $q['id']=(int)$q['id'];$q['points']=number_format((float)$q['points'],2,'.','');
            $q['options']=$grouped[$q['id']]??[];
            if((float)$q['points']<=0||count($q['options'])!==4||array_sum(array_column($q['options'],'is_correct'))!==1||count(array_unique(array_column($q['options'],'option_label')))!==4)
                Http::fail(422,'INVALID_EXAM','Mỗi câu cần trọng số dương, bốn phương án và một đáp án đúng.');
        }unset($q);
        $snapshot=['snapshot_schema'=>1,'title'=>$exam['title'],'duration_minutes'=>(int)$exam['duration_minutes'],'questions'=>$questions];
        $raw=self::encodeSnapshot($snapshot);
        $hash=hash('sha256',$raw);
        $existing=DB::one('SELECT version_id AS id,version_number,content_hash FROM exam_versions WHERE exam_id=? AND content_hash=?',[$exam['exam_id'],$hash]);
        if($existing){$existing['id']=(int)$existing['id'];$existing['version_number']=(int)$existing['version_number'];return $existing;}
        $number=(int)DB::one('SELECT COALESCE(MAX(version_number),0)+1 AS n FROM exam_versions WHERE exam_id=?',[$exam['exam_id']])['n'];
        $id=DB::insert('INSERT INTO exam_versions(exam_id,version_number,title,duration_minutes,question_count,snapshot_json,content_hash,published_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())',[$exam['exam_id'],$number,$exam['title'],$exam['duration_minutes'],count($questions),$raw,$hash]);
        $refs=[];$count=0;
        foreach($questions as $q)foreach($q['options'] as $o){array_push($refs,$id,$q['id'],$o['id']);$count++;}
        DB::run('INSERT INTO exam_version_items(version_id,question_id,option_id) VALUES '.implode(',',array_fill(0,$count,'(?,?,?)')),$refs);
        return ['id'=>$id,'version_number'=>$number,'content_hash'=>$hash];
    }

    public static function load(int $id):array {
        $v=DB::one('SELECT * FROM exam_versions WHERE version_id=?',[$id])??Http::fail(503,'VERSION_MISSING','Cần hoàn tất nâng cấp dữ liệu trước khi mở bài.');
        $snapshot=json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
        if(($snapshot['snapshot_schema']??null)!==1)Http::fail(503,'VERSION_UNSUPPORTED','Phiên bản dữ liệu đề chưa được hỗ trợ.');
        if(!hash_equals($v['content_hash'],hash('sha256',self::encodeSnapshot($snapshot))))Http::fail(503,'VERSION_INTEGRITY','Phiên bản đề chưa thể xác minh. Liên hệ người quản trị.');
        return $snapshot;
    }

    /** Schema 1 byte order matches the original PHP/Python writer, not DB JSON formatting. */
    private static function encodeSnapshot(array $snapshot):string {
        $snapshot=self::ordered($snapshot,['snapshot_schema','title','duration_minutes','questions']);
        foreach($snapshot['questions'] as &$question){
            $question=self::ordered($question,['id','content','points','options']);
            foreach($question['options'] as &$option)$option=self::ordered($option,['id','content','option_label','is_correct']);
            unset($option);
        }unset($question);
        return json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_LINE_TERMINATORS|JSON_THROW_ON_ERROR);
    }

    private static function ordered(array $value,array $keys):array {
        $ordered=[];
        foreach($keys as $key)if(array_key_exists($key,$value)){$ordered[$key]=$value[$key];unset($value[$key]);}
        // Retain unknown properties: they must change the digest, never disappear from verification.
        ksort($value,SORT_STRING);
        return $ordered+$value;
    }
}

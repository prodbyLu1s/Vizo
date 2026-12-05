<?php
declare(strict_types=1);
namespace Vizo\Core;
final class Http {
 public static function fail(int $status,string $code,string $message,array $extra=[]):never {throw new ApiError($status,$code,$message,$extra);}
 public static function json(mixed $data,int $status=200):never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['data'=>$data,'server_now'=>gmdate('Y-m-d\TH:i:s\Z'),'contract_version'=>Contract::version()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
 public static function input():array {if(!str_contains($_SERVER['CONTENT_TYPE']??'','application/json'))self::fail(415,'CONTENT_TYPE','Gửi dữ liệu dạng JSON.');if((int)($_SERVER['CONTENT_LENGTH']??0)>1000000)self::fail(413,'TOO_LARGE','Dữ liệu quá lớn.');try{$v=json_decode(file_get_contents('php://input'),true,64,JSON_THROW_ON_ERROR);}catch(\Throwable){self::fail(400,'INVALID_JSON','Nội dung gửi lên không hợp lệ.');}if(!is_array($v)||!is_object(json_decode(file_get_contents('php://input'))))self::fail(400,'INVALID_JSON','Dữ liệu phải là một đối tượng JSON.');return $v;}
 public static function text(array $data,string $key,int $max=180):string {$v=$data[$key]??'';if(!is_string($v)||trim($v)===''||preg_match_all('/./us',$v)>$max)self::fail(422,'VALIDATION','Kiểm tra trường '.$key.'.');return trim($v);}
 public static function int(array $d,string $key,int $min,int $max):int {$v=$d[$key]??null;if(!is_int($v)||$v<$min||$v>$max)self::fail(422,'VALIDATION','Giá trị '.$key.' không hợp lệ.');return $v;}
}

<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
header('X-Content-Type-Options: nosniff');header('Referrer-Policy: same-origin');header('X-Frame-Options: '.(getenv('APP_ENV')==='local'?'SAMEORIGIN':'DENY'));header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);if(BASE_PATH!==''&&str_starts_with($path,BASE_PATH.'/'))$path=substr($path,strlen(BASE_PATH));
try {
 if(str_starts_with($path,'/api/'))\Vizo\Controllers\ApiController::dispatch($_SERVER['REQUEST_METHOD'],$path);
 header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
 if(getenv('APP_ENV')==='local')header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
 require ROOT.'/app/Views/shell.php';
}catch(\Vizo\Core\ApiError $e){http_response_code($e->status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode(['error'=>['code'=>$e->errorCode,'message'=>$e->getMessage(),...$e->extra],'server_now'=>gmdate('Y-m-d\TH:i:s\Z'),'contract_version'=>\Vizo\Core\Contract::version()],JSON_UNESCAPED_UNICODE);}
catch(\Throwable $e){error_log($e->__toString());http_response_code(500);header('Content-Type: application/json; charset=utf-8');echo json_encode(['error'=>['code'=>'SERVER_ERROR','message'=>'Máy chủ chưa thể xử lý. Kiểm tra cấu hình hoặc thử lại sau.'],'server_now'=>gmdate('Y-m-d\TH:i:s\Z'),'contract_version'=>'0.2.0'],JSON_UNESCAPED_UNICODE);}

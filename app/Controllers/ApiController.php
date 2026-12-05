<?php
declare(strict_types=1);
namespace Vizo\Controllers;
use Vizo\Core\{Auth,Http};
use Vizo\Models\Assessment as A;
final class ApiController {
 public static function dispatch(string $method,string $path):never {
  Auth::init();if($method==='GET'&&$path==='/api/session'){try{$u=Auth::user();}catch(\Vizo\Core\ApiError){$u=null;}Http::json(['user'=>$u,'csrf'=>$_SESSION['csrf']]);}
  if($method!=='GET')Auth::csrf();$d=$method==='POST'?Http::input():[];
  if($method==='POST'&&$path==='/api/login')Http::json(Auth::login($d));
  if($method==='POST'&&$path==='/api/register')Http::json(Auth::register($d),201);
  if($method==='POST'&&$path==='/api/logout'){Auth::logout();Http::json(['logged_out'=>true]);}
  $u=Auth::user();if($method==='GET'&&$path==='/api/overview')Http::json(A::overview($u));
  if($method==='POST'&&$path==='/api/classes'){Auth::user('teacher');Http::json(A::createClass($u,$d),201);}
  if($method==='POST'&&$path==='/api/classes/join'){Auth::user('student');Http::json(A::join($u,$d));}
  if($method==='POST'&&$path==='/api/exams'){Auth::user('teacher');Http::json(A::createExam($u,$d),201);}
  if($method==='POST'&&$path==='/api/assignments'){Auth::user('teacher');Http::json(A::assign($u,$d),201);}
  if($method==='GET'&&$path==='/api/room')Http::json(A::assignment($u,0,strtoupper((string)($_GET['code']??''))));
  if($method==='GET'&&preg_match('~^/api/assignments/(\d+)$~',$path,$m))Http::json(A::assignment($u,(int)$m[1]));
  if($method==='POST'&&$path==='/api/attempts'){Auth::user('student');Http::json(A::start($u,$d),201);}
  if(preg_match('~^/api/attempts/(\d+)(?:/(answers|submit))?$~',$path,$m)){$id=(int)$m[1];$action=$m[2]??'';
   if($method==='GET'&&$action==='')Http::json(A::get($u,$id));
   if($method==='POST'&&$action==='answers'){Auth::user('student');Http::json(A::save($u,$id,$d));}
   if($method==='POST'&&$action==='submit'){Auth::user('student');Http::json(A::submit($u,$id,$d));}
  }
  Http::fail(404,'NOT_FOUND','Không tìm thấy chức năng này.');
 }
}

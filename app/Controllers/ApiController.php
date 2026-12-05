<?php
declare(strict_types=1);
namespace Vizo\Controllers;

use Vizo\Core\{Auth,Contract,Http};
use Vizo\Models\{Assessment as A,ExamVersions};

final class ApiController {
    public static function dispatch(string $method,string $path):never {
        Auth::init();
        [$operation,$id]=Contract::route($method,$path);
        $name=$operation['operationId'];
        if($name==='session'){
            try{$u=Auth::user();}catch(\Vizo\Core\ApiError){$u=null;}
            Http::json(['user'=>$u,'csrf'=>$_SESSION['csrf']]);
        }
        if($method!=='GET')Auth::csrf();
        $u=null;
        if(!in_array($name,['register','login'],true))$u=Auth::user($operation['x-role']??null);
        $d=$method==='POST'?Http::input():[];
        if($method==='POST')Contract::request($name,$d);
        if($name==='login')Http::json(Auth::login($d));
        if($name==='register')Http::json(Auth::register($d),201);
        if($name==='logout'){Auth::logout();Http::json(['logged_out'=>true]);}
        $result=match($name){
            'overview'=>A::overview($u),
            'createClass'=>A::createClass($u,$d),
            'joinClass'=>A::join($u,$d),
            'createExam'=>A::createExam($u,$d),
            'publishExam'=>ExamVersions::publish($u,$id),
            'assignExam'=>A::assign($u,$d),
            'room'=>A::assignment($u,0,strtoupper((string)($_GET['code']??''))),
            'assignment'=>A::assignment($u,$id),
            'startAttempt'=>A::start($u,$d),
            'attempt'=>A::get($u,$id),
            'saveAnswers'=>A::save($u,$id,$d),
            'submitAttempt'=>A::submit($u,$id,$d),
            default=>throw new \LogicException('Contract operation has no handler'),
        };
        Http::json($result,in_array($name,['createClass','createExam','assignExam','startAttempt'],true)?201:200);
    }
}

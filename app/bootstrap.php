<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/..';
foreach (is_file(ROOT.'/.env') ? file(ROOT.'/.env', FILE_IGNORE_NEW_LINES) : [] as $line) {
 if (trim($line)==='' || str_starts_with(trim($line),'#') || !str_contains($line,'=')) continue;
 [$k,$v]=explode('=',$line,2); if (getenv(trim($k))===false) putenv(trim($k).'='.trim($v," \t\n\r\0\x0B\"'"));
}
date_default_timezone_set('UTC');
ini_set('display_errors','0');
ini_set('log_errors','1');
error_reporting(E_ALL);
spl_autoload_register(function(string $class):void {
 if (str_starts_with($class,'Vizo\\')) { $file=__DIR__.'/'.str_replace('\\','/',substr($class,5)).'.php'; if(is_file($file)) require $file; }
});

$baseEnv=getenv('APP_BASE_PATH');
$baseGuess=in_array(PHP_SAPI,['cli','cli-server'],true)?'':str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php'));
define('BASE_PATH',rtrim($baseEnv!==false&&$baseEnv!==''?$baseEnv:($baseGuess==='/'?'':$baseGuess),'/'));

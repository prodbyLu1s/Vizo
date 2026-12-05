<?php
declare(strict_types=1);
namespace Vizo\Core;
use PDO;
final class Database {
 private static ?PDO $pdo=null;
 public static function connection():PDO {
  if (self::$pdo) return self::$pdo;
  $dsn='mysql:host='.(getenv('DB_HOST')?:'127.0.0.1').';port='.(getenv('DB_PORT')?:'3306').';dbname='.(getenv('DB_NAME')?:'vizo_saas').';charset=utf8mb4';
  self::$pdo=new PDO($dsn,getenv('DB_USER')?:'root',getenv('DB_PASS')?:getenv('DB_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  self::$pdo->exec("SET time_zone='+00:00'"); return self::$pdo;
 }
 public static function rows(string $sql,array $args=[]):array { $s=self::connection()->prepare($sql);$s->execute($args);return $s->fetchAll(); }
 public static function one(string $sql,array $args=[]):?array {return self::rows($sql,$args)[0]??null;}
 public static function run(string $sql,array $args=[]):void {$s=self::connection()->prepare($sql);$s->execute($args);}
 public static function insert(string $sql,array $args=[]):int {self::run($sql,$args);return (int)self::connection()->lastInsertId();}
 public static function now():int {return (int)self::one('SELECT UNIX_TIMESTAMP(UTC_TIMESTAMP()) AS n')['n'];}
 public static function transaction(callable $fn):mixed { $db=self::connection();$db->beginTransaction();try{$result=$fn();$db->commit();return $result;}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;} }
}

<?php
declare(strict_types=1);
namespace Vizo\Core;

/** The explicitly supported request-schema subset; no claim of full JSON Schema. */
final class Contract {
    private static ?array $spec=null;
    public static function spec():array {
        return self::$spec??=json_decode(file_get_contents(ROOT.'/contracts/openapi.json'),true,128,JSON_THROW_ON_ERROR);
    }
    public static function version():string {return self::spec()['info']['version'];}
    public static function route(string $method,string $path):array {
        foreach(self::spec()['paths'] as $template=>$methods){
            $pattern=str_replace('\\{id\\}','([1-9][0-9]*)',preg_quote($template,'~'));
            if(isset($methods[strtolower($method)])&&preg_match('~^'.$pattern.'$~',$path,$m))
                return [$methods[strtolower($method)],isset($m[1])?(int)$m[1]:0];
        }
        Http::fail(404,'NOT_FOUND','Không tìm thấy chức năng này.');
    }
    public static function request(string $operation,array $data):void {
        foreach(self::spec()['paths'] as $path){
            foreach($path as $op){
                if(($op['operationId']??'')===$operation){
                    self::check($data,$op['requestBody']['content']['application/json']['schema'],'body');
                    return;
                }
            }
        }
        throw new \LogicException('Operation missing from contract: '.$operation);
    }
    private static function check(mixed $value,array $schema,string $path):void {
        if(isset($schema['$ref'])){
            $prefix='#/components/schemas/';
            if(!str_starts_with($schema['$ref'],$prefix))throw new \LogicException('Unsupported schema reference');
            self::check($value,self::spec()['components']['schemas'][substr($schema['$ref'],strlen($prefix))],$path);return;
        }
        $types=(array)($schema['type']??[]);$valid=false;
        foreach($types as $type)$valid=$valid||match($type){
            'null'=>$value===null,'object'=>is_array($value)&&($value===[]||!array_is_list($value)),
            'array'=>is_array($value)&&array_is_list($value),'string'=>is_string($value),
            'integer'=>is_int($value),'number'=>is_int($value)||is_float($value),'boolean'=>is_bool($value),
            default=>throw new \LogicException('Unsupported request schema type'),
        };
        if(!$valid)self::invalid($path);
        if($value===null)return;
        if(isset($schema['enum'])&&!in_array($value,$schema['enum'],true))self::invalid($path);
        if(is_int($value)||is_float($value)){
            if(isset($schema['minimum'])&&$value<$schema['minimum'])self::invalid($path);
            if(isset($schema['maximum'])&&$value>$schema['maximum'])self::invalid($path);
        }
        if(is_string($value)){
            $length=preg_match_all('/./us',$value);
            if($length===false||$length<($schema['minLength']??0)||$length>($schema['maxLength']??PHP_INT_MAX))self::invalid($path);
            if(($schema['format']??null)==='email'&&!filter_var($value,FILTER_VALIDATE_EMAIL))self::invalid($path);
            // Calendar/time semantics are validated by the domain service as well.
            if(($schema['format']??null)==='date-time'&&!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{3})?Z$/',$value))self::invalid($path);
        }
        if(in_array('object',$types,true)){
            foreach($schema['required']??[] as $key)if(!array_key_exists($key,$value))self::invalid($path.'.'.$key);
            foreach($value as $key=>$item){
                if(isset($schema['properties'][$key]))self::check($item,$schema['properties'][$key],$path.'.'.$key);
                elseif(($schema['additionalProperties']??true)===false)self::invalid($path.'.'.$key);
            }
        }elseif(in_array('array',$types,true)){
            if(count($value)<($schema['minItems']??0)||count($value)>($schema['maxItems']??PHP_INT_MAX))self::invalid($path);
            foreach($value as $i=>$item)self::check($item,$schema['items'],$path.'.'.$i);
        }
    }
    private static function invalid(string $path):never {
        Http::fail(422,'VALIDATION','Kiểm tra trường dữ liệu '.$path.'.',['field'=>$path]);
    }
}

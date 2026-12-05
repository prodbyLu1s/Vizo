<?php
namespace Vizo\Core;
final class ApiError extends \RuntimeException {
 public function __construct(public int $status,public string $errorCode,string $message,public array $extra=[]){parent::__construct($message);}
}

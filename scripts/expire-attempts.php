<?php
// Run through cron/Task Scheduler; it calls the same grading service as the API.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
$options=getopt('',['limit:']);
$limit=(int)($options['limit']??100);
if($limit<1||$limit>1000){fwrite(STDERR,"--limit must be 1..1000\n");exit(2);}
try{echo json_encode(['expired'=>\Vizo\Models\Assessment::expireDue(null,$limit)],JSON_THROW_ON_ERROR).PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,'Expiry failed; check application logs.'.PHP_EOL);error_log($e->__toString());exit(1);}

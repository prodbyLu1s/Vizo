import {existsSync} from 'node:fs';
import {spawn} from 'node:child_process';
if(existsSync('.preview/managed.mjs'))await import('../.preview/managed.mjs');
else{
 const at=process.argv.indexOf('--port'),port=at>=0?process.argv[at+1]:process.env.PORT||'8080';
 const child=spawn(process.env.PHP_BINARY||'php',['-S',`127.0.0.1:${port}`,'-t','public','public/router.php'],{stdio:'inherit',env:process.env});
 child.on('error',e=>{console.error(e.message+'; set PHP_BINARY to your PHP executable.');process.exit(1)});
 process.on('SIGTERM',()=>child.kill());process.on('SIGINT',()=>child.kill());child.on('exit',code=>process.exit(code||0));
}

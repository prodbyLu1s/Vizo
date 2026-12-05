import {copyFile,mkdir} from 'node:fs/promises';
await mkdir('public/assets/vendor',{recursive:true});
for(const [source,target] of Object.entries({'bootstrap/dist/css/bootstrap.min.css':'bootstrap.min.css','sweetalert2/dist/sweetalert2.all.min.js':'sweetalert2.min.js','chart.js/dist/chart.umd.js':'chart.min.js','jquery/dist/jquery.min.js':'jquery.min.js','datatables.net/js/dataTables.min.js':'datatables.min.js','datatables.net-dt/css/dataTables.dataTables.min.css':'datatables.min.css'}))await copyFile('node_modules/'+source,'public/assets/vendor/'+target);

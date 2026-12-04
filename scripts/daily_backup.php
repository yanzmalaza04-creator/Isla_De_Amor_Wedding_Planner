<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only\n");}
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/api/backup_archive.php';
if(!class_exists('ZipArchive')){fwrite(STDERR,"PHP ZipArchive extension is required.\n");exit(2);}
$pdo=app_db();$project=dirname(__DIR__);$dir=$project.'/storage/private_backups';
if(!is_dir($dir)&&!mkdir($dir,0700,true)){fwrite(STDERR,"Cannot create private backup directory.\n");exit(2);}
file_put_contents($dir.'/.htaccess',"Require all denied\nDeny from all\n");file_put_contents($dir.'/index.php',"<?php http_response_code(404); exit;\n");
$dump="-- Isla De Amor scheduled database backup\n-- ".date('c')."\nSET FOREIGN_KEY_CHECKS=0;\n";
foreach($pdo->query('SHOW FULL TABLES WHERE Table_type="BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as $t){$q='`'.str_replace('`','``',$t[0]).'`';$c=$pdo->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM);$dump.="DROP TABLE IF EXISTS $q;\n".$c[1].";\n";foreach($pdo->query("SELECT * FROM $q")->fetchAll(PDO::FETCH_ASSOC) as $row){$cols=array_map(fn($k)=>'`'.str_replace('`','``',$k).'`',array_keys($row));$vals=array_map(fn($v)=>$v===null?'NULL':$pdo->quote((string)$v),array_values($row));$dump.="INSERT INTO $q (".implode(',',$cols).") VALUES (".implode(',',$vals).");\n";}}
$dump.="SET FOREIGN_KEY_CHECKS=1;\n";
$name='ida-backup-daily-'.date('Ymd-His').'.zip';$path=$dir.'/'.$name;$zip=new ZipArchive();
if($zip->open($path,ZipArchive::CREATE | ZipArchive::EXCL)!==true){fwrite(STDERR,"Cannot create archive.\n");exit(2);}
try {
backupAddString($zip,'database.sql',$dump);$count=0;$uploads=$project.'/uploads';
if(is_dir($uploads)){foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads,FilesystemIterator::SKIP_DOTS)) as $f){if(!$f->isFile())continue;$rel=str_replace('\\','/',substr($f->getPathname(),strlen($uploads)+1));if(str_contains($rel,'/cache/')||str_contains($rel,'/tmp/'))continue;backupAddFile($zip,$f->getPathname(),'uploads/'.$rel);$count++;}}
$projectCount=0;$skip=['storage','uploads','.git','node_modules','vendor'];
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($project,FilesystemIterator::SKIP_DOTS)) as $f){if(!$f->isFile())continue;$rel=str_replace('\\','/',substr($f->getPathname(),strlen($project)+1));$first=explode('/',$rel)[0];if(in_array($first,$skip,true)||str_starts_with($rel,'.env'))continue;backupAddFile($zip,$f->getPathname(),'project/'.$rel);$projectCount++;}
backupAddString($zip,'manifest.json',json_encode(['product'=>'Isla De Amor Wedding Planner','created_at'=>date('c'),'type'=>'full','database_included'=>true,'uploaded_files_count'=>$count,'project_files_count'=>$projectCount,'scheduled'=>true],JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
backupFinishArchive($zip,$path,['database.sql','manifest.json'],$count+$projectCount+2);
} catch(Throwable $e) {
    backupDiscardArchive($zip,$path);
    error_log('Scheduled backup failed: '.$e->getMessage());
    fwrite(STDERR,"Backup failed. Check the server log and storage.\n");
    exit(2);
}
try{$pdo->prepare("INSERT INTO backup_audit(admin_id,action,filename,status,details) VALUES(NULL,'scheduled_create',?,'success','Daily CLI backup')")->execute([$name]);}catch(Throwable $e){error_log($e->getMessage());}
echo "Backup created: $path\n";

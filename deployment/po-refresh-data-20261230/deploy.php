<?php
if (PHP_SAPI !== 'cli') exit(1);
$root='/home/u676129830/domains/karismaerp.com/public_html/kiuaccdev';
$manifest=json_decode(file_get_contents(__DIR__.'/manifest.json'),true);
$backup=__DIR__.'/backup';
if(is_dir($backup))throw new RuntimeException('Backup sudah ada; periksa hasil deploy sebelumnya.');
foreach($manifest as $path=>$hash){
 if(($hash['before']===null ? file_exists($root.'/'.$path) : hash_file('sha256',$root.'/'.$path)!==$hash['before'])||hash_file('sha256',__DIR__.'/'.$path)!==$hash['after'])throw new RuntimeException('Baseline berbeda: '.$path);
 if(substr($path,-4)!=='.php')continue;
 $process=proc_open([PHP_BINARY,'-l',__DIR__.'/'.$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
 $output=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($process)!==0)throw new RuntimeException($output);
}
mkdir($backup,0700);
foreach($manifest as $path=>$hash){$dest=$backup.'/'.$path;if(!is_dir(dirname($dest)))mkdir(dirname($dest),0700,true);if($hash['before']!==null&&!copy($root.'/'.$path,$dest))throw new RuntimeException('Backup gagal');}
file_put_contents($backup.'/manifest.json',json_encode($manifest));
$changed=[];
try{
 foreach($manifest as $path=>$hash){$dest=$root.'/'.$path;$temp=$dest.'.resolution-release';if(!copy(__DIR__.'/'.$path,$temp))throw new RuntimeException('Staging gagal');chmod($temp,file_exists($dest)?fileperms($dest)&0777:0644);if(!rename($temp,$dest))throw new RuntimeException('Pemasangan gagal');$changed[]=$path;if(hash_file('sha256',$dest)!==$hash['after'])throw new RuntimeException('Hash berbeda');if(function_exists('opcache_invalidate'))opcache_invalidate($dest,true);}
 $result=['status'=>true,'deployed_at'=>gmdate('c'),'files'=>$manifest,'database_changed'=>false];file_put_contents(__DIR__.'/DEPLOYED.json',json_encode($result,JSON_PRETTY_PRINT));echo json_encode($result,JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){foreach($changed as $path){if($manifest[$path]['before']!==null)copy($backup.'/'.$path,$root.'/'.$path);else unlink($root.'/'.$path);}throw $e;}

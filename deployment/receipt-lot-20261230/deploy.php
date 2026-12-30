<?php
// Pemasangan hanya melalui CLI; perubahan dibatasi pada anchor fitur lot.
if (PHP_SAPI !== 'cli') exit(1);
$root='/home/u676129830/domains/karismaerp.com/public_html/kiuaccdev';
if (getenv('RECEIPT_LOT_TEST_ROOT')) $root=getenv('RECEIPT_LOT_TEST_ROOT');
$apply=($argv[1]??'')==='--apply';
if (isset($argv[1]) && !in_array($argv[1],['--apply','--check'],true)) throw new RuntimeException('Gunakan --check atau --apply.');
$patches=json_decode(file_get_contents(__DIR__.'/patches.json'),true,512,JSON_THROW_ON_ERROR);
$new=json_decode(file_get_contents(__DIR__.'/new-files.json'),true,512,JSON_THROW_ON_ERROR);
$backup=__DIR__.'/backup';$stage=__DIR__.'/prepared';
if ($apply && is_dir($backup)) throw new RuntimeException('Cadangan sudah tersedia; periksa hasil pemasangan sebelumnya.');
if (!is_dir($stage)) mkdir($stage,0700);
$files=[];$manifest=[];
foreach($patches as $path=>$changes){
 $text=file_get_contents($root.'/'.$path);if($text===false)throw new RuntimeException('File tidak tersedia: '.$path);
 $before=hash('sha256',$text);
 foreach($changes as $change){
  if(substr_count($text,$change['before'])!==1)throw new RuntimeException('Anchor tidak tunggal/sudah berubah: '.$path);
  $text=str_replace($change['before'],$change['after'],$text);
 }
 $files[$path]=$text;$manifest[$path]=['before'=>$before,'after'=>hash('sha256',$text)];
}
foreach($new as $path=>$hash){
 if(file_exists($root.'/'.$path))throw new RuntimeException('File baru sudah tersedia: '.$path);
 $text=file_get_contents(__DIR__.'/new/'.$path);if(hash('sha256',$text)!==$hash)throw new RuntimeException('Hash paket tidak sesuai: '.$path);
 $files[$path]=$text;$manifest[$path]=['before'=>null,'after'=>$hash];
}
foreach($files as $path=>$text){
 $target=$stage.'/'.$path;if(!is_dir(dirname($target)))mkdir(dirname($target),0700,true);
 file_put_contents($target,$text);
 $process=proc_open([PHP_BINARY,'-l',$target],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
 $output=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
 if(proc_close($process)!==0)throw new RuntimeException('Lint gagal: '.$output);
}
if(!$apply){file_put_contents(__DIR__.'/CHECKED.json',json_encode(['status'=>true,'files'=>$manifest],JSON_PRETTY_PRINT));echo json_encode(['status'=>true,'mode'=>'check','files'=>count($manifest),'php_lint'=>'PASS','database_changed'=>false]).PHP_EOL;exit;}
mkdir($backup,0700);
foreach($manifest as $path=>$hash){
 if($hash['before']!==null){
  if(hash_file('sha256',$root.'/'.$path)!==$hash['before'])throw new RuntimeException('File berubah setelah persiapan: '.$path);
  $dest=$backup.'/'.$path;if(!is_dir(dirname($dest)))mkdir(dirname($dest),0700,true);
  if(!copy($root.'/'.$path,$dest))throw new RuntimeException('Cadangan gagal: '.$path);
 }
}
file_put_contents($backup.'/manifest.json',json_encode($manifest,JSON_PRETTY_PRINT));
// File baru dipasang dahulu agar include pada tampilan selalu tersedia.
$order=array_merge(array_keys($new),array_keys($patches));$changed=[];
try{
 foreach($order as $path){
  $dest=$root.'/'.$path;$temp=$dest.'.receipt-lot-release';
  if(!copy($stage.'/'.$path,$temp))throw new RuntimeException('Staging gagal: '.$path);
  chmod($temp,file_exists($dest)?fileperms($dest)&0777:0644);
  if(!rename($temp,$dest))throw new RuntimeException('Pemasangan gagal: '.$path);
  $changed[]=$path;
  if(hash_file('sha256',$dest)!==$manifest[$path]['after'])throw new RuntimeException('Hash akhir tidak sesuai: '.$path);
  if(function_exists('opcache_invalidate'))opcache_invalidate($dest,true);
 }
 $result=['status'=>true,'deployed_at'=>gmdate('c'),'files'=>$manifest,'backup'=>$backup,'database_changed'=>false];
 file_put_contents(__DIR__.'/DEPLOYED.json',json_encode($result,JSON_PRETTY_PRINT));
 echo json_encode(['status'=>true,'deployed_at'=>$result['deployed_at'],'files'=>count($manifest),'hashes'=>'PASS','backup'=>$backup,'database_changed'=>false]).PHP_EOL;
}catch(Throwable $error){
 foreach(array_reverse($changed) as $path){
  if($manifest[$path]['before']!==null)copy($backup.'/'.$path,$root.'/'.$path);else unlink($root.'/'.$path);
  if(function_exists('opcache_invalidate'))opcache_invalidate($root.'/'.$path,true);
 }
 throw $error;
}

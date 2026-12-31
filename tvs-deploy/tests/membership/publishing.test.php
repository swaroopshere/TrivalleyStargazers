<?php
require __DIR__.'/../../includes/newsletter_archive.php';
require __DIR__.'/../../includes/publishing.php';
function checkPublish($ok,$message){if(!$ok)throw new RuntimeException($message);}
function dbQueryOne($sql,$params){return ['file_path'=>$GLOBALS['document_path']];}
$root=sys_get_temp_dir().'/tvs-publishing-'.bin2hex(random_bytes(5));
mkdir($root.'/newsletters/2026',0700,true);
$old=$root.'/newsletters/2026/tvsnews1026.pdf';$new=$root.'/newsletters/2026/tvsnews1226.pdf';
file_put_contents($old,'%PDF old');file_put_contents($new,'%PDF new');
try{
 $oct=['year'=>2026,'month'=>10,'file_path'=>'newsletters/2026/tvsnews1026.pdf'];
 $dec=['year'=>2026,'month'=>12,'file_path'=>'newsletters/2026/tvsnews1226.pdf'];$archive=[2026=>[12=>$dec,10=>$oct]];
 checkPublish(publishedCurrentNewsletter($oct,$archive,$root)===$oct,'Editor selection must win over a newer file');
 checkPublish(publishedCurrentNewsletter(null,$archive,$root)===$dec,'FTP fallback should select latest valid issue');
 $pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $pdo->exec('CREATE TABLE newsletters(id INTEGER PRIMARY KEY,file_path TEXT,is_current INTEGER)');
 $pdo->exec("INSERT INTO newsletters VALUES(1,'newsletters/2026/tvsnews1026.pdf',1),(2,'newsletters/2026/tvsnews1226.pdf',0)");
 try{setPublishedCurrentNewsletter($pdo,999,$root);throw new LogicException('Missing issue should fail');}catch(RuntimeException $e){}
 checkPublish((int)$pdo->query('SELECT is_current FROM newsletters WHERE id=1')->fetchColumn()===1,'Invalid selection must preserve current issue');
 setPublishedCurrentNewsletter($pdo,2,$root);
 checkPublish((int)$pdo->query('SELECT SUM(is_current) FROM newsletters')->fetchColumn()===1,'Exactly one issue remains current');
 checkPublish((int)$pdo->query('SELECT is_current FROM newsletters WHERE id=2')->fetchColumn()===1,'New current issue saved');
 $failed=storePublishedPdf(['tmp_name'=>'unused'],$old,fn()=>false);
 checkPublish(!$failed && file_get_contents($old)==='%PDF old','Failed upload must preserve prior file');
 checkPublish(!storePublishedPdf(['tmp_name'=>$new],$root.'/payload.php',fn()=>true),'Executable destinations must be rejected');
 $copy=$root.'/safe.pdf';
 checkPublish(storePublishedPdf(['tmp_name'=>$new],$copy,fn($from,$to)=>copy($from,$to)),'Safe upload succeeds');
 checkPublish(file_get_contents($copy)==='%PDF new','Saved file is complete');
 $GLOBALS['document_path']='documents/bylaws_2026_abc.pdf';
 checkPublish(publicDocumentPath('bylaws','pdfs/bylaws.pdf')==='documents/bylaws_2026_abc.pdf','Public page follows editor-managed path');
 $GLOBALS['document_path']='pdfs/../private.pdf';checkPublish(publicDocumentPath('invalid','pdfs/bylaws.pdf')==='pdfs/bylaws.pdf','Traversal path rejected');
 $GLOBALS['document_path']='pdfs/delvallenotify.pdf';checkPublish(publicDocumentPath('private','pdfs/bylaws.pdf')==='pdfs/bylaws.pdf','Unlisted notification excluded');
 echo "PASS publishing: selection, rollback, atomic file save, executable rejection and public document paths\n";
}finally{foreach(glob($root.'/*') as $file)if(is_file($file))unlink($file);unlink($old);unlink($new);rmdir(dirname($old));rmdir($root.'/newsletters');rmdir($root);}

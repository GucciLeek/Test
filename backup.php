<?php

date_default_timezone_set("America/Fortaleza");
// error_reporting(0);
ini_set('memory_limit', '-1');


function senDocs($method,$params , $token){

	
	$bory = [];

	$url  = "http://191.96.224.141:8002/bot{$token}/{$method}";
	$t = $params['type'];

	$bory['chat_id'] = $params['chat_id'];

	if (in_array("url", array_keys($params))){
		$bory[$t] = $params['url'];
	}else{
		$name = $params['file'];
		$bory[$t] =  new CURLFile(realpath($name) , 'file/json',$params['name']);
	}

	if (in_array("caption", array_keys($params))){
		$bory['caption'] = $params['caption'];
	}

	if (in_array("parse_mode", array_keys($params))){
		$bory['parse_mode'] = $params['parse_mode'];
	}

	if (in_array("disable_notification", array_keys($params))){
		$bory['disable_notification'] = $params['disable_notification'];
	}

	if (in_array("reply_to_message_id", array_keys($params))){
		$bory['reply_to_message_id'] = $params['reply_to_message_id'];
	}

	if (in_array("allow_sending_without_reply", array_keys($params))){
		$bory['allow_sending_without_reply'] = $params['allow_sending_without_reply'];
	}

	if (in_array("reply_markup", array_keys($params))){
		$bory['reply_markup'] = $params['reply_markup'];
	}

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		"Content-Type:multipart/form-data",
		"Content-Type: application/json"
	));
	curl_setopt($ch, CURLOPT_URL, trim($url));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $bory);

	return curl_exec($ch);


}

print("
========================================================================\n
		[  BACK UPS AUTO ]\n
========================================================================\n
");



$uptime = '';

$dir = dirname(__FILE__);	
$folders = [];

if (!is_dir(dirname(__FILE__).'/backups/')){
	mkdir(dirname(__FILE__).'/backups/' , 0777 , true);
	file_put_contents(dirname(__FILE__).'/backups/index.php' , '<!DOCTYPE HTML PUBLIC "-//IETF//DTD HTML 2.0//EN"><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL was not found on this server.</p><hr><address>Apache/2.4.48 (Win64) OpenSSL/1.1.1k PHP/8.0.8 Server at <?php error_reporting(0); echo $_SERVER["SERVER_NAME"];?> Port 80</address></body></html>');
}



foreach (array_diff(scandir(dirname(__FILE__)."/backups/") , ['.' , '..' , 'index.php']) as $key => $value) {
	unlink(dirname(__FILE__).'/backups/'.$value);
}

while (true){



	try {
		if ($uptime < time()){

			$folders = [];

			foreach ( array_diff(scandir(__DIR__) , ['.', '..']) as $key => $value) {
	
				if (is_dir(dirname(__FILE__)."/".$value.'/system/')){
					$files = array_reverse(scandir(dirname(__FILE__)."/".$value."/system/"));

					$conf = '';
					foreach ($files as $file) {
						if (strpos($file, 'confbot') !== false) {
							$conf = $file;
							break;
						}
					}

					$folders[] = [
						'bot' => $value,
						'conf' => $conf
					];
				}
			}

			foreach ($folders as $index => $folder) {

				if (empty($folder['conf'])){
					continue;
				}

		    	if (!file_exists(dirname(__FILE__).'/'.$folder['bot'].'/system/'.$folder['conf'])){
		    		continue;
		    	}

		    	$conf = json_decode(file_get_contents(dirname(__FILE__).'/'.$folder['bot'].'/system/'.$folder['conf']) , true);

				$db_user = "root"; 
				$db_pass = ""; 
				$db_name = $conf['database']['dbname']; 
				$db_host = "localhost"; 
				
				$dono = $folder['bot'];

				if (empty($db_name)){
					continue;
				}

				$backfiledb = __DIR__."/back_{$dono}.sql"; 
				$comando = "C:\\xampp\\mysql\\bin\\mysqldump --host=$db_host --user=$db_user --password=$db_pass $db_name > $backfiledb"; 
				exec($comando, $e); 

				$rootPath = realpath(__DIR__.'/'.$dono.'/system');

				if (copy($backfiledb, __DIR__.'/'.$dono.'/system/back_'.$dono.'.sql')){
					unlink($backfiledb);
				}

				$zip = new ZipArchive();
				$zip->open(__DIR__.'/back_'.$dono.'.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE);

				$files = new RecursiveIteratorIterator(
				    new RecursiveDirectoryIterator($rootPath),
				    RecursiveIteratorIterator::LEAVES_ONLY
				);

				foreach ($files as $name => $file)
				{
				    if (!$file->isDir())
				    {
				        $filePath = $file->getRealPath();
				        $relativePath = substr($filePath, strlen($rootPath) + 1);
				        if (strpos($relativePath , "users") !== false){
				        	continue;
				        }
				        
				        $zip->addFile($filePath, 'system\\'.$relativePath);
				    }
				}

				$zip->close();
				unlink(__DIR__."/{$dono}/system/back_{$dono}.sql");

				if (copy(__DIR__."/back_{$dono}.zip", __DIR__."/backups/back_{$dono}.zip")){
					unlink(__DIR__.'/back_'.$dono.'.zip');
				}

				echo "back do bot - {$dono}\n";
				// break;
		    }

			$rootPath = dirname(__FILE__)."/backups/";
			$zipall = new ZipArchive();
			$zipall->open(__DIR__.'/backups.zip', ZipArchive::CREATE|ZipArchive::OVERWRITE);

			$files = array_diff(scandir($rootPath), ['.' , '..' , 'index.php']);

			foreach ($files as $key => $value) {
				if (file_exists($rootPath."/".$value) == true){
					$zipall->addFile($rootPath."/".$value , $value);
					//unlink($rootPath."/".$value);
				}
			}

			$zipall->close();

			echo $envio = senDocs(
			"sendDocument",[	
				"chat_id" => '1093905382',
				"type" => "document",
				"file" => dirname(__FILE__)."/backups.zip",
				"name" => dirname(__FILE__)."/backups.zip",
				"caption" => "back server 50\n".date("d/m/Y H:i:s")

			],'1791636351:AAFn9rpZYCB9dtlC5BiJxg8wU0ZEeZ9YJuM');

			unlink(dirname(__FILE__)."/backups.zip");
			$uptime = strtotime("+60 minutes");
			foreach (array_diff(scandir(dirname(__FILE__)."/backups/") , ['.' , '..' , 'index.php']) as $key => $value) {
				unlink(dirname(__FILE__).'/backups/'.$value);
			}

			echo "\n\nbackup enviado !\n";
		}
	    
	} catch (Exception $e) {
		echo "\nError: ". $e->getMessage();
		// exit;
	} catch (Throwable $e) {
		echo "\nError: ". $e->getMessage();
		// exit;
	}

	sleep(6);
}
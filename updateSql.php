<?php

$x = array_diff(scandir('./') , ['.' , '..' , 'api.php']);

foreach ($x as $bot) {
	echo "ATUALIAZNDO [ {$bot}] <br>";
	if (is_dir(__DIR__.'/'.$bot.'/system/')){
		foreach (glob(__DIR__.'/'.$bot.'/system/*.json') as $file) {
			if (strpos($file, 'confbot') !== false){
				$conf = $file;
				break;
			}
		}

		$conf =  json_decode(file_get_contents($conf) , true);
		$conn = new PDO('mysql:host='.$conf['database']['host'].';dbname='.$conf['database']['dbname'], $conf['database']['username'], $conf['database']['password']);
   		$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

   		$conn->query('update ccs set sale = 0;');
	}
	echo "<br><br>";
}
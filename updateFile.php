<?php

$target_bot = 'jamaicastore';

$x = array_diff(scandir('./') , ['.' , '..' , 'api.php','backups' , $target_bot , 'daniel10']);

$files_target = [

];

foreach ($x as $bot) {
	echo "ATUALIAZNDO [ {$bot}] <br>";
	foreach ($files_target as $file) {

		if (!file_exists(__DIR__.'/'.$target_bot.'/'.$file)){
			die('file não econtrado');
		}

		if (!is_dir(__DIR__.'/'.$bot)){
			continue;
		}

		$file_get = file_get_contents(__DIR__.'/'.$target_bot.'/'.$file);

		$filex = fopen(__DIR__.'/'.$bot.'/'.$file,"w");
		fwrite($filex,$file_get);
		fclose($filex);
		echo $file."<br>";

		// if (file_exists(__DIR__.'/'.$bot.'/'.$file)){

		// 	$filex = fopen(__DIR__.'/'.$bot.'/'.$file,"w");
		//
		 	// fwrite($filex,$file_get);
		// 	fclose($filex);
		// 	echo $file."<br>";
		// }
	}
	echo "<br><br>";
}
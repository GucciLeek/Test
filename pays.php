<?php


print("================================================================================\n");
print("                        [SERVER PIX ONLINE ]\n");
print("================================================================================\n");


while (true){
	try{

		$dir = dirname(__FILE__);	

		$conf = array_diff(scandir('./') , ['.' , '..']);

		foreach ($conf as $key => $value) {
			if (file_exists(__DIR__.'/'.$value.'/paysApis/api.php')){
				$file = __DIR__.'/'.$value.'/paysApis/api.php';
				pclose(popen("start /b 	php {$file}", 'r'));
				echo "checker pays for {$value}\n";
			}
			usleep(1);
		}

		echo "\nreload pix\n";
		sleep(60);

	} catch (Exception $e) {
		echo "\nError: ". $e->getMessage();

	} catch (Throwable $e) {
		echo "\nError: ". $e->getMessage();

	}
}
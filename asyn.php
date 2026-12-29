<?php

ignore_user_abort(true);
set_time_limit(4);


 while(ob_get_level()) ob_end_clean();
 header('Connection: close');
 ob_start();

 echo json_encode(['status' => true]);

 $size = ob_get_length();
 header("Content-Length: $size");
 header('Connection: close');
 ob_end_flush();
 ob_flush();
flush();


//$update_response = file_get_contents("php://input");
// $update = json_decode($update_response, true);

//$f = explode("\\", dirname(__FILE__));
//$bot = $f[sizeof($f) - 1];
//$url = 'http://localhost/' . $bot . '/bot.php';
//
//$curl = curl_init();
//curl_setopt($curl, CURLOPT_URL, $url);
//curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
//curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
//curl_setopt($curl, CURLOPT_TIMEOUT, 5);
//curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
//curl_setopt($curl, CURLOPT_POSTFIELDS, $update_response);
//curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
//curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
//$response = utf8_decode(strtolower(curl_exec($curl)));
//curl_close($curl);

include(__DIR__.'/bot.php');


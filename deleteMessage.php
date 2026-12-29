<?php

try{

    $file = dirname(__FILE__);
    include dirname(__DIR__).'/fun.php';
    set_time_limit(0);

    $token = openConf('confbot')['token'];
    $users = json_decode(file_get_contents(dirname(__DIR__)."/system/users.json") , true);

    $con = getConnectionSqlite('send');
    $msg_id = !empty($argv[1]) ? $argv[1] : $_REQUEST['idmessage'];

    $p = $con->prepare('select * from messages where id = :id');
    $p->execute([
        ':id' => $msg_id
    ]);

    $msgJson = $p->fetch(PDO::FETCH_ASSOC);

    if (empty($msgJson)){
        die(logs('logsenvio','error mag is empty conf - '.$msg_id."\n\n"));
    }

    $con->query("delete from sendResult where message_id = '{$msg_id}'");
    $i = $con->prepare('insert into sendResult(message_id , total , enviado , nenviado) values(?,?,0,0)');
    $i->execute([$msg_id , sizeof($users)]);

    $urls = [];
    foreach ($con->query("select * from log_envio where id_message = '{$msg_id}'") as $v){
          $urls[] = 'http://localhost:9999/bot'.$token.'/deleteMessage?chat_id='.$v['id_user'].'&message_id='.$v['id_message_result'];
    }

    foreach (array_chunk($urls , 300) as $uri){
        rolling_curl($uri , function ($result , $code) use ($msg_id){

            $json = json_decode($result , true);
            $consqlite = getConnectionSqlite('send');

            $update = $consqlite->prepare('select * from sendResult where message_id=:id');
            $update->execute([':id' => $msg_id]);
            $update = $update->fetch(PDO::FETCH_ASSOC);
//            logs('envio' , $result."\n\n");

            if (!empty($result)){
                if ($json['ok'] == true){

                    $i2 = $consqlite->prepare('update sendResult set enviado = :n where message_id=:id');
                    $i2->execute([':n' => $update['enviado']+1 , ':id' => $msg_id]);

                }else{
                    $i2 = $consqlite->prepare('update sendResult set nenviado = :n where message_id=:id');
                    $i2->execute([':n' => $update['nenviado']+1 , ':id' => $msg_id]);
                }
            }else{
                $i2 = $consqlite->prepare('update sendResult set nenviado = :n');
                $i2->execute([':n' => $update['enviado']+1]);
            }
        });
        sleep(1);
    }

    $consqlite = getConnectionSqlite('send');
    $update = $consqlite->prepare('select * from sendResult where message_id=:id');
    $update->execute([':id' => $msg_id]);
    $update = $update->fetch(PDO::FETCH_ASSOC);

    bot("sendmessage",array(
        "chat_id"=> $msgJson['user_id'] ,
        "text" => "*✨ Processo finalizado !*\n\n📌Total: {$update['total']}\n✅ deletados: {$update['enviado']}\n❌ Não deletados: {$update['nenviado']}",
        "parse_mode" => 'Markdown' ,
        'reply_to_message_id' => $msgJson['message_id'],
    ));

    die();
}catch(Throwable | Exception $t){
    file_put_contents(dirname(__DIR__)."/system/logsenvio.txt" , "[".date("d/m/Y H:i:s")."] ".$t."\n\n"  , FILE_APPEND);
}

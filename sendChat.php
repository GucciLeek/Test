<?php

try{

    $file = dirname(__FILE__);
    include dirname(__DIR__).'/fun.php';
    set_time_limit(0);


    $token = openConf('confbot')['token'];
    $users = json_decode(file_get_contents(dirname(__DIR__)."/system/users.json") , true);

    $con = getConnectionSqlite('send');
    $msg_id = !empty($argv[1]) ? $argv[1] : $_REQUEST['idmessage'];

    $p = $con->prepare('select * from messages where id = :id and send=0');
    $p->execute([
       ':id' => $msg_id
    ]);

    $msgJson = $p->fetch(PDO::FETCH_ASSOC);


    if (empty($msgJson)){
        die(logs('logsenvio','error mag is empty conf - '.$msg_id."\n\n"));
    }

    $query = '';

    $i = $con->prepare('insert into sendResult(message_id , total , enviado , nenviado) values(?,?,0,0)');
    $i->execute([$msg_id , sizeof($users)]);

    if ($msgJson['type'] == "text"){
        $msg = $msgJson['text'];
        $query = '/sendmessage?chat_id={id}&text='.urlencode($msg).'&parse_mode=markdown';
    }else if($msgJson['type'] == "photo"){
        $msg = $msgJson['text'];
        $query = '/sendphoto?chat_id={id}&photo='.$msgJson['file_id'].'&parse_mode=markdown&caption='.urlencode($msg);
    }else if($msgJson['type'] == "video"){
        $msg = $msgJson['text'];
        $query = '/sendvideo?chat_id={id}&video='.$msgJson['file_id'].'&parse_mode=markdown&caption='.urlencode($msg);
    }else if($msgJson['type'] == "doc"){
        $msg = $msgJson['text'];
        $query = '/senddocument?chat_id={id}&document='.$msgJson['file_id'].'&parse_mode=markdown&caption='.urlencode($msg);
    }else if($msgJson['type'] == "media_group"){
        $msg = $msgJson['text'];
        $query = '/sendMediaGroup?chat_id={id}&media='.json_encode($msgJson['medias']);
    }else{
        die(logs("logsenvio","type of msg not found\n\n"));
    }

    $urls = [];
    foreach ($users as $use){
        $urls[] = str_replace(['{token}' , '{id}'] , [$token , $use] , 'http://localhost:9999/bot{token}'.$query);
    }

    foreach (array_chunk($urls , 500) as $uri){
        rolling_curl($uri , function ($result , $code) use ($msg_id){
            $json = json_decode($result , true);
            $consqlite = getConnectionSqlite('send');

            $update = $consqlite->prepare('select * from sendResult where message_id=:id');
            $update->execute([':id' => $msg_id]);
            $update = $update->fetch(PDO::FETCH_ASSOC);

            if (!empty($result)){
                if ($json['ok'] == true){
                    $chat_id = explode('&', explode('chat_id=', $code['url'])[1])[0];

                    $i2 = $consqlite->prepare('update sendResult set enviado = :n where message_id=:id');
                    $i2->execute([':n' => $update['enviado']+1 , ':id' => $msg_id]);

                    $i2 = $consqlite->prepare('insert into log_envio(id_user,id_message,"result",id_message_result) values(?,?,?,?)');
                    $i2->execute([
                        $chat_id,$msg_id , 0 , $json['result']['message_id']
                    ]);

                }else{
                    $chat_id = explode('&', explode('chat_id=', $code['url'])[1])[0];
                    if ($consqlite->query("select count(*) as t from usersoff where user_id = '{$chat_id}'")->fetch()['t'] == 0){
                        if (str_contains($result, 'chat not found')){
                            $motivo = 'Usuario ainda não mandou msg para o bot.';
                            $i2 = $consqlite->prepare("INSERT INTO usersoff(user_id, motivo, dtcadastro) VALUES(?, ?, ?);");
                            $i2->execute([$chat_id , $motivo , date('Y-m-d')]);
                        }else if (str_contains($result, 'bot was blocked by the user')){
                            $motivo = 'Usuario bloqueou o bot.';
                            $i2 = $consqlite->prepare("INSERT INTO usersoff(user_id, motivo, dtcadastro) VALUES(?, ?, ?);");
                            $i2->execute([$chat_id , $motivo , date('Y-m-d')]);
                        }
                    }

                    $i2 = $consqlite->prepare('update sendResult set nenviado = :n where message_id=:id');
                    $i2->execute([':n' => $update['nenviado']+1 , ':id' => $msg_id]);
                }
            }else{
                logs('error_send_response' , $result."\n\n");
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
        "text" => "*✨ Envio finalizado !*\n\n📌Total de usuarios: {$update['total']}\n✅ Enviado: {$update['enviado']}\n❌ Não enviado: {$update['nenviado']}",
        "parse_mode" => 'Markdown' ,
        'reply_to_message_id' => $msgJson['message_id'],
        'reply_markup' => [
            'inline_keyboard' => [
                [
                    [
                        'text' => '🗑 | Apaga mensagem',
                        'callback_data' => 'deletemsgsend_'.$update['message_id']
                    ]
                ]
            ]
        ]
    ));

    die();
}catch(Throwable | Exception $t){
    file_put_contents(dirname(__DIR__)."/system/logsenvio.txt" , "[".date("d/m/Y H:i:s")."] ".$t."\n\n"  , FILE_APPEND);
}

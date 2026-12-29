<?php

include dirname(__DIR__).'/zone.php';

function sendtext($message){
    $chat_id = $message['chat']['id'];
    $confi = openConf('confbot');
    $db = getConnection();
    createDbsSend();
    $dados = getInfoUser($chat_id);

    if ($confi['id'] != $chat_id and  $dados['adm'] == "false" || $dados['adm'] == false){
        return bot("sendmessage" , ['chat_id' => $chat_id , 'text' => 'sem permissao para executa este comando !']);
    }

    $dbsqlite = getConnectionSqlite('send');
    $usersOff = [];

    $datenow = date_create(date("Y-m-d"));
    foreach ($dbsqlite->query('select * from usersoff') as $v){
        $diff = date_diff(date_create($v['dtcadastro']),$datenow);
        if ($diff->format("%a") >= 10){
            $dbsqlite->query("delete from usersoff where user_id = '{$v['user_id']}'");
        }else{
            $usersOff[] = $v['user_id'];
        }
    }

    $ids = implode('","' , $usersOff);
    $sql = 'SELECT DISTINCT chat_id FROM usuarios where chat_id not in ("'.$ids.'")';
    $a = $db->prepare($sql);
    $a->execute();
    $users = $a->fetchAll(PDO::FETCH_ASSOC);

    $usuarios = [];
    foreach ($users as $row) {
        $usuarios[] = $row['chat_id'];
    }

    file_put_contents("./system/users.json", json_encode($usuarios , JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));

    $msg = trim(buscap($message['text'] , ['/send']));

    if (empty($msg)){
        return bot("sendmessage" , ["chat_id" => $chat_id , "text" => "<u>📨 Send</u>\n\n<i>Envie mensagem para todos os seus usuários de forma rápida e segura, você pode enviar textos, fotos, vídeos e documentos</i>\n\n<b>Você pode formata as mensagens</b>:\n*texto* o texto ficara em <b>negrito</b>\n`texto` o texto ficara em <code>monospace</code>\n_texto_ o texto ficara em <i>itálico</i>\n\n<b>⚠ Para enviar foto , video ou um arquivo coloque o /send</b>\n\n📝 Exemplo: /send *bom dia*" , "parse_mode" => "html" , "disable_web_page_preview" => "true"]);
    }

    $texto = checkerEnvio( $chat_id , $msg);

    if ($texto['code'] == 400){
        $positon = trim(getstrBot($texto['telegram']['description'] , 'offset' , '"' , 1));
        return bot('sendmessage' , ['chat_id' => $chat_id , 'text' => $texto['message']."\n\nErro esta em <code>".substr($msg , $positon , 1)."</code> na possição {$positon} do texto\n\nMais detalhes consulte: https://core.telegram.org/bots/api#markdown-style" , 'parse_mode' => 'html']);
    }

    $insertmsg = $dbsqlite->prepare('INSERT INTO messages("text", "type", medias, message_id, user_id, file_id , send)VALUES(:text, :type, NULL, :message_id, :chat_id, NULL, 0);');
    $insertmsg->execute([
        ':text' => $msg,
        ':type' => 'text',
        ':message_id' => $message['message_id'],
        ':chat_id' => $chat_id
    ]);

    if ($insertmsg->rowCount() == 1){
        $idmsg = $dbsqlite->lastInsertId();
    }

    $menu =  ['inline_keyboard' => [
        [
            ['text'=>"Enviar",'callback_data'=>"enviar_{$idmsg}"]
        ]
    ]];

    return bot('sendmessage' , [
        'chat_id' => $chat_id ,
        'text' => "Envio de mensagem\nTotal de usuarios: ".count($usuarios)."\nTotal de usuarios Off: ".count($usersOff)."\n\n⚠ _Os usuários off serão ignorados para um envio mais rapido , apos 7 dias eles voltaram a ser enviado _\n\nMensagem:\n".$msg ,
        'parse_mode' => 'markdown' ,
        'reply_markup' => $menu ,
        'reply_to_message_id' => $message['message_id']
    ]);
}

function sendphoto($message){
    $chat_id = $message['chat']['id'];

    $caption = $message['caption'];
    $confi = openConf('confbot');

    $db = getConnection();
    createDbsSend();

    $dados = getInfoUser($chat_id);
    if ($confi['id'] != $chat_id and  $dados['adm'] == "false" || $dados['adm'] == false) {
        return bot("sendmessage", ['chat_id' => $chat_id, 'text' => 'sem permissao para executa este comando !']);
    }

    $dbsqlite = getConnectionSqlite('send');
    $usersOff = [];

    $datenow = date_create(date("Y-m-d"));
    foreach ($dbsqlite->query('select * from usersoff') as $v){
        $diff = date_diff(date_create($v['dtcadastro']),$datenow);
        if ($diff->format("%a") >= 10){
            $dbsqlite->query("delete from usersoff where user_id = '{$v['user_id']}'");
        }else{
            $usersOff[] = $v['user_id'];
        }
    }

    $ids = implode('","' , $usersOff);
    $sql = 'SELECT DISTINCT chat_id FROM usuarios where chat_id not in ("'.$ids.'")';
    $a = $db->prepare($sql);
    $a->execute();
    $users = $a->fetchAll(PDO::FETCH_ASSOC);

    $usuarios = [];
    foreach ($users as $row) {
        $usuarios[] = $row['chat_id'];
    }

    file_put_contents("./system/users.json", json_encode($usuarios , JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));

    $msg = trim(buscap($caption ,  ["/send"]));

    if (empty($msg)){
        return bot("sendmessage" , ["chat_id" => $chat_id , "text" => "<u>📨 Send</u>\n\n<i>Envie mensagem para todos os seus usuários de forma rápida e segura, você pode enviar textos, fotos, vídeos e documentos</i>\n\n<b>Você pode formata as mensagens</b>:\n*texto* o texto ficara em <b>negrito</b>\n`texto` o texto ficara em <code>monospace</code>\n_texto_ o texto ficara em <i>itálico</i>\n\n<b>⚠ Para enviar foto , video ou um arquivo coloque o /send</b>\n\n📝 Exemplo: /send *bom dia*" , "parse_mode" => "html" , "disable_web_page_preview" => "true"]);
    }

    $texto = checkerEnvio($chat_id , $msg);
    if ($texto['code'] == 400){
        return bot('sendmessage' , ['chat_id' => $chat_id , 'text' => $texto['message']]);
    }

    $insertmsg = $dbsqlite->prepare('INSERT INTO messages("text", "type", medias, message_id, user_id, file_id , send)VALUES(:text, :type, NULL, :message_id, :chat_id, :file_id, 0);');
    $insertmsg->execute([
        ':text' => $msg,
        ':type' => 'photo',
        ':file_id' => $message['photo'][0]['file_id'],
        ':message_id' => $message['message_id'],
        ':chat_id' => $chat_id
    ]);

    if ($insertmsg->rowCount() == 1){
        $idmsg = $dbsqlite->lastInsertId();
    }

    $menu =  ['inline_keyboard' => [[['text'=>"Enviar",'callback_data'=>"enviar_{$idmsg}"]]]];
    return bot("sendPhoto" , ["chat_id" => $chat_id ,"photo" => $message['photo'][0]['file_id'],  "caption" => $msg, "reply_markup" => $menu , "reply_to_message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);

}


function sendvideo($message){
    $chat_id = $message['chat']['id'];
    $caption = $message['caption'];
    $confi = openConf('confbot');

    $db = getConnection();
    $dados = getInfoUser($chat_id);
    createDbsSend();

    if ($confi['id'] != $chat_id and  $dados['adm'] == "false" || $dados['adm'] == false){
        return bot("sendmessage" , ['chat_id' => $chat_id , 'text' => 'sem permissao para executa este comando !']);
    }

    $dbsqlite = getConnectionSqlite('send');
    $usersOff = [];

    $datenow = date_create(date("Y-m-d"));
    foreach ($dbsqlite->query('select * from usersoff') as $v){
        $diff = date_diff(date_create($v['dtcadastro']),$datenow);
        if ($diff->format("%a") >= 10){
            $dbsqlite->query("delete from usersoff where user_id = '{$v['user_id']}'");
        }else{
            $usersOff[] = $v['user_id'];
        }
    }

    $ids = implode('","' , $usersOff);
    $sql = 'SELECT DISTINCT chat_id FROM usuarios where chat_id not in ("'.$ids.'")';
    $a = $db->prepare($sql);
    $a->execute();
    $users = $a->fetchAll(PDO::FETCH_ASSOC);

    $usuarios = [];
    foreach ($users as $row) {
        $usuarios[] = $row['chat_id'];
    }

    file_put_contents("./system/users.json", json_encode($usuarios , JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    $msg = trim(buscap($caption ,  ["/send"]));
    if (empty($msg)){
        return bot("sendmessage" , ["chat_id" => $chat_id , "text" => "<u>📨 Send</u>\n\n<i>Envie mensagem para todos os seus usuários de forma rápida e segura, você pode enviar textos, fotos, vídeos e documentos</i>\n\n<b>Você pode formata as mensagens</b>:\n*texto* o texto ficara em <b>negrito</b>\n`texto` o texto ficara em <code>monospace</code>\n_texto_ o texto ficara em <i>itálico</i>\n\n<b>⚠ Para enviar foto , video ou um arquivo coloque o /send</b>\n\n📝 Exemplo: /send *bom dia*" , "parse_mode" => "html" , "disable_web_page_preview" => "true"]);
    }
    $texto = checkerEnvio($chat_id , $msg);

    if ($texto['code'] == 400){
        return bot('sendmessage' , ['chat_id' => $chat_id , 'text' => $texto['message']]);
    }

    $insertmsg = $dbsqlite->prepare('INSERT INTO messages("text", "type", medias, message_id, user_id, file_id , send)VALUES(:text, :type, NULL, :message_id, :chat_id, :file_id, 0);');
    $insertmsg->execute([
        ':text' => $msg,
        ':type' => 'video',
        ':file_id' => $message['video']['file_id'],
        ':message_id' => $message['message_id'],
        ':chat_id' => $chat_id
    ]);

    if ($insertmsg->rowCount() == 1){
        $idmsg = $dbsqlite->lastInsertId();
    }

    $menu =  ['inline_keyboard' => [[['text'=>"Enviar",'callback_data'=>"enviar_{$idmsg}"]]]];
    return bot("sendVideo" , ["chat_id" => $chat_id ,"video" => $message['video']['file_id'],  "caption" => $msg , "reply_markup" => $menu , "reply_to_message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);

}

function sendDoc($message){
    $chat_id = $message['chat']['id'];
    $caption = $message['caption'];
    $confi = openConf('confbot');

    $db = getConnection();
    $dados = getInfoUser($chat_id);

    if ($confi['id'] != $chat_id and  $dados['adm'] == "false" || $dados['adm'] == false){
        return bot("sendmessage" , ['chat_id' => $chat_id , 'text' => 'sem permissao para executa este comando !']);
    }

    $dbsqlite = getConnectionSqlite('send');
    $usersOff = [];

    $datenow = date_create(date("Y-m-d"));
    foreach ($dbsqlite->query('select * from usersoff') as $v){
        $diff = date_diff(date_create($v['dtcadastro']),$datenow);
        if ($diff->format("%a") >= 10){
            $dbsqlite->query("delete from usersoff where user_id = '{$v['user_id']}'");
        }else{
            $usersOff[] = $v['user_id'];
        }
    }

    $ids = implode('","' , $usersOff);
    $sql = 'SELECT DISTINCT chat_id FROM usuarios where chat_id not in ("'.$ids.'")';
    $a = $db->prepare($sql);
    $a->execute();
    $users = $a->fetchAll(PDO::FETCH_ASSOC);

    $usuarios = [];
    foreach ($users as $row) {
        $usuarios[] = $row['chat_id'];
    }

    file_put_contents("./system/users.json", json_encode($usuarios));

    $msg = trim(buscap($caption ,  ["/send"]));
    if (empty($msg)){
        return bot("sendmessage" , ["chat_id" => $chat_id , "text" => "<u>📨 Send</u>\n\n<i>Envie mensagem para todos os seus usuários de forma rápida e segura, você pode enviar textos, fotos, vídeos e documentos</i>\n\n<b>Você pode formata as mensagens</b>:\n*texto* o texto ficara em <b>negrito</b>\n`texto` o texto ficara em <code>monospace</code>\n_texto_ o texto ficara em <i>itálico</i>\n\n<b>⚠ Para enviar foto , video ou um arquivo coloque o /send</b>\n\n📝 Exemplo: /send *bom dia*" , "parse_mode" => "html" , "disable_web_page_preview" => "true"]);
    }
    $texto = checkerEnvio($chat_id , $msg);

    if ($texto['code'] == 400){
        return bot('sendmessage' , ['chat_id' => $chat_id , 'text' => $texto['message']]);
    }

    $insertmsg = $dbsqlite->prepare('INSERT INTO messages("text", "type", medias, message_id, user_id, file_id , send)VALUES(:text, :type, NULL, :message_id, :chat_id, :file_id, 0);');
    $insertmsg->execute([
        ':text' => $msg,
        ':type' => 'doc',
        ':file_id' => $message['document']['file_id'],
        ':message_id' => $message['message_id'],
        ':chat_id' => $chat_id
    ]);

    if ($insertmsg->rowCount() == 1){
        $idmsg = $dbsqlite->lastInsertId();
    }

    $menu =  ['inline_keyboard' => [[['text'=>"Enviar",'callback_data'=>"enviar_{$idmsg}"]]]];
    return bot("sendDocument" , ["chat_id" => $chat_id ,"document" => $message['document']['file_id'],  "caption" => $msg , "reply_markup" => $menu , "reply_to_message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);

}
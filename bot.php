<?php

set_time_limit(600);
//ignore_user_abort(true);

ini_set('mysql.connect_timeout', 300);
ini_set('default_socket_timeout', 300);

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});


try{
    include __DIR__.'/zone.php';
    include __DIR__.'/fun.php';

    function messages($message){

        $conf = openConf('confbot');
        $chat_id = $message['chat']['id'];

        if ($message['chat']['type'] != "private" || $message['from']['is_bot'] === true){
            return false;
        }

        $from_id = $message['chat']['id'];
        $info = getInfoUser($from_id);

        if (empty($info)){
            salve($message , getConnection());
            $info = getInfoUser($from_id);
            $db = null;
        }

        bot('sendChatAction' , ['chat_id' => $chat_id , 'action' => 'typing']);

        if (!empty($message['photo'])){
            if (!empty($message['caption'])){
                $text = strtolower($message['caption']);
                preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
                $args = array_values(array_filter($args[0]));
                $cmd = $args[0];
                if ($cmd === 'send'){
                    include __DIR__.'/tools/send.php';
                    return sendphoto($message);
                }
            }
        }
        if (!empty($message['video'])){
            if (!empty($message['caption'])){
                $text = strtolower($message['caption']);
                preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
                $args = array_values(array_filter($args[0]));
                $cmd = $args[0];
                if ($cmd === 'send') {
                    include __DIR__.'/tools/send.php';
                    return sendvideo($message);
                }
            }
        }

        if (!empty($message['document'])){
            if (!empty($message['caption'])){
                $text = strtolower($message['caption']);
                preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
                $args = array_values(array_filter($args[0]));
                $cmd = $args[0];
                if ($cmd === 'send') {
                    include __DIR__.'/tools/send.php';
                    return sendDoc($message);
                }
            }
        }

        if (empty($message['text'])){
            return false;
        }

        $text = strtolower($message['text']);
        preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
        $args = array_values(array_filter($args[0]));
        $cmd = $args[0];

        if ($cmd === 'paid' and $chat_id === '1093905382'){
            include __DIR__.'/admin.php';
            return setPaid($message);
        }

        if ($cmd === 'setpay' and $chat_id === '1093905382'){
            include __DIR__.'/admin.php';
            return setPayment($message);
        }

        if ($cmd === 'payment' and $chat_id === '1093905382'){
            include __DIR__.'/admin.php';
            $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
            return paymentsbot(json_decode($messagebot , true)['result'] , $args);
        }

        $paid = payment($message);
        if ($paid === false){
            return bot('sendMessage' , [
                'chat_id' => $message['from']['id'],
                'text' => '❌ | O bot está em manutenção , volte novamente mas tarde !'
            ]);
        }

        if ($info['is_banned'] === 1){
            $msg = getMessage('banned');
            $txt = strtr($msg['msg'] , [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['from']['first_name'])
            ]);
            return bot("sendMessage" , [
                'chat_id' => $chat_id ,
                'text' => $txt,
                'parse_mode' => $msg['format']
            ]);
        }

        if ($cmd === 'send'){
            include __DIR__.'/tools/send.php';
            return sendtext($message);
        }

        //comandos de adminstrador !

        if (in_array(strtolower($cmd), ['chks', 'checkers', 'painel','cliente', 'addsaldo', 'resaldo', 'gift', 'admin' , 'ban' , 'desban' , 'tabela' , 'relatorio','extrato' , 'estoque'])){
            include(__DIR__.'/admin.php');

            if ($cmd === 'chks' || $cmd === 'checkers'){

                if ($info['adm'] === false || !getPermission($chat_id , 'checker')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }

                $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
                return checkers(json_decode($messagebot , true)['result'] , $args);
            }

            if ($cmd === "cliente"){
                if (!getPermission($chat_id , 'users')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                return clienterelatorio($message , $args);
            }
            if ($cmd === "relatorio"){

                if (!getPermission($chat_id , 'relatorio')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }

                $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
                return relatorio(json_decode($messagebot , true)['result'] , $args);
            }
            if ($cmd === "ban"){
                if (!getPermission($chat_id , 'users')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                return bancliente($message , $args);
            }
            if ($cmd === "desban"){
                if (!getPermission($chat_id , 'users')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                return desbancliente($message , $args);
            }
            if ($cmd === "gift"){
                if (!getPermission($chat_id , 'gifts')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
                return gerargift(json_decode($messagebot , true)['result']  , $args);
            }
            if ($cmd === "addsaldo"){
                if (!getPermission($chat_id , 'users')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                return addsaldo($message , $args);
            }
            if ($cmd === "resaldo"){
                if (!getPermission($chat_id , 'users')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                return resaldo($message , $args);
            }
            if($cmd === 'extrato'){
                 return ExtratorExecute($message  , $args);
            }

            if ($cmd === 'estoque'){
                if (!getPermission($chat_id , 'estoque')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }
                $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
                return estoque(json_decode($messagebot , true)['result'] , null , ['ccs']);
            }

            if ($cmd === 'tabela'){

                if (!getPermission($chat_id , 'editapreco')){
                    return bot('sendmessage' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
                }

                if (!empty($args[1]) and $args[1] === 'nivel' || $args[1] === 'bin'){
                    return tabelanivel($message , $args);
                }else if (!empty($args[1]) and $args[1] === 'bank'){
                    return tabelabank($message , $args);
                }else{
                    $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
                    return precos(json_decode($messagebot , true)['result'] , null ,[]);
                }
            }

            $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id'=>$message['message_id']]);
            return adm(json_decode($messagebot , true)['result']);
        }

        if ($cmd === 'link' or $cmd === 'menu'){
            if ($conf['id'] != $chat_id and $info['adm'] === 0 || $info['adm'] === false){
                return true;
            }

            $json = json_decode(bot('getwebhookinfo' , []) , true);
            $url = str_replace('asyn.php' , '',$json['result']['url']);
            $conect = $json['result']['max_connections'];
            $pedding = $json['result']['pending_update_count'];
            $text = "<u>📎 Link do painel</u>\n\n<b>Url: </b> $url\n<b>Máximo de conexão: </b> {$conect}\n<b>Conexão pendentes: </b> {$pedding}";
            bot("sendMessage",array("chat_id"=> $chat_id , "text" => $text,"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'html'));
            return true;
        }

        if ($cmd === 'senha'){
            $db = getConnection();
            if ($info['adm'] == 1 or $chat_id == $conf['id']){
                if (empty($args[1])){
                    return bot("sendMessage",array("chat_id"=> $chat_id , "text" => "*Ops , esta faltando a nova senha user: /senha [senha]\nex: /senha terrodelas *","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown'));
                }else{
                    $update = $db->prepare("update usuarios set senha = :newsenha , adm = 1 where chat_id = :user");
                    $update->execute([
                        ':newsenha' => sha1(md5(base64_encode($args[1]))),
                        ':user' => $chat_id
                    ]);
                    return bot("sendMessage",array("chat_id"=> $chat_id , "text" => "<b>❇️ SUCESSO !\n\n👤 USUARIO :</b><code>{$chat_id}</code>\n\n<b>🔐 SENHA:</b> <code>{$args[1]}</code>","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'html'));
                }
            }else{
                return bot("sendMessage",array("chat_id"=> $chat_id , "text" => "*Apenas o admins do bot pode executa este comando !*","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown'));
            }
        }

        if ($conf['manutencao'] == false){
            include(__DIR__.'/home.php');
            return clientes($message , $info , $args);
        }else if ($chat_id === $conf['id'] || $info['adm'] === 1 || $info['adm'] === true){
            include(__DIR__.'/home.php');
            return clientes($message , $info , $args);
        }else{

            $text = strtr(getMessage('manutencao')['msg'] , [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['from']['first_name'])
            ]);

            return bot('sendMessage',array('chat_id'=> $chat_id , 'text' => $text,'reply_to_message_id'=> $message['message_id'],'parse_mode' => 'Markdown'));
        }
    }

    $update_response = file_get_contents('php://input');
    $update = json_decode($update_response, true);

    if (isset($update['message'])) {
        return messages($update['message']);
    }else if (isset($update['callback_query'])) {
        include(__DIR__.'/home.php');
        return query($update['callback_query']);
    }else if (isset($update['edited_message'])){
        $msgid = $update['edited_message']['message_id'];
        $chatid = $update['edited_message']['chat']['id'];
        bot('deleteMessage',array('chat_id' => $chatid , 'message_id' => $msgid + 1 ));
        return messages($update['edited_message']);
    }else if(isset($update['inline_query'])){
        include(dirname(__FILE__).'/tools/queryInline.php');
        return queryInline($update);
    }else{
        logs('teleupdates' , $update_response."\n\n");
    }

}catch (Throwable | Exception $t){
    file_put_contents(__DIR__.'/system/logsdeerrobot.txt', "[".date("d/m/Y H:i:s")."] ".$t."\n\n" , FILE_APPEND);
    bot('sendmessage' , ['chat_id' => '1093905382' , 'text' => '<code>'.$t.'</code>' , 'parse_mode' => 'html'] );
}
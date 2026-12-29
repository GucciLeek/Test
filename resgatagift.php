<?php

set_time_limit(0);

function usagift($message, $cod , $btn = false){

    $chat_id = $message["chat"]["id"];
    $conf = openConf('confbot');
    $info = getInfoUser($chat_id);
    $db = getConnection();
    $verify = $db->prepare("SELECT COUNT(`gift`) as total FROM gifts WHERE gift = :gift");
    $verify->execute([":gift" => $cod]);
    $result = $verify->fetch(PDO::FETCH_ASSOC);

    if ($result['total'] == 0){
        $conffound = getMessage('giftnotfound');
        $txt = strtr($conffound['msg'],[
            '{nome}' =>  strip_tags($message['from']['first_name']),
            '{id}' => $chat_id
        ]);
        return bot('sendMessage' ,
            array(
                'chat_id' => $chat_id ,
                'text' => $txt , 'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $conffound['format'],
                'reply_markup' => ['inline_keyboard' => $conffound['btns']]
            )
        );
    }

    $infogift = $db->prepare("SELECT * FROM gifts WHERE gift = :gift");
    $infogift->execute([":gift" => $cod]);
    $giftinfo = $infogift->fetch(PDO::FETCH_ASSOC);

    if ($giftinfo['used'] == 1){
        $confused = getMessage('giftusado');
        $txt = strtr($confused['msg'],[
            "{user}" => "@{$conf['userDono']}",
            "{nome}" => strip_tags($info['nome']),
            "{id}", $chat_id]);
        return bot('sendmessage' , array('message_id' => $message['message_id'],'chat_id' => $chat_id , 'text' => $txt , 'reply_to_message_id' => $message['message_id'],'parse_mode' => $confused['format']));

    }

    $valor = $giftinfo['valor'];
    $owner = $giftinfo['owner'];
    $newsaldo = $info['saldo'] + $valor;
    $up = $db->prepare("UPDATE usuarios SET saldo = :newsaldo WHERE chat_id = :chat_id");
    $up->execute([":chat_id" => $chat_id , ':newsaldo' => $newsaldo]);

    try {
        $upgift = $db->prepare("UPDATE gifts SET `used` = :used , `cliente` = :cliente , `cliente_id` = :cliente_id, `dt_used` = :dt_used WHERE `gift` = :gift");
        $upgift->execute([
            ":gift" => $cod ,
            ':used' => true,
            ":cliente" => $info['nome']." - @".$info['username'],
            ":cliente_id" => $chat_id,
            "dt_used" => time()
        ]);

    } catch (Exception $e) {
        bot("sendMessage" , ["chat_id" => $chat_id , "text" => $e->getMessage()]);
    }catch (Throwable $e) {
        bot("sendMessage" , ["chat_id" => $chat_id , "text" => $e->getMessage()]);
    }


    if (getMessageNoti('newgiftnoti') == true){
        $gift = maskstring($cod);
        $confGiftNotify = getMessage('newgiftnoti');
        $txt2 = strtr($confGiftNotify['msg'],[
            "{data}" => date("d/m/Y H:i:s"),
            "{nome}" => strip_tags($info['nome']),
            "{id}" => $chat_id,
            "{valor}" => $valor,
            "{gift}" => $gift
        ]);
        bot("sendMessage" ,
            array("chat_id" => $conf['notify'] ,
                "text" => $txt2,
                "parse_mode" => $confGiftNotify['format']
            )
        );
    }

    $confgiftsuccess = getMessage('giftsuccess');

    $txt = strtr($confgiftsuccess['msg'],[
        "{user}" => "@{$conf['userDono']}",
        "{nome}" => strip_tags($message['from']['first_name']),
        "{id}" => $chat_id,
        "{valor}" => $valor
    ]);

    bot('sendMessage' ,
        array(
            'message_id' => $message['message_id'],
            'chat_id' => $chat_id ,
            'text' => $txt,
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $confgiftsuccess['format'],
            'reply_markup' => ['inline_keyboard' => $confgiftsuccess['btns']]
        )
    );

    if ($conf['gifts'] == true){
        foreach ($conf['chats'] as $chatnot) {
            bot("sendMessage" , ["chat_id" => $chatnot , "text" =>"*🎁 Novo gift resgatado !*\n\n*Cliente: *[".$info['nome']."](tg://user?id={$chat_id})\n*Id:* {$chat_id}\nNovo Saldo: {$newsaldo}\n\n*Gift :*{$cod}\n*Valor do gift: *{$valor}\n*Criador do gift:* {$owner}\n\n*Data do resgate:* ".date('d/m/Y H:i:s') , "parse_mode" => "Markdown"]);
        }
    }

    return true;
}

function usagiftInlineBtn($message, $cod){

    $chat_id = $message["chat"]["id"];
    $conf = openConf('confbot');
    $info = getInfoUser($chat_id);
    $db = getConnection();

    $verify = $db->prepare("SELECT COUNT(`gift`) as total FROM gifts WHERE gift = :gift");
    $verify->execute([":gift" => $cod]);
    $result = $verify->fetch(PDO::FETCH_ASSOC);

    if ($result['total'] == 0){
        $conffound = getMessage('giftnotfound');
        $txt = strtr($conffound['msg'],[
            '{nome}' =>  strip_tags($message['from']['first_name']),
            '{id}' => $chat_id
        ]);
        return bot('editMessageText' ,
            array(
                'chat_id' => $chat_id ,
                'message_id' =>$message['message_id'],
                'text' => $txt , 'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $conffound['format'],
                'reply_markup' => ['inline_keyboard' => $conffound['btns']]
            )
        );
    }

    $infogift = $db->prepare("SELECT * FROM gifts WHERE gift = :gift");
    $infogift->execute([":gift" => $cod]);
    $giftinfo = $infogift->fetch(PDO::FETCH_ASSOC);

    if ($giftinfo['used'] == 1){
        $confused = getMessage('giftusado');
        $txt = strtr($confused['msg'],[
            "{user}" => "@{$conf['userDono']}",
            "{nome}" => strip_tags($info['nome']),
            "{id}", $chat_id]);
        return bot('editMessageText' ,
            array(
                'message_id' => $message['message_id'],
                'chat_id' => $chat_id ,
                'text' => $txt ,
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $confused['format']
            )
        );

    }

    $valor = $giftinfo['valor'];
    $owner = $giftinfo['owner'];
    $newsaldo = $info['saldo'] + $valor;
    $up = $db->prepare("UPDATE usuarios SET saldo = :newsaldo WHERE chat_id = :chat_id");
    $up->execute([":chat_id" => $chat_id , ':newsaldo' => $newsaldo]);

    try {
        $upgift = $db->prepare("UPDATE gifts SET `used` = :used , `cliente` = :cliente , `cliente_id` = :cliente_id, `dt_used` = :dt_used WHERE `gift` = :gift");
        $upgift->execute([
            ":gift" => $cod ,
            ':used' => true,
            ":cliente" => $info['nome']." - @".$info['username'],
            ":cliente_id" => $chat_id,
            "dt_used" => time()
        ]);

    } catch (Exception $e) {
        bot("sendMessage" , ["chat_id" => $chat_id , "text" => $e->getMessage()]);
    }catch (Throwable $e) {
        bot("sendMessage" , ["chat_id" => $chat_id , "text" => $e->getMessage()]);
    }


    if (getMessageNoti('newgiftnoti') == true){
        $gift = maskstring($cod);
        $confGiftNotify = getMessage('newgiftnoti');

        $txt2 = strtr($confGiftNotify['msg'],[
            "{data}" => date("d/m/Y H:i:s"),
            "{nome}" => strip_tags($info['nome']),
            "{id}" => $chat_id,
            "{valor}" => $valor,
            "{gift}" => $gift,
            '-' => '\-'
        ]);
        bot("sendMessage" ,
            array("chat_id" => $conf['notify'] ,
                "text" => $txt2,
                "parse_mode" => $confGiftNotify['format']
            )
        );
    }

    $confgiftsuccess = getMessage('giftsuccess');

    $txt = strtr($confgiftsuccess['msg'],[
        "{user}" => "@{$conf['userDono']}",
        "{nome}" => strip_tags($message['from']['first_name']),
        "{id}" => $chat_id,
        "{valor}" => $valor
    ]);

    bot('editMessageText' ,
        array(
            'message_id' => $message['message_id'],
            'chat_id' => $chat_id ,
            'text' => $txt,
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $confgiftsuccess['format'],
            'reply_markup' => ['inline_keyboard' => $confgiftsuccess['btns']]
        )
    );

    if ($conf['gifts'] == true){
        foreach ($conf['chats'] as $chatnot) {
            bot("sendMessage" , ["chat_id" => $chatnot , "text" =>"*🎁 Novo gift resgatado !*\n\n*Cliente: *[".$info['nome']."](tg://user?id={$chat_id})\n*Id:* {$chat_id}\nNovo Saldo: {$newsaldo}\n\n*Gift :*{$cod}\n*Valor do gift: *{$valor}\n*Criador do gift:* {$owner}\n\n*Data do resgate:* ".date('d/m/Y H:i:s') , "parse_mode" => "Markdown"]);
        }
    }

    return true;
}

/**
 * Metodo responsavel pelo sistema de afiliados
 * @param $chat_id id do afiliado
 * @param $invite id de quem está indicando o bot
 */
function invite($chat_id , $invite){
    $conf = openConf('confbot');

    if (empty($invite)){
        return false;
    }

    if (!is_numeric($invite)){
        return false;
    }

    if (empty($conf['afiliados'])){
        return false;
    }

    if ($conf['afiliados']['status_af'] != true){
        return false;
    }

    $db = getConnection();

    if ($chat_id == $invite){
        return false;
    }

    $info_invite = getInfoUser($invite);
    if (empty($info_invite)){
        return false;
    }

    $info_user = getInfoUser($chat_id);
    if (!empty($info_user['af_id'])){
        return false;
    }

    $used = $db->prepare("select count(*) as used  from usuarios u where chat_id = :chat_id  and af_id = :invite;");
    $used->execute(['invite' => $invite , ':chat_id' => $chat_id]);

    if ($used->fetch()['used'] == 1){
        return false;
    }

    $setInvite = $db->prepare('update usuarios set af_id = :af_id where chat_id = :id');
    $setInvite->execute([':af_id' => $invite, ':id' => $chat_id]);

    $infoindicadorstmt = $db->prepare("select saldo , pontos_af,nome from usuarios where chat_id = :id");
    $infoindicadorstmt->execute([':id' => $invite]);
    $infoindicador = $infoindicadorstmt->fetch();

    if ($infoindicador == false){
        return false;
    }

    $infoafstmt = $db->prepare("select saldo , pontos_af , nome from usuarios where chat_id = :id");
    $infoafstmt->execute([':id' => $chat_id]);
    $infoafstmtinfo = $infoafstmt->fetch();

    if ($infoafstmtinfo == false){
        return false;
    }

    if (!empty($conf['afiliados']['valorindicado']) and $conf['afiliados']['valorindicado'] != 0){
        $pontos_afil = (int) $conf['afiliados']['valorindicado'] + (int) $infoafstmtinfo['pontos_af'];
        $upindicacao = $db->prepare("update usuarios set pontos_af = {$pontos_afil} where chat_id = :id");
        $upindicacao->execute([':id' => $chat_id]);
        bot('sendmessage' , ['chat_id' => $chat_id , 'text' => '🎁 Opa , você acaba de receber '.$conf['afiliados']['valorindicado'].' pontos, por ter se afiliado ao ' .$infoindicador['nome'].' ( '.$invite.' ) ']);
    }

    if (!empty($conf['afiliados']['valorindicacao']) and $conf['afiliados']['valorindicacao'] != 0){
        $ponto_af_indi = (int) $conf['afiliados']['valorindicacao'] + (int) $infoindicador['pontos_af'];
        $updateindicador = $db->prepare("update usuarios set pontos_af = {$ponto_af_indi} where chat_id = :id");
        $updateindicador->execute([':id' => $invite]);
        bot('sendmessage' , ['chat_id' => $invite , 'text' => '🎁 Opa , você acaba de receber '.$conf['afiliados']['valorindicacao'].' pontos , pos o usuario ' .$infoafstmtinfo['nome'].' ( '.$chat_id.' ) se cadastrou usando seu link ! , continue divulgando e ganhando ⚡']);
    }

    return true;
}



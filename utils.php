<?php

function checker_cmd($message , $args = []){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $info = getInfoUser($chat_id);
    $confUser = confUsers($chat_id);

    if (empty($conf['testador'])){
        return bot("sendmessage",
            array(
                "chat_id" => $chat_id ,
                "text" => "<b>FUNÇÃO DESABILITADA PARA USO!</b>" ,
                "parse_mode" => "html",
                "reply_to_message_id"=> $message['message_id']
            )
        );
    }

    if ($conf['testador']['status'] == false) {
        return bot("sendmessage",
            array(
                "chat_id" => $chat_id ,
                "text" => "<b>FUNÇÃO DESABILITADA PARA USO!</b>" ,
                "parse_mode" => "html",
                "reply_to_message_id"=> $message['message_id']
            )
        );
    }

    if ($conf['manutencao'] == true ) {
        return bot(
            "sendmessage",
            array(
                "chat_id" => $chat_id ,
                "text" => "<b>Bot em manutencao!</b>" ,
                "parse_mode" => "html",
                "reply_to_message_id"=> $message['message_id']
            )
        );

    }


    if (empty($args[1])){
        return bot("sendmessage",
            array(
                "chat_id" => $chat_id ,
                "text" => "<b>COMANDO INVALIDO! \n\nUSER DESTA FORMA:</b> \n<pre>/chk 5162927xxxxxxxxxx|xx|2028|xxx</pre>" ,
                "parse_mode" => "html",
                "reply_to_message_id"=> $message['message_id']
            )
        );
    }

    if (!empty($conf['testador']['limite'])) {
        $l_used  = (!empty($confUser['testador']['limite'])) ? $confUser['testador']['limite'] : 0;
        if ($l_used >= $conf['testador']['limite'] and $info['adm'] == 0){
            if ($confUser['testador']['time'] < time()){
                $confUser['testador'] = [
                    'limite' => 0,
                    'time' => strtotime('+1 day')
                ];
            }else{
                return bot("sendmessage",
                    array(
                        "chat_id" => $chat_id ,
                        "text" => "<b>você está limitado a usar esta função até </b>".date("d/m/Y H:i:s" , $confUser['testador']['time'] ),
                        "parse_mode" => "html",
                        "reply_to_message_id"=> $message['message_id']
                    )
                );
            }
        }
    }

    if (!empty($conf['testador']['miniValue'])) {
        if ($info['saldo'] < $conf['testador']['miniValue'] and $info['adm'] == 0) {
            return bot("sendmessage",
                array(
                    "chat_id" => $chat_id ,
                    "text" => "<b>Usuário não possuir saldo suficiente para utilizar esta função , saldo mínimo:</b> ".$conf['testador']['miniValue'] ,
                    "parse_mode" => "html",
                    "reply_to_message_id"=> $message['message_id']
                )
            );
        }
    }

    if (!empty($conf['testador']['tarifa'])) {
        if ($info['saldo'] < $conf['testador']['tarifa'] and $info['adm'] == 0 ) {
            return bot("sendmessage",
                array(
                    "chat_id" => $chat_id ,
                    "text" => "Você não possuir saldo suficiente para utilizar está função !\nEstá função tem uma tarifa de ".$conf['testador']['tarifa']." de saldo por live" ,
                    "parse_mode" => "html",
                    "reply_to_message_id"=> $message['message_id']
                )
            );
        }
    }


    $lista = str_replace(array(" "), '/', $message['text']);
    $regex = str_replace(array(':',";","|",",","=>","-"," ",'/','|||'), "|", $lista);

    if (!preg_match("/[0-9]{15,16}\|[0-9]{1,2}\|[0-9]{2,4}\|[0-9]{3,4}/", $regex,$listaRegx)){
        return bot("sendmessage"
            ,array(
                "chat_id" => $chat_id ,
                "text" => "COMANDO INVALIDO! \n\nO CARTÃO INFORMADO E INVALIDO" ,
                "parse_mode" => "html",
                "reply_to_message_id"=> $message['message_id']
            )
        );
    }

    $lista = $listaRegx[0];

    if (!empty($conf['testador']['Allcc'])){
        if ($conf['testador']['Allcc'] == false) {

            $cc = explode("|", $lista)[0];
            $db = getConnection();

            $a = false;

            if ($db->query("SELECT COUNT(*) as total FROM ccscompradas WHERE cc = '$cc'")->fetch()['total'] > 0){
                $a = true;
            }

            if ($db->query("SELECT COUNT(*) as total FROM ccs_full_buys WHERE cc = '$cc'")->fetch()['total'] > 0){
                $a = true;
            }

            if ($a == false) {
                return bot(
                    "sendmessage",
                    array(
                        "chat_id" => $chat_id ,
                        "text" => "*❌ | CARTÃO NÃO PERTENCE A ESTÁ BASE \nℹ️ | APENAS CC COMPRADA NO BOT PODE SER TESTADA*",
                        "parse_mode" => "Markdown",
                        "reply_to_message_id"=> $message['message_id']
                    )
                );

            }
        }
    }


    $botmessage = bot("sendmessage" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("*🔄 por favor Aguarde , estou realizando o teste !*") , "reply_to_message_id" => $message['message_id'] , "parse_mode" => 'markdown']);

    $message_idbot = json_decode($botmessage , true)['result']['message_id'];
    $checker = ["status" => 2];
    $confchks = getCheckerType('checkerClient');

    foreach ($confchks as $value) {
        $checker = checker($lista ,$value['keychecker'] , "chk cc via linha bot" , $value);
        if ($checker == 0 || $checker == 1){
            $url = $value['url'];
            break;
        }
    }

    $binRequest = file_get_contents('https://api.priv-serverbots.store/?api=bin&bin='.substr(explode("|", $lista)[0], 0,6));

    $BinInfo = mb_strtoupper(json_decode($binRequest,true)['bandeira'].' - '.json_decode($binRequest,true)['tipo'].' - '.json_decode($binRequest,true)['nivel']);
    $banco =  mb_strtoupper(json_decode($binRequest,true)['banco']);
    $pais = mb_strtoupper(json_decode($binRequest,true)['pais']);


    if ($checker ==  0) {

        if ($conf['testador']['limite']) {
            if (empty($confUser['testador']['limite'])){
                $confUser['testador']['limite'] = 0;
            }
            $confUser['testador'] = [
                'limite' => $confUser['testador']['limite'] + 1,
                'time' => strtotime('+ 1 day')
            ];
            salveConfUsers($chat_id , $confUser);
        }

        if (!empty($conf['testador']['tarifa'])) {
            removesaldo($chat_id , $conf['testador']['tarifa']);
        }

        bot("editMessageText" , [
            "message_id" => $message_idbot ,
            'chat_id' => $chat_id ,
            'text' => "<b>✅ | CARTÃO APROVADO NO TESTE  \n\n CARTÃO</b>: <code>$lista</code>\n\n<b>BIN INFO: </b>{$BinInfo} \n<b>BANCO: </b>{$banco}\n<b>PAIS: </b>{$pais}",
            "parse_mode" => 'html'
        ]);

        foreach ($conf['chats'] as $chatnot) {
            bot("sendMessage" , [
                "chat_id" => $chatnot ,
                "text" => "*Nova cc testada\nResultado: Aprovada!*\n\n*Usuario: *[".$info['nome']."](tg://user?id={$chat_id})\n*Id carteira: *{$chat_id}\n\n *cc: {$lista}*\n\n*BIN INFO: {$BinInfo} \nBANCO: {$banco}\nPAIS: {$pais}*\nchk: {$url} \n\n*data do teste:* ".date('d/m/Y H:i:s'),
                "parse_mode" => "Markdown"
            ]);
        }

        return false;
    }else if ($checker == 1) {

        if ($conf['testador']['limite']) {
            if (empty($confUser['testador']['limite'])){
                $confUser['testador']['limite'] = 0;
            }
            $confUser['testador'] = [
                'limite' => $confUser['testador']['limite'] + 1,
                'time' => strtotime('+ 1 day')
            ];
            salveConfUsers($chat_id , $confUser);
        }

        bot("editMessageText" , [
            "message_id" => $message_idbot ,
            'chat_id' => $chat_id ,
            'text' => "*❌ | CARTÃO REPROVADO NO CHECKER \n CARTÃO: $lista \n\nBIN INFO: {$BinInfo} \nBANCO: {$banco}\nPAIS: {$pais}*",
            "parse_mode" => 'markdown'
        ]);
        foreach ($conf['chats'] as $chatnot) {
            bot("sendMessage" , ["chat_id" => $chatnot , "text" => "*Nova cc testada\nResultado: Reprovada!*\n\n*Usuario: *[".$info['nome']."](tg://user?id={$chat_id})\n*Id carteira: *{$chat_id}\n\n *cc: {$lista}*\n\n*BIN INFO: {$BinInfo} \nBANCO: {$banco}\nPAIS: {$pais}* \nCHK: {$url}\n\n*data do teste:* ".date('d/m/Y H:i:s') , "parse_mode" => "Markdown"]);
        }
        return false;
    }else{
        bot("editMessageText" , [
            "message_id" => $message_idbot ,
            'chat_id' => $chat_id ,
            'text' => "*❌ | ERROR NO CHECKER\nℹ️ | POR FAVOR TENTE NOVAMENTE OU USE OUTRO CARTÃO",
            "parse_mode" => 'markdown'
        ]);
        return false;
    }

}

function saldo($message , $query , $args){

    $chat_id = $message["chat"]["id"];
    $confmsg = getMessage('modosdeaddsaldo');

    $txt = strtr($confmsg['msg'] , [
        '{nome}' => strip_tags($message['chat']['first_name']),
        'id' => $chat_id
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'   => $chat_id ,
        'text' => $txt,
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => 'html',
        'reply_markup' => [ 'inline_keyboard' => $confmsg['btns']])
    );
}

function pix($message , $query , $args){
    $chat_id = $message['chat']['id'];
    $confmsg = getMessage('pixExemplo');

    $txt = strtr($confmsg['msg'], [
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
        '{id}'   => $chat_id
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id ,
        'text' => $txt,
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $confmsg['format'],
        'reply_markup' => ['inline_keyboard' => $confmsg['btns']]));
}

function rmanual($message , $query , $args){
    $chat_id = $message["chat"]["id"];
    $confmsg = getMessage('recargamanual');

    $txt = strtr($confmsg['msg'] , [
        '{nome}' => $message['reply_to_message']['from']['first_name'],
        '{id}'=> $chat_id
    ]);


    if ($txt == 'Por enquanto esta msg não esta sendo usada !'){
        $txt2 = "<b>💵 Recarga manual</b>\n\n<i>Está e a lista de admins do bot , compre saldo apenas com eles !!</i>\n";
        $db = getConnection();
        $l = [];
        foreach ($db->query("SELECT * FROM usuarios WHERE adm = true or adm = 1") as $user) {
            $l[] = $user;
            $txt2 .= "\n<b>👤Nome:</b> {$user['nome']}\n";
            $txt2 .= "<b>- Id:</b> {$user['chat_id']}\n";
            $txt2 .= "<b> - User:</b> @".$user['username']."\n\n";
        }
        $txt2 .= '<i>Lembre-se de verifica o id do admin antes de fazer qualquer tipo de transferência!</i>';
        if (empty($l)){
            $txt = '😭 por enquanto não a recargas manuais';
        } else {
            $txt = $txt2;
        }
    }

    return bot( 'editMessageText',
        array(
            'message_id' => $message['message_id'],
            'chat_id' => $chat_id,
            'text' => $txt,
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $confmsg['format'],
            'reply_markup' => ['inline_keyboard' => $confmsg['btns']]
        )
    );
}
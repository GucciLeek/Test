<?php


function createpay($message , $args = []){

    $conf = openConf('confbot');
    $chat_id = $message['chat']['id'];

//    try {
    include(dirname(__DIR__)."/paysApis/index.php");

    if (empty($args[1]) or !is_numeric($args[1])){
        $msgconf = getMessage('pixExemplo');
        return bot('sendMessage',array('chat_id'=> $chat_id , 'text' => strtr($msgconf['msg'] , [
            '{nome}' => strip_tags($message['from']['first_name']),
            '{id}' => $chat_id
        ]),"reply_to_message_id"=> $message['message_id'],'parse_mode' => $msgconf['format']));
    }

    $msggerando = getMessage('gerandopix');
    $textGerando = strtr( $msggerando['msg'], [
        '{valor}' => $args[1]
    ]);

    $botmessage = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => $textGerando , "reply_to_message_id" => $message['message_id'] , 'parse_mode' => $msggerando['format']]);
    $message_idbot = json_decode($botmessage , true)['result']['message_id'];

    $valorminimo = (!empty($conf['payments']['valorminimo']) ? $conf['payments']['valorminimo'] : 8);
    $valormaximo = (!empty($conf['payments']['valormaximo']) ? $conf['payments']['valormaximo'] : 500);

    if (!empty($conf['payments']['pagseguro'])){
        $type = 'pagseguro';
    }else if (!empty($conf['payments']['pagsegurov2'])){
        $type = 'pagseguro2';
    }else if (!empty($conf['payments']['mercadopago'])){
        $type = 'mercadopago';
    }else if (!empty($conf['payments']['gerencianet'])){
        $type = 'gerencianet';
    }else if (!empty($conf['payments']['juno'])){
        $type = 'juno';
    }else if (!empty($conf['payments']['asaas'])){
        $type = 'asaas';
    }else{
        return bot('sendmessage' , ['chat_id' => $chat_id , 'text' => 'Não foi possivel obter a lara atual do bot ! , contate o suporte do bot.']);
    }

    if ($type == 'pagseguro'){
        $menu = ['inline_keyboard' =>[], ];
        $confpag = $conf['payments']['pagseguro'];
        $pagv1 = new PagseguroV1($confpag['chavepix'] , $confpag['tipo_chave']);
        $createpay = $pagv1->createpay($chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

        if ($create['code'] == 400){
            return bot("editMessageText" , [
                "message_id" => $message_idbot ,
                'chat_id' => $chat_id ,
                'text' => "*".$create['message']."*",
                'parse_mode' => 'markdown'
            ]);
        }else if ($create['code'] == 200){
            $msgpixgerado = getMessage('pixgeradoPag');
            $text = strtr(  $msgpixgerado['msg'], [
                '{qrcode}' => $create['qrcode'],
                '{valor}' => $create['valor'],
                '{idtransacao}' => $create['transationId']
            ]);

            $valorcob = $create['valor'];
            $cobs = openConf('cobsPag');
            if (empty($cobs[$chat_id][$valorcob]['tentativas'])){
                $cobs[$chat_id][$valorcob]['tentativas'] = 0;
            }else{
                $cobs[$chat_id][$valorcob]['tentativas'] = $cobs[$chat_id][$valorcob]['tentativas'] + 1;
            }

            if ($cobs[$chat_id][$valorcob]['tentativas'] < 3){
                $menu =  ['inline_keyboard' => [[['text' => "⚠ ja paguei" , "callback_data" => "erropay_{$valorcob}"]],]];
                $cobs[$chat_id][$valorcob]['tentativas'] = $cobs[$chat_id][$valorcob]['tentativas'] +1;
                if (empty($cobs[$chat_id][$valorcob]['time'])){
                    $cobs[$chat_id][$valorcob]['time'] = strtotime("+10 minutes");
                }
            }else{
                if (!empty($cobs[$chat_id][$valorcob]['time'])){
                    if ($cobs[$chat_id][$valorcob]['time'] < time()){
                        unset($cobs[$chat_id][$valorcob]);
                        $menu =  ['inline_keyboard' => [[['text' => "⚠ ja paguei" , "callback_data" => "erropay_{$valorcob}"]],]];
                        $cobs[$chat_id][$valorcob]['tentativas'] = 1;
                        $cobs[$chat_id][$valorcob]['time'] = strtotime("+30 minutes");
                    }
                }
            }
            saveConf('cobsPag' , $cobs);
            bot("editMessageText" , [
                "message_id" => $message_idbot ,
                'chat_id' => $chat_id ,
                'text' => $text,
                'parse_mode' => $msgpixgerado['format'],
                "reply_markup" => $menu
            ]);
            return false;
        }else{
            bot("editMessageText" , [
                "message_id" => $message_idbot ,
                'chat_id' => $chat_id ,
                'text' => "Ocorreu um erro interno !",
                'parse_mode' => 'markdown'
            ]);
            return false;
        }

    }else if ($type == 'gerencianet'){
        $confgerencianet = $conf['payments']['gerencianet'];
        $gerencianet = new Gerencianet($confgerencianet['cliente_id'] , $confgerencianet['client_secret'] , $confgerencianet['chavepix']);
        $createpay = $gerencianet->create($chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

    }else if ($type == 'juno'){
        $confjuno = $conf['payments']['juno'];
        $juno = new Juno($confjuno['secret'] , $confjuno['cliente_id'] , $confjuno['tokenpriv'], $confjuno['chavepix']);
        $createpay = $juno->create( $chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

    }else if ($type == 'mercadopago'){
        $mercadopagocon = $conf['payments']['mercadopago'];
        $mp = new MercadoPago($mercadopagocon['app_user']);
        $createpay = $mp->createpay($chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

    }else if ($type == 'pagseguro2'){
        $pagv2 = $conf['payments']['pagsegurov2'];
        $pagv2c = new PagSeguroV2($pagv2['cliente_id'],$pagv2['client_secret'] , $pagv2['chavepix'] , [
            dirname(__DIR__).'/paysApis/files/cert.pem',
            dirname(__DIR__).'/paysApis/files/cert.key'
        ]);
        $createpay = $pagv2c->create($chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

    }else if ($type == 'asaas'){
        $asaasConf = $conf['payments']['asaas'];
        $asaas = new Asaas($asaasConf['token']);
        $createpay = $asaas->create($chat_id , $args[1] , $valorminimo , $valormaximo);
        $create = json_decode($createpay , true);

    }else{
        return bot('sendMessage',array('chat_id'=> $chat_id , 'text' => "ERROR INTERNO","reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));
    }

    if ($create['code'] == 400){
        return bot("editMessageText" , [
            "message_id" => $message_idbot ,
            'chat_id' => $chat_id ,
            'text' => "*".$create['message']."*",
            'parse_mode' => 'markdown'
        ]);

    }else if ($create['code'] == 200){
        $confmsg = getMessage('pixgerando');
        $text = strtr($confmsg['msg']  , [
            '{qrcode}' => $create['qrcode'],
            '{valor}' => $create['valor'],
            '{idtransacao}' => $create['transationId']
        ]);

        return bot("editMessageText" , [
            "message_id" => $message_idbot ,
            'chat_id' => $chat_id ,
            'text' => $text,
            'parse_mode' => $confmsg['format']
        ]);
    }else {
        return bot("editMessageText", [
            "message_id" => $message_idbot,
            'chat_id' => $chat_id,
            'text' => "Ocorreu um erro interno !"
        ]);
    }
//    }catch (Exception | Throwable $e){
//        return bot("sendMessage", [
//            'chat_id' => $chat_id,
//            'text' => "❌ | Ocorreu um erro interno  , avise ao suporte do bot !",
//            'parse_mode' => 'markdown'
//        ]);
//    }
}


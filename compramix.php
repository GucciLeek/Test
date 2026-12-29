<?php

set_time_limit(0);
include dirname(__DIR__).'/zone.php';

/**
 * Mostra a tabela dos mixs , definido pelo usuario !
 * @param $message array of telegram
 */

function mixtabela(array $message){
    $conf = json_decode(file_get_contents(dirname(__DIR__).'/system/mixs_conf.json') , true);

    $tabela = $conf['tabela'];
    $chat_id = $message['chat']['id'];
    $menu = ['inline_keyboard' => [[
        ['text' => getBtn('btnvolta')['text'], 'callback_data' => 'volta_loja']]
    ]];

    return bot('editMessageText' , [
        'chat_id' => $chat_id ,
        'text' => $tabela ,
        'message_id' => $message['message_id'] ,
        'parse_mode' => 'markdown' ,
        'reply_markup' => $menu
    ]);
}


function mixestoque($message){

    $chat_id = $message["chat"]["id"];
    $menu =  ['inline_keyboard' => [[], ]];
    $conf = json_decode(file_get_contents(dirname(__DIR__).'/system/mixs_conf.json') , true);

    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("editMessageText",array( "message_id" => $message['message_id'] , 'chat_id'=> $chat_id , 'text' => "Ocorreu um error interno , por favor manda /start novamente" ,"reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));
    }

    $btnvolta = getBtn('btnvolta')['text'];
    $array = [];
    $str = "*✨ Escolha o melhor mix para você!*\n\n";

    foreach ($conf['tabelamix'] as $keymix => $mix) {
        $str .= "*🎲 Mix de *`{$mix['valorquantia']}` *cartões* - R$ `{$mix['valormix']}` \n\n";
        $array[] = ['text'=> "Mix de ".$mix['valorquantia']. " Cartões" ,'callback_data'=>"compramixestoque_{$keymix}"];

    }

    $str .= "💰 *Seu saldo*: `{$info['saldo']}`\n";
    $menu['inline_keyboard'] = array_chunk($array, 2);
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>"volta_loja"]];

    return bot("editMessageText",array( "message_id" => $message['message_id'] , 'chat_id'=> $chat_id , 'text' => $str ,"reply_markup" =>$menu,"reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));
}

function compramixestoque($message , $query, $keymix){

    $chat_id = $message["chat"]["id"];
    $btnvolta = getBtn('btnvolta')['text'];

    $conf = json_decode(file_get_contents(dirname(__DIR__).'/system/mixs_conf.json') , true);

    if (empty($conf['modemix'])){

        $menu = ['inline_keyboard' => [[["text" => "✅ Confirmar" , "callback_data" => "semteste_{$keymix}"]], [["text" => "❌ CANCELA" , "callback_data" => "mixestoque"]],]];
        $txt = "🎲 __COMPRA MIX__

_⚡ Ao clica em confirmar o bot ira pega seu mix_\!

*⚠ O processo pode leva de 5 a 20 minutos para ser concluído*\!";

        return bot("editMessageText",array( "message_id" => $message['message_id']  , "chat_id"=> $chat_id , "text" => $txt,"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdownv2',"reply_markup" =>  $menu));

    }else{

        $menu = ['inline_keyboard' => [
            [["text" => "✅ Confirmar ( com teste )" , "callback_data" => "comteste_{$keymix}"]],
            [["text" => "✅ Confirmar ( sem teste )" , "callback_data" => "semteste_{$keymix}"]],
            [["text" => "❌ CANCELA" , "callback_data" => "mixestoque"]],
        ]];

        $txt = "✨ *_COMPRA MIX_*\n\n⚡️Ao clica em confirmar o bot ira pega seu mix \!\n\n📌Nota: __ha duas opções com teste & sem teste \!__\n\nCom teste: o bot ira checka cada cc do mix \!\nSem teste: o bot so ira entra seu mix \!\n\n*⚠️ O processo pode leva de 5 a 20 minutos para ser concluido *\!";
        return bot("editMessageText",array( "message_id" => $message['message_id']  , "chat_id"=> $chat_id , "text" => $txt,"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdownv2',"reply_markup" =>  $menu));
    }
}


function semteste($message , $query  , $keymix){

    // create db mix of not exists
    createDbMix();

    $chat_id = $message["chat"]["id"];
    $btnvolta = getMessage('btnvolta');
    $confbot = openConf('confbot');
    $idquery = $query['id'];

    $db = getConnection();
    $mixs = json_decode(file_get_contents(dirname(__DIR__)."/system/mixs_conf.json") , true);
    $menu =  ['inline_keyboard' => [[],]];
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>"volta_loja"]];

    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $valor = $mixs['tabelamix'][$keymix]['valormix'];
    $quantidademix = $mixs['tabelamix'][$keymix]['valorquantia'];
    $saldo = $info['saldo'];

    if ($valor > $saldo){
        $txt = getMessage('semSaldo');
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
    }

    $totalccs = $db->query("SELECT COUNT(*) as total FROM ccs where sale = 0")->fetch()['total'];
    $subtrair = ($totalccs - $quantidademix);
    $msgbot = bot("editMessageText",array( "message_id" => $message['message_id'] , "chat_id"=> $chat_id , "text" => "*Por favor aguarde, estou pegando o mix! este processo pode demora de 5 a 20mins, dependendo da quantidade do mix!*","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown'));
    $message_idbot = json_decode($msgbot , true)['result']['message_id'];

    if ($subtrair < 50){
        return bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" => "*❌ | Ops, no momento estou sem cartões suficientes para manda seu mix de {$quantidademix}, entre em contato com o vendendo 😊*","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown',"reply_markup" =>$menu));
    }

    if (!removesaldo($chat_id , $valor)){
        return bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" => "*❌ | Ops, não foi possível continua com a compra, por favor tente novamente*","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown',"reply_markup" =>$menu));
    }

    //bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "pegando o mix !!","show_alert"=> false,"cache_time" => 10));

    $idmix = rand(1111111111,9999999999);

    $str = '';

    for ($i=0; $i < (int) $quantidademix; $i++) {
        $daddoscc = $db->query("SELECT * FROM `ccs` where sale = 0 ORDER BY rand() LIMIT 1;")->fetch();
        deletecc($daddoscc['id']);
        $daddoscc['chat_id'] = $chat_id;
        $daddoscc['idmix'] = $idmix;
        $daddoscc['valor'] = $valor;
        salvamix($daddoscc);
        $str .= $daddoscc['cc']."|".$daddoscc['mes']."|".$daddoscc['ano']."|".$daddoscc['cvv']." ".$daddoscc['bandeira'] . " ".$daddoscc['tipo']." ".$daddoscc['nivel']." ".$daddoscc['banco']." ".$daddoscc['pais']."\n";
        deletecc($daddoscc['id']);
    }

    CreateFolder(dirname(__DIR__).'/system/mixs/');
    $file = dirname(__DIR__).'/system/mixs/'.$chat_id.'.txt';
    $fopen = fopen($file , 'a+');
    fwrite($fopen , $str);

    $senddoc = json_decode(senDocs('sendDocument' , [
        'chat_id' => $chat_id,
        'type' => 'document',
        'file' => $file,
        'caption' => "🎲 Prontinho, aqui está seu mix\n\n💵 Valor: R$ {$valor}\n🧮 Quantidade: {$quantidademix}\n\n📅 Data: ".date('d/m/Y H:i')
    ]) ,true);


    if (!empty($senddoc)){
        $daddosuserAt = getInfoUser($chat_id);

        bot('deleteMessage' , [
            'chat_id' => $chat_id,
            'message_id' => $message_idbot
        ]);

        foreach ($confbot['chats'] as $chat_adm){
            bot('sendDocument' ,[
                'chat_id' => $chat_adm,
                'document' => $senddoc['result']['document']['file_id'],
                'caption' => "<b>🎲 Nova venda de mix</b>\n\n💵 Valor: {$valor}\n🧮 Quantidade: {$quantidademix}\n\n👤 Usuario:\n<a href='tg://user?id={$chat_id}'>{$daddosuserAt['nome']}</a>\n  - {$chat_id}\n\n💰 Saldo antes da compra:\n{$saldo}\n💰 Saldo posteriro:\n{$daddosuserAt['saldo']}\n\n📅 Data: ".date('d/m/Y H:i'),
                'parse_mode' => 'html'
            ]);
        }

        return unlink($file);
    }else{
        addasalo($chat_id , $valor);
        bot('editMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message_idbot,
            'text' => 'Ocorreu um erro ao tenta te envia o mix ! , contate o suporte !'
        ]);

        foreach ($confbot['chats'] as $chat_adm){
            bot('sendMessage' , [
               'chat_id' => $chat_adm,
               'text' => 'Não foi possivel envia o mix do usuario '.$chat_id.' , id do mix '.$idmix.' use para indentifica o mix no banco de dados'
            ]);
        }
        return false;
    }

}

function baixamix($message , $idmix){
    $chat_id = $message["chat"]["id"];

    $dbSqlite = getConnectionSqlite();

    $temp = dirname(__DIR__).'/system/mixs/'.uniqid().'.txt';
    foreach ($dbSqlite->query("select * from mixs_vendidos where idmix = '{$idmix}'") as $daddoscc){
        $str = $daddoscc['cc']."|".$daddoscc['mes']."|".$daddoscc['ano']."|".$daddoscc['cvv']." ".$daddoscc['bandeira'] . " ".$daddoscc['tipo']." ".$daddoscc['nivel']." ".$daddoscc['banco']." ".$daddoscc['pais']."\n";
        file_put_contents($temp , $str , FILE_APPEND);
    }
    bot('deleteMessage' , ['chat_id' => $chat_id , 'message_id' => $message['message_id']]);

    bot('senddocument' , [
        'upload' => true,
        'caption' => 'Aqui esta seu Mix !',
        'chat_id' => $chat_id,
        'document' => new CURLFile($temp)
    ]);
    return unlink($temp);
}

function comteste($message , $query , $keymix){

    try{
        $chat_id = $message["chat"]["id"];
        $idquery = $query['id'];

        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Está função do bot esté em manutenção !","show_alert"=> true,"cache_time" => 10));


        //$conf = openConf('confbot');
        $confchecks = openConf('conf_checkers');
        $db = new PDO('mysql:host='.$conf['database']['host'].';dbname='.$conf['database']['dbname'], $conf['database']['username'], $conf['database']['password']);
        $mixs = json_decode(file_get_contents(dirname(__DIR__)."/system/mixs.json") , true);
        $menu =  ['inline_keyboard' => [[],]];
        $valor = $mixs[$idmix]['valor'];
        $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>"volta_loja"]];
        $sql = $db->prepare("SELECT *  FROM usuarios WHERE chat_id = '$chat_id'");
        $sql->execute();
        $info = $sql->fetch(PDO::FETCH_ASSOC);

        if (sizeof($confchecks['urlschk']) == 0 ){
            bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "o adminstrador ainda não definiu um checker !","show_alert"=> true,"cache_time" => 10));
            return false;
        }

        if (!$info || $info == null){
            bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
            return false;
        }

        $valor = $conf['tabelamix'][$keymix]['valormix'];
        $quantidademix = $conf['tabelamix'][$keymix]['valorquantia'];

        $user = $info;

        if ($user['saldo'] == 0){
            delltask($chat_id);
            $msgde = json_decode(file_get_contents(dirname(__DIR__)."/painel/mensagem.json") , true);
            $msuser = json_decode(file_get_contents(dirname(__DIR__)."/system/messages.json") , true);
            $txt = ($msuser['semSaldo']) ? $msuser['semSaldo']: $msgde['semSaldo']['msg'];
            $txt = str_replace("{user}", "@".str_replace("_","\_" ,$confibot['userDono']), $txt);
            bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
            return false;
        }

        if ($valor > $user['saldo']){
            delltask($chat_id);
            $msgde = json_decode(file_get_contents(dirname(__DIR__)."/painel/mensagem.json") , true);
            $msuser = json_decode(file_get_contents(dirname(__DIR__)."/system/messages.json") , true);
            $txt = ($msuser['semSaldo']) ? $msuser['semSaldo']: $msgde['semSaldo']['msg'];
            $txt = str_replace("{user}", "@".str_replace("_","\_" ,$confibot['userDono']), $txt);

            bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
            return false;
        }

        $totalccs = $db->query("SELECT COUNT(*) as total FROM ccs")->fetch()['total'];
        $subtrair = ($totalccs - $quantidademix);

        $id = time().rand(0000,9999);

        $msgbot = bot("editMessageText",array( "message_id" => $message['message_id'] , "chat_id"=> $chat_id , "text" => "Por favor aguarde , estou pegando o mix ! , este processo pode demora de 30mins a  1hrs , depedendo da quantidade do mix ! #$id","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown'));

        $message_idbot = json_decode($msgbot , true)['result']['message_id'];

        if ($subtrair < 200){
            bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" => mb_strtoupper("*❌ | ops , no momento estou sem cartões suficientes para manda seu mix de {$quantidademix} , entre em contato com o vendendo 😊*"),"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown',"reply_markup" =>$menu));
            return false;
        }

        if (!removesaldo($chat_id , $valor)){
            bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" => mb_strtoupper("*❌ | ops , não foi possivel continua com a compra , por favor tente novamente*"),"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown',"reply_markup" =>$menu));
            return false;
        }

        bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "pegando o mix !!","show_alert"=> false,"cache_time" => 10));

        $str = '';

        $t = 0;

        $on = 0;

        foreach ($confchecks['urlschk'] as $key => $value) {
            if ($value['status'] == 'on'){
                $on += 1;
            }
        }


        if ($on == 0){
            bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" => "❌ Ops , meus chks estão todos off no momento , tente novamente mas tarde !","reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown',"reply_markup" =>$menu));
            return false;
        }


        $lives = 0;

        $setmix = json_decode(file_get_contents(dirname(__DIR__).'/system/back_mixs.json') , true);


        $setmix[$id] = [
            "mixtotal" => (int) $quantidademix,
            "mixlives" => 0,
            "lista" => []
        ];

        file_put_contents(dirname(__DIR__)."/system/back_mixs.json", json_encode($setmix,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT ));

        $error = false;

        $maxtent = intval(($quantidademix * 2) + 1 );

        $tentativas = 0;
        $nrequest = 0;

        $numerLives = 0;

        while(true){

            $mixsback = json_decode(file_get_contents(dirname(__DIR__).'/system/back_mixs.json') , true);

            $query = str_replace("asyn.php" , "tools/apiMix.php?mixid=" , $_SERVER['REQUEST_URI']);
            $url = "http://localhost{$query}".$id;

            if ($mixsback[$id]['mixlives'] >= $mixsback[$id]['mixtotal']){
                break;
            }

            if ( $tentativas >= $maxtent){
                $error2 = true;
                break;
            }

            if (!$mixsback[$id]['mixtotal']){
                $error2 = true;
                break;
            }

            $quantis = $mixsback[$id]['mixtotal'] - $mixsback[$id]['mixlives'];


            $request = intval(  ($quantis / 2)  );

            if ($request <= 0 ){
                $request = 1;
            }

            if ($mixsback[$id]['mixlives'] > $numerLives){
                $numerLives = $mixsback[$id]['mixlives'];
                $tentativas = 4;
            }

            for ($i=0; $i < $request; $i++) {
                request($url);
                $tentativas ++;
            }

            sleep(30);
        }


        if (isset($error2)){
            addasalo($chat_id , $valor);
            bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" =>"*❌ | Ocorreu um erro ao tenta pega seu mix ! , espere alguns minutos e tente novamente*","reply_to_message_id"=> $message_idbot,"parse_mode" => 'Markdown'));

            if (sizeof($mixsback[$id]['lista']) > 0){
                $ccs = str_replace("\n\n" , "\n" ,implode("\n" , $mixsback[$id]['lista']));

                $total = sizeof($mixsback[$id]['lista']);

                if (sizeof($mixsback[$id]['lista']) > 20){

                    foreach ($conf['chats'] as $chats_adm) {
                        bot("sendmessage" , ['chat_id' => $chats_adm , "text" => "o bot tenta pega um mix de {$quantidademix} , so que falhou !\n\nMotivo: bot realizou {$tentativas} tentativas  de obter o mix , mas apenas {$total} cartões deram live!n\nCaso ache que isto e um error , veja os logs , com o tipo da ação igual a: compra do mix {$id} via api rest"]);
                    }

                    file_put_contents(dirname(__DIR__)."/{$chat_id}.txt", $ccs);


                    $setmix2 = json_decode(file_get_contents(dirname(__DIR__).'/system/back_mixs.json') , true);
                    unset($setmix2[$id]);
                    file_put_contents(dirname(__DIR__)."/system/back_mixs.json", json_encode($setmix2,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT ));


                    senDocs("sendDocument", ["chat_id" => $chat_id , "type" => 'document' , 'file' => "{$chat_id}.txt" , "caption" => "ccs que deram aprovadas !"]);

                    unlink("{$chat_id}.txt");
                    return false;

                }else{
                    $total = sizeof($mixsback[$id]['lista']);

                    foreach ($conf['chats'] as $chats_adm) {
                        bot("sendmessage" , ['chat_id' => $chats_adm , "text" => "o bot tenta pega um mix de {$quantidademix} , so que falhou !\n\nMotivo: bot realizou {$tentativas} tentativas  de obter o mix , mas apenas {$total} cartões deram live!\n\nCartões: {$ccs}\n\nCaso ache que isto e um error , veja os logs , com o tipo da ação igual a: compra do mix {$id} via api rest"]);
                    }
                }
            }else{
                foreach ($conf['chats'] as $chats_adm) {
                    bot("sendmessage" , ['chat_id' => $chats_adm , "text" => "o bot tenta pega um mix de {$quantidademix} , so que falhou !\n\nMotivo: bot realizou {$tentativas} tentativas de obter o mix de obter o mix , mas todos os cards deram reprovados ou error no chk !\n\nCaso ache que isto e um error , veja os logs , com o tipo da ação igual a: compra do mix {$id} via api rest"]);
                }
            }

            return false;
        }

        if ($quantidademix > 30){


            bot("deleteMessage" , ["chat_id" => $chat_id , "message_id" => $message_idbot]);

            $mixtext = "✨ MIX COMPRADO COM SUCESSO\n\n👤 CLIENTE: {$info['nome']} - {$chat_id}\n💸 VALOR: {$valor}\n📍 QUANTIDADE DE CC'S: {$quantidademix}\n🗓DATA:*".date("d/m/Y H:i:s")."\n\n".str_replace("\n\n" ,"\n" , implode("\n" , $mixsback[$id]['lista']));

            if ($quantidademix != sizeof($mixsback[$id]['lista'])){
                $mixtext .= "\na quantidade de cartões pode esta incorreta por favor verifique e caso necessario informe o vendedor !";
            }

            file_put_contents(dirname(__DIR__)."/{$chat_id}.txt", $mixtext);


            $setmix2 = json_decode(file_get_contents(dirname(__DIR__).'/system/back_mixs.json') , true);

            $savamix = json_decode(file_get_contents(dirname(__DIR__)."/system/mixscompradoscomteste.json") , true);

            $savamix[$chat_id][] = $setmix2[$id]['lista'];

            unset($setmix2[$id]);

            file_put_contents(dirname(__DIR__)."/system/back_mixs.json", json_encode($setmix2,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT ));

            file_put_contents(dirname(__DIR__)."/system/mixscompradoscomteste.json" , json_encode($savamix , JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT));


            $result = senDocs("sendDocument", ["chat_id" => $chat_id , "type" => 'document' , 'file' => "{$chat_id}.txt" , "caption" => "*✨ MIX COMPRADO COM SUCESSO\n\n👤 CLIENTE: {$info['nome']} - {$chat_id}\n💸 VALOR: {$valor}\n📍 QUANTIDADE DE CC'S: {$quantidademix}\n🗓 DATA:* ".date("d/m/Y H:i:s")."" , "parse_mode" => "markdown" ]);


            if ($quantidademix != sizeof($mixsback[$id]['lista'])){

                senDocs("sendDocument", ["chat_id" => $conf['id'] , "type" => 'document' , 'file' => "{$chat_id}.txt" , "caption" => "*✨ MIX COMPRADO COM SUCESSO\n\n👤 CLIENTE: {$info['nome']} - {$chat_id}\n💸 VALOR: {$valor}\n📍 QUANTIDADE DE CC'S: {$quantidademix}\n🗓 DATA:* ".date("d/m/Y H:i:s")."\n\n POR FAVOR VERIFIQUE A QUANTIDADE DESTE MIX !" , "parse_mode" => "markdown" ]);

            }

            if (json_decode($result , true)['ok'] == true){


                if ($msuser['mixvendido'] != ""){

                    $txt2 = $msuser['mixvendido'];

                    $txt2 = str_replace("{data}", date("d/m/Y H:i:s"), $txt2);
                    $txt2 = str_replace("{nome}", $info['nome'], $txt2);
                    $txt2 = str_replace("{id}", $chat_id, $txt2);
                    $txt2 = str_replace("{valor}", $valor, $txt2);
                    $txt2 = str_replace("{q}" , $quantidademix , $txt2);
                    // $txt2 = str_replace("{nivel}" , $dadoscc['nivel'] , $txt2);

                    bot("sendMessage" , array("chat_id" => $conf['notify'] , "text" => $txt2,"parse_mode" => "Markdown"));
                }

                bot("sendmessage" , ["chat_id" => $conf['id'] , 'text' => "Novo mix vendido !\nMIX QUANTIDADE: {$quantidademix}\nVALOR: {$valor}\nCLIENTE: {$info['nome']}\nCARTEIRA ID: {$chat_id}\ndata: ".date("d/m/Y H:i:s")  ]);

                unlink(dirname(__DIR__)."/{$chat_id}.txt");

                return false;

            }else{
                senDocs("sendDocument", ["chat_id" => $conf['id'] , "type" => 'document' , 'file' => "{$chat_id}.txt" , "caption" => "verificação manual pendente , id cliente : {$chat_id} , a quantidade do mix pode esta incorreta !" , "parse_mode" => "markdown" ]);

                bot("sendmessage" , ["chat_id" => $conf['id'] , 'text' => "error ao envia as mixs do cliente: {$chat_id}\nvalor do mix: {$valor}\nquantidade do mix: {$quantidademix}\ndata: ".date("d/m/Y H:i:s")." !"]);

                unlink(dirname(__DIR__)."/{$chat_id}.txt");
            }

            return false;

        }else{
            $menu =  ['inline_keyboard' => [[],]];

            $result = json_decode(bot("getMe" , array("vel" => "")) , true);
            $userbot = $result['result']['username'];

            bot("sendmessage" , ["chat_id" => $conf['id'] , 'text' => "Novo mix vendido !\nMIX QUANTIDADE: {$quantidademix}\nVALOR: {$valor}\nCLIENTE: {$info['nome']}\nCARTEIRA ID: {$chat_id}\ndata: ".date("d/m/Y H:i:s")]);

            if ($msuser['mixvendido'] != ""){

                $txt2 = $msuser['mixvendido'];

                $txt2 = str_replace("{data}", date("d/m/Y H:i:s"), $txt2);
                $txt2 = str_replace("{nome}", $info['nome'], $txt2);
                $txt2 = str_replace("{id}", $chat_id, $txt2);
                $txt2 = str_replace("{valor}", $valor, $txt2);
                $txt2 = str_replace("{q}" , $quantidademix , $txt2);

                bot("sendMessage" , array("chat_id" => $conf['notify'] , "text" => $txt2,"parse_mode" => "Markdown"));
            }

            $str = str_replace("\n\n" , "\n" , implode("\n" , $mixsback[$id]['lista']));

            bot("sendMessage" , array("chat_id" => $chat_id , "text" => "Sua compra do mix #$id , foi finalizada !","parse_mode" => "Markdown"));

            $envio = bot("editMessageText",array( "message_id" => $message_idbot  , "chat_id"=> $chat_id , "text" =>"*✨ MIX COMPRADO COM SUCESSO\n\n👤 CLIENTE: {$info['nome']} - {$chat_id}\n💸 VALOR: {$valor}\n📍 QUANTIDADE DE CC'S: {$quantidademix}\n🗓 DATA:* ".date("d/m/Y H:i:s")."\n\n"."`".$str."`","reply_to_message_id"=> $message_idbot,"parse_mode" => 'Markdown',"reply_markup" =>  ['inline_keyboard' => [[["text" => "🔁 RECOMEÇA" , "url" => "http://telegram.me/$userbot?start=iae"]],]]));

            if (!$envio){
                bot("sendmessage",array( "chat_id"=> $chat_id , "text" =>"✨ MIX COMPRADO COM SUCESSO\n\n👤 CLIENTE: {$info['nome']} - {$chat_id}\n💸 VALOR: {$valor}\n📍 QUANTIDADE DE CC'S: {$quantidademix}\n🗓 DATA:* ".date("d/m/Y H:i:s")."\n\n"."".$str.""));
            }


            $setmix2 = json_decode(file_get_contents(dirname(__DIR__).'/system/back_mixs.json') , true);

            $savamix = json_decode(file_get_contents(dirname(__DIR__)."/system/mixscompradoscomteste.json") , true);

            $savamix[$chat_id][] = $setmix2[$id]['lista'];

            file_put_contents(dirname(__DIR__)."/system/mixscompradoscomteste.json" , json_encode($savamix , JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT));

            unset($setmix2[$id]);
            file_put_contents(dirname(__DIR__)."/system/back_mixs.json", json_encode($setmix2,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT ));


            return false;
        }

    }catch (Throwable $t){
        file_put_contents(dirname(__DIR__)."/logsdeerrobot.txt", "[".date("d/m/Y H:i:s")."] erro no mix:\n".$t."\n\n" , FILE_APPEND);
    }catch (Exception $t){
        file_put_contents(dirname(__DIR__)."/logsdeerrobot.txt", "[".date("d/m/Y H:i:s")."] erro no mix:\n".$t."\n\n" , FILE_APPEND);
    }

}




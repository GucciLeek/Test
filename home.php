<?php

include_once dirname(__FILE__).'/zone.php';

function clientes($message , $info = '' , $args = []){

    $chat_id = $message['chat']['id'];
    $cmd = $args[0];
    $conf = openConf('confbot');

    if ($cmd == 'start'){

        if (!empty($args[1])){
            include_once dirname(__FILE__).'/tools/resgatagift.php';
            invite($chat_id , $args[1]);
        }

        $nome = strip_tags($message['from']['first_name']);
        $idwel = $message['from']['id'];
        $message_text = getMessage('welcome');
        $txt = strtr($message_text['msg'] , [
            '{nome}' => $nome,
            '{id}' => $idwel
        ]);

        $buttons = [];
        if ($info['adm'] == true){
            $buttons[] = ['text'=> '🧰 administração','callback_data'=> 'adm'];
        }
        $buttons = [...array_chunk($buttons , 2), ...$message_text['btns']];

        bot('sendMessage',array(
            'chat_id' => $chat_id ,
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $buttons],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $message_text['format']
        ));
    }

    if ($cmd == "ping"){
        $ping_id = rand(10,99);
        bot('sendMessage' , ['chat_id' => $chat_id , 'text' => 'ping '.$ping_id]);
        sleep(5);
        bot('sendMessage' , ['chat_id' => $chat_id , 'text' => 'pong '.$ping_id]);

    }

    if ($cmd == 'pix' || $cmd == 'recargar'){
        if ($conf['pixauto'] == true){
            include_once dirname(__FILE__).'/tools/sistemaPix.php';
            return createpay($message , $args);
        }else{
            $msg_opts = getMessage('PixOff');
            $txt = strtr($msg_opts['msg'] , [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['from']['first_name'])
            ]);

            return bot('sendMessage',array(
                'chat_id'=> $chat_id ,
                'text' => $txt,
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $msg_opts['format'],
                'reply_markup' => ['inline_keyboard' => $msg_opts['btns']]
            ));
        }
    }

    if ($cmd == 'chk' || $cmd == 'check') {
        include_once './tools/utils.php';
        return checker_cmd($message , $args);
    }

    if ($cmd == 'bank' || $cmd == 'banco'){
        include_once dirname(__FILE__).'/tools/compracc.php';
        return banco($message);
    }

    if ($cmd == 'bin' and empty($args[1])){
        $messageSend = bot('sendmessage' , ['text' => '🔥' , 'chat_id' => $chat_id , 'reply_to_message_id' => $message['message_id']]);
        search(json_decode($messageSend , true)['result'] );
        return false;
    }

    if ($cmd == 'chat'){
        $messageSend = bot('sendmessage' , ['text' => '🔥' , 'chat_id' => $chat_id , 'reply_to_message_id' => $message['message_id']]);
        chat(json_decode($messageSend , true)['result'] );
        return false;
    }

    if ($cmd == 'bank' || $cmd == 'banco' and empty($args[1])){
        include_once dirname(__FILE__).'/tools/compracc.php';
        $message = bot('sendmessage' , ['text' => '🔥' , 'chat_id' => $chat_id , 'reply_to_message_id' => $message['message_id']]);
        return bankseach(json_decode($message , true)['result']);
    }

    if ($cmd == 'paises'){
        include_once './tools/compracc.php';
        $message = bot('sendmessage' , ['text' => '🔥' , 'chat_id' => $chat_id , 'reply_to_message_id' => $message['message_id']]);
        paies(json_decode($message , true)['result'] );
        return false;
    }

    if (preg_match('/[0-9]{6}/', $message['text'])){
        include_once __DIR__.'/tools/compracc.php';
        return buscabin($message);
    }

    if (preg_match('/[0-9-A-Z]{6}-[0-9-A-Z]{4}-[0-9-A-Z]{4}-[0-9-A-Z]{6}/i', $message['text'],$cod)){
        include_once './tools/resgatagift.php';
        return usagift($message,$cod[0]);
    }
}

function query($msg){
    $idquery = $msg['id'];
    $dataquery = $msg['data'];

    $message = $msg['message'];
    $chat_id = $msg['message']['chat']['id'];

    $conf = openConf('confbot');
    $info = getInfoUser($chat_id);

    if (empty($info)){
        salve($message['reply_to_message'] , getConnection());
        $info = getInfoUser($chat_id);
    }

    if ($info['is_banned'] == 1){
        return bot("sendmessage" , ['chat_id' => $chat_id , 'text' => 'Você está baindo de usa o bot !']);
    }

    if ($message['chat']['type'] != "private" || $message['reply_to_message']['from']['is_bot'] == true){
        return bot('sendMessage' , ['chat_id' => $chat_id , 'text' => 'Robos não são permitidos !']);
    }

    if (payment($message) == false){
        return bot('answerCallbackQuery',array('callback_query_id' => $idquery , 'text' => '❌ | O bot está em manutenção , volte novamente mas tarde !','show_alert'=> false,'cache_time' => 10));
    }

    if ($conf['manutencao'] == true and $chat_id != $conf['id'] and $info['adm'] == 0){
        return bot('answerCallbackQuery',array('callback_query_id' => $idquery , 'text' => 'bot em manutencao !','show_alert'=> false,'cache_time' => 10));
    }else if ($conf['manutencao'] == true and $chat_id == $conf['id'] || $info['adm'] == 1){
        $confirme = openConf('confirme');
        if (empty($confirme[$chat_id]['alertAdm'])){
            $confirme[$chat_id]['alertAdm'] = true;
            saveConf('confirme' , $confirme);
            bot('answerCallbackQuery',array('callback_query_id' => $idquery , 'text' => "O bot está em manutenção , porem por você ser um admin , voce pode continua usando bot !.",'show_alert'=>true,'cache_time' => 10));
        }
    }

    if (str_contains($dataquery, '_')){
        $fun_args = explode('_', $dataquery);
        $fun = $fun_args[0];

        if ( $fun === 'volta'){
            return $fun_args[1]($message);

        }elseif ($fun == 'compracc'){
            include_once __DIR__.'/tools/compracc.php';
            return compracc($message,$msg , $fun_args[1]);

        }elseif ($fun === 'compraccfull'){
            include_once(__DIR__.'/tools/compracc.php');
            return compraccfull($message,$msg,$fun_args[1]);

        }elseif ($fun === 'altercard'){
            include_once(__DIR__. '/tools/compracc.php');
            return altercard($message, $msg, $fun_args);

        }elseif ($fun === 'viewcard'){
            include_once(__DIR__.'/tools/compracc.php');
            return viewcard($message,$msg,$fun_args[1], $fun_args[2]);

        }elseif ($fun === 'viewcardfull'){
            include_once(__DIR__.'/tools/compracc.php');
            return viewcardfull($message,$msg,$fun_args[1],$fun_args[2]);

        }else if ($fun === 'altercardfull'){
            include_once(__DIR__.'/tools/compracc.php');
            return altercardfull($message,$msg,$fun_args[1],$fun_args[2],$fun_args[3]);

        }elseif ($fun === 'processorder'){
            include_once(__DIR__.'/tools/compracc.php"');
            return processorder($message,$msg,$fun_args[1],$fun_args[2]);

        }elseif ($fun === 'processorderfull'){
            include_once(__DIR__.'/tools/compracc.php');
            return processorderfull($message,$msg,$fun_args[1],$fun_args[2]);

        }else if ($fun === 'selecpais'){
            include_once(__DIR__.'/tools/compracc.php');
            return selecpais($message,$msg,$fun_args[1]);

        }else if ($fun === 'paiesnivel'){
            include_once(__DIR__.'/tools/compracc.php');
            return paiesnivel($message,$msg,$fun_args[1] , $fun_args[2]);

        }else if ($fun === 'paisselec'){
            include_once(__DIR__.'/tools/compracc.php');
            return paisselec($message,$msg,$fun_args[1] , $fun_args[2],$fun_args[3]);

        }else if ($fun === 'ProcessOrder'){
            include_once(__DIR__.'/tools/compracc.php');
            return ProcessOrder($message,$msg, $fun_args[1] , $fun[2]);

        }else if ($fun === 'erropay'){
            return erropay($message,$msg,$fun_args[1]);

        }else if ($fun === 'selectname'){
            return selectname($message,$msg,$fun_args[1] ,$fun_args[2]);

        }else if ($fun === 'datepay'){
            return datepay($message,$msg,$fun_args[1] ,$fun_args[2]);

        }else if ($fun === 'doc'){
            return doc($message,$msg,$fun_args[1] ,$fun_args[2]);

        }else if ($fun === 'semteste'){
            include_once(__DIR__.'/tools/compramix.php');
            return semteste($message,$msg,$fun_args[1]);

        }else if ($fun === 'comteste'){
            include_once(__DIR__.'/tools/compramix.php');
            return comteste($message,$msg,$fun_args[1]);

        }else if ($fun === 'adm'){
            include_once(__DIR__.'/admin.php');
            return adm($message);

        }else if ($fun === 'admin'){
            include_once(__DIR__."/admin.php");
            $cmd = $fun_args[1];
            unset($fun_args[0]);
            unset($fun_args[1]);
            return $cmd($message,$msg,array_values($fun_args));

        }else if ($fun === 'download'){
            unset($fun_args[0]);
            return download($message,$msg,array_values($fun_args));

        }else if ($fun === 'downloaduser'){
            unset($fun_args[0]);
            return downloaduser($message,$msg,array_values($fun_args));

        }else if ($fun === 'purchase'){
            include_once(__DIR__ .'/tools/utils.php');
            $cmd = $fun_args[1];
            $args = $fun_args;
            unset($args[0]);
            unset($args[1]);
            $cmd($message,$msg,array_values($args));
            return false;

        }else if ($fun === 'balance'){
            include_once(__DIR__ . '/tools/historico.php');
            $cmd = $fun_args[1];
            $args = $fun_args;
            unset($args[0]);
            unset($args[1]);
            $cmd($message,$msg,array_values($args));
            return false;

        }else if ($fun === 'reembolso'){
            include_once(__DIR__.'/tools/reembolso.php');
            $cmd = $fun;
            $args = $fun_args;
            unset($args[0]);
            $cmd($message,$msg,array_values($args));
            return false;

        }else if ($fun === 'refund'){
            include_once(__DIR__.'/tools/reembolso.php');
            $cmd = $fun_args[1];
            $args = $fun_args;
            unset($args[0]);
            unset($args[1]);
            return $cmd($message,$msg,array_values($args));

        }else if ($fun === 'compramixestoque') {
            include_once dirname(__FILE__).'/tools/compramix.php';
            return compramixestoque($message , $msg , $fun_args[1]);

        }else if ($fun === 'enviar') {
            return enviar($message , $msg , $fun_args[1]);

        }else if ($dataquery === 'mixestoque') {
            include_once dirname(__FILE__).'/tools/compramix.php';
            return mixestoque($message);

        }else if ($fun === 'baixamix') {
            include_once dirname(__FILE__).'/tools/compramix.php';
            return baixamix($message , $fun_args[1]);

        }else if ($fun === 'usagift') {
            include_once dirname(__FILE__).'/tools/resgatagift.php';
            return usagiftInlineBtn($message , $fun_args[1]);

        }else if ($fun === 'deletemsgsend') {
            return deletemsgsend($message , $msg,$fun_args[1]);

        }else if ($fun === 'confirmedeletemsgs') {
            return confirmedeletemsgs($message , $msg,$fun_args[1]);

        }else if ($fun === 'findValueBuscaAv') {
            include_once __DIR__.'/tools/compracc.php';
            return findValueBuscaAv($message , $msg,$fun_args[1]);

        }else if ($fun === 'findValuesearchadfull') {
            include_once __DIR__.'/tools/compracc.php';
            return findValuesearchadfull($message , $msg,$fun_args[1]);

        }else if ($fun === 'selectValueBuscaAv') {
            include_once __DIR__.'/tools/compracc.php';
            return selectValueBuscaAv($message , $msg,$fun_args[1] , $fun_args[2]);

        }else if ($fun === 'selectValuesearchadfull') {
            include_once __DIR__.'/tools/compracc.php';
            return selectValuesearchadfull($message , $msg,$fun_args[1] , $fun_args[2]);

        }else if ($fun === 'selectdbccunbin'){
            include_once __DIR__.'/tools/compracc.php';
            return buscarbinun($message , $msg , $fun_args);

        }else if ($fun === 'selectdbfullbiin') {
            include_once __DIR__ . '/tools/compracc.php';
            return buscarbinfull($message, $msg, $fun_args);

        }else if($fun === 'menu' ){
            return menu_infos($message);

        }else if ($fun_args[0] == 'trocapontos' && $fun_args[1] == 'af'){
            return trocapontos_af($message);

        }else {
            debug($fun_args);
        }
    }else{
        if ($dataquery === 'selectdbccunbank'){
            include_once __DIR__.'/tools/compracc.php';
            return selectdbccunbank($message , $msg);
        }

        if ($dataquery === 'selectdbfullbank'){
            include_once __DIR__.'/tools/compracc.php';
            return selectdbfullbank($message , $msg);
        }

        if ($dataquery === 'adm'){
            include_once __DIR__.'/admin.php';
            return adm($message);
        }

        if ($dataquery === 'paies'){
            include_once __DIR__.'/tools/compracc.php';
            return paies($message);
        }

        if ($dataquery === 'processordersearchfull'){
            include_once __DIR__.'/tools/compracc.php';
            return processordersearchfull($message ,$msg);
        }

        if ($dataquery === 'proccessordermod2'){
            include_once __DIR__.'/tools/compracc.php';
            return proccessordermod2($message ,$msg);
        }

        if ($dataquery === 'bankseach'){
            include_once __DIR__.'/tools/compracc.php';
            return bankseach($message ,$msg);
        }

        if ($dataquery === 'trocapontos'){
            return trocapontos($message , $msg);
        }

        return  $dataquery($message);
    }
}

function cancelbuscaav($message){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);
    unset($conf['buscaav']);
    salveConfUsers($chat_id, $conf);
    return ccun($message);
}

function cancelsearchfull($message){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);
    unset($conf['searchadfull']);
    salveConfUsers($chat_id, $conf);
    return ccfull($message);
}

function enviar($message , $query , $idmessage){

    $chat_id = $message["chat"]["id"];
    $con = getConnectionSqlite('send');

    $p = $con->prepare('select * from messages where id = :id and send=0');
    $p->execute([
        ':id' => $idmessage
    ]);

    $msgJson = $p->fetch(PDO::FETCH_ASSOC);

    if ($msgJson['type'] == 'text' || $msgJson['type'] == 'media_group'){
        bot("EditMessageText",array( "message_id" => $message['message_id'] , 'chat_id'=> $chat_id , 'text' => "*Enviando 📤*","reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));
    }else{
        bot("editMessageCaption",array( "message_id" => $message['message_id'] , 'chat_id'=> $chat_id , 'caption' => "*Enviando 📤*","reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));
    }

    $s = dirname(__FILE__);
    $commandString = 'c:\xampp\php\php-cgi.exe '.$s.'\tools\sendChat.php idmessage='.$idmessage;
    pclose(popen($commandString, 'r'));

    return true;
}

function deletemsgsend($message , $query , $msgid){
    return bot('editMessageText',[
        'chat_id' => $message['chat']['id'],
        'message_id' => $message['message_id'],
        'reply_to_message_id' => $message['reply_to_message']['message_id'],
        'text' => "_⚠️O recurso de apaga uma mensagem enviado e novo e esta em fase de teste.\n\nEste recurso não garante que todas as mensagens enviadas seram apagadas !_",
        'parse_mode' => 'markdown',
        'reply_markup' => ['inline_keyboard' => [
            [
                ['text' => '✅ continua' , 'callback_data' => 'confirmedeletemsgs_'.$msgid]
            ]
        ]]
    ]);
}

function confirmedeletemsgs($message , $query , $msgid){
    bot("editMessageText",array( "message_id" => $message['message_id'] , 'chat_id'=> $message['chat']['id'] , 'text' => "*apagando .. 📥*","reply_to_message_id"=> $message['message_id'],'parse_mode' => 'Markdown'));

    $s = dirname(__FILE__);
    $commandString = 'c:\xampp\php\php-cgi.exe '.$s.'\tools\deleteMessage.php idmessage='.$msgid;
    pclose(popen($commandString, 'r'));
    return false;
}

function menu_infos($message){

    $chat_id = $message['chat']['id'];
    $from_id = $message['reply_to_message']['from']['id'];

    $db = getConnection();
    $dbSqlite = getConnectionSqlite();
    createDbMix();

    updateInfoUser($message , $chat_id);

    $sql = $db->prepare("SELECT *  FROM usuarios WHERE chat_id = :chat_id");
    $sql->execute([
        ':chat_id' => $from_id
    ]);

    $dados = $sql->fetch(PDO::FETCH_ASSOC);

    $sqlcccompradas = $db->prepare("SELECT COUNT(`cc`) as total FROM ccscompradas WHERE cliente_id = '$from_id'");
    $sqlcccompradas->execute();
    $totalccs = $sqlcccompradas->fetch(PDO::FETCH_ASSOC)['total'];

    $sqlcccompradasfull = $db->prepare("SELECT COUNT(`cc`) as total FROM ccs_full_buys WHERE cliente_id = '$from_id'");
    $sqlcccompradasfull->execute();
    $totalccs = $sqlcccompradasfull->fetch(PDO::FETCH_ASSOC)['total'] + $totalccs;

    $slqgifts = $db->prepare("SELECT COUNT(gift) as total FROM gifts WHERE cliente_id = '$from_id'");
    $slqgifts->execute();
    $totalgifts = $slqgifts->fetch(PDO::FETCH_ASSOC)['total'];

    $slqgifts = $db->prepare("SELECT COUNT(id) as total FROM recebidos WHERE chat_id = '$from_id'");
    $slqgifts->execute();
    $totalpixs = $slqgifts->fetch(PDO::FETCH_ASSOC)['total'];

    $sqlmix = $dbSqlite->prepare("SELECT idmix,COUNT(*),valor  from mixs_vendidos mv WHERE cliente_id = :id GROUP by idmix");
    $sqlmix->execute([':id' => $from_id]);

    $totalmixs = $sqlmix->fetchAll(PDO::FETCH_ASSOC);

    $cliente = $dados;

    $confMsg = getMessage('infouser');
    $text = strtr($confMsg['msg'] , [
        '{nome}' => strip_tags($cliente['nome']),
        '{id}' => $from_id,
        '{username}' => ($cliente['username'] != 'undefined' ? '@'.$cliente['username']: ''),
        '{admin}' => ($cliente['adm'] == true ? 'Sim':"Não"),
        '{cadastro}' => date('d/m/Y H:i:s' , strtotime($cliente['cadastro'])),
        '{saldo}' => $cliente['saldo'],
        '{pontos}' => $cliente['pontos_af'],
        '{ccs}' => $totalccs,
        '{mixs}' => (!empty($totalmixs) ? count($totalmixs) : 0),
        '{suporte}' => ($cliente['is_suporte'] == true ? 'Sim':'Não'),
        '{banido}' => ($cliente['is_banned'] == true ? 'Sim':'Não'),
        '{pixs}' => $totalpixs,
        '{gifts}' => $totalgifts
    ]);

    return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id , 'text' => $text,
            "reply_to_message_id"=> $message['message_id'],
            'parse_mode' => $confMsg['format'],
            'reply_markup' => ['inline_keyboard' => $confMsg['btns']])
    );
}

/*
	search exemplo do search
*/

function search ($message){

    $chat_id = $message["chat"]["id"];
    $confibot = openConf('confbot');

    $msgConf = getMessage('exSeach');
    $txt = strtr($msgConf['msg'] , [
        '{user}' => $confibot['userDono'],
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
        '{id}'   => $chat_id
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id , 'text' => $txt,
        'reply_markup' =>['inline_keyboard' => $msgConf['btns']],
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $msgConf['format'] ,
        'force_reply' => true ,
        "selective" => true
    ));

}


function loja($message){

    $conf = openConf('confbot');
    $chat_id = $message['chat']['id'];
    $confMsg = getMessage('msgmenuloja');

    $txt = strtr($confMsg['msg'] , [
        "{user}" => $conf['userDono'],
        "{nome}" => strip_tags($message['reply_to_message']['from']['first_name']),
        "{id}" => $chat_id
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id , 'text' => $txt,
        'reply_markup' =>['inline_keyboard' => $confMsg['btns']],
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $confMsg['format']
    ));
}

/*
menu chk exibir
*/

function chkMenu($message)
{
    $chat_id = $message["chat"]["id"];
    $conf = openConf('confbot')['testador'];

    $btnvolta = getBtn('btnvolta')['text'];

    $menu =  ['inline_keyboard' => [[['text'=>$btnvolta,'callback_data'=>"volta_loja"]]]];

    $text = '<b>✅ CHK VIA BOT ATIVO</b>'."\n\n";
    $text .= "<b>✍️ MODO DE USO:</b> \n";
    $text .= "<code>/chk 5162927888006738|07|2028|435</code>\n\n";

    if ($conf['Allcc'] == true || $conf['Allcc'] == 1 || $conf['Allcc'] == "true") {

        $text .= "<b>✅ qualquer cc pode ser testa no bot!</b>\n\n";
    }else{
        $text .= "<b>⚠️ apenas cc comprada na store poderão ser testada!</b>\n\n";
    }

    if (!empty($conf['miniValue'])) {
        $text .= "<b>⚠️ para poder utilizar esta função você deverá ter no mínimo: </b><i>".$conf['miniValue']."</i><b> de saldo!</b>\n\n";
    }else{
        $text .= "<b>✅ Para utilizar esta função nao precisa ter saldo ! </b>\n\n";
    }

    if (!empty($conf['tarifa'])) {
        $text .= "<b>⚠️ cada live que sair no bot será desconta: </b><i>".$conf['tarifa']." </i><b>de saldo  !</b>\n\n";
    }else{
        $text .= "<b>✅ esta função nao desconta do seu saldo mesmo se de live! </b>\n\n";
    }

    if (!empty($conf['limite'])) {
        $text .= "<b>⚠️  você poderá testar até: </b><i>".$conf['limite']." cc </i><b>por dia</b><i> obs: mesmo dando die ou live!</i>\n\n";
    }else{
        $text .= "<b>✅ esta função nao tem limite de teste! </b>\n\n";
    }

    $text .= "<b>⚠️ qualquer problema relatar ao suporte! </b>\n\n";
    bot("editMessageText",array( "message_id" => $message['message_id'] , 'chat_id'=> $chat_id , 'text' => mb_strtoupper($text),"reply_markup" =>$menu,"reply_to_message_id"=> $message['message_id'],'parse_mode' => 'html' ));

}

/**
 * Mostra o menu o menu da loja
 * @param $message
 * @return bool|string
 * @throws ErrorException
 */
function menu($message){
    $chat_id = $message['chat']['id'];
    $confMsg = getMessage('welcome');
    $txt = strtr($confMsg['msg'] , [
        '{id}' => $chat_id ,
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name'])
    ]);

    $info = getInfoUser($chat_id);
    $buttons = [];
    if ($info['adm'] == true){
        $buttons[] = ['text'=> '🧰 administração','callback_data'=> 'adm'];
    }

    $buttons = array_merge(array_chunk($buttons , 2) , $confMsg['btns']);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id ,
        'text' => $txt,
        'reply_markup' => ['inline_keyboard'=> $buttons],
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $confMsg['format']
    ));

}

/**
 * mostra menu de info para a compra
 * @param $message
 * @return bool|string
 * @throws ErrorException
 */
function ccun($message){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $db = getConnection();
    $cliente = getInfoUser($chat_id);
    $msgConf = getMessage('menuccunitaria');

    $cardsTotal = $db->prepare('SELECT COUNT(`cc`) as total FROM ccs where sale = 0');
    $cardsTotal->execute();
    $cardsTotal = $cardsTotal->fetch(PDO::FETCH_ASSOC)['total'];

    if ($cardsTotal == 0){

        $msgConf = getMessage('estoqueccempty');
        $txt = strtr($msgConf['msg'] , [
            '{user}' => $conf['userDono'],
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{id}'   => $chat_id,
        ]);

        return bot('editMessageText', array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $chat_id , 'text' => $txt,
                'reply_markup' => ['inline_keyboard' => $msgConf['btns']],
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $msgConf['format']
            )
        );

    }

    $txt = strtr($msgConf['msg'] , [
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
        '{id}' => $chat_id,
        '{saldo}' => $cliente['saldo'],
        '{ccsestoque}' => $cardsTotal
    ]);

    $table = '';
    $template = getstrBot($txt , '{:' , ':}' , 1);
    $txt = str_replace("\n{:".$template.":}\n" , '', $txt);
    $buttons = [];

    $confUser = confUsers($chat_id);
    $confUser['ccun']['niveis'] = [];
    $k = 1;
    foreach ($db->query('SELECT DISTINCT `nivel` FROM ccs where sale = 0 order by nivel asc;') as $rows){
        $valorcc = getPrice($rows['nivel'] , true);
        $confUser['ccun']['niveis'][$k] = $rows['nivel'];
        if (!empty($conf['showpricemenu'])){
            if ($conf['showpricemenu'] == true){
                $table .= strtr($template , [
                        ':nivel' => strtoupper($rows['nivel']),
                        ':valor' => $valorcc
                    ])."\n";
            }
        }

        if (!empty($conf['showpricebtn'])){
            if ($conf['showpricebtn'] == true){
                $buttons[] = ['text'=> strtoupper($rows['nivel']). " -  R$ {$valorcc}",'callback_data'=>"compracc_{$k}"];
            }
        }else{
            $buttons[] = ['text'=> strtoupper($rows['nivel']),'callback_data'=>"compracc_{$k}"];
        }
        ++$k;
    }

    salveConfUsers($chat_id , $confUser);
    $txt = strtr($txt ,[
        '{table}' => $table
    ]);

    $buttons = array_merge(array_chunk($buttons , 2) , $msgConf['btns'] );

    return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $buttons],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgConf['format'])
    );


}

function ccfull($message){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $db = getConnection();
    $cliente = getInfoUser($chat_id);
    $msgConf = getMessage('menuccunitaria');

    $cardsTotal = $db->prepare('SELECT COUNT(*) as total FROM ccs_full where sale = 0');
    $cardsTotal->execute();
    $cardsTotal = $cardsTotal->fetch(PDO::FETCH_ASSOC)['total'];

    if ($cardsTotal == 0){

        $msgConf = getMessage('estoqueccempty');
        $txt = strtr($msgConf['msg'] , [
            '{user}' => $conf['userDono'],
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{id}'   => $chat_id,
        ]);

        return bot('editMessageText', array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $chat_id , 'text' => $txt,
                'reply_markup' => ['inline_keyboard' => $msgConf['btns']],
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $msgConf['format']
            )
        );

    }

    $txt = strtr($msgConf['msg'] , [
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
        '{id}' => $chat_id,
        '{saldo}' => $cliente['saldo'],
        '{ccsestoque}' => $cardsTotal
    ]);

    $table = '';
    $template = getstrBot($txt , '{:' , ':}' , 1);
    $txt = str_replace("\n{:".$template.":}\n" , '', $txt);
    $buttons = [];
    $confUser = confUsers($chat_id);
    $confUser['ccfull']['niveis'] = [];
    $k = 1;
    foreach ($db->query("SELECT DISTINCT `nivel` FROM ccs_full where sale = 0 order by nivel asc;") as $rows){
        $confUser['ccfull']['niveis'][$k] = $rows['nivel'];
        $valorcc = getPriceFull($rows['nivel'] , true);

        if (!empty($conf['showpricemenu'])){
            if ($conf['showpricemenu'] == true){
                $table .= strtr($template , [
                        ':nivel' => strtoupper($rows['nivel']),
                        ':valor' => $valorcc
                    ])."\n";
            }
        }
        if (!empty($conf['showpricebtn'])){
            if ($conf['showpricebtn'] == true){
                $buttons[] = ['text'=> strtoupper($rows['nivel']). " -  R$ {$valorcc}",'callback_data'=>"compraccfull_{$k}"];
            }
        }else{
            $buttons[] = ['text'=> strtoupper($rows['nivel']),'callback_data'=>"compraccfull_{$k}"];
        }
        ++$k;
    }

    salveConfUsers($chat_id , $confUser);
    $txt = strtr($txt ,[
        '{table}' => $table
    ]);

    $buttons = [...array_chunk($buttons , 2), ...$msgConf['btns'] ];

    return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $buttons],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgConf['format'])
    );
}

/**
 * Mostra os mixs que está a venda !
 */

function ccmix($message)
{
    $chat_id = $message["chat"]["id"];

    if (file_exists(dirname(__FILE__).'/system/mixs_conf.json')){
        $conf = json_decode(file_get_contents(dirname(__FILE__).'/system/mixs_conf.json') , true);
        if ($conf['mixtabela'] == true){
            include_once dirname(__FILE__).'/tools/compramix.php';
            return mixtabela($message);
        }else if ($conf['mixestoque']){
            include_once dirname(__FILE__).'/tools/compramix.php';
            return mixestoque($message);
        }else{

            $confMsg = getMessage('estoquemixemptyt');
            $txt = strtr($confMsg['msg'] , [
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}'   => $chat_id
            ]);

            return bot('editMessageText' , [
                    'chat_id' => $chat_id ,
                    'text' => $txt ,
                    'message_id' => $message['message_id'] ,
                    'parse_mode' => $confMsg['format'],
                    'reply_markup' => ['inline_keyboard' => $confMsg['btns']]]
            );
        }
    }else{

        $confMsg = getMessage('estoquemixemptyt');

        $txt = strtr($confMsg['msg'] , [
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{id}'   => $chat_id
        ]);

        return bot('editMessageText' , [
                'chat_id' => $chat_id ,
                'text' => $txt ,
                'message_id' => $message['message_id'] ,
                'parse_mode' => $confMsg['format'],
                'reply_markup' => ['inline_keyboard' => $confMsg['btns']]]
        );
    }
}


function doc($message , $query , $res , $valor){
    $chat_id = $message['chat']['id'];
    $result = openConf('cobsPag');

    if ($res == "nao"){
        if ($result[$chat_id][$valor]['tentativas'] >= 2){
            $me2 = ['inline_keyboard' => [[],]];
        }else{
            $me2 = ['inline_keyboard' => [[['text' => 'Tenta novamente' , 'callback_data' => 'erropay_'.$valor]]]];
        }
        $result[$chat_id][$valor]['tentativas'] = $result[$chat_id][$valor]['tentativas'] +1;
        saveConf('cobsPag' , $result);
        return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("❌ | *ops , tenta novamente !*") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , 'reply_markup' => $me2]);

    }

    foreach ($result[$chat_id][$valor]['transactions'] as $key => $value) {

        if ($value['idrand'] == $result[$chat_id][$valor]['idselect']){
            $obj = $value;
            break;
        }
    }

    if (empty($obj)){
        return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("❌ | *ops , tenta novamente !*") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);
    }

    unset($result[$chat_id][$valor]);

    saveConf('cobsPag' , $result);
    $transationId = $obj['idTransaction'];

    $db = getConnection();

    if ($db->query("SELECT COUNT(*) as T FROM `recebidos` WHERE idtransacao = '$transationId'")->fetch()['T'] == 1){
        return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("✅ | *Seu pagamento ja foi recebido! *") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);
    }

    $db->query("DELETE FROM `transactions` WHERE `chat_id` = '$chat_id'");
    $salve = $db->prepare("INSERT INTO `recebidos`(`chat_id`, `valor`, `cents`, `idtransacao`, `nameBank`, `document`, `nameOrigin`, `datapay`, `status`, `payment`) VALUES (:chat_id , :valor , :cents , :idtransacao , :nameBank , :document , :nameOrigin ,:datapay , :status , :payment)");

    $salve->execute([
        ":chat_id" => $chat_id,
        ":valor" => explode("." , $valor)[0],
        ":cents" => explode("." , $valor)[1],
        ":idtransacao" => $obj['idTransaction'],
        ":nameBank" => $obj['nameBank'],
        ":document" => $obj['document'],
        ":nameOrigin" => $obj['nameOrigin'],
        ":datapay" => date("d/m/Y H:i:s"),
        ":status" => "pago",
        ":payment" => "pagseguro"

    ]);


    if ($salve->rowCount() == 1){

        $pahtfiles =  explode('\\' , __DIR__);
        $localhost = $pahtfiles[sizeof($pahtfiles) -1];
        bot("editMessageText" , ['chat_id' => $chat_id , 'text' => "✅ | *validação concluida*" , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);

        $ch = curl_init();
        curl_setopt($ch , CURLOPT_URL , "http://localhost/{$localhost}/noti.php");
        curl_setopt($ch , CURLOPT_RETURNTRANSFER , 1);
        curl_setopt($ch , CURLOPT_FOLLOWLOCATION , 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch , CURLOPT_HTTPHEADER , ['accept: application/json, text/javascript, */*; q=0.01','accept-language: pt-BR,pt;q=0.9','content-type: application/json; charset=UTF-8']);
        curl_setopt($ch , CURLOPT_POST , 1);
        curl_setopt($ch , CURLOPT_POSTFIELDS , json_encode(["type" => "pay" , "transationId" => (!empty($obj['transationId']) ? $obj['transationId']: null),"transationCode" => $obj['idTransaction'],"valor" => $valor,"refereceToken" => $chat_id, "extrar" => 'usuario usou a validação !']));
        return $exec = curl_exec($ch);
    }
}

function datepay($message , $query , $res , $valor){

    $idquery = $query['id'];
    $chat_id = $message['chat']['id'];
    $result = openConf('cobsPag');

    if ($res == "nao"){
        if ($result[$chat_id][$valor]['tentativas'] >= 2){
            $me2 = ['inline_keyboard' => [[],]];
        }else{
            $me2 = ['inline_keyboard' => [[['text' => 'Tenta novamente' , 'callback_data' => 'erropay_'.$valor]]]];
        }

        $result[$chat_id][$valor]['tentativas'] ++;
        saveConf('cobsPag' , $result);
        return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper(" *❌ | Ocorreu um error ao tenta valida o seu pagamento !!*") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , 'reply_markup' => $me2]);

    }


    $btns = [];
    $arrays = $result[$chat_id][$valor]['transactions'];

    shuffle($arrays);

    foreach ($arrays as $key => $value) {

        if ($value['idrand'] == $result[$chat_id][$valor]['idselect']){
            $nomePagador = $value['nameOrigin'];
            $id = rand(10 , 90);
            $btns[] = ['text' => $value['document'] , "callback_data" => "doc_ok_{$valor}_{$id}" ];
        }else{
            $id = rand(10 , 90);
            $btns[] = ['text' => $value['document'] , "callback_data" => "doc_nao_{$valor}_{$id}" ];
        }
    }

    saveConf('cobsPag' , $result);
    $menu =  ['inline_keyboard' => [[], ]];
    $menu['inline_keyboard'] = array_chunk($btns , 1);

    return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => "otimo *$nomePagador* !, confirme seu documento agora" , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , "reply_markup" => $menu]);

}

function selectname($message , $query , $name , $valor ){

    $idquery = $query['id'];
    $chat_id = $message['chat']['id'];

    $nome = $name;
    $result = openConf('cobsPag');
    $btns = [];
    $arrays  = $result[$chat_id][$valor]['transactions'];
    shuffle($arrays);

    foreach ($arrays as  $value) {


        if ($value['idrand'] == $nome){
            $nomePagador = $value['nameOrigin'];
            if ($value['type'] == 'fake'){
                $result[$chat_id][$valor]['tentativas'] ++;
                saveConf('cobsPag' , $result);
                if ($result[$chat_id][$valor]['tentativas'] == 2){
                    $me2 = [];
                }else{
                    $me2 = ['inline_keyboard' => [[['text' => 'Tenta novamente' , 'callback_data' => 'erropay_'.$valor]]]];
                }
                return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("❌ | * Ocorreu um error ao tenta valida o seu pagamento!*") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , 'reply_markup' => $me2]);
            }
            $id = rand(10,90);
            $btns[] = ['text' => explode(" " ,$value['dateTime'])[1] , "callback_data" => "datepay_ok_{$valor}_{$id}" ];

        }else{
            $id = rand(10,90);
            $btns[] = ['text' => explode(" " ,$value['dateTime'])[1] , "callback_data" => "datepay_nao_{$valor}_{$id}" ];
        }


    }

    $result[$chat_id][$valor]['idselect'] = $nome;
    saveConf('cobsPag' , $result);
    $menu =  ['inline_keyboard' => [[], ]];
    $menu['inline_keyboard'] = array_chunk($btns , 1);
    return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => "ok *{$nomePagador}* !, agora selecione o horário do seu pagamento 🕑\n\nObs: algumas transações podem estar alguns minutos adiantadas ou atrasadas !" , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , "reply_markup" => $menu]);
}

function erropay($message , $query , $valor){

    $chat_id = $message['chat']['id'];
    $bot = bot("editMessageText" , ['chat_id' => $chat_id , 'text' => mb_strtoupper("⚠ *aguarde , estou buscando meus ultimos pagamentos !*") , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown']);
    $conf = openConf('confbot');

    include_once(__DIR__."/paysApis/index.php");

    $confpag = $conf['payments']['pagseguro'];
    $cobs = openConf('cobsPag');

    if (empty($cobs[$chat_id][$valor]['transactions'])){
        $pag = new PagseguroV1($confpag['chavepix'] , $confpag['tipo_chave']);
        $transactions = $pag->buscapay($valor , $chat_id);
    }else{
        $transactions = (!empty($cobs[$chat_id][$valor]['transactions']) ? $cobs[$chat_id][$valor]['transactions'] : []);
    }

    $totalTransatins = sizeof($transactions);
    if ($totalTransatins == 0){
        return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => "❌ | *Não encontrei nenhuma transação pendente , por favor entre em contato com o suporte !*" , "message_id" => json_decode($bot , true)['result']['message_id'] , 'parse_mode' => 'markdown']);
    }

    for ($i = $totalTransatins; $i < 5; $i++) {
        $dados = json_decode(request("https://api.priv-serverbots.store/?api=dados") , true);
        $cpf = "***.".substr($dados['cpf'], 3,3).".".substr($dados['cpf'], 6,3)."-**";
        $nome = ucwords(mb_strtolower($dados['nome']));

        $n = $i * rand(1,5);

        $data = date("d/m/Y")." ".date("H:i" , strtotime("- $n minutes"));

        $transactions[] = [
            "nameOrigin" => $nome,
            "dateTime" => $data,
            "document" => $cpf,
            "type" => 'fake',
            "idTransaction" => $n,
            "idrand" => rand(11111111,99999999)
        ];
    }

    shuffle($transactions);
    $cobs[$chat_id][$valor]['transactions'] = $transactions;
    saveConf('cobsPag' , $cobs);
    $btns = [];
    foreach ($transactions as $value) {
        $btns[] = ['text' => $value['nameOrigin'] , "callback_data" => "selectname_".$value['idrand']."_{$valor}"];
    }

    $menu =  ['inline_keyboard' => [[], ]];

    if (empty($btns)){
        $text = '*❌ | Erro ao obter as informações , tente novamente !*';
        $menu['inline_keyboard'] = [
            [
                ['text' => 'Tenta novamente', 'callback_data' => 'erropay_'.$valor]
            ]
        ];
    }else{
        $text = "*✨ iremos faze algumas perguntas para podemos continua !\n\nEscolha o nome do pagador (nome que esta registrado no pagamento) ! , e bom verifica pelo comprovante !*";
        $menu['inline_keyboard'] = array_chunk($btns , 1);
    }


    return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => $text , "message_id" => $message['message_id'] , 'parse_mode' => 'markdown' , "reply_markup" => $menu]);
}

function chat($message){
    $chat_id = $message['chat']['id'];

    $text = "
<u>💬 Chat</u> 

<i>Seu chat_id e usado para te identificar na database do bot</i>

<b>Seu chat_id é: </b> <code>{$chat_id}</code>

";

    return bot("editMessageText" , ['chat_id' => $chat_id , 'text' => $text, "message_id" => $message['message_id'] , 'parse_mode' => 'html']);
}

/**
 * download fazer download do historico de pix , gifts , mix e ccs
 * @param $message array telegram
 * @param $query array telegram
 * @param $args array of params
 */
function download($message , $query , $args = []){

    if (empty($args[0])){
        return false;
    }else{
        $type = $args[0];
    }

    if (empty($args[1])){
        return false;
    }else{
        $cliente = $args[1];
    }

    $chat_id = $message['chat']['id'];

    bot('editMessageText' , [
        'chat_id' => $chat_id,
        'text' => '🗳 download em andamento .',
        'message_id' => $message['message_id']
    ]);
    $db = getConnection();
    $info = $db->query("select * from usuarios r where  chat_id = '$cliente'")->fetch();

    $txt = "👤 Informações do cliente

Nome: {$info['nome']}
Username: ".($info['username'] == 'undefined' ? '' : '@'.$info['username'])."
ID: ".($info['chat_id'])."
Cadastro: ".date("d/m/Y H:i:s" , strtotime($info['cadastro']))."
Saldo:  {$info['saldo']}
Pontos:  {$info['pontos_af']}
Banido: ".(($info['is_banned'] == 1)? "Sim": "Não")."
Admin: ".(($info['adm'] == 1)? "Sim": "Não")."
Suporte: ".(($info['is_suporte'] == 1)? "Sim": "Não")."
";
    if ($type == "pix"){
        $txt .= "\n\nHistorico de recargas feitas:\n\n";
        foreach ($db->query("SELECT * FROM recebidos WHERE chat_id = '$cliente' order by id desc") as  $value) {
            $txt .= "✨ Status: Pago\n";
            $txt .= "🆔 Id transação:".(!empty($value['idtransacao']) ? $value['idtransacao'] : $value['txtid'] )."\n";
            $txt .= "💰 Valor:  R$ ".number_format($value['valor'] , 2)."\n";
            $txt .="💵 Meio de pagamento: Pix ({$value['payment']})\n";
            $txt .= "📅 Data da compra: ".$value['datapay']."\n\n";
        }
    }

    if ($type == "gift"){
        $txt .= "\n\nHistorico de gifts:\n\n";
        foreach ($db->query("SELECT * FROM gifts WHERE cliente_id = '$cliente' order by dt_used desc") as  $value) {
            $txt .= "🏷 GIFT: {$value['gift']}\n";
            $txt .= "💰 VALOR:  R$ ".number_format($value['valor'])."\n";
            $txt .="👤 VENDEDOR: {$value['owner']}\n";
            $txt .= "📅 DATA DA COMPRA: ".date("d/m/Y H:i:s" , $value['dt_used'])."\n\n";
        }
    }

    if ($type == "cc"){
        $txt .= "\n\nHistorico de cartões:\n\nCCs unitarias";
        $txt2 = '';
        foreach ($db->query("select  * from ccscompradas c where  cliente_id = '$cliente'") as  $dadoscc) {
            $txt2 .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            $txt .= "💳 cartão: ".$dadoscc['cc']."\n";
            $txt .= "📆 Data: " . $dadoscc['mes'] .'/'.$dadoscc['ano'] ."\n";
            $txt .= "🔐 cvv: ".$dadoscc['cvv']."\n";
            $txt .= "🏳️ Bandeira: {$dadoscc['bandeira']}\n";
            $txt .= "💠 Nivel: {$dadoscc['nivel']}\n";
            $txt .= "⚜ Tipo: {$dadoscc['tipo']}\n";
            $txt .= "🏛 Banco: {$dadoscc['banco']}\n";
            $txt .= "🌍 Pais: {$dadoscc['pais']}\n\n";
            $txt .= "👤 Dados: \nNOME: {$dadoscc['nome']}\nCPF: {$dadoscc['cpf']}\nData Nasc: {$dadoscc['dt_nasc']}";
            $txt .= "📆 comprada: {$dadoscc['data']}\n\n";
        }
        $txt .= "\n\nCCS FULL\n";


        foreach ($db->query("select  * from ccs_full_buys c where  cliente_id = '$cliente'") as  $dadoscc) {
            $txt2 .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." ".(!empty($dadoscc['nome']) ? $dadoscc['nome'] : '')." ".(!empty($dadoscc['cpf']) ? $dadoscc['cpf'] : '')." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            $txt .= "💳 cartão: ".$dadoscc['cc']."\n";
            $txt .= "📆 Data: " . $dadoscc['mes'] .'/'.$dadoscc['ano'] ."\n";
            $txt .= "🔐 cvv: ".$dadoscc['cvv']."\n";
            $txt .= "🏳️ Bandeira: {$dadoscc['bandeira']}\n";
            $txt .= "💠 Nivel: {$dadoscc['nivel']}\n";
            $txt .= "⚜ Tipo: {$dadoscc['tipo']}\n";
            $txt .= "🏛 Banco: {$dadoscc['banco']}\n";
            $txt .= "🌍 Pais: {$dadoscc['pais']}\n\n";
            $txt .= "👤 Dados: \nNOME: {$dadoscc['nome']}\nCPF: {$dadoscc['cpf']}\nData Nasc: {$dadoscc['dt_nasc']}";
            $txt .= "📆 comprada: {$dadoscc['data']}\n\n";
        }
        $txt .= "\n\nCC FORMAT CHECKER\n";
        $txt .= $txt2;
    }

    if ($type == 'mix'){
        $db = getConnectionSqlite();
        $sql = $db->prepare('SELECT idmix , COUNT(*) as totalcc, valor , MIN(date_compra) as datacompra   from mixs_vendidos mv WHERE cliente_id = :id GROUP by idmix ');
        $sql->execute([':id' => $chat_id]);
        $dadosmix = $sql->fetchAll(PDO::FETCH_ASSOC);
        $txt.= "\n\n";
        foreach ($dadosmix as $mixget){
            $txt .= '['.date('d/m/Y H:i:s' , strtotime($mixget['datacompra']))."]\n";
            $getccs = $db->query("SELECT * from mixs_vendidos mv WHERE idmix = '{$mixget['idmix']}'");
            foreach ($getccs as $dadoscc){
                $txt .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            }
            $txt .= "\n\n";
        }
    }

    $r = rand(000,999);
    $local = dirname(__FILE__).'/system/'.$cliente.'-'.$r.'.txt';
    file_put_contents($local,$txt);

    bot('deletemessage' , ['chat_id' => $chat_id , 'message_id' => $message['message_id']]);
    senDocs('sendDocument' , [
        'chat_id' => $chat_id,
        'file' => $local,
        'type' => 'document',
        'caption' => 'download finalizado.'
    ]);

    unlink($local);
    return true;
}

function downloaduser($message , $query , $args = []){

    if (empty($args[0])){
        return false;
    }else{
        $type = $args[0];
    }

    $chat_id = $message['chat']['id'];
    $cliente = $chat_id;

    bot('editMessageText' , [
        'chat_id' => $chat_id,
        'text' => '🗳 download em andamento .',
        'message_id' => $message['message_id']
    ]);
    $db = getConnection();
    $info = $db->query("select * from usuarios r where  chat_id = '$cliente'")->fetch();

    $txt = "👤 Informações do cliente

Nome: {$info['nome']}
Username: ".($info['username'] == 'undefined' ? '' : '@'.$info['username'])."
ID: ".($info['chat_id'])."
Cadastro: ".date("d/m/Y H:i:s" , strtotime($info['cadastro']))."
Saldo:  {$info['saldo']}
Pontos:  {$info['pontos_af']}
Banido: ".(($info['is_banned'] == 1)? "Sim": "Não")."
Admin: ".(($info['adm'] == 1)? "Sim": "Não")."
Suporte: ".(($info['is_suporte'] == 1)? "Sim": "Não")."
";
    if ($type == "pix"){
        $txt .= "\n\nHistorico de recargas feitas:\n\n";
        foreach ($db->query("SELECT * FROM recebidos WHERE chat_id = '$cliente' order by id desc") as  $value) {
            $txt .= "✨ Status: Pago\n";
            $txt .= "🆔 Id transação:".(!empty($value['idtransacao']) ? $value['idtransacao'] : $value['txtid'] )."\n";
            $txt .= "💰 Valor:  R$ ".number_format($value['valor'] , 2)."\n";
            $txt .="💵 Meio de pagamento: Pix ({$value['payment']})\n";
            $txt .= "📅 Data da compra: ".$value['datapay']."\n\n";
        }
    }

    if ($type == "gift"){
        $txt .= "\n\nHistorico de gifts:\n\n";
        foreach ($db->query("SELECT * FROM gifts WHERE cliente_id = '$cliente' order by dt_used desc") as  $value) {
            $txt .= "🏷 GIFT: {$value['gift']}\n";
            $txt .= "💰 VALOR:  R$ ".number_format($value['valor'])."\n";
            $txt .="👤 VENDEDOR: {$value['owner']}\n";
            $txt .= "📅 DATA DA COMPRA: ".date("d/m/Y H:i:s" , $value['dt_used'])."\n\n";
        }
    }

    if ($type == "cc"){
        $txt .= "\n\nHistorico de cartões:\n\nCCs unitarias";
        $txt2 = '';
        foreach ($db->query("select  * from ccscompradas c where  cliente_id = '$cliente'") as  $dadoscc) {
            $txt2 .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            $txt .= "💳 cartão: ".$dadoscc['cc']."\n";
            $txt .= "📆 Data: " . $dadoscc['mes'] .'/'.$dadoscc['ano'] ."\n";
            $txt .= "🔐 cvv: ".$dadoscc['cvv']."\n";
            $txt .= "🏳️ Bandeira: {$dadoscc['bandeira']}\n";
            $txt .= "💠 Nivel: {$dadoscc['nivel']}\n";
            $txt .= "⚜ Tipo: {$dadoscc['tipo']}\n";
            $txt .= "🏛 Banco: {$dadoscc['banco']}\n";
            $txt .= "🌍 Pais: {$dadoscc['pais']}\n\n";
            $txt .= "👤 Dados: \nNOME: {$dadoscc['nome']}\nCPF: {$dadoscc['cpf']}\nData Nasc: {$dadoscc['dt_nasc']}";
            $txt .= "📆 comprada: {$dadoscc['data']}\n\n";
        }
        $txt .= "\n\nCCS FULL\n";


        foreach ($db->query("select  * from ccs_full_buys c where  cliente_id = '$cliente'") as  $dadoscc) {
            $txt2 .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." ".(!empty($dadoscc['nome']) ? $dadoscc['nome'] : '')." ".(!empty($dadoscc['cpf']) ? $dadoscc['cpf'] : '')." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            $txt .= "💳 cartão: ".$dadoscc['cc']."\n";
            $txt .= "📆 Data: " . $dadoscc['mes'] .'/'.$dadoscc['ano'] ."\n";
            $txt .= "🔐 cvv: ".$dadoscc['cvv']."\n";
            $txt .= "🏳️ Bandeira: {$dadoscc['bandeira']}\n";
            $txt .= "💠 Nivel: {$dadoscc['nivel']}\n";
            $txt .= "⚜ Tipo: {$dadoscc['tipo']}\n";
            $txt .= "🏛 Banco: {$dadoscc['banco']}\n";
            $txt .= "🌍 Pais: {$dadoscc['pais']}\n\n";
            $txt .= "👤 Dados: \nNOME: {$dadoscc['nome']}\nCPF: {$dadoscc['cpf']}\nData Nasc: {$dadoscc['dt_nasc']}";
            $txt .= "📆 comprada: {$dadoscc['data']}\n\n";
        }
        $txt .= "\n\nCC FORMAT CHECKER\n";
        $txt .= $txt2;
    }

    if ($type == 'mix'){
        $db = getConnectionSqlite();
        $sql = $db->prepare('SELECT idmix , COUNT(*) as totalcc, valor , MIN(date_compra) as datacompra   from mixs_vendidos mv WHERE cliente_id = :id GROUP by idmix ');
        $sql->execute([':id' => $chat_id]);
        $dadosmix = $sql->fetchAll(PDO::FETCH_ASSOC);
        $txt.= "\n\n";
        foreach ($dadosmix as $mixget){
            $txt .= '['.date('d/m/Y H:i:s' , strtotime($mixget['datacompra']))."]\n";
            $getccs = $db->query("SELECT * from mixs_vendidos mv WHERE idmix = '{$mixget['idmix']}'");
            foreach ($getccs as $dadoscc){
                $txt .= $dadoscc['cc'].'|'.$dadoscc['mes'] .'|'.$dadoscc['ano'] ."|".$dadoscc['cvv']." {$dadoscc['bandeira']}  {$dadoscc['nivel']} {$dadoscc['tipo']} {$dadoscc['banco']} {$dadoscc['pais']}\n";
            }
            $txt .= "\n\n";
        }
    }

    $r = rand(000,999);
    $local = dirname(__FILE__).'/system/'.$cliente.'-'.$r.'.txt';
    file_put_contents($local,$txt);

    bot('deletemessage' , ['chat_id' => $chat_id , 'message_id' => $message['message_id']]);
    senDocs('sendDocument' , [
        'chat_id' => $chat_id,
        'file' => $local,
        'type' => 'document',
        'caption' => 'download finalizado.'
    ]);

    unlink($local);
    return true;
}

/**
 * botinfo , mostras as principais informações sobre o bot
 * @param $message array of telegram
 */

function botinfo(array $message){
    $chat_id = $message['chat']['id'];
    $text = "<u>⚙ Desenvolvimento do bot.</u>";
    $text .= "\n\n<i>Informações sobre o bot</i>";
    $text .= "\n\nFeito em <b>PHP</b> teve sua primeira versão finalizada em <b>01/01/2021</b> após isso já houve grandes mudanças, mas sempre no intuído de trazer algo melhor ❤.";
    $text .= "\n\nSua versão atual e <b>4.0.0</b>";
    $text .= "\n\nCriador do bot <b>@terrordelas</b>";
    $text .= "\n\nÚltima  atualização feito foi <b>04/04/2022</b> as <b>17:26</b>";
    $text .= "\n\n<b>Todas as atualizações e novidades são postadas no canal oficial de desenvolvimento deste bot.</b>";

    $menu = ['inline_keyboard' =>[
        [
            ['text' => '💵 Obter um bot' , 'url' => 'tg://user?id=1093905382'],
            ['text' => 'ℹ Canal' , 'url' => 't.me/BOTSTORETERROR']
        ],
        [
            ['text' => getBtn('btnvolta')['text'] , 'callback_data' => 'menu_infos']
        ]
    ]];

    return bot('editMessageText' , [
        'chat_id' => $chat_id,
        'text' => $text ,
        'parse_mode' => 'html' ,
        'reply_markup' => $menu ,
        'message_id' => $message['message_id']
    ]);
}

/**
 * Mostra as informações do sistema do afiliados
 * @param $message array telegram
 */
function afiliados(array $message){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');

    if (empty($conf['afiliados'])){
        $sisteoff = getMessage('afiliadosOff');

        return bot('editmessagetext' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $sisteoff['msg'],
            'reply_markup' => [ 'inline_keyboard' => $sisteoff['btns']],
            'parse_mode' => 'html'
        ]);
    }

    $link = 't.me/'.json_decode(bot('getMe' , []) , true)['result']['username'].'?start='.$chat_id;
    $msgconf = getMessage('infoAfiliados');
    $msgconfconvite = getMessage('conviteAfiliados');

    $infosystem = $conf['afiliados'];

    $txt = strtr($msgconf['msg'] , [
        '{nome}' => strip_tags($message['from']['first_name']),
        '{id}' => $chat_id,
        '{valorindicacao}' => (!empty($infosystem['valorindicacao'])) ? $infosystem['valorindicacao']: 0,
        '{valorindicado}' => $infosystem['valorindicado'] ?? 0,
        '{valorminimo}' => $infosystem['valorminimo'] ?? 0,
        '{valorsaldo}' => $infosystem['valorsaldo'] ?? 0,
        '{valorbonus}' => $infosystem['valorsaldo'] ?? 0,
        '{link}' => $link,
    ]);

    $convite = $msgconfconvite['msg'];
    $convite = str_replace('{link}', $link , $convite);


    $btns = $msgconf['btns'];
    foreach ($btns as $a => $b){
        foreach ($b as $c => $btn){
            if ($btn['role'] == 'Compatilhalink'){
                $btns[$a][$c]['url'] = str_replace('{userid}' , urlencode($convite) , $btns[$a][$c]['url']);
            }
        }
    }
    return bot('editmessagetext' , [
        'chat_id' => $chat_id,
        'message_id' => $message['message_id'],
        'text' => $txt,
        'reply_markup' => ['inline_keyboard' => $btns],
        'parse_mode' => $msgconf['format']
    ]);
}

/**
 * troca os pontos por saldo
 * @param $message array of telegram
 * */
function trocapontos_af(array $message){
    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $btns = [];
    $infor = getInfoUser($chat_id);

    $min = $conf['afiliados']['valorminimo'];
    $saldo = 0;
    $pontos = $infor['pontos_af'];

    if ($infor['pontos_af'] >= $min){
        while (true){
            if ($pontos < $min){
                break;
            }else{
                $saldo += $conf['afiliados']['valorsaldo'];
                $pontos = $pontos - $min;
            }
        }
    }

    $confmsg = getMessage('templateTrocaPontos');

    $text = strtr($confmsg['msg'],[
        '{saldo}' => $saldo,
        '{pontos}' => $infor['pontos_af'],
        '{minimo}' => $min
    ]);

    $menu = [
        'inline_keyboard' => [
            [['text' => getBtn('btntrocapontos')['text'] , 'callback_data' => 'trocapontos']], [['text' => getBtn('btnvolta')['text'] , 'callback_data' => 'afiliados']]
        ]
    ];

    bot('editMessageText', [
        'chat_id' => $chat_id,
        'text' => $text,
        'message_id' => $message['message_id'],
        'parse_mode' => $confmsg['format'],
        'reply_markup' => $menu
    ]);
}

/**
 * Troca os pontos do sistema de afiliados
 * @param $message array array de informacoes do telegram
 */
function trocapontos(array $message , array $query){
    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $infor = getInfoUser($chat_id);

    $min = $conf['afiliados']['valorminimo'];
    $saldo = 0;
    $pontos = $infor['pontos_af'];
    $pontosTrocado = 0;
    if ($infor['pontos_af'] >= $min){
        while (true){
            if ($pontos < $min){
                break;
            }else{
                $saldo += $conf['afiliados']['valorsaldo'];
                $pontos = $pontos - $min;
                $pontosTrocado += $min;
            }
        }
    }

    if ($saldo == 0){
        return bot('answerCallbackQuery' , ['callback_query_id' => $query['id'] , 'text' => 'Você não possui pontos suficientes para troca por saldo !' , 'show_alert' => true , '']);
    }

    $confmsg = getMessage('pontostrocados');

    $text = strtr($confmsg['msg'],[
        '{saldo}' => $saldo,
        '{pontos}' => $pontosTrocado
    ]);

    addasalo($chat_id , $saldo);
    $con = getConnection();
    $rem = $con->prepare("update usuarios set pontos_af = :pontos where chat_id = :id");
    $rem->execute([':pontos' => $pontos , ':id' => $chat_id]);

    bot('editMessageText', [
        'chat_id' => $chat_id,
        'text' => $text,
        'message_id' => $message['message_id'],
        'parse_mode' => $confmsg['format'],
        'reply_markup' => ['inline_keyboard' => $confmsg['btns']]
    ]);

    foreach ($conf['chats'] as $chat_not){
        bot('sendMessage' , [
            'chat_id' => $chat_not ,
            'text' => "♻ O usuario <a href='tg://user?id={$chat_id}'>{$infor['nome']}</a> - $chat_id\n\n💵 Acaba de troca {$pontosTrocado} pontos e recebeu {$saldo} de saldo !\n\n📅 Data: ".date('d/m/Y H:i:s'),
            'parse_mode' => 'html'
        ]);
    }
    return true;
}
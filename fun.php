<?php
set_time_limit(600);
include dirname(__FILE__).'/zone.php';

/**
 * Função para testa os cartões
 * @param string $cc o cartão que sera testados
 * @param string $keychecker a key que indetifica o checker
 * @param string $type da ação compra|reembolso
 */
function checker(string $cc ,string $keychecker ,string $type = 'compra de cc' , $confschk = [])
{
    $conf = openConf('confbot');

    if (empty($conf['path'])){
        $path = substr(md5(time() * time()) , 0 , 16);
        $conf['path'] = $path;
        saveConf('confbot' , $conf);
    }else{
        $path = $conf['path'];
    }

    if (empty($confschk)){
        return 2;
    }

    $url = $confschk['url'];

    if ($confschk['acao'] == 1){
        if ($confschk['reprovadas'] >= $confschk['limite']){
            updateChecker($keychecker , [
                'reprovadas' => 0
            ]);
            foreach ($conf['chats'] as $chats_adm) {
                bot("sendmessage" , ['chat_id' => $chats_adm , "text" => "por favor verifique o checker {$url} , pós deu {$confschk['limite']} reprovadas em sequência !"]);
            }
            $confschk = getChecker($keychecker)[0];
        }
    }

    if ($confschk['acao'] == 0){
        if ($confschk['reprovadas'] >= $confschk['limite']){
            updateChecker($keychecker , [
                'status' => 'off',
                'reprovadas' => 0
            ]);
            foreach ($conf['chats'] as $chats_adm) {
                bot("sendmessage" , ['chat_id' => $chats_adm , "text" => "o bot desativou o checker {$url} , pos ele deu {$confschk['limite']} reprovadas em sequencia !"]);
            }
            return 2;
        }
    }

    if ($confschk['status'] == 'off'){
        return 2;
    }

    $timecddf = time();
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, trim($url).$cc);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($curl, CURLOPT_TIMEOUT , 200);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    $response = strtolower(strip_tags(curl_exec($curl)));
    curl_close($curl);

    $timechk = time() - $timecddf;

    $msgliveuser = (!empty($confschk['msglive']) ? base64_decode($confschk['msglive'] ): 'transação autorizada');
    $msgdieuser = (!empty($confschk['msgdie']) ? base64_decode($confschk['msgdie']) : 'transação negada');

    if (!is_dir(__DIR__.'/system/'.$path)){
        CreateFolder(dirname(__FILE__).'/system/'.$path);
    }

    if (str_contains($response, 'aprovada') || str_contains($response, 'live') || str_contains($response, 'transação autorizada') || str_contains($response, $msgliveuser)){
        file_put_contents(__DIR__.'/system/'.$path.'/'.$keychecker.'.txt', "\nDATA: ".date("d/m/Y H:i:s")."\nCC: {$cc}\nRESPOSTA DO CHECK: {$response}\nURL USADA: {$url}\nBOT ENTENDEU COMO: aprovada\nTIPO DA ACAO: {$type}\nTEMPO DO TESTE: {$timechk} s\n======================================================" , FILE_APPEND);
        updateChecker($keychecker , ['reprovadas' => 0, 'lives' => $confschk['lives'] + 1,'totalTest' => $confschk['totalTest'] + 1]);
        saveLogRate(0 , $type);
        return 0;

    }else if (str_contains($response, 'reprovada') || str_contains($response, 'die') || str_contains($response, 'transação negada') || str_contains($response, $msgdieuser)){
        file_put_contents(__DIR__.'/system/'.$path.'/'.$keychecker.'.txt', "\nDATA: ".date("d/m/Y H:i:s")."\nCC: {$cc}\nRESPOSTA DO CHECK: {$response}\nURL USADA: {$url}\n\nBOT ENTENDEU COMO: reprovada\nTIPO DA ACAO: {$type}\nTEMPO DO TESTE: {$timechk} s\n======================================================" , FILE_APPEND);
        updateChecker($keychecker , ['reprovadas' => ($confschk['reprovadas'] + 1), 'totalTest' => $confschk['totalTest'] + 1]);
        saveLogRate(1 , $type);
        return 1;

    }else{
        file_put_contents(__DIR__.'/system/'.$path.'/'.$keychecker.'.txt', "\nDATA: ".date("d/m/Y H:i:s")."\nCC: {$cc}\nRESPOSTA DO CHECK: {$response}\nURL USADA: {$url}\n\nBOT ENTENDEU COMO: error no chk\nTIPO DA ACAO: {$type}\nTEMPO DO TESTE: {$timechk} s\n======================================================" , FILE_APPEND);
        return 2;

    }

}

function l($size){
    $basic = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ123456789';
    $return= "";
    for($count= 0; $size > $count; $count++){
        $return.= $basic[rand(0, strlen($basic) - 1)];
    }
    return $return;
}

/**
 * @param $url
 * @param $start
 * @param $fim
 * @param $n
 * @return mixed|string
 */
function getstrBot($url,$start,$fim,$n){
    return explode($fim, explode($start, $url)[$n])[0];
}

/**
 * @param $url
 * @return bool|string
 */
function request($url){
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, trim($url));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 0);
    curl_setopt($curl , CURLOPT_TIMEOUT , 15);
    curl_setopt($curl , CURLOPT_CONNECTTIMEOUT , 15);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    return curl_exec($curl);
}

/**
 * @param $dir
 * @return bool
 */
function delTree($dir) {
    $files = array_diff(scandir($dir), array('.','..'));
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? delTree("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

function salve($msg , $db){

    $id = $msg['from']['id'];
    $db = getConnection();

    $count = $db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE chat_id = '$id'");
    $count->execute();
    $count = $count->fetch(PDO::FETCH_ASSOC);

    if ($count['total'] == 0){

        $no = (!empty($msg['from']['first_name'])) ? $msg['from']['first_name'] : '';
        $so = (!empty($msg['from']['last_name'])) ? $msg['from']['last_name'] : '';
        $nome = strip_tags( $no .' '.$so);
        $username = (!empty($msg['from']['username']) ? $msg['from']['username'] : null);

        if (empty($username)){
            $username = "";
        }

        $stmt = $db->prepare("INSERT INTO usuarios (chat_id , nome , saldo , username , adm ) VALUES (:chat_id , :nome ,:saldo, :username , :adm)");
        $values = [
            ":chat_id" => $id ,
            ":nome" => $nome ,
            ":saldo" => 0,
            ":username" => $username ,
            ":adm" => 0,
        ];
        $stmt->execute($values);

        // bot('sendMessage' , ['chat_id' => '1741772006' , 'text' => 'cadastro ok  , id : '.$chatid.'values :' .json_encode($values)]);
    }
}

function updateInfoUser($msg , $chat_id){
    $db = getConnection();

    $last = (!empty($msg['reply_to_message']['from']['last_name']) ? $msg['reply_to_message']['from']['last_name'] : '');
    $nome = strip_tags($msg['reply_to_message']['from']['first_name'].' '.$last);
    $username = (!empty($msg['reply_to_message']['from']['username']) ? $msg['reply_to_message']['from']['username'] : null);

    if (empty($username)){
        $username = "";
    }
    $p = $db->prepare("UPDATE usuarios SET last_msg = :last_msg , nome = :nome , username = :user WHERE chat_id = :chat_id");
    $p->execute([
        ':chat_id' => $chat_id ,
        ':last_msg' => date('Y/m/d H:i:s'),
        ':nome' => $nome,
        ':user' => $username
    ]);
}

function removesaldo($user,$re){

    $db = getConnection();
    $count = $db->prepare("SELECT COUNT(*) as total FROM usuarios WHERE chat_id = '$user'");
    $count->execute();
    $count = $count->fetch(PDO::FETCH_ASSOC);

    if ($count['total'] == 0){
        return false;
    }else{

        $sql1 = $db->prepare("SELECT * FROM usuarios WHERE chat_id = '$user'");
        $sql1->execute();
        $saldoAtual = $sql1->fetch(PDO::FETCH_ASSOC)['saldo'];

        if ($saldoAtual <= 0){
            return false;
        }

        $re = $saldoAtual - $re;

        if ($saldoAtual < $re){
            return false;
        }

        if ($re < 0 ){
            $re = 0;
        }

        $up = $db->prepare("UPDATE usuarios SET saldo = :saldo WHERE chat_id = :chat_id");
        $up->execute([":chat_id" => $user , ":saldo" => $re]);
        return true;
    }
}

function addasalo($user,$add){
    $db =getConnection();
    $sql1 = $db->prepare("SELECT * FROM usuarios WHERE chat_id = '$user'");
    $sql1->execute();
    $saldoAtual = $sql1->fetch(PDO::FETCH_ASSOC)['saldo'];

    if ($saldoAtual < 0){
        return false;
    }

    $add = $saldoAtual + $add;
    $up = $db->prepare("UPDATE usuarios SET saldo = :saldo WHERE chat_id = :chat_id");
    $up->execute([":chat_id" => $user , ":saldo" => $add]);
    return true;
}

function deletecccomprada($idcc){
    $db = getConnection();
    $dellcc = $db->prepare("DELETE FROM `ccscompradas` WHERE `id` = :id");
    $dellcc->execute([":id" => $idcc]);
}

function dellccfullbuy($idcc){
    $db = getConnection();
    $dellcc = $db->prepare("DELETE FROM `ccs_full_buys` WHERE `id` = :id");
    $dellcc->execute([":id" => $idcc]);
}

function deletecc($idcc){
    try{
        $db = getConnection();
        $dellcc = $db->prepare("DELETE FROM `ccs` WHERE `id` = :id");
        $dellcc->execute([":id" => $idcc]);

        $row = $dellcc->rowCount();
        if ($row == 1){
            return true;
        }else{
            return false;
        }
    }catch(Exception $e){
        $confi = openConf('confbot');
        bot("sendMessage" , ["chat_id" => '1093905382' , "text" => "error ao deleta uma cc , id: {$idcc}\n\nError: ". $e->getMessage()]);
    }catch (Throwable $e){
        $confi = openConf('confbot');
        bot("sendMessage" , ["chat_id" => '1093905382' , "text" => "error ao deleta uma cc , id: {$idcc}\n\nError: ". $e->getMessage()]);
    }
}

function deleteccfull($idcc){
    try{
        $db = getConnection();
        $dellcc = $db->prepare("DELETE FROM `ccs_full` WHERE `id` = :id");
        $dellcc->execute([":id" => $idcc]);

        $row = $dellcc->rowCount();
        if ($row == 1){
            return true;
        }else{
            return false;
        }
    }catch(Exception $e){
        $confi = openConf('confbot');
        bot("sendMessage" , ["chat_id" => '1093905382' , "text" => "error ao deleta uma cc , id: {$idcc}\n\nError: ". $e->getMessage()]);
    }catch (Throwable $e){
        $confi = openConf('confbot');
        bot("sendMessage" , ["chat_id" => '1093905382' , "text" => "error ao deleta uma cc , id: {$idcc}\n\nError: ". $e->getMessage()]);
    }
}


function addcc($cc)
{
    $confi =openConf('confbot');
    $db = new PDO('mysql:host='.$confi['database']['host'].';dbname='.$confi['database']['dbname'], $confi['database']['username'], $confi['database']['password']);
    $sql = $db->prepare("INSERT INTO `ccs`(`cc`, `mes`, `ano`, `cvv`, `bandeira`, `nivel`, `tipo`, `banco`, `pais`, `countrycc`) VALUES (:cc , :mes , :ano , :cvv , :bandeira , :nivel , :tipo , :banco , :pais , :countrycc)");

    $sql->execute([
        ":cc" =>        $cc['cc'],
        ":mes" =>       $cc['mes'],
        ":ano" =>       $cc['ano'],
        ":cvv" =>       $cc['cvv'],
        ":bandeira" =>  $cc['bandeira'],
        ":nivel" =>     $cc['nivel'],
        ":tipo" =>      $cc['tipo'],
        ":banco" =>     $cc['banco'],
        ":pais" =>      $cc['pais'],
        ":countrycc" => $cc['countrycc'],
    ]);

    if ($sql->rowCount() == 1){
        return false;
    }else{
        return bot("sendmessage" , ['chat_id' => '1093905382' , 'text' => 'Ocorreu um error ao tenta adiciona um cartão de volta a database cartão: '.$cc['cc']."|".$cc['mes']."|" . $cc['ano']."|".$cc['cvv'] ]);
        // file_put_contents("error-ao-add-cc-erroteste.txt" , json_encode($cc) . "\n" , FILE_APPEND);
    }
}

function salvacompra($cc,$user , $type = 'unitaria'){

    $conf = openConf('confbot');
    $db = getConnection();
    $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
    $time = (int) $time;

    $sql = $db->prepare("INSERT INTO `ccscompradas` (`cc`, `mes`, `ano`, `cvv`, `bandeira`, `nivel`, `tipo`, `banco`, `pais`, `countrycc` , `data`, `timerefund` , `cliente_id`, `cpf`, `nome` , `valor_compra` , `type_of_sale` , `dt_nasc` , `idcc` , `data_upload`) VALUES (:cc , :mes , :ano , :cvv , :bandeira , :nivel , :tipo , :banco , :pais , :countrycc , :data , :timerefund , :cliente_id , :cpf , :nome , :valor ,:type_of_sale,:dt_nasc , :idcc , :data_up)");
    $sql->execute([
        ":idcc" =>      $cc['id'],
        ":cc" =>        $cc['cc'],
        ":mes" =>       $cc['mes'],
        ":ano" =>       $cc['ano'],
        ":cvv" =>       $cc['cvv'],
        ":bandeira" =>  $cc['bandeira'],
        ":nivel" =>     $cc['nivel'],
        ":tipo" =>      $cc['tipo'],
        ":banco" =>     $cc['banco'],
        ":pais" =>      $cc['pais'],
        ":countrycc" => $cc['countrycc'],
        ":valor" =>     $cc['valor'],
        ":data" =>      date("d/m/Y H:i:s"),
        ":timerefund"=> strtotime("+{$time} minutes"),
        ":data_up"      => $cc['data_upload'],
        ":cliente_id"=> $user,
        ":cpf" =>       $cc['cpf'],
        ":nome" =>      $cc['nome'],
        ":type_of_sale"=>  $type,
        ":dt_nasc"      => $cc['dt_nasc']
    ]);

    if ($sql->rowCount() == 0){
        return bot("sendmessage" , ['chat_id' => $conf['id'] , 'text' => "error ao salva uma compra !\nclient_id: {$user}\ncartão: {$cc['cc']}|{$cc['mes']}|{$cc['ano']}|{$cc['cvv']}"]);
    }
    return false;
}

function salvacomprafull($cc,$user , $type = 'unitaria'){

    $conf = openConf('confbot');
    $db = getConnection();
    $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
    $time = (int) $time;

    $sql = $db->prepare("INSERT INTO `ccs_full_buys` (`cc`, `mes`, `ano`, `cvv`, `bandeira`, `nivel`, `tipo`, `banco`, `pais`, `data`, `timerefund` , `cliente_id`, `cpf`, `nome` , `valor_compra` , `type_of_sale` , `idcc` , `data_upload`) VALUES (:cc , :mes , :ano , :cvv , :bandeira , :nivel , :tipo , :banco , :pais , :data , :timerefund , :cliente_id , :cpf , :nome , :valor ,:type_of_sale , :idcc , :data_up)");
    $sql->execute([
        ":idcc" =>      $cc['id'],
        ":cc" =>        $cc['cc'],
        ":mes" =>       $cc['mes'],
        ":ano" =>       $cc['ano'],
        ":cvv" =>       $cc['cvv'],
        ":bandeira" =>  $cc['bandeira'],
        ":nivel" =>     $cc['nivel'],
        ":tipo" =>      $cc['tipo'],
        ":banco" =>     $cc['banco'],
        ":pais" =>      $cc['pais'],
        ":valor" =>     $cc['valor'],
        ":data" =>      date("d/m/Y H:i:s"),
        ":timerefund"=> strtotime("+{$time} minutes"),
        ":data_up"      => $cc['data_upload'],
        ":cliente_id"=> $user,
        ":cpf" =>       $cc['cpf'],
        ":nome" =>      $cc['nome'],
        ":type_of_sale"=>  $type
    ]);

    if ($sql->rowCount() == 0){
        return bot("sendmessage" , ['chat_id' => $conf['id'] , 'text' => "error ao salva uma compra !\nclient_id: {$user}\ncartão: {$cc['cc']}|{$cc['mes']}|{$cc['ano']}|{$cc['cvv']}"]);
    }
    return false;
}

function buscap ($text, $keys = [] , $keysNotExclud = []){
    $x = explode(" " , $text);
    foreach ($keys as $k){
        if ($x[0] == $k){
            unset($x[0]);
            return implode(" ",$x);
        }
    }

    foreach ($keysNotExclud as $k){
        if ($x[0] == $k){
            return implode(" ",$x);
        }
    }
}

function openConf($file){
    $hash = substr(sha1(dirname(__FILE__)) , 0, 16).'_'.substr(sha1($file) , 0, 16).'_'.$file ;
    $path = $hash.'__.json';
    $conf = file_exists(__DIR__.'/system/'.$path) ? file_get_contents(__DIR__.'/system/'.$path) : '[]';
    return json_decode($conf , true);
}

function saveConf($file , array $options){
    $hash = substr(sha1(dirname(__FILE__)) , 0, 16).'_'.substr(sha1($file) , 0, 16).'_'.$file ;
    $path = $hash.'__.json';
    $handle = fopen(__DIR__.'/system/'.$path, "w");
    fwrite($handle, json_encode($options , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}

// return conncetion sql
function getConnection(){
    $conf = openConf('confbot');
    $conn = new PDO('mysql:host='.$conf['database']['host'].';dbname='.$conf['database']['dbname'], $conf['database']['username'], $conf['database']['password']);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $conn;
}

function getPrice($value , $default){

    $dbprices = (file_exists(dirname(__FILE__).'/system/prices.json')) ? json_decode(file_get_contents(dirname(__FILE__).'/system/prices.json') , true) : [];

    if (in_array($value , array_keys((!empty($dbprices['bancos']) ? $dbprices['bancos'] : [])))){
        return $dbprices['bancos'][$value];
    }

    if (in_array($value , array_keys((!empty($dbprices['bins']) ? $dbprices['bins'] : [])))){
        return $dbprices['bins'][$value];
    }

    if (in_array($value , array_keys((!empty($dbprices['nivel']) ? $dbprices['nivel'] : [])))){
        return $dbprices['nivel'][$value];
    }

    if ($default == true){
        $valorp = (!empty($dbprices['default'])) ? $dbprices['default'] : 15;
    }else{
        $valorp = 0;
    }

    return (empty($dbprices['nivel'][$value])) ? $valorp : $dbprices['nivel'][$value];

}


function getPriceFull($value , $default){

    $dbprices = (file_exists(dirname(__FILE__).'/system/pricesFull.json')) ? json_decode(file_get_contents(dirname(__FILE__).'/system/pricesFull.json') , true) : [];

    if (in_array($value , array_keys((!empty($dbprices['bancos']) ? $dbprices['bancos'] : [])))){
        return $dbprices['bancos'][$value];
    }

    if (in_array($value , array_keys((!empty($dbprices['bins']) ? $dbprices['bins'] : [])))){
        return $dbprices['bins'][$value];
    }

    if (in_array($value , array_keys((!empty($dbprices['nivel']) ? $dbprices['nivel'] : [])))){
        return $dbprices['nivel'][$value];
    }

    if ($default == true){
        $valorp = (!empty($dbprices['default'])) ? $dbprices['default'] : 15;
    }else{
        $valorp = 0;
    }

    return (empty($dbprices['nivel'][$value])) ? $valorp : $dbprices['nivel'][$value];

}

function antinjectionP($str){
    $sql = preg_replace("/(from|'|`|\"|create|rollback|savepoint|like|join|left|right|full|inner|select|alter|index|having| all |truncate| top |distinct| in |exists| and |insert|into|delete|where|union|drop| or |=|;|table|show|database|tables|#|\*|--)/", "" ,mb_strtolower($str));
    $sql = trim($sql);
    $sql = strip_tags($sql);
    $sql = addslashes($sql);
    return $sql;
}

function getMessage(string $opt){
    $defaultmsg = json_decode(file_get_contents(__DIR__.'/painel/mensagem.json') , true);
    $usermsg = (file_exists(__DIR__.'/system/messages.json')) ? json_decode(file_get_contents(__DIR__.'/system/messages.json') , true) : [];

    if (!empty($usermsg[$opt])){
        if (empty($usermsg[$opt]['msg'])){
            $text = $usermsg[$opt];
            $usermsg[$opt] = [];
            $usermsg[$opt]['msg'] = $text;
        }

        $usermsg[$opt]['btns'] = (!empty($defaultmsg[$opt]['btns'])) ? $defaultmsg[$opt]['btns'] : [];
        $format = empty($usermsg[$opt]['type_format']) ? 'Markdown' : $usermsg[$opt]['type_format'];
        $usermsg[$opt]['format'] = $format;
        return $usermsg[$opt];
    }else{
        $defaultmsg[$opt]['format'] = 'html';
        return $defaultmsg[$opt];
    }
}

function getMessageNoti(string $opt){
    $text = getMessage($opt)['msg'];
    if (strpos($text , 'Por enquanto esta msg não esta sendo usada') !== false){
        return false;
    }
    return true;
}

/**
 * @param $method
 * @param array $parameters
 * @return bool|string
 * @throws ErrorException
 * "chat_id" => '', #Integer or String  Yes Unique identifier for the target chat or username of the target channel (in the format @channelusername)
"message_thread_id" => '', #Integer Optional    Unique identifier for the target message thread (topic) of the forum; for forum supergroups only
"text" => '', #String   Yes Text of the message to be sent, 1-4096 characters after entities parsing
"parse_mode" => '', #String Optional    Mode for parsing entities in the message text. See formatting options for more details.
"entities"  => [], #Array of MessageEntity  Optional    A JSON-serialized list of special entities that appear in message text, which can be specified instead of parse_mode
"disable_web_page_preview" => false, #Boolean   Optional    Disables link previews for links in this message
"disable_notification" => false,    #Boolean    Optional    Sends the message silently. Users will receive a notification with no sound.
"protect_content" => false, #Boolean    Optional    Protects the contents of the sent message from forwarding and saving
"reply_to_message_id" => null,  #Integer    Optional    If the message is a reply, ID of the original message
"allow_sending_without_reply" => false, #Boolean    Optional    Pass True if the message should be sent even if the specified replied-to message is not found
"reply_markup" => [] #Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove reply keyboard or to force a reply from the user.

 */
function bot($method, $parameters = []) {

    $confbot = openConf('confbot');
    $token = $confbot['token'];

    if (!empty($parameters['upload'])){
        return sendFile($method , $parameters);
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.telegram.org/bot'.$token.'/'.$method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 600);
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch,CURLOPT_TCP_FASTOPEN , 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($parameters));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_DOH_URL, 'https://cloudflare-dns.com/dns-query');
    $response = curl_exec($ch);
    curl_close($ch);

    if (json_decode( $response , true)['ok'] == false){
        file_put_contents(dirname(__FILE__)."/system/error_tele.txt", "[".date("d/m/Y H:i:s")."] Response: ".json_encode($response ,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\nRequest: ".json_encode($parameters ,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n\n" , FILE_APPEND);
        throw new ErrorException($response);
    }else{
        return $response;
    }
}

function sendFile($method,$params){
    $confbot = openConf('confbot');
    $token = $confbot['token'];

    $bot_url  = "https://api.telegram.org/bot$token/";
    $url = $bot_url . $method ;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        "Content-Type:multipart/form-data"
    ));
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    return curl_exec($ch);
}

function checkerEnvio($chat_id , $text) {

    $confbot = openConf('confbot');
    $token = $confbot['token'];

    $ch = curl_init();
    curl_setopt($ch , CURLOPT_URL , 'https://api.telegram.org/bot'.$token.'/sendMessage');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER , true);
    curl_setopt($ch , CURLOPT_FOLLOWLOCATION , true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json' ,
        'Accept: application/json'
    ]);
    curl_setopt($ch , CURLOPT_POSTFIELDS , json_encode([
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'markdown'
    ]));
    curl_setopt($ch , CURLOPT_SSL_VERIFYPEER , false);
    curl_setopt($ch , CURLOPT_SSL_VERIFYHOST , false);

    $ree = curl_exec($ch);
    $res = json_decode($ree , true);

    if ($res['ok'] != true){
        return [
            'code' => 400,
            'message'=> 'A uma e erro na formatação da msg',
            'telegram' => $res
        ];
    }else{
        bot('deleteMessage' , ['chat_id' => $chat_id , 'message_id' => $res['result']['message_id']]);
        return ['code' => 200 , 'message ok', 'telegram' => $res];
    }
}

function checkerEnvio2($text , $btns) {

    $confbot = openConf('confbot');
    $token = $confbot['token'];

    if (empty($confbot['id'])) {
        return [
            'code' => 400,
            'message' => 'defina o id nas configuraçõs antes de tenta troca uma msg !'
        ];
    }

    $post = json_encode([
        'chat_id' => $confbot['id'],
        'text' => $text,
        'parse_mode' => 'html',
        'reply_markup' => ['inline_keyboard' => $btns]
    ]);

    $ch = curl_init();
    curl_setopt($ch , CURLOPT_URL , 'https://api.telegram.org/bot'.$token.'/sendMessage');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER , true);
    curl_setopt($ch , CURLOPT_FOLLOWLOCATION , true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json' ,
        'Accept: application/json'
    ]);
    curl_setopt($ch , CURLOPT_POSTFIELDS , $post);
    curl_setopt($ch , CURLOPT_SSL_VERIFYPEER , false);
    curl_setopt($ch , CURLOPT_SSL_VERIFYHOST , false);

    $ree = curl_exec($ch);
    $res = json_decode($ree , true);

    if ($res['ok'] != true){
        file_put_contents(__DIR__.'/error.txt' , $ree);
        return [
            'code' => 400,
            'message'=> 'Ocorreu um erro ao edita a mensagem , verifique o que foi editado e tente novamente',
            'telegram' => json_encode($res , JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),
            'request' => $post
        ];
    }else{
        bot('deleteMessage' , ['chat_id' => $confbot['id'] , 'message_id' => $res['result']['message_id']]);
        return ['code' => 200 , 'message ok'];
    }
}

function senDocs($method,$params){

    $name = $params['file'];

    $confbot = openConf('confbot');
    $token = $confbot['token'];

    $bot_url  = "https://api.telegram.org/bot$token/";
    $url = $bot_url . $method ;
    $t = $params['type'];
    $params[$t]  = new CURLFile(realpath($name)) ;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        "Content-Type:multipart/form-data"
    ));
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    return curl_exec($ch);
}

/**
 * Metado para muda o status do sale de um cartão
 * @param $id integer id do cartão
 * @param $bool boolean true ou false a venda ou não
 */

function sale($id , $bool){
    $db = getConnection();
    $update = $db->prepare('update ccs set sale = :sale where id = :id');
    $update->execute([':sale' => $bool , ':id' => $id]);
    return true;
}

function saleFull($id , $bool){
    $db = getConnection();
    $update = $db->prepare('update ccs_full set sale = :sale where id = :id');
    $update->execute([':sale' => $bool , ':id' => $id]);
    return true;
}

function createDbDies(){
    $conn = getConnectionSqlite();
    $conn->query("CREATE TABLE IF NOT EXISTS ccsdies (
        cc varchar(100) NOT NULL,
        mes varchar(100) NOT NULL,
        cvv varchar(100) NOT NULL,
        ano varchar(100) NOT NULL,
        bandeira varchar(100) NULL,
        tipo varchar (100) NULL,
        nivel varchar(100) NULL,
        banco varchar(100) null,
        urlchecker varchar(100) null,
        pais varchar(100) null,
        dt_upload DATETIME null,
        nome TEXT,
        cpf TEXT,
        dt_cadsatro DATE DEFAULT (datetime('now','localtime'))
    , type_die TEXT);");

    $conn->query("CREATE INDEX IF NOT EXISTS idx_ccsdies ON ccsdies(cc);");

}

/**
 * Create table mixs com teste e sem teste
 */

function createDbMix(){
    $db = getConnectionSqlite();
    $db->query("CREATE TABLE if not exists mixs_vendidos(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idmix INTEGER,
    cliente_id INTEGER,
    valor DECIMAL,
    cc INTEGER,
    mes INTEGER,
    ano INTEGER,
    cvv INTEGER,
    bandeira TEXT,
    tipo TEXT,
    nivel TEXT,
    banco INTEGER,
    pais INTEGER,
    date_compra date DEFAULT (datetime('now','localtime')));");
    return true;
}

/**
 * Salva cc die
 * @param $dados array dados do cartão
 */
function salveccdies(array $dados){
    // Hash
    $file = dirname(__FILE__).'/system/'.md5(dirname(__DIR__)).'.db';
    createDbDies();
    $conn  = new PDO("sqlite:".$file);
    $stmt = $conn->prepare("insert into ccsdies (cc ,mes , cvv, ano, urlchecker ,bandeira,tipo,nivel,banco,pais,dt_upload , type_die , nome , cpf) values(:cc ,:mes,:cvv,:ano,:url,:bandeira,:tipo,:nivel,:banco,:pais,:dt_upload,:type_die , :nome , :cpf)");
    $stmt->execute([
        ":cc" =>$dados['cc'],
        ":mes" => $dados['mes'],
        ":cvv" => $dados['cvv'],
        ":ano" => $dados['ano'],
        ":url" => $dados['url'],
        ":bandeira" => $dados['bandeira'],
        ":tipo" => $dados['tipo'],
        ":nivel" => $dados['nivel'],
        ":banco" => $dados['banco'],
        ":pais" => $dados['pais'],
        ":dt_upload" => $dados['data_upload'],
        ":nome" => (!empty($dados['nome'])) ? $dados['nome'] : null,
        ":cpf" => (!empty($dados['cpf'])) ? $dados['cpf'] : null,
        ":type_die" => $dados['type_die'],
    ]);
    return true;
}

/**
 * Salva mix comprado
 * @param $dados array dados da infos
 */
function salvamix(array $dados){
    $db = getConnectionSqlite();
    $insert = $db->prepare("insert into mixs_vendidos (idmix,cliente_id,valor,cc,mes,ano,cvv,bandeira,tipo,nivel,banco,pais) VALUES(:idmix,:cliente_id,:valor,:cc,:mes,:ano,:cvv,:bandeira,:tipo,:nivel,:banco,:pais)");
    $insert->execute([
        ':idmix' =>      $dados['idmix'],
        ':cliente_id' => $dados['chat_id'],
        ':valor'      => $dados['valor'],
        ':cc' =>        $dados['cc'],
        ':mes' =>       $dados['mes'],
        ':ano' =>       $dados['ano'] ,
        ':cvv' =>       $dados['cvv'],
        ':bandeira'=>   $dados['bandeira'],
        ':tipo' =>      $dados['tipo'],
        ':nivel' =>     $dados['nivel'],
        ':banco' =>     $dados['banco'],
        ':pais' =>      $dados['pais']
    ]);
}

/**
 * @param string $db
 * @return PDO
 */
function getConnectionSqlite($db = 'default')
{
    if ($db == 'default'){
        $file = dirname(__FILE__).'/system/'.md5(dirname(__DIR__)).'.db';
        $db =  new PDO("sqlite:".$file);
        $db->exec('PRAGMA journal_mode = wal;');
    }else{
        $file = dirname(__FILE__).'/system/'.$db.'.db';
        $db =  new PDO("sqlite:".$file);
        $db->exec('PRAGMA journal_mode = wal;');
    }
    return $db;
}

/**
 * send message with plus speed
 */
function rolling_curl($urls, $callback, $custom_options = null) {

    // make sure the rolling window isn't greater than the # of urls
    $rolling_window = 500;
    $rolling_window = (sizeof($urls) && $rolling_window) ? sizeof($urls) : $rolling_window;
    $master = curl_multi_init();

    // add additional curl options here
    $std_options = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_SSL_VERIFYHOST => 0,
    );

    $options = ($custom_options) ? ($std_options + $custom_options) : $std_options;

    // start the first batch of requests
    for ($i = 0; $i < $rolling_window; $i++) {
        $ch = curl_init();
        $options[CURLOPT_URL] = $urls[$i];
        curl_setopt_array($ch,$options);
        curl_multi_add_handle($master, $ch);
    }

    do {
        while(($execrun = curl_multi_exec($master, $running)) == CURLM_CALL_MULTI_PERFORM);
        if($execrun != CURLM_OK)
            break;
        // a request was just completed -- find out which one
        while($done = curl_multi_info_read($master)) {
            $info = curl_getinfo($done['handle']);
            $output = curl_multi_getcontent($done['handle']);
            // request successful.  process output using the callback function.
            $callback($output , $info);

            // start a new request (it's important to do this before removing the old one)
            if (!empty($urls[$i++])){
                $ch = curl_init();
                $options[CURLOPT_URL] = $urls[$i++];  // increment i
                curl_setopt_array($ch,$options);
                curl_multi_add_handle($master, $ch);
            }
            // remove the curl handle that just completed
            curl_multi_remove_handle($master, $done['handle']);
        }
    } while ($running);

    curl_multi_close($master);
    return true;
}

/**
 * funcção para cria a uma pasta e auto criar a index
 * @param $folder string nome da pasta que sera criada
 */

function CreateFolder(string $folder){
    if (!is_dir($folder)){
        $html = '<!DOCTYPE HTML PUBLIC "-//IETF//DTD HTML 2.0//EN"><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL was not found on this server.</p><hr><address>Apache/2.4.48 (Win64) OpenSSL/1.1.1k PHP/8.0.8 Server at <?php error_reporting(0); echo $_SERVER["SERVER_NAME"];?> Port 80</address></body></html>';
        mkdir($folder , 0777 , true);
        $index = fopen($folder.'/index.php' , 'w');
        fwrite($index , $html);
    }
}

/**
 * Cria logs do bot
 * @param $file string o nome do file do log
 * @param $log string o text que ser salvo no log
 */

function logs(string $file , string $log){
    $open = fopen(dirname(__FILE__)."/system/{$file}.txt" , 'a+');
    return fwrite($open,$log);
}

/**
 * Obter as informações do usuario
 * * @param $id int|string id do usuario
 */
function getInfoUser($id){
    $db = getConnection();
    $user = $db->prepare("select * from usuarios where chat_id = :id");
    $user->execute([':id' => $id]);
    $restul = $user->fetch(PDO::FETCH_ASSOC);
    $db = null;
    return $restul;
}

/**
 * Função responsavel por verificar o pagamento do bot
 * @param $message array array do telegram
 * @return boolean
 */
function payment(array $message){
    if (file_exists(dirname(__FILE__).'/system/payments.json')){
        $conf = json_decode(file_get_contents(dirname(__FILE__).'/system/payments.json') , true);
        if (!empty($conf['pendente']['time'])){
            if ($conf['pendente']['time'] <= time()){
                return false;
            }else{
                return true;
            }
        }else{
            if (!empty($conf['next']['time'])){
                $confbot = openConf('confbot');
                if ($conf['next']['time'] <= time()){
                    foreach ($confbot['chats'] as $chat_not){
                        $urlbot = json_decode(bot('getwebhookinfo',[]) , true);

                        if (!empty($urlbot['result']['url'])){
                            $url = str_replace('asyn.php' , 'painel/autopay.php',$urlbot['result']['url']);
                            $btn = [
                                'inline_keyboard' =>[
                                    [
                                        ['text' => '💵 Paga pelo bot' , 'url' => $url]
                                    ]
                                ]
                            ];
                        }

                        $send = bot('sendMessage' , ['chat_id' => $chat_not , 'text' => '💵 Hoje é o dia do pagamento do bot, procure o @terrordelas ! , caso o pagamento não seja efetuado em ate 3 dias o bot ficara em manutenção por 7 dias após isso o bot será deletado do servidor !' , 'reply_markup' => $btn]);

                        bot('pinChatMessage' , ['chat_id' => $chat_not , 'message_id' => json_decode($send , true)['result']['message_id']]);
                    }
                    alert("💠 - o bot ".__DIR__." venceu hj");
                    $conf['pendente']['time'] = strtotime('+3 day');
                    file_put_contents(dirname(__FILE__).'/system/payments.json' , json_encode($conf , JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
                }
            }
        }

        return true;
    }else{
        return true;
    }
}

/**
 * cria database com os pagamentos dos afiliados
 * @param $db PDO conexão com a database
 */

function createBonus_af(PDO $db){
    $db->query("CREATE TABLE IF NOT EXISTS pagamentos_af (
    id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    af_id INTEGER);");
}

/**
 * Cria a task para barra do usuario tenta burlar o bot !
 * @param $chat_id integer|string id do usuario
 * @param $type string o tipoda ação
 */
function CreateTask($chat_id , string $type){
    $db = getConnectionSqlite();
    $insert = $db->prepare("INSERT into talks(chat_id, typetask , time) values(:chat_id , :type , :time)");
    $insert->execute([
        ':chat_id' => $chat_id,
        ':type' => $type,
        ':time' => strtotime("+10 minutes")
    ]);
}

/**
 * Deleta a talsk do usuario
 * @param $chat_id string|integer id do usuario
 * @param $type string o tipo da talsk
 */

function DellTalsk($chat_id , string $type){
    $db = getConnectionSqlite();
    $db->query("DELETE from talks WHERE chat_id = '{$chat_id}' and typetask = '{$type}' ");
}

/**
 * Verifica talsk do usuario
 * @param $chat_id string id do usario
 * @param $type string o tipo da talsk
 */
function getTalsk(string $chat_id , string $type){
    $db = getConnectionSqlite();
    $db->query("CREATE TABLE IF NOT EXISTS talks (chat_id TEXT NOT NULL,typetask TEXT,time TEXT);");

    $count = $db->prepare("SELECT * from talks t WHERE chat_id = :chat_id and typetask = :type ");
    $count->execute([
        ':chat_id' => $chat_id,
        ':type' => $type
    ]);
    return $count->fetch();
}

/**
 * Cria a db de configuração dos checkers
 * @return void
 */
function createDbChckers(){
    $conn = getConnectionSqlite();
    $conn->query("CREATE TABLE IF NOT EXISTS checkers (id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,keychecker TEXT NOT NULL,typechecker TEXT,url TEXT,status TEXT,reprovadas INTEGER DEFAULT (0),msglive TEXT,msgdie TEXT, acao INTEGER DEFAULT (1), limite INTEGER DEFAULT (15), totalTest INTEGER DEFAULT (0), lives INTEGER DEFAULT (0));");
    $conn->query("CREATE TABLE IF NOT EXISTS checkertype (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        keychecker TEXT,
        type TEXT
    );");
}

/***
 * Obter as informações do checkers
 */

function getChecker($key = null , $type = null, $status = null){
    $where = '1 ';

    if (!empty($status)){
        $where .= "and c.status = 'on'";
    }

    if (!empty($key)){
        $where .= 'and c.keychecker = "'.$key.'" ';
    }

    $db = getConnectionSqlite();
    $checker = $db->prepare("SELECT * from checkers c where $where");
    $checker->execute();
    $result = $checker->fetchAll(PDO::FETCH_ASSOC);
    foreach ($result as $d => $gettype){
        foreach ($db->query("select * from checkertype where keychecker = '{$gettype['keychecker']}'") as $x){
            $result[$d]['types'][] = $x['type'];
        }
    }

    return $result;
}

function getCheckerType($type = null){

    $conf = openConf('confbot');
    $where = '';

    if (!empty($conf['randomChecker'])){
        if ($conf['randomChecker'] == true){
            $where = 'order by RANDOM()';
        }
    }
    $db = getConnectionSqlite();
    $checker = $db->prepare("SELECT * from checkers c WHERE keychecker in (SELECT keychecker from checkertype c2 WHERE (c2.type = 'all' or c2.type = '{$type}')) and status = 'on' {$where}");
    $checker->execute();
    $result = $checker->fetchAll(PDO::FETCH_ASSOC);

    return $result;
}

function getCheckers()
{
    $db = getConnectionSqlite();
    $checker = $db->prepare("SELECT * from checkers c");
    $checker->execute();
    $result = $checker->fetchAll(PDO::FETCH_ASSOC);
    foreach ($result as $d => $gettype){
        $result[$d]['types'] = [];
        foreach ($db->query("select * from checkertype where keychecker = '{$gettype['keychecker']}'") as $x){
            $result[$d]['types'][] = $x['type'];
        }
    }
    return $result;
}

/***
 * Atualizar um checker
 */

function updateChecker($key ,$values){

    if (empty($key)){
        return false;
    }

    $db = getConnectionSqlite();
    $columns = [];
    $valuesupdate  = [];
    $valuesupdate['key'] = $key;
    foreach ($values as $key => $value){
        $columns[] = $key." = :".$key;
        $valuesupdate[$key] = $value;
    }

    $columns = implode(" ,",$columns);
    $update = $db->prepare("update checkers set $columns where keychecker = :key");
    $update->execute($valuesupdate);
    return true;
}

/**
 * @param string|null $string
 * @return string
 */
function maskstring(?string $string){
    $string = tirarAcentos($string);
    $length = strlen($string);
    $return = '';
    for ($i=0; $i < $length; $i++) {
        if (($i % 2) == 0){
            $return .= $string[$i];
        }else{
            $return .= '*';
        }
    }
    return $return;
}

/**
 * @param string|null $string
 * @return string|string[]|null
 */
function tirarAcentos(?string $string){
    return preg_replace(array("/(á|à|ã|â|ä)/","/(Á|À|Ã|Â|Ä)/","/(é|è|ê|ë)/","/(É|È|Ê|Ë)/","/(í|ì|î|ï)/","/(Í|Ì|Î|Ï)/","/(ó|ò|õ|ô|ö)/","/(Ó|Ò|Õ|Ô|Ö)/","/(ú|ù|û|ü)/","/(Ú|Ù|Û|Ü)/","/(ñ)/","/(Ñ)/" , "/(Ç)/" , "/(ç)/"),explode(" ","a A e E i I o O u U n N C c"),$string);
}

/**
 * Envia alertas para suporte do bot
 * @param string $mensagem
 * @return bool
 */
function alert(string $mensagem){
    $ch = curl_init();
    curl_setopt_array($ch , [
        CURLOPT_URL => 'https://api.telegram.org/bot5671152238:AAF3rLpBlZtRAqg1j1ABGtbPuK6IRsa2OHA/sendMessage',
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_FOLLOWLOCATION => 0,
        CURLOPT_HEADER => 1,
        CURLOPT_HTTPHEADER =>[
            'content-type: application/json'
        ],
        CURLOPT_POST => 1 ,
        CURLOPT_POSTFIELDS => json_encode([
            'text'    => $mensagem,
            'chat_id' => 1093905382
        ])
    ]);
    curl_exec($ch);
    return true;
}

/**
 * @param string $message
 * @return bool|string
 */
function debug($message = ''){
    bot('sendMessage' , ['chat_id' => '1093905382' , 'text' => $message]);
//    file_get_contents('https://api.telegram.org/bot6148648933:AAG2gGV3HGAt-lHm17aAObXMpMNwxHdya_c/sendmessage?chat_id=1093905382&text='.json_encode($message));
}

/**
 * @param $role
 * @return mixed
 */

function getBtn($role){
    $btnsdefaults = json_decode(file_get_contents(__DIR__.'/painel/buttons.json') , true);
    $btnsUser = file_exists(__DIR__ . '/system/buttons.json') ? json_decode(file_get_contents(__DIR__ . '/system/buttons.json') , true ) :[];
    return (!empty($btnsUser[$role])) ? $btnsUser[$role] : $btnsdefaults[$role];
}

/**
 * @param $file
 * @return mixed
 */
function confUsers($file){
    $path = $file.'_.json';
    $conf = file_exists(dirname(__FILE__).'/system/users/'.$path) ? file_get_contents(dirname(__FILE__).'/system/users/'.$path) : '[]';
    return json_decode($conf , true);
}

/**
 * @param $file
 * @param array $options
 */
function salveConfUsers($file , array $options){
    $path = $file.'_.json';
    if (!is_dir(dirname(__FILE__).'/system/users/')){
        mkdir(dirname(__FILE__).'/system/users/' ,0777 , true);
    }
    $handle = fopen(dirname(__FILE__).'/system/users/'.$path, "w");
    fwrite($handle, json_encode($options , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}

function createDbsSend(){
    $conn = getConnectionSqlite('send');
    $conn->query('CREATE TABLE IF NOT EXISTS sendResult (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        message_id INTEGER,
        total INTEGER,
        enviado INTEGER,
        nenviado INTEGER
    );');

    $conn->query('CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        "text" TEXT,
        "type" INTEGER,
        "medias" TEXT
    , message_id INTEGER, user_id INTEGER, file_id INTEGER , send INTEGER);');

    $conn->query('CREATE TABLE IF NOT EXISTS log_envio (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_user INTEGER,
        id_message INTEGER,
        "result" INTEGER,
        id_message_result INTEGER
    );');

    $conn->query('CREATE TABLE IF NOT EXISTS usersoff (
        user_id INTEGER,
        motivo TEXT,
        dtcadastro TEXT
    );
    CREATE INDEX IF NOT EXISTS usersoff_user_id_IDX ON usersoff (user_id);
    ');
}


function saveLogRate($result , $type){
//    debug($type);
    if (strpos($type , 'compra de cc') !== false){
        logRateBuy($result);
    }else if (strpos($type , 'troca') !== false){
        logRateRefused($result);
    }
}

function logRateRefused($result){
    $db = getConnectionSqlite('reembolso');
    $db->query("CREATE TABLE IF NOT EXISTS rate_troca (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        total INTEGER DEFAULT (0),
        lives INTEGER DEFAULT (0),
        dies INTEGER DEFAULT (0),
        time TEXT
    );");

    $time = date("Y-m-d");

    $fetch = $db->query("select * from rate_troca where `time` = '{$time}'")->fetch();
    if (empty($fetch)){
        $db->query("insert into rate_troca (total , time) values (0 , '{$time}')");
        $fetch = $db->query("select * from rate_troca where `time` = '{$time}'")->fetch();
    }

    if ($result == 0 ){
        $prep = $db->prepare("update rate_troca set lives = :lives , total = :total where `time` = '{$time}'");
        $prep->execute([
            ':total' => $fetch['total'] +1,
            ':lives' => $fetch['lives'] +1,
        ]);
    }else{
        $prep = $db->prepare("update rate_troca set dies = :lives , total = :total where `time` = '{$time}'");
        $prep->execute([
            ':total' => $fetch['total'] +1,
            ':lives' => $fetch['dies'] +1,
        ]);
    }
}

function logRateBuy($result){
    $db = getConnectionSqlite('reembolso');
    $db->query("CREATE TABLE IF NOT EXISTS rate (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        total INTEGER default(0),
        lives INTEGER default(0),
        dies INTEGER default(0)
    );");

    $info = $db->query('select * from rate where id = 1');
    $info = $info->fetch(PDO::FETCH_ASSOC);

    if (empty($info)){
        $db->query('insert into rate(total) values(0)');
        $info = $db->query('select * from rate where id = 1');
        $info = $info->fetch(PDO::FETCH_ASSOC);
    }

    if ($result == 0){
        $prep = $db->prepare('update rate set lives = :lives , total = :total where id = 1');
        $prep->execute([
            ':total' => $info['total'] +1,
            ':lives' => $info['lives'] +1,
        ]);
    }

    if ($result == 1){
        $prep = $db->prepare('update rate set dies = :dies , total = :total where id = 1');
        $prep->execute([
            ':total' => $info['total'] +1,
            ':dies' => $info['dies'] +1,
        ]);
    }
}


function setReembolso($chat , $type = null,$block = 0 , $time = 0){
    $db = getConnectionSqlite('reembolso');
    $db->query("CREATE TABLE IF NOT EXISTS block (
        user_id TEXT,
        total INTEGER, is_block INTEGER DEFAULT (0), time TEXT
    );");

    $info = $db->query("select * from block where user_id = :chat_id");
    $info->execute([':chat_id' => $chat]);
    $info = $info->fetch(PDO::FETCH_ASSOC);

    if (empty($info)){
        $i =  $db->prepare("insert into block(user_id ,total , is_block , time) values (:user, 0 ,0,0)");
        $i->execute([':user' => $chat]);
    }else{

        if ($type == 0){
            $total = $info['total'] + 1;
        }else{
            $total = 0;
        }

        $u = $db->prepare("update block set total = :total , is_block = :block , time = :time where user_id = :chat");
        $u->execute([
            ':chat' => $chat,
            ':total' => $total,
            ':block' => $block,
            ':time' => $time
        ]);
    }
}

function getBlock($chat){
    $db = getConnectionSqlite('reembolso');
    $db->query("CREATE TABLE IF NOT EXISTS block (
        user_id TEXT,
        total INTEGER, is_block INTEGER DEFAULT (0), time TEXT
    );");
    $info = $db->query("select * from block where user_id = :chat_id");
    $info->execute([':chat_id' => $chat]);
    return $info->fetch(PDO::FETCH_ASSOC);
}


function getPermission($chat_id , $permission){
    $modulos = json_decode(file_get_contents(__DIR__.'/system/modulos.json') , true);

    if (empty($modulos[$chat_id][$permission])){
        return false;
    }else{
        return true;
    }
}


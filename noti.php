<?php

set_time_limit(0);
include dirname(__FILE__).'/zone.php';

$updateNotify = file_get_contents("php://input");
$notifyUp = json_decode($updateNotify, true);

file_put_contents("./system/update.txt" , json_encode($notifyUp  , JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT )."\n\n" , FILE_APPEND);


try {

    include dirname(__FILE__).'/fun.php';

    if ($notifyUp['type'] == "pay"){

        $json_recebidos = json_decode(file_get_contents('./system/recebidos.json') , true);

        if (!empty($json_recebidos[$notifyUp['transationCode']])){
            die('ja recebido');
        }

        $usuario = $notifyUp['refereceToken'];
        $valor = $notifyUp['valor'];
        $conf = openConf('confbot');
        $db = getConnection();
        $user = $db->prepare("SELECT * FROM usuarios WHERE chat_id = ?");
        $user->execute([$usuario]);

        $bonusconf = openConf('bonus');
        $bonus = 0;
        if (!empty($bonusconf)){
            if($bonusconf['status'] == true){
                if (!empty($bonusconf['timeexpire'])){
                    if ($bonusconf['timeexpire'] <= time()){
                        saveConf('bonus' , []);
                    }
                }

                if ($valor >= $bonusconf['valorminimo']){
                    if ($bonusconf['recargaunic'] == false){
                        if ($bonusconf['type'] == 'porcento'){
                            if ($bonusconf['valor'] == ""){
                                $bonus = $bonusconf['valor'];
                            }else{
                                $bonus = ($valor * $bonusconf['valor']) / 100;
                            }
                        }else{
                            $bonus = $bonusconf['valor'];
                        }
                    }else{
                        if (!$bonusconf['users'][$usuario]){
                            $bonusconf['users'][$usuario] = date('d/m/Y H:i:s');
                            saveConf('bonus' , $bonusconf);
                            if ($bonusconf['type'] == 'porcento'){
                                $bonus = ($valor * $bonusconf['valor'] )/ 100;
                            }else{
                                $bonus = $bonusconf['valor'];
                            }
                        }
                    }
                }
            }
        }

        if (!empty($conf['afiliados'])){
            if ($conf['afiliados']['status_af'] == true ){
                if ($conf['afiliados']['valorbonus'] > 0){
                    $bonus_af = $conf['afiliados']['valorbonus'];
                }else{
                    $bonus_af = 0;
                }
            }
        }

        if ($user->rowCount() == 0 ){
            foreach ($conf['chats'] as $key => $value) {
                bot("sendmessage" , ["chat_id" => $value , "text" => mb_strtoupper("novo pagamento recebido mas sem usuario encontrado !\n\n id transação {$notifyUp['transationCode']}\n\nuse para consulta e valida esta compra  !!\n\nvalor: {$valor}\n\nData: ".date("d/m/Y H:i:s"))]);
            }
        }else{
            $dados = $user->fetch(PDO::FETCH_ASSOC);
            $saldoAt = $dados['saldo'];
            $bonus = (empty($bonus)) ? 0 : $bonus;
            $bonus = round($bonus);
            $saldoAdd = $saldoAt + $valor + $bonus;

            if ($bonus_af > 0){
                if (!empty($dados['af_id'])){
                    if ($conf['afiliados']['status_bonus'] == true){
                        if ($conf['afiliados']['recargaunic'] == false){
                            $bonus_af = $valor * $conf['afiliados']['valorbonus'] / 100;
                            addasalo($dados['af_id'] , $bonus_af);
                            bot('sendMessage' , [
                                'chat_id' => $dados['af_id'],
                                'text'    => '💰 Seu amigo ('.$dados['nome'].') acaba de realizar uma recarga e você ganhou R$ '.$bonus_af.' de saldo'
                            ]);
                        }else{
                            $dbsqlite = getConnectionSqlite();
                            createBonus_af($dbsqlite);

                            $to = $dbsqlite->prepare("SELECT count(*) as total from pagamentos_af pa WHERE user_id = :chat_id and af_id = :af_id ");
                            $to->execute([':chat_id' => $usuario , ':af_id' => $dados['af_id']]);

                            if ($to->fetch()['total'] == 0 ){
                                $bonus_af = $valor * $conf['afiliados']['valorbonus'] / 100;
                                addasalo($dados['af_id'] , $bonus_af);
                                bot('sendMessage' , [
                                    'chat_id' => $dados['af_id'],
                                    'text'    => '💰 Seu amigo ('.$dados['nome'].') acaba de realizar uma recarga e você ganhou R$ '.$bonus_af.' de saldo'
                                ]);
                                $insert = $dbsqlite->prepare('INSERT into pagamentos_af (user_id , af_id) values(:chat_id , :af_id)');
                                $insert->execute([':chat_id' => $usuario , ':af_id' => $dados['af_id']]);
                            }
                        }
                    }
                }
            }

            $j = json_decode(file_get_contents('./system/recebidos.json') , true);

            $j[$notifyUp['transationCode']] = true;

            file_put_contents('./system/recebidos.json' , json_encode($j , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));

            $up = $db->prepare("UPDATE usuarios SET saldo = :newsaldo WHERE chat_id = :chat_id");
            $up->execute([":chat_id" => $usuario , ':newsaldo' => $saldoAdd]);

            if ($up->rowCount() == 1){
                $txtuser = "*✅ Seu pagamento R$ $valor foi Recebido, e já está disponível !*\n";
                if ($bonus > 0){
                    $txtuser .= '🎁 Você ganhou: R$ '.$bonus.' de bonus';
                }
                bot("sendmessage" , ["chat_id" => $usuario , "text" => $txtuser , "parse_mode" => 'markdown']);



                if (getMessageNoti('newpixnoti') == true){
                    $confmsg = getMessage('newpixnoti');
                    $txt2 = str_replace("{data}", date("d/m/Y H:i:s"), $confmsg['msg']);
                    $txt2 = str_replace("{nome}", $dados['nome'], $txt2);
                    $txt2 = str_replace("{id}", $usuario, $txt2);
                    $txt2 = str_replace("{valor}", $valor, $txt2);

                    if ($bonus > 0){
                        $txt2 .= "\n🎁 Bonus: R$ ".$bonus;
                    }

                    bot("sendMessage" , array("chat_id" => $conf['notify'] , "text" => $txt2,"parse_mode" => $confmsg['format']));
                }

                foreach ($conf['chats'] as $key => $value) {
                    bot("sendmessage" , ["chat_id" => $value , "text" => "<b>💠 Novo pagamento recebido</b>\nID Transação: {$notifyUp['transationCode']}\n\nValor do pagamento: {$valor}\nSaldo atual do usuario: {$saldoAt}\nBonus: {$bonus}\nNovo saldo:{$saldoAdd}\n\nID cliente: ".$usuario."\nNome Cliente: <a href='tg://user?id=".$usuario."'>".$dados['nome']."</a> !\nData: ".date('d/m/Y H:i:s') , 'parse_mode'=>'html' ]);
                }

                echo "ok";
                die();

            }else{
                foreach ($conf['chats'] as $key => $value) {
                    bot("sendmessage" , ["chat_id" => $value , "text" => mb_strtoupper("Ocorreu um error ao tenta adiciona o saldo do cliente ($usuario) no valor: {$valor} token da transação : {$notifyUp['transationCode']} ") ]);
                    echo "ok";
                    die();
                }
            }

            echo "ok";
            die();
        }
    }

    if ($notifyUp['type'] == "error" || $notifyUp['type'] == "update"){
        $conf = openConf('confbot');
        foreach ($conf['chats'] as $key => $value) {
            bot("sendmessage" , ["chat_id" => $value , 'text' => mb_strtoupper($notifyUp['message']) ]);
        }

        die();
    }



} catch (Exception $e) {
    file_put_contents('./error_pay.txt' , $updateNotify."\n".$e."\n\n" ,FILE_APPEND);
}
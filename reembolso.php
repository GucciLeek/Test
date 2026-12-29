<?php


/*Reembolso*/

function reembolso($message, $query, $args){
    $conf = openConf('confbot');
    $chat_id =  $message['chat']['id'];

    if(!empty($conf['reembolso'])){
        if ($conf['reembolso']['status'] == true){
            if (!empty($conf['reembolso']['block'])){
                $block = getBlock($chat_id);
                if (!empty($block)){
                    if ($block['is_block'] == 1 and $block['time'] <= time()){
                        setReembolso($chat_id , 1 );
                        foreach ($conf['chats'] as $value) {
                            $text = "<b>🔓 Usuário desbloqueado de pedir reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id;
                            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
                        }

                    }else if ($block['is_block'] == 1){
                        $time = date('d/m/Y H:i:s' , $block['time']);
                        return bot('editMessageText' ,[
                            'chat_id' => $chat_id,
                            'text' => "🚫 | Você está bloqueado para pedir reembolso na store !\n\n🗂 | Motivo: houve vários pedidos de reembolso nestes {$conf['reembolso']['block']['limite']} foram aprovados em sequência com isso o bot te auto bloqueou !\n\n🔐 | Você será liberado em: {$time}",                            'show_alert' => true,
                            'message_id' => $message['message_id']
                        ]);
                    }else{
                        $limite =  $conf['reembolso']['block']['limite'];
                        if ($block['total'] >= $limite ){
                            $timeblock = (!empty($conf['reembolso']['block']['time'])) ? $conf['reembolso']['block']['time'] : 1;
                            $typeblock = (!empty($conf['reembolso']['block']['type'])) ? $conf['reembolso']['block']['type'] : 'hours';
                            $time = strtotime("+ {$timeblock} {$typeblock}" , strtotime("now"));
                            setReembolso($chat_id , 1 , 1 , $time);
                            $time = date('d/m/Y H:i:s' , $time);

                            foreach ($conf['chats'] as $value) {
                                $text = "<b>🚫 Usuário bloqueado de pedir reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id . "\n\n🔐 | ele será liberado em: {$time}";
                                bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
                            }

                            return bot('editMessageText' ,[
                                'chat_id' => $chat_id,
                                'text' => "🚫 | Você está bloqueado para pedir reembolso na store !\n\n🗂 | Motivo: houve vários pedidos de reembolso nestes {$conf['reembolso']['block']['limite']} foram aprovados em sequência com isso o bot te auto bloqueou !\n\n🔐 | Você será liberado em: {$time}",                            'show_alert' => true,
                                'message_id' => $message['message_id']
                            ]);
                        }
                    }
                }
            }

            if(!empty($conf['reembolso']['tarifastatus'])){
                if ($conf['reembolso']['tarifastatus'] == true){
                    $chat_id = $message['chat']['id'];
                    $menu =  ['inline_keyboard' => [[],]];
                    $botoes[] = ['text'=> 'ACEITO ✅','callback_data'=> 'refund_confirmareembolso_'.implode("_", $args)];
                    $botoes[] = ['text'=> 'CANCELAR ❌','callback_data'=> 'balance_historico_cc'];
                    $menu['inline_keyboard'] = array_chunk($botoes, 1);
                    $conftarifarefund = getMessage('avisotarifa');
                    $text = strtr($conftarifarefund['msg'] , [
                        '{tarifa}' => (!empty($conf['reembolso']['valor']) ? $conf['reembolso']['valor'] : '1')
                    ]);
                    return bot(
                        'editMessageText' , [
                        'chat_id' => $chat_id ,
                        'message_id' => $message['message_id'],
                        'text' => $text ,
                        'parse_mode' => $conftarifarefund['format'] ,
                        'reply_markup' =>  $menu
                    ]);
                }
            }else{
                if (!empty($conf['reembolso']['type'])){
                    if ($conf['reembolso']['type'] == 1){
                        return saldo($message,$query,$args);
                    }else if($conf['reembolso']['type'] == 2){
                        return card($message,$query,$args);
                    }else if ($conf['reembolso']['type'] == 3){
                        return auto($message,$query,$args);
                    }else{
                        return saldo($message,$query,$args);
                    }
                }else{
                    return saldo($message,$query,$args);
                }
            }
        }
    }
}

function confirmareembolso($message , $query , $args){
    $conf = openConf('confbot');
    if(!empty($conf['reembolso'])){
        if ($conf['reembolso']['status'] == true){
            if ($conf['reembolso']['type'] == 1){
                return saldo($message,$query,$args);
            }else if($conf['reembolso']['type'] == 2){
                return card($message,$query,$args);
            }else if ($conf['reembolso']['type'] == 3){
                return auto($message,$query,$args);
            }else{
                return saldo($message,$query,$args);
            }
        }
    }
}

function saldo($message , $query , $args){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $talsk = getTalsk($chat_id , 'reembolso');

    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'reembolso');
        }else{
            return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "Espere o reembolso anterior acabar",'show_alert'=> false,'cache_time' => 5));
        }
    }

    CreateTask($chat_id , 'reembolso');

    $idcc = $args[0];
    $db = getConnection();

    if (!empty($args[1])){
        return saldoFull($message , $query , $args);
    }

    $dadoscc = $db->prepare('select * from ccscompradas where idcc = :id');
    $dadoscc->execute([':id' => $idcc]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | Cartão não encontrando ! , tente novamente.'
        ]);
    }

    if ($dadoscc['timerefund'] < time()){
        DellTalsk($chat_id , 'reembolso');
        bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "⏳ O tempo do reembolso já passou !",'show_alert'=> true,'cache_time' => 5));
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '*⏳ O tempo do reembolso já passou !*',
            'parse_mode' => 'markdown',
            'reply_markup' => ['inline_keyboard' => [[['text'=> getBtn('btnvolta')['text'],'callback_data'=> 'balance_historico_cc']]]]
        ]);
    }

    if ($dadoscc['refund'] == true || $dadoscc['refund'] == 1){
        DellTalsk($chat_id , 'reembolso');
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | O reembolso deste cartão ja foi pedido !'
        ]);
    }

    $confmsgprocess = getMessage('processRefund');
    $text = strtr($confmsgprocess['msg'] ,  [
        '{cc}' => $dadoscc['cc']
    ]);

    $botsend = bot('EditMessageText' , [
        'chat_id' => $chat_id,
        'message_id' => $message['message_id'],
        'text' => $text,
        'parse_mode' => $confmsgprocess['format']
    ]);

    $idmessage = json_decode($botsend , true)['result']['message_id'];
    $checkers  = getCheckerType('refused');
    $return = 2;

    foreach ($checkers as  $checker){
        $lista = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        $test = checker($lista , $checker['keychecker']  , 'troca | modo saldo' , $checker);
        $urlchecker = $checker['url'];
        if ($test == 0 || $test == 1){
            $return = $test;
            break;
        }
    }

    $tarifalog = '';


    if ($return == 0){
        $setcc = $db->prepare('UPDATE ccscompradas SET refund = true WHERE id = :idcc');
        $setcc->execute([':idcc' => $dadoscc['id']]);

        if (!empty($conf['reembolso']['valor'])){
            if ($conf['reembolso']['valor'] > 0){
                $tarifalog = "👺 foi tarifado {$conf['reembolso']['valor']} do usuário !\n\n";
                removesaldo($chat_id , $conf['reembolso']['valor']);
            }
        }

        $confcardlive = getMessage('refunddie');

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => $confcardlive['msg'],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $confcardlive['format'] ,
            'reply_markup' => ['inline_keyboard' => $confcardlive['btns']]
        ));

        $cc = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id . "\n\n🚦 <b>resultado</b>: <i>Negado ❌</i>\n\n$tarifalog<b>💳 cartão:</b> {$cc}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }
        setReembolso($chat_id , 1);

    }else if ($return == 1){

        deletecccomprada($dadoscc['id']);
        $dadoscc['url'] = $urlchecker;
        $dadoscc['type_die'] = 'trocar';
        salveccdies($dadoscc);
        addasalo($chat_id , $dadoscc['valor_compra']);
        setReembolso($chat_id , 0);

        $saldo = $dadoscc['valor_compra'];
        $confmsgcarddie = getMessage('reembolsoConfirmadoSaldo');
        $text = strtr($confmsgcarddie['msg'] , [
            '{saldo}' => $saldo
        ]);

        bot('editMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $idmessage,
            'text' => $text,
            'reply_markup' => ['inline_keyboard'=> $confmsgcarddie['btns']],
            'parse_mode' => $confmsgcarddie['format']
        ]);

        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n   - Saldo recebido: {$saldo}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>💳 cartão:</b> {$lista}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }

    }else{

        $conferrochecker = getMessage('errorcheckertroca');
        $timeadd = strtotime('+24 hour');

        $db->query('UPDATE ccscompradas SET timerefund = "'.$timeadd.'" WHERE idcc = "'.$idcc.'"');

        $btns = $conferrochecker['btns'];
        foreach ($btns as $a => $b){
            foreach ($b as $c => $btn){
                if ($btn['role'] == 'btntentenovament'){
                    $btns[$a][$c]['callback_data'] = str_replace('{idcc}' , $idcc , $btn['callback_data']);
                }
            }
        }

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => strtr($conferrochecker['msg'],[
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]),
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferrochecker['format'],
            'reply_markup' => ['inline_keyboard' => $btns] ));

        foreach ($conf['chats'] as $key => $value) {
            bot('sendMessage' , array('chat_id' => $value , 'text' => "❌ Erro nos checkers !\nerro ocorreu em uma troca , verifique os logs para obter mais detalhes !\n\nData: ".date("d/m/Y H:i:s")));
        }
    }

    DellTalsk($chat_id , 'reembolso');
    return true;
}

function card($message, $query, $args){
    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $talsk = getTalsk($chat_id , 'reembolso');

    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'reembolso');
        }else{
            return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "Espere o reembolso anterior acabar",'show_alert'=> false,'cache_time' => 5));
        }
    }

    if (!empty($args[1])){
        return cardFull($message , $query , $args);
    }


    CreateTask($chat_id , 'reembolso');

    $idcc = $args[0];
    $db = getConnection();

    $dadoscc = $db->prepare('select * from ccscompradas where idcc = :id');
    $dadoscc->execute([':id' => $idcc]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | Cartão não encontrando ! , tente novamente.'
        ]);
    }

    if ($dadoscc['timerefund'] < time()){
        DellTalsk($chat_id , 'reembolso');
        bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "⏳ O tempo do reembolso já passou !",'show_alert'=> true,'cache_time' => 5));
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '*⏳ O tempo do reembolso já passou !*',
            'parse_mode' => 'markdown',
            'reply_markup' => ['inline_keyboard' => [[['text'=> getBtn('btnvolta')['text'],'callback_data'=> 'balance_historico_cc']]]]
        ]);
    }

    if ($dadoscc['refund'] == true){
        DellTalsk($chat_id , 'reembolso');
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | O reembolso deste cartão ja foi pedido !'
        ]);
    }

    $confproccesscard = getMessage('processRefund');
    $text = strtr($confproccesscard['msg'] ,  [
        '{cc}' =>$dadoscc['cc']
    ]);

    $botsend = bot('EditMessageText' , [
        'chat_id' => $chat_id,
        'message_id' => $message['message_id'],
        'text' => $text,
        'parse_mode' => $confproccesscard['format']
    ]);

    $idmessage = json_decode($botsend , true)['result']['message_id'];
    $checkers  = getCheckerType('refused' );

    $test = 2;
    foreach ($checkers as $checker){
        $lista = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        $test = checker($lista , $checker['keychecker']  , 'troca | modo card' , $checker);
        $urlchecker = $checker['url'];
        if ($test == 0 || $test == 1){
            break;
        }
    }

    $tarifalog = '';

    if ($test == 0){

        setReembolso($chat_id , 1);
        $setcc = $db->prepare('UPDATE ccscompradas SET refund = true WHERE id = :idcc');
        $setcc->execute([':idcc' => $dadoscc['id']]);

        if (!empty($conf['reembolso']['valor'])){
            if ($conf['reembolso']['valor'] > 0){
                $tarifalog = "👺 foi tarifado {$conf['reembolso']['valor']} do usuário !\n\n";
                removesaldo($chat_id , $conf['reembolso']['valor']);
            }
        }

        $confcardlive = getMessage('refunddie');

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => $confcardlive['msg'],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $confcardlive['format'] ,
            'reply_markup' => ['inline_keyboard' => $confcardlive['btns']]
        ));

        $cc = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id . "\n\n🚦 <b>resultado</b>: <i>Negado ❌</i>\n\n$tarifalog<b>💳 cartão:</b> {$cc}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }
    }else if ($test == 1){

        deletecccomprada($dadoscc['id']);

        $dadoscc['url'] = $urlchecker;
        $dadoscc['type_die'] = 'trocar';
        salveccdies($dadoscc);
        setReembolso($chat_id , 0);

        $type = $dadoscc['type_of_sale'];

        $checkerInfoQtd = $db->prepare('select count(*) as total from ccs c where nivel = :nivel and substring(cc , 1, 6) = :bin and banco = :banco and pais = :pais and tipo = :tipo and bandeira = :bandeira and sale = 0');
        $checkerInfoQtd->execute([
            ':nivel' => $dadoscc['nivel'],
            ':bin' => substr($dadoscc['cc'] , 0 , 6),
            ':pais' => $dadoscc['pais'],
            ':banco' => $dadoscc['banco'],
            ':bandeira' => $dadoscc['bandeira'],
            ':tipo'     => $dadoscc['tipo']
        ]);

        if ($checkerInfoQtd->fetch()['total'] > 10){
            $ccssql = $db->prepare('select * from ccs c where nivel = :nivel and substring(cc , 1, 6) = :bin and banco = :banco and pais = :pais and tipo = :tipo and bandeira = :bandeira and sale = 0');
            $ccssql->execute([
                ':nivel' => $dadoscc['nivel'],
                ':bin' => substr($dadoscc['cc'] , 0 , 6),
                ':pais' => $dadoscc['pais'],
                ':banco' => $dadoscc['banco'],
                ':bandeira' => $dadoscc['bandeira'],
                ':tipo'     => $dadoscc['tipo']
            ]);
            $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
        }else{
            if ($type ==  'unitarias'){
                $ccssql = $db->prepare('select * from ccs where sale = 0 and nivel = :nivel ORDER BY rand() limit 0,15');
                $ccssql->execute([':nivel' => $dadoscc['nivel']]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'bin'){
                $ccssql = $db->prepare('select * from ccs where sale = 0 and substring(cc , 1,6) = :bin  ORDER BY rand() limit 0,15');
                $ccssql->execute([':bin' => substr($dadoscc['cc'] , 0 , 6)]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'banco'){
                $ccssql = $db->prepare('select * from ccs where sale = 0 and banco like :banco  ORDER BY rand() limit 0,15');
                $ccssql->execute([':banco' => "'%{$dadoscc['banco']}%'"]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'pais'){
                $ccssql = $db->prepare('select * from ccs where sale = 0 and pais like :pais  ORDER BY rand() limit 0,15');
                $ccssql->execute([':pais' => "'%{$dadoscc['pais']}%'"]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else{
                $ccssql = $db->prepare('select * from ccs where sale = 0 and nivel = :nivel ORDER BY rand() limit 0,15');
                $ccssql->execute([':nivel' => $dadoscc['nivel']]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        $dadoscctroca = [];
        $checkers  = getCheckerType('checkerorder');

        foreach ($ccs as $dadostrocar){
            sale($dadostrocar['id'] , 1);
            foreach ($checkers as $keychecker2 => $checker2){
                $lista2 = $dadostrocar['cc'].'|'.$dadostrocar['mes'].'|'.$dadostrocar['ano'].'|'.$dadostrocar['cvv'];
                $test2 = checker($lista2 , $checker2['keychecker']  , 'troca | modo cartao - checker live' , $checker2);
                $urlchecker2 = $checker2['url'];
                if ($test2 == 0){
                    $dadoscctroca = $dadostrocar;
                    break 2;
                }else if ($test2 == 1){
                    deletecc($dadostrocar['id']);
                    $dadostrocar['url'] = $urlchecker2;
                    $dadostrocar['type_die'] = 'comprar';
                    salveccdies($dadostrocar);
                    break;
                }
            }

            sale($dadostrocar['id'] , 0);

            if (!empty($dadoscctroca)){
                break;
            }
        }

        if (empty($dadoscctroca)){
            DellTalsk($chat_id , 'reembolso');
            $saldo = $dadoscc['valor_compra'];
            addasalo($chat_id , $saldo);
            $confmsgcarddie = getMessage('reembolsoConfirmadoSaldo');
            $text = strtr($confmsgcarddie['msg'] , [
                '{saldo}' => $saldo
            ]);

            bot('editMessageText' , [
                'chat_id' => $chat_id,
                'message_id' => $idmessage,
                'text' => $text,
                'reply_markup' => ['inline_keyboard'=> $confmsgcarddie['btns']],
                'parse_mode' => $confmsgcarddie['format']
            ]);

            foreach ($conf['chats'] as $chat_noti) {
                bot('sendMessage' , array('chat_id' => trim($chat_noti) , 'text' => "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n   - Saldo recebido: {$saldo}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>⚠ Obs:</b> <i>foi entregue saldo pos o bot não achou uma live !</i>\n\n<b>💳 cartão:</b> {$lista}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s'),'parse_mode' => 'html'));
            }
           
            return false;
        }else{
            $fakedados = json_decode(request('https://api.priv-serverbots.store/?api=dados'),true);
            $dadoscctroca['nome'] = $fakedados['nome'];
            $dadoscctroca['cpf'] = $fakedados['cpf'];
            $dadoscctroca['dt_nasc'] = $fakedados['dt_nasc'];
            $dadoscctroca['valor'] = 0;
            salvacompra($dadoscctroca , $chat_id);
            $condropcard = getMessage('dropccreembolso');
            $text = strtr($condropcard['msg'] , [
                '{cc}'      => $dadoscctroca['cc'],
                '{mes}'     => $dadoscctroca['mes'],
                '{ano}'     => $dadoscctroca['ano'],
                '{cvv}'     => $dadoscctroca['cvv'],
                '{bandeira}'=> $dadoscctroca['bandeira'],
                '{tipo}'    => $dadoscctroca['tipo'],
                '{nivel}'   => $dadoscctroca['nivel'],
                '{banco}'   => $dadoscctroca['banco'],
                '{pais}'    => $dadoscctroca['pais'],
                '{nome}'    => $dadoscctroca['nome'],
                '{cpf}'     => $dadoscctroca['cpf'],
                '{dt_nasc}' => $dadoscctroca['dt_nasc']
            ]);

            bot('editMessageText' , [
                'chat_id' => $chat_id,
                'message_id' => $idmessage,
                'text' => $text,
                'reply_markup' => ['inline_keyboard' => $condropcard['btns']],
                'parse_mode' => $condropcard['format']
            ]);

            foreach ($conf['chats'] as $chat_noti) {
                bot('sendMessage' , array('chat_id' => trim($chat_noti) , 'text' => "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>⚠ Obs:</b> <i>foi entregue um novo  cartão !</i>\n\n<b>💳 cartão da troca:</b>\n{$lista}\n<b>⚙ checker da troca</b>:\n{$urlchecker}\n\n<b>🆕 Novo cartão:</b>\n{$lista2}\n<b>⚙ checker usado</b>:\n{$urlchecker2}\n\n📅 Data: ".date('d/m/Y H:i:s'),'parse_mode' => 'html'));
            }

            $setcc = $db->prepare('UPDATE ccscompradas SET refund = true WHERE idcc = :idcc');
            $setcc->execute([':idcc' => $dadoscctroca['id']]);
            DellTalsk($chat_id , 'reembolso');
            return false;
        }
    }else{
        $conferrochecker = getMessage('errorcheckertroca');
        $timeadd = strtotime('+24 hour');
        $db->query("UPDATE ccscompradas SET timerefund = '$timeadd' WHERE idcc = '$idcc'");

        $btns = $conferrochecker['btns'];
        foreach ($btns as $a => $b){
            foreach ($b as $c => $btn){
                if ($btn['role'] == 'btntentenovament'){
                    $btns[$a][$c]['callback_data'] = str_replace('{idcc}' , $idcc , $btn['callback_data']);
                }
            }
        }

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => strtr($conferrochecker['msg'],[
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]),
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferrochecker['format'],
            'reply_markup' => ['inline_keyboard' => $btns] ));

        foreach ($conf['chats'] as $key => $value) {
            bot('sendMessage' , array('chat_id' => $value , 'text' => "❌ Erro nos checkers !\nerro ocorreu em uma troca , verifique os logs para obter mais detalhes !\n\nData: ".date("d/m/Y H:i:s")));
        }
    }

    DellTalsk($chat_id , 'reembolso');
    return true;
}

function auto($message, $query, $args){

    $menu = [
        'inline_keyboard' =>[
            [
                ['text' => '💰 Saldo' , 'callback_data'=>"refund_saldo_".implode("_", $args)]
            ],[
                ['text' => '💳 Cartão' , 'callback_data'=>"refund_card_".implode("_", $args)]
            ]
        ]
    ];
    $msgconf = getMessage('AutoReembolso');
    return bot('editMessageText' , [
        'chat_id' => $message['chat']['id'],
        'text' => strtr($msgconf['msg'],[
            '{id}' => $message['chat']['id'],
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name'])
        ]),
        'reply_markup' => $menu,
        'message_id' => $message['message_id'],
        'parse_mode' => $msgconf['format']
    ]);
}

function saldoFull($message , $query , $args){

    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $talsk = getTalsk($chat_id , 'reembolso');

    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'reembolso');
        }else{
            return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "Espere o reembolso anterior acabar",'show_alert'=> false,'cache_time' => 5));
        }
    }

    CreateTask($chat_id , 'reembolso');

    $idcc = $args[0];
    $db = getConnection();

    $dadoscc = $db->prepare('select * from ccs_full_buys where idcc = :id');
    $dadoscc->execute([':id' => $idcc]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | Cartão não encontrando ! , tente novamente.'
        ]);
    }

    if ($dadoscc['timerefund'] < time()){
        DellTalsk($chat_id , 'reembolso');
        bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => '⏳ O tempo do reembolso já passou !','show_alert'=> true,'cache_time' => 5));
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '*⏳ O tempo do reembolso já passou !*',
            'parse_mode' => 'markdown',
            'reply_markup' => ['inline_keyboard' => [[['text'=> getBtn('btnvolta')['text'],'callback_data'=> 'balance_historico_cc']]]]
        ]);
    }

    if ($dadoscc['refund'] == true){
        DellTalsk($chat_id , 'reembolso');
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | O reembolso deste cartão ja foi pedido !'
        ]);
    }

    $confmsgprocess = getMessage('processRefund');
    $text = strtr($confmsgprocess['msg'] ,  [
        '{cc}' => $dadoscc['cc']
    ]);

    $botsend = bot('EditMessageText' , [
        'chat_id' => $chat_id,
        'message_id' => $message['message_id'],
        'text' => $text,
        'parse_mode' => $confmsgprocess['format']
    ]);

    $idmessage = json_decode($botsend , true)['result']['message_id'];
    $checkers  = getCheckerType('refused');
    $test = 2;

    foreach ($checkers as  $checker){
        $lista = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        $test = checker($lista , $checker['keychecker']  , 'troca | modo saldo' , $checker);
        $urlchecker = $checker['url'];
        if ($test == 0 || $test == 1){
            break;
        }
    }

    if ($test == 0){

        $setcc = $db->prepare('UPDATE ccs_full_buys SET refund = true WHERE id = :idcc');
        $setcc->execute([':idcc' => $dadoscc['id']]);

        $tarifalog = '';

        if (!empty($conf['reembolso']['valor'])){
            if ($conf['reembolso']['valor'] > 0){
                $tarifalog = "👺 foi tarifado {$conf['reembolso']['valor']} do usuário !\n\n";
                removesaldo($chat_id , $conf['reembolso']['valor']);
            }
        }

        $confcardlive = getMessage('refunddie');

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => $confcardlive['msg'],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $confcardlive['format'] ,
            'reply_markup' => ['inline_keyboard' => $confcardlive['btns']]
        ));

        $cc = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id . "\n\n🚦 <b>resultado</b>: <i>Negado ❌</i>\n\n$tarifalog<b>💳 cartão:</b> {$cc}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }
        setReembolso($chat_id , 1);

    }else if ($test == 1){
        dellccfullbuy($dadoscc['id']);

        $dadoscc['url'] = $urlchecker;
        $dadoscc['type_die'] = 'trocar-full';
        salveccdies($dadoscc);
        addasalo($chat_id , $dadoscc['valor_compra']);
        setReembolso($chat_id , 0);

        $saldo = $dadoscc['valor_compra'];
        $confmsgcarddie = getMessage('reembolsoConfirmadoSaldo');
        $text = strtr($confmsgcarddie['msg'] , [
            '{saldo}' => $saldo
        ]);

        bot('editMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $idmessage,
            'text' => $text,
            'reply_markup' => ['inline_keyboard'=> $confmsgcarddie['btns']],
            'parse_mode' => $confmsgcarddie['format']
        ]);

        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n   - Saldo recebido: {$saldo}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>💳 cartão:</b> {$lista}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }

    }else{

        $conferrochecker = getMessage('errorcheckertroca');
        $timeadd = strtotime('+24 hour');

        $db->query("UPDATE ccs_full_buys SET timerefund = '$timeadd' WHERE idcc = '$idcc'");

        $btns = $conferrochecker['btns'];
        foreach ($btns as $a => $b){
            foreach ($b as $c => $btn){
                if ($btn['role'] == 'btntentenovament'){
                    $btns[$a][$c]['callback_data'] = str_replace('{idcc}' , $idcc , $btn['callback_data']);
                }
            }
        }

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => strtr($conferrochecker['msg'],[
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]),
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferrochecker['format'],
            'reply_markup' => ['inline_keyboard' => $btns] ));

        foreach ($conf['chats'] as $key => $value) {
            bot('sendMessage' , array('chat_id' => $value , 'text' => "❌ Erro nos checkers !\nerro ocorreu em uma troca , verifique os logs para obter mais detalhes !\n\nData: ".date("d/m/Y H:i:s")));
        }
    }

    DellTalsk($chat_id , 'reembolso');
    return true;
}

function cardFull($message, $query, $args){
    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $talsk = getTalsk($chat_id , 'reembolso');

    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'reembolso');
        }else{
            return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "Espere o reembolso anterior acabar",'show_alert'=> false,'cache_time' => 5));
        }
    }

    CreateTask($chat_id , 'reembolso');

    $idcc = $args[0];
    $db = getConnection();


    $dadoscc = $db->prepare('select * from ccs_full_buys where idcc = :id');
    $dadoscc->execute([':id' => $idcc]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);


    if (empty($dadoscc)){
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | Cartão não encontrando ! , tente novamente.'
        ]);
    }

    if ($dadoscc['timerefund'] < time()){
        DellTalsk($chat_id , 'reembolso');
        bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "⏳ O tempo do reembolso já passou !",'show_alert'=> true,'cache_time' => 5));
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '*⏳ O tempo do reembolso já passou !*',
            'parse_mode' => 'markdown',
            'reply_markup' => ['inline_keyboard' => [[['text'=> getBtn('btnvolta')['text'],'callback_data'=> 'balance_historico_cc']]]]
        ]);
    }

    if ($dadoscc['refund'] == true){
        DellTalsk($chat_id , 'reembolso');
        return bot('EditMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => '❌ | O reembolso deste cartão ja foi pedido !'
        ]);
    }

    $confproccesscard = getMessage('processRefund');
    $text = strtr($confproccesscard['msg'] ,  [
        '{cc}' =>$dadoscc['cc']
    ]);

    $botsend = bot('EditMessageText' , [
        'chat_id' => $chat_id,
        'message_id' => $message['message_id'],
        'text' => $text,
        'parse_mode' => $confproccesscard['format']
    ]);

    $idmessage = json_decode($botsend , true)['result']['message_id'];
    $checkers  = getCheckerType('refused' );

    $test = 2;
    foreach ($checkers as $checker){
        $lista = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        $test = checker($lista , $checker['keychecker']  , 'troca | modo card' , $checker);
        $urlchecker = $checker['url'];
        if ($test == 0 || $test == 1){
            break;
        }
    }

    if ($test == 0){

        setReembolso($chat_id , 1);

        $setcc = $db->prepare('UPDATE ccs_full_buys SET refund = true WHERE id = :idcc');
        $setcc->execute([':idcc' => $dadoscc['id']]);

        $tarifalog = '';

        if (!empty($conf['reembolso']['valor'])){
            if ($conf['reembolso']['valor'] > 0){
                $tarifalog = "👺 foi tarifado {$conf['reembolso']['valor']} do usuário !\n\n";
                removesaldo($chat_id , $conf['reembolso']['valor']);
            }
        }

        $confcardlive = getMessage('refunddie');

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => $confcardlive['msg'],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $confcardlive['format'] ,
            'reply_markup' => ['inline_keyboard' => $confcardlive['btns']]
        ));

        $cc = $dadoscc['cc'].'|'.$dadoscc['mes'].'|'.$dadoscc['ano'].'|'.$dadoscc['cvv'];
        foreach ($conf['chats'] as $value) {
            $text = "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']. "</a>\n   - " . $chat_id . "\n\n🚦 <b>resultado</b>: <i>Negado ❌</i>\n\n$tarifalog<b>💳 cartão:</b> {$cc}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s');
            bot('sendMessage' , array('chat_id' => $value , 'text' => $text,'parse_mode' => 'html'));
        }
    }else if ($test == 1){

        dellccfullbuy($dadoscc['id']);

        $dadoscc['url'] = $urlchecker;
        $dadoscc['type_die'] = 'trocar-full';
        salveccdies($dadoscc);
        setReembolso($chat_id , 0);

        $type = $dadoscc['type_of_sale'];

        $checkerInfoQtd = $db->prepare('select count(*)  as total from ccs c where nivel = :nivel and substring(cc , 1, 6) = :bin and banco = :banco and pais = :pais and tipo = :tipo and bandeira = :bandeira and sale = 0');
        $checkerInfoQtd->execute([
            ':nivel' => $dadoscc['nivel'],
            ':bin' => substr($dadoscc['cc'] , 0 , 6),
            ':pais' => $dadoscc['pais'],
            ':banco' => $dadoscc['banco'],
            ':bandeira' => $dadoscc['bandeira'],
            ':tipo'     => $dadoscc['tipo']
        ]);

        if ($checkerInfoQtd->fetch()['total'] > 10){
            $ccssql = $db->prepare('select * from ccs_full c where nivel = :nivel and substring(cc , 1, 6) = :bin and banco = :banco and pais = :pais and tipo = :tipo and bandeira = :bandeira and sale = 0');
            $ccssql->execute([
                ':nivel' => $dadoscc['nivel'],
                ':bin' => substr($dadoscc['cc'] , 0 , 6),
                ':pais' => $dadoscc['pais'],
                ':banco' => $dadoscc['banco'],
                ':bandeira' => $dadoscc['bandeira'],
                ':tipo'     => $dadoscc['tipo']
            ]);
            $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
        }else{
            if ($type ==  'unitarias'){
                $ccssql = $db->prepare("select * from ccs_full where sale = 0 and nivel = :nivel ORDER BY rand() limit 0,15");
                $ccssql->execute([':nivel' => $dadoscc['nivel']]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'bin'){
                $ccssql = $db->prepare("select * from ccs_full where sale = 0 and substring(cc , 1,6) = :bin  ORDER BY rand() limit 0,15");
                $ccssql->execute([':bin' => substr($dadoscc['cc'] , 0 , 6)]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'banco'){
                $ccssql = $db->prepare("select * from ccs_full where sale = 0 and banco like :banco  ORDER BY rand() limit 0,15");
                $ccssql->execute([':banco' => "'%{$dadoscc['banco']}%'"]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else if ($type == 'pais'){
                $ccssql = $db->prepare("select * from ccs_full where sale = 0 and pais like :pais  ORDER BY rand() limit 0,15");
                $ccssql->execute([':pais' => "'%{$dadoscc['pais']}%'"]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }else{
                $ccssql = $db->prepare("select * from ccs_full where sale = 0 and nivel = :nivel ORDER BY rand() limit 0,15");
                $ccssql->execute([':nivel' => $dadoscc['nivel']]);
                $ccs = $ccssql->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        $dadoscctroca = [];
        $checkers  = getCheckerType('checkerorder');

        foreach ($ccs as $dadostrocar){
            saleFull($dadostrocar['id'] , 1);
            foreach ($checkers as $keychecker2 => $checker2){
                $lista2 = $dadostrocar['cc'].'|'.$dadostrocar['mes'].'|'.$dadostrocar['ano'].'|'.$dadostrocar['cvv'];
                $test2 = checker($lista2 , $checker2['keychecker']  , 'troca | modo cartao - checker live' , $checker2);
                $urlchecker2 = $checker2['url'];
                if ($test2 == 0){
                    dellccfullbuy($dadostrocar['id']);
                    $dadoscctroca = $dadostrocar;
                    break 2;
                }else if ($test2 == 1){
                    dellccfullbuy($dadostrocar['id']);

                    $dadostrocar['url'] = $urlchecker2;
                    $dadostrocar['type_die'] = 'comprar-full';
                    salveccdies($dadostrocar);
                    break;
                }
            }
            saleFull($dadostrocar['id'] , 0);

            if (!empty($dadoscctroca)){
                break;
            }
        }

        if (empty($dadoscctroca)){
            DellTalsk($chat_id , 'reembolso');
            $saldo = $dadoscc['valor_compra'];
            addasalo($chat_id , $saldo);
            $confmsgcarddie = getMessage('reembolsoConfirmadoSaldo');
            $text = strtr($confmsgcarddie['msg'] , [
                '{saldo}' => $saldo
            ]);

            bot('editMessageText' , [
                'chat_id' => $chat_id,
                'message_id' => $idmessage,
                'text' => $text,
                'reply_markup' => ['inline_keyboard'=> $confmsgcarddie['btns']],
                'parse_mode' => $confmsgcarddie['format']
            ]);

            foreach ($conf['chats'] as $chat_noti) {
                bot('sendMessage' , array('chat_id' => trim($chat_noti) , 'text' => "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n   - Saldo recebido: {$saldo}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>⚠ Obs:</b> <i>foi entregue saldo pos o bot não achou uma live !</i>\n\n<b>💳 cartão:</b> {$lista}\n<b>⚙ checker</b>: {$urlchecker}\n\n📅 Data: ".date('d/m/Y H:i:s'),'parse_mode' => 'html'));
            }
            return false;
        }else{

            $dadoscctroca['valor'] = 0;
            salvacomprafull($dadoscctroca , $chat_id);
            $condropcard = getMessage('droprefusedfull');
            $text = strtr($condropcard['msg'] , [
                '{cc}'      => $dadoscctroca['cc'],
                '{mes}'     => $dadoscctroca['mes'],
                '{ano}'     => $dadoscctroca['ano'],
                '{cvv}'     => $dadoscctroca['cvv'],
                '{bandeira}'=> $dadoscctroca['bandeira'],
                '{tipo}'    => $dadoscctroca['tipo'],
                '{nivel}'   => $dadoscctroca['nivel'],
                '{banco}'   => $dadoscctroca['banco'],
                '{pais}'    => $dadoscctroca['pais'],
                '{nomecc}'    => $dadoscctroca['nome'],
                '{cpf}'     => $dadoscctroca['cpf']
            ]);

            bot('editMessageText' , [
                'chat_id' => $chat_id,
                'message_id' => $idmessage,
                'text' => $text,
                'reply_markup' => ['inline_keyboard' => $condropcard['btns']],
                'parse_mode' => $condropcard['format']
            ]);

            foreach ($conf['chats'] as $chat_noti) {
                bot('sendMessage' , array('chat_id' => trim($chat_noti) , 'text' => "<b>🔄 Pedido de reembolso</b>\n\n👤 Usuario:\n   - <a href='tg://user?id={$chat_id}'>".$message['chat']['first_name']."</a>\n   - {$chat_id}\n\n🚦 <b>resultado</b>: <i>Autorizado ✅</i>\n\n<b>⚠ Obs:</b> <i>foi entregue um novo  cartão !</i>\n\n<b>💳 cartão da troca:</b>\n{$lista}\n<b>⚙ checker da troca</b>:\n{$urlchecker}\n\n<b>🆕 Novo cartão:</b>\n{$lista2} {$dadoscctroca['nome']} {$dadoscctroca['cpf']}\n<b>⚙ checker usado</b>:\n{$urlchecker2}\n\n📅 Data: ".date('d/m/Y H:i:s'),'parse_mode' => 'html'));
            }

            $setcc = $db->prepare('UPDATE ccs_full_buys SET refund = true WHERE idcc = :idcc');
            $setcc->execute([':idcc' => $dadoscctroca['id']]);

            DellTalsk($chat_id , 'reembolso');
            return false;
        }

    }else{
        $conferrochecker = getMessage('errorcheckertroca');
        $timeadd = strtotime('+24 hour');
        $db->query("UPDATE ccscompradas SET timerefund = '$timeadd' WHERE idcc = '$idcc'");

        $btns = $conferrochecker['btns'];
        foreach ($btns as $a => $b){
            foreach ($b as $c => $btn){
                if ($btn['role'] == 'btntentenovament'){
                    $btns[$a][$c]['callback_data'] = str_replace('{idcc}' , $idcc , $btn['callback_data']);
                }
            }
        }

        bot('editMessageText',array(
            'message_id' => $idmessage ,
            'chat_id'=> $chat_id ,
            'text' => strtr($conferrochecker['msg'],[
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]),
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferrochecker['format'],
            'reply_markup' => ['inline_keyboard' => $btns] ));

        foreach ($conf['chats'] as $key => $value) {
            bot('sendMessage' , array('chat_id' => $value , 'text' => "❌ Erro nos checkers !\nerro ocorreu em uma troca , verifique os logs para obter mais detalhes !\n\nData: ".date("d/m/Y H:i:s")));
        }
    }

    DellTalsk($chat_id , 'reembolso');
    return true;
}





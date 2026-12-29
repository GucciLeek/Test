<?php

set_time_limit(0);
include dirname(__DIR__).'/zone.php';

/**
 * @param $message
 * @param $query
 * @param $level
 * @return bool|string
 * @throws ErrorException
 */
function compracc($message,$query,$level){

    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $idquery = $query['id'];
    $conf = openConf('confbot');

    if (!empty($conf['modevenda'])){
        if ($conf['modevenda'] == 'v2'){
            return modepreview($message , $query , $level);
        }
    }

    $db = getConnection();
    $info = getInfoUser($chat_id);
    $btnvolta = getBtn('btnvolta')['text'];
    $menu =  ['inline_keyboard' => [[],]];
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>'volta_loja']];

    if ($info == null){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" =>10));
    }

    $confusers = confUsers($chat_id);

    $levelString = $confusers['ccun']['niveis'][$level];

    $buttons = [];
    $key = 1;
    $confusers['ccun']['bandeiras'][$level] = [];
    foreach ($db->query('SELECT distinct bandeira FROM ccs WHERE  nivel = "'.$levelString.'"') as $value) {
        $confusers['ccun']['bandeiras'][$key] = $value['bandeira'];
        $buttons[] = [
            "text" => $value['bandeira'] ,
            "callback_data" => 'viewcard_'.$key.'_'.$level
        ];
        $key++;
    }

    salveConfUsers($chat_id , $confusers);

    $menu['inline_keyboard'] = array_chunk($buttons , 2);
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>'ccun']];
    $msgconf = getMessage('textescolhebandeira');
    $txt = strtr($msgconf['msg'],[
        '{level}' => $levelString,
        '{id}' =>  $chat_id,
        '{nome}' =>  $nome
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id ,
        'text' => $txt,
        'reply_markup' =>$menu,
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $msgconf['format']
    ));
}

/**
 * @param $message
 * @param $query
 * @param $band
 * @param $level
 * @return bool|string
 * @throws ErrorException
 */
function viewcard($message , $query , $band , $level){

    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $idquery = $query['id'];
    $info = getInfoUser($chat_id);

    if ($info == null){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $confuser = confUsers($chat_id);
    $saldo = $info['saldo'];
    $cclista = [];
    $ids = [];
    $levelString = $confuser['ccun']['niveis'][$level];
    $bandeira  = $confuser['ccun']['bandeiras'][$band];

    $db = getConnection();

    foreach ($db->query("SELECT  * FROM ccs WHERE  nivel = '$levelString' AND `bandeira` = '$bandeira' and sale = 0 ORDER BY rand()") as $value) {
        $value['bin'] = substr($value['cc'] , 0,6).'**********';
        $ids[]  = $value['id'];
        $cclista[] = $value;
    }

    if (empty($cclista)){
        $msgconfsemlevel = getMessage('semcclevel');
        $text = strtr($msgconfsemlevel['msg'],[
            '{nivel}' => $levelString,
            '{bandeira}' => $bandeira ,
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);

        return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $msgconfsemlevel['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfsemlevel['format']
        ));
    }

    $confuser['rows'] = [
        'type' => 'unitarias',
        'ids' => $ids
    ];

    salveConfUsers($chat_id , $confuser);

    $dadoscc = $cclista[0];
    $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPrice($dadoscc['banco'] , false);
    $valorlevel = getPrice($dadoscc['nivel'] , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcard');

    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'btncomprar'){
                $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => $dadoscc['bin'],
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => '***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $saldo,
        '{atual}' => '1',
        '{quantidade}' => sizeof($cclista),
        '{nome}' => $nome,
        '{id}' => $chat_id,
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $args
 * @return bool|string
 * @throws ErrorException
 */
function altercard($message , $query , $args){

    $chat_id = $message['chat']['id'];
    $idquery = $query['id'];

    $type = $args[1];
    $position = $args[2];
    $order = $args[3];

    $info = getInfoUser($chat_id);
    $nome = $info['nome'];
    $saldo = $info['saldo'];

    $searchs = confUsers($chat_id);
    $cclista = $searchs['rows']['ids'];

    if ($type === 'prox'){
        if (!empty($cclista[ $position + 1 ])){
            $postio4n = $position +1;
        }else{
            if ($order === 'true'){
                if (!empty($cclista[ $position - 1 ])){
                    $postio4n = $position -1;
                }else{
                    $postio4n = 0;
                }
            }else{
                return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Não a próximo cartão!","show_alert"=> false,"cache_time" => 10));
            }
        }
    }else{
        if (!empty($cclista[$position -1 ])){
            $postio4n = $position -1;
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Não a cartão anterior !","show_alert"=> false,"cache_time" => 10));
        }
    }

    $id = $cclista[$postio4n];

    $db = getConnection();
    $dadoscc = $db->prepare('select * from ccs where id = :id and sale = 0');
    $dadoscc->execute(['id' => $id]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){

        $ids = $searchs['rows']['ids'];
        foreach ($ids as $key => $value) {
            if ($value == $id){
                unset($ids[$key]);
            }
        }

        $searchs['rows']['ids']= array_values($ids);
        salveConfUsers($chat_id , $searchs);

        $confcardproccess = getMessage('cardProcessed');
        $btns = $confcardproccess['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if (str_contains($btn['callback_data'], 'altercard')){
                    $btns[$a][$b]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }
        $text = strtr($confcardproccess['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);
        return bot('editMessageText',array( 'message_id' => $message['message_id']  , 'chat_id'=> $chat_id , 'text' => $text,'reply_to_message_id'=> $message['message_id'], 'parse_mode' => $confcardproccess['format'],'reply_markup' =>['inline_keyboard' => $confcardproccess['btns']]));
    }

    $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPrice($dadoscc['banco'] , false);
    $valorlevel = getPrice($dadoscc['nivel'] , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcard');
    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if (str_contains($btn['callback_data'], 'altercard')){
                $btns[$a][$b]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
            }

            if ($btn['role'] === 'btncomprar'){
                $btns[$a][$b]['callback_data'] = str_replace(['{idcard}' , '_0'], [$dadoscc['id'] , '_'.$postio4n] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => substr( $dadoscc['cc'] , 0 , 6).'**********',
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => '***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $saldo,
        '{atual}' => $postio4n +1,
        '{quantidade}' => count($cclista),
        '{nome}' => $nome,
        '{id}' => $chat_id,
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $levelx
 * @return bool|string
 * @throws ErrorException
 */
function modepreview($message , $query , $levelx){
    $chat_id = $message["chat"]["id"];
    $info = getInfoUser($chat_id);
    $confmsg = getMessage('buscaavancada');

    $confuser = confUsers($chat_id);
    $level = $confuser['ccun']['niveis'][$levelx];
    $valor = getPrice($level , true);

    $db = getConnection();

    if (!empty($confuser['buscaav']['nivel']) || !empty($confuser['buscaav']['nivelx'])){
        if ($confuser['buscaav']['nivel'] != $level){
            unset($confuser['buscaav']);
            $confuser['buscaav']['nivel'] = $level;
            $confuser['buscaav']['nivelx'] = $levelx;

            salveConfUsers($chat_id, $confuser);
            $t = $db->query("select count(*) as t from ccs where nivel = '{$level}' and sale=0");
            $total = $t->fetch()['t'];
            $bandeira = 'S/N';
            $tipo = 'S/N';
            $banco = 'S/N';
            $pais = 'S/N';
        }else{
            $bandeira = !empty($confuser['buscaav']['bandeira']) ? "and bandeira= '{$confuser['buscaav']['bandeira']}' ": '';
            $tipo = !empty($confuser['buscaav']['tipo']) ? "and tipo= '{$confuser['buscaav']['tipo']}' ": '';
            $banco = !empty($confuser['buscaav']['banco']) ? "and banco= '{$confuser['buscaav']['banco']}' ": '';
            $pais = !empty($confuser['buscaav']['pais']) ? "and pais= '{$confuser['buscaav']['pais']}' ": '';

            $t = $db->query("select count(*) as t from ccs where nivel = '{$level}' and sale=0 {$bandeira} {$tipo} {$banco} {$pais}");

            $total = $t->fetch()['t'];
            $bandeira = !empty($confuser['buscaav']['bandeira']) ? $confuser['buscaav']['bandeira']: 'S/N';
            $tipo = !empty($confuser['buscaav']['tipo']) ? $confuser['buscaav']['tipo']: 'S/N';
            $banco = !empty($confuser['buscaav']['banco']) ? $confuser['buscaav']['banco']: 'S/N';
            $pais = !empty($confuser['buscaav']['pais']) ? $confuser['buscaav']['pais']: 'S/N';

        }
    }else{

        $confuser['buscaav']['nivel'] = $level;
        $confuser['buscaav']['nivelx'] = $levelx;
        salveConfUsers($chat_id, $confuser);
        $t = $db->query("select count(*) as t from ccs where nivel = '{$level}' and sale=0");
        $total = $t->fetch()['t'];
        $bandeira = 'S/N';
        $tipo = 'S/N';
        $banco = 'S/N';
        $pais = 'S/N';
    }

    $text = strtr( $confmsg['msg'], [
        '{nivel}' => $level,
        '{valor}' => $valor,
        '{saldo}' => $info['saldo'],
        '{bandeira}' => $bandeira,
        '{tipo}' => $tipo,
        '{banco}' => $banco,
        '{pais}' => $pais,
        '{total}' => $total,
    ]);

    return bot("editMessageText" , [
        "chat_id" => $chat_id,
        'text' => $text,
        "message_id" => $message['message_id'],
        "parse_mode"=> 'html',
        "reply_markup" => ['inline_keyboard' => $confmsg['btns']]
    ]);
}

function searchadfull($message , $query , $levelx){
    $chat_id = $message['chat']['id'];
    $info = getInfoUser($chat_id);
    $confmsg = getMessage('searchadfull');

    $confuser = confUsers($chat_id);
    $level = $confuser['ccfull']['niveis'][$levelx];
    $valor = getPrice($level , true);

    $db = getConnection();

    if (!empty($confuser['searchadfull']['nivel']) || !empty($confuser['searchadfull']['nivelx'])){
        if ($confuser['searchadfull']['nivel'] != $level){
            unset($confuser['searchadfull']);
            $confuser['searchadfull']['nivel'] = $level;
            $confuser['searchadfull']['nivelx'] = $levelx;

            salveConfUsers($chat_id, $confuser);
            $t = $db->query("select count(*) as t from ccs_full where nivel = '{$level}' and sale=0");
            $total = $t->fetch()['t'];
            $bandeira = 'S/N';
            $tipo = 'S/N';
            $banco = 'S/N';
            $pais = 'S/N';
        }else{
            $bandeira = !empty($confuser['searchadfull']['bandeira']) ? "and bandeira= '{$confuser['searchadfull']['bandeira']}' ": '';
            $tipo = !empty($confuser['searchadfull']['tipo']) ? "and tipo= '{$confuser['searchadfull']['tipo']}' ": '';
            $banco = !empty($confuser['searchadfull']['banco']) ? "and banco= '{$confuser['searchadfull']['banco']}' ": '';
            $pais = !empty($confuser['searchadfull']['pais']) ? "and pais= '{$confuser['searchadfull']['pais']}' ": '';

            $t = $db->query("select count(*) as t from ccs_full where nivel = '{$level}' and sale=0 {$bandeira} {$tipo} {$banco} {$pais}");

            $total = $t->fetch()['t'];
            $bandeira = !empty($confuser['searchadfull']['bandeira']) ? $confuser['searchadfull']['bandeira']: 'S/N';
            $tipo = !empty($confuser['searchadfull']['tipo']) ? $confuser['searchadfull']['tipo']: 'S/N';
            $banco = !empty($confuser['searchadfull']['banco']) ? $confuser['searchadfull']['banco']: 'S/N';
            $pais = !empty($confuser['searchadfull']['pais']) ? $confuser['searchadfull']['pais']: 'S/N';

        }
    }else{

        $confuser['searchadfull']['nivel'] = $level;
        $confuser['searchadfull']['nivelx'] = $levelx;
        salveConfUsers($chat_id, $confuser);
        $t = $db->query("select count(*) as t from ccs_full where nivel = '{$level}' and sale=0");
        $total = $t->fetch()['t'];
        $bandeira = 'S/N';
        $tipo = 'S/N';
        $banco = 'S/N';
        $pais = 'S/N';
    }

    $text = strtr( $confmsg['msg'], [
        '{nivel}' => $level,
        '{valor}' => $valor,
        '{saldo}' => $info['saldo'],
        '{bandeira}' => $bandeira,
        '{tipo}' => $tipo,
        '{banco}' => $banco,
        '{pais}' => $pais,
        '{total}' => $total,
    ]);

    return bot('editMessageText' , [
        'chat_id' => $chat_id,
        'text' => $text,
        'message_id' => $message['message_id'],
        'parse_mode' => 'html',
        'reply_markup' => ['inline_keyboard' => $confmsg['btns']]
    ]);
}

/**
 * @param $message
 * @param $query
 * @param $tipo
 * @return bool|string
 * @throws ErrorException
 */
function findValueBuscaAv($message , $query , $tipo){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);
    $db = getConnection();

    $nivel = $conf['buscaav']['nivel'];
    $nivelx = $conf['buscaav']['nivelx'];

    if ($tipo == 'bandeira'){
        $tipo = !empty($conf['buscaav']['tipo']) ? "and tipo = '{$conf['buscaav']['tipo']}'" : '';
        $pais = !empty($conf['buscaav']['pais']) ? "and pais = '{$conf['buscaav']['pais']}'" : '';
        $banco = !empty($conf['buscaav']['banco']) ? "and banco = '{$conf['buscaav']['banco']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct bandeira from ccs where  sale = 0 and nivel = '{$nivel}' $tipo $pais $banco;") as $v){
            $conf['buscaav']['bandeiras'][$k] = $v['bandeira'];
            $btns[] = [
                'text' => $v['bandeira'],
                'callback_data' => 'selectValueBuscaAv_bandeira_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compracc_'.$nivelx]]
        ]);

        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha uma bandeira para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha a bandeira:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);

    }else if ($tipo == 'tipo'){
        $bandeira = !empty($conf['buscaav']['bandeira']) ? "and bandeira = '{$conf['buscaav']['bandeira']}'" : '';
        $pais = !empty($conf['buscaav']['pais']) ? "and pais = '{$conf['buscaav']['pais']}'" : '';
        $banco = !empty($conf['buscaav']['banco']) ? "and banco = '{$conf['buscaav']['banco']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct tipo from ccs where  sale = 0 and nivel = '{$nivel}' $bandeira $pais $banco;") as $v){
            $conf['buscaav']['tipos'][$k] = $v['tipo'];
            $btns[] = [
                'text' => $v['tipo'],
                'callback_data' => 'selectValueBuscaAv_tipo_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compracc_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um tipo para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o tipo:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }else if ($tipo == 'banco'){
        $bandeira = !empty($conf['buscaav']['bandeira']) ? "and bandeira = '{$conf['buscaav']['bandeira']}'" : '';
        $tipo = !empty($conf['buscaav']['tipo']) ? "and tipo = '{$conf['buscaav']['tipo']}'" : '';
        $pais = !empty($conf['buscaav']['pais']) ? "and pais = '{$conf['buscaav']['pais']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct banco from ccs where  sale = 0 and nivel = '{$nivel}' $bandeira $pais {$tipo};") as $v){
            $conf['buscaav']['bancos'][$k] = $v['banco'];
            $btns[] = [
                'text' => $v['banco'],
                'callback_data' => 'selectValueBuscaAv_banco_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compracc_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um banco para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o banco:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }else if ($tipo == 'pais'){
        $bandeira = !empty($conf['buscaav']['bandeira']) ? "and bandeira = '{$conf['buscaav']['bandeira']}'" : '';
        $tipo = !empty($conf['buscaav']['tipo']) ? "and tipo = '{$conf['buscaav']['tipo']}'" : '';
        $banco = !empty($conf['buscaav']['banco']) ? "and banco = '{$conf['buscaav']['banco']}'" : '';
        $k=1;
        foreach ($db->query("select distinct pais from ccs where  sale = 0 and nivel = '{$nivel}' $bandeira $banco {$tipo};") as $v){
            $conf['buscaav']['paises'][$k] = $v['pais'];
            $btns[] = [
                'text' => $v['pais'],
                'callback_data' => 'selectValueBuscaAv_pais_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compracc_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um pais para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o pais:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }
}

/**
 * @param $message
 * @param $query
 * @param $tipo
 * @return bool|string
 * @throws ErrorException
 */
function findValuesearchadfull($message , $query , $tipo){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);
    $db = getConnection();

    $nivel = $conf['searchadfull']['nivel'];
    $nivelx = $conf['searchadfull']['nivelx'];

    if ($tipo == 'bandeira'){
        $tipo = !empty($conf['searchadfull']['tipo']) ? "and tipo = '{$conf['searchadfull']['tipo']}'" : '';
        $pais = !empty($conf['searchadfull']['pais']) ? "and pais = '{$conf['searchadfull']['pais']}'" : '';
        $banco = !empty($conf['searchadfull']['banco']) ? "and banco = '{$conf['searchadfull']['banco']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct bandeira from ccs_full where  sale = 0 and nivel = '{$nivel}' $tipo $pais $banco;") as $v){
            $conf['searchadfull']['bandeiras'][$k] = $v['bandeira'];
            $btns[] = [
                'text' => $v['bandeira'],
                'callback_data' => 'selectValuesearchadfull_bandeira_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compraccfull_'.$nivelx]]
        ]);

        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha uma bandeira para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha a bandeira:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);

    }else if ($tipo == 'tipo'){
        $bandeira = !empty($conf['searchadfull']['bandeira']) ? "and bandeira = '{$conf['searchadfull']['bandeira']}'" : '';
        $pais = !empty($conf['searchadfull']['pais']) ? "and pais = '{$conf['searchadfull']['pais']}'" : '';
        $banco = !empty($conf['searchadfull']['banco']) ? "and banco = '{$conf['searchadfull']['banco']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct tipo from ccs_full where  sale = 0 and nivel = '{$nivel}' $bandeira $pais $banco;") as $v){
            $conf['searchadfull']['tipos'][$k] = $v['tipo'];
            $btns[] = [
                'text' => $v['tipo'],
                'callback_data' => 'selectValuesearchadfull_tipo_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compraccfull_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um tipo para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o tipo:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }else if ($tipo == 'banco'){
        $bandeira = !empty($conf['searchadfull']['bandeira']) ? "and bandeira = '{$conf['searchadfull']['bandeira']}'" : '';
        $tipo = !empty($conf['searchadfull']['tipo']) ? "and tipo = '{$conf['searchadfull']['tipo']}'" : '';
        $pais = !empty($conf['searchadfull']['pais']) ? "and pais = '{$conf['searchadfull']['pais']}'" : '';
        $btns = [];
        $k = 1;
        foreach ($db->query("select distinct banco from ccs_full where  sale = 0 and nivel = '{$nivel}' $bandeira $pais {$tipo};") as $v){
            $conf['searchadfull']['bancos'][$k] = $v['banco'];
            $btns[] = [
                'text' => $v['banco'],
                'callback_data' => 'selectValuesearchadfull_banco_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compraccfull_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um banco para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o banco:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }else if ($tipo == 'pais'){
        $bandeira = !empty($conf['searchadfull']['bandeira']) ? "and bandeira = '{$conf['searchadfull']['bandeira']}'" : '';
        $tipo = !empty($conf['searchadfull']['tipo']) ? "and tipo = '{$conf['searchadfull']['tipo']}'" : '';
        $banco = !empty($conf['searchadfull']['banco']) ? "and banco = '{$conf['searchadfull']['banco']}'" : '';
        $k=1;
        foreach ($db->query("select distinct pais from ccs_full where  sale = 0 and nivel = '{$nivel}' $bandeira $banco {$tipo};") as $v){
            $conf['searchadfull']['paises'][$k] = $v['pais'];
            $btns[] = [
                'text' => $v['pais'],
                'callback_data' => 'selectValuesearchadfull_pais_'.$k
            ];
            ++$k;
        }
        salveConfUsers($chat_id , $conf);
        $btns = array_merge(array_chunk($btns, 2) ,[
            [['text' => getBtn('btnvolta')['text'],'callback_data' =>'compraccfull_'.$nivelx]]
        ]);
        return bot('editMessageText' , [
            'chat_id' => $chat_id ,
            'text' => "ℹ | _Escolha um pais para ajudar a encontrar o melhor cartão para você_\n\n💳 | *Escolha o pais:*",
            'message_id' => $message['message_id'],
            'parse_mode'=> 'markdown',
            'reply_markup' => ['inline_keyboard' => $btns]
        ]);
    }
}

/**
 * @param $message
 * @param $query
 * @param $tipo
 * @param $value
 * @return bool|string
 */
function selectValueBuscaAv($message , $query , $tipo , $value){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);

    if ($tipo == 'bandeira'){
        $conf['buscaav']['bandeira'] = $conf['buscaav']['bandeiras'][$value];
    }else if ($tipo == 'tipo'){
        $conf['buscaav']['tipo'] = $conf['buscaav']['tipos'][$value];
    }else if ($tipo == 'banco'){
        $conf['buscaav']['banco'] = $conf['buscaav']['bancos'][$value];
    }else if ($tipo == 'pais'){
        $conf['buscaav']['pais'] = $conf['buscaav']['paises'][$value];
    }

    salveConfUsers($chat_id , $conf);
    return compracc($message , $query , $conf['buscaav']['nivelx']);
}

/**
 * @param $message
 * @param $query
 * @param $tipo
 * @param $value
 * @return bool|string
 * @throws ErrorException
 */
function selectValuesearchadfull($message , $query , $tipo , $value){
    $chat_id = $message['chat']['id'];
    $conf = confUsers($chat_id);

    if ($tipo == 'bandeira'){
        $conf['searchadfull']['bandeira'] = $conf['searchadfull']['bandeiras'][$value];
    }else if ($tipo == 'tipo'){
        $conf['searchadfull']['tipo'] = $conf['searchadfull']['tipos'][$value];
    }else if ($tipo == 'banco'){
        $conf['searchadfull']['banco'] = $conf['searchadfull']['bancos'][$value];
    }else if ($tipo == 'pais'){
        $conf['searchadfull']['pais'] = $conf['searchadfull']['paises'][$value];
    }

    salveConfUsers($chat_id , $conf);
    return compraccfull($message , $query , $conf['searchadfull']['nivelx']);
}

/**
 * @param $message
 * @param $query
 * @return bool|string
 * @throws ErrorException
 */
function proccessordermod2($message , $query){

    $chat_id = $message["chat"]["id"];
    $idquery = $query['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $conf = openConf('confbot');
    $confuser = confUsers($chat_id);

    $talsk = getTalsk($chat_id , 'comprar');
    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'comprar');
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Por favor , espere a compra anterior acabar.","show_alert"=> false,"cache_time" => 10));
        }
    }

    CreateTask($chat_id , 'comprar');

    $db = getConnection();
    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $nivel = $confuser['buscaav']['nivel'];

    $valor = getPrice($nivel , true);

    if ($valor > $info['saldo']){
        DellTalsk($chat_id , 'comprar');
        $txt = getMessage('semSaldo')['msg'];
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
    }

    $bandeira = !empty($confuser['buscaav']['bandeira']) ? "and bandeira= '{$confuser['buscaav']['bandeira']}' ": '';
    $tipo = !empty($confuser['buscaav']['tipo']) ? "and tipo= '{$confuser['buscaav']['tipo']}' ": '';
    $banco = !empty($confuser['buscaav']['banco']) ? "and banco= '{$confuser['buscaav']['banco']}' ": '';
    $pais = !empty($confuser['buscaav']['pais']) ? "and pais= '{$confuser['buscaav']['pais']}' ": '';

    $ccslista = [];
    $querySql = "select * from ccs where sale = 0 and nivel = '{$nivel}' $bandeira $tipo $banco $pais order by rand() limit 0 , 15;";
    foreach ($db->query($querySql) as $rows){
        // sale($rows['id'] , true);
        $ccslista[] = $rows;
    }

    if (empty($ccslista)){
        DellTalsk($chat_id , 'comprar');
        $msgconfsemlevel = getMessage('semcc');
        $text = strtr($msgconfsemlevel['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);

        return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $msgconfsemlevel['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfsemlevel['format']
        ));
    }

    $proccesscard  = getMessage('processcard');
    $msgbot = bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id ,
        'text' => strtr($proccesscard['msg'] , [
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{id}' => $chat_id
        ]),'reply_to_message_id'=> $message['message_id'],'parse_mode' => $proccesscard['format']));


    $message_ids = json_decode($msgbot , true)['result']['message_id'];
    $confchks = getCheckerType('checkerorder');

    foreach ($ccslista as $dadosFor){
        sale($dadosFor['id'] , 1);
        foreach ($confchks as $value) {
            $checker = checker($dadosFor['cc']."|".$dadosFor['mes']."|".$dadosFor['ano']."|".$dadosFor['cvv'] , $value['keychecker']  , 'compra de cc modo v2' , $value);
            $url = $value['url'];
            if ($checker == 0){
                $dadoscc = $dadosFor;
                break 2;
            }else if ($checker == 1){
                $dadosFor['url'] = $url;
                $dadosFor['type_die'] = 'comprar';
                salveccdies($dadosFor);
                deletecc($dadosFor['id']);
                break;
            }
        }
        sale($dadosFor['id'] , 0);
    }

    if (!empty($dadoscc)){

        if (!removesaldo($chat_id , $valor)){
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
        }

        $fakedados = json_decode(request('https://api.priv-serverbots.store/?api=dados'),true);
        $dadoscc['nome'] = $fakedados['nome'];
        $dadoscc['cpf'] = $fakedados['cpf'];
        $dadoscc['valor'] = $valor;
        $dadoscc['dt_nasc'] = $fakedados['dt_nasc'];
        $type_sale = 'unitarias';

        salvacompra($dadoscc , $chat_id , $type_sale);
        deletecc($dadoscc['id']);

        $buttons = [];
        if (!empty($conf['reembolso'])){
            if ($conf['reembolso'] == true){
                $buttons[] = [["text" => getBtn('reembolso')['text'] , 'callback_data'=>"reembolso_{$dadoscc['id']}"]];
            }
        }

        if (!empty($conf['LinkOfClientes'])){
            if (strpos($conf['LinkOfClientes'] , 't.me')){
                $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
            }else{
                $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
            }
        }

        $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
        $info2 = getInfoUser($chat_id);

        $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
        $confdrop = getMessage('formatdrop');

        $textDrop = strtr($confdrop['msg'] , [
            '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
            '{id}' => $chat_id,
            '{saldo}' => $info2['saldo'],
            '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{banco}' => $dadoscc['banco'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{nomecc}' => $fakedados['nome'],
            '{cpf}' => $fakedados['cpf'],
            '{dt_nasc}' => $fakedados['dt_nasc']
        ]);

        $btns = $confdrop['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btnordernow'){
                    $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                }
            }
        }

        $btns = array_merge($btns ,  $buttons );
        bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id' => $chat_id ,
                'text' => $textDrop,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confdrop['format']
            )
        );

        if (getMessageNoti('newcardvendido') == true){
            $confnotify = getMessage('newcardvendido');
            $notifyText = strtr($confnotify['msg'] , [
                '{data}' => date("d/m/Y H:i:s"),
                '{nome}' => strip_tags($info['nome']),
                '{id}' => $chat_id,
                '{valor}' => $valor,
                '{ban}' => $dadoscc['bandeira'],
                '{nivel}' => $dadoscc['nivel']
            ]);

            bot('sendMessage' , array(
                'chat_id' => $conf['notify'] ,
                'text' => $notifyText,
                'parse_mode' => $confnotify['format'],
                'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
            ));
        }

        if (!empty($conf['vendas'])){
            if ($conf['vendas'] == true){
                foreach ($conf['chats'] as $chatnot) {
                    $text = "🛒 Nova venda feita\n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n⚙Checker usado:\n -url: {$url}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                    bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                }
            }
        }

        DellTalsk($chat_id , 'comprar');
        return false;
    }else{

        $conferror = getMessage('ErrorPegaccModov2');
        $textError = strtr($conferror['msg'] , [
            '{id}' => $chat_id,
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{nivel}' => $nivel
        ]);

        $btns = $conferror['btns'];

        bot('editMessageText',array(
            'message_id' => $message_ids ,
            'chat_id'=> $chat_id ,
            'text' => $textError,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferror['format']
        ));

        DellTalsk($chat_id , 'comprar');
        return false;
    }
}


function processordersearchfull($message , $query){

    $chat_id = $message['chat']['id'];
    $idquery = $query['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $conf = openConf('confbot');
    $confuser = confUsers($chat_id);

    $talsk = getTalsk($chat_id , 'comprar');
    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'comprar');
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Por favor , espere a compra anterior acabar.","show_alert"=> false,"cache_time" => 10));
        }
    }

    CreateTask($chat_id , 'comprar');

    $db = getConnection();
    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $nivel = $confuser['searchadfull']['nivel'];

    $valor = getPrice($nivel , true);

    if ($valor > $info['saldo']){
        DellTalsk($chat_id , 'comprar');
        $txt = getMessage('semSaldo')['msg'];
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
    }

    $bandeira = !empty($confuser['searchadfull']['bandeira']) ? "and bandeira= '{$confuser['searchadfull']['bandeira']}' ": '';
    $tipo = !empty($confuser['searchadfull']['tipo']) ? "and tipo= '{$confuser['searchadfull']['tipo']}' ": '';
    $banco = !empty($confuser['searchadfull']['banco']) ? "and banco= '{$confuser['searchadfull']['banco']}' ": '';
    $pais = !empty($confuser['searchadfull']['pais']) ? "and pais= '{$confuser['searchadfull']['pais']}' ": '';

    $querySql = "select * from ccs_full where sale = 0 and nivel = '{$nivel}' $bandeira $tipo $banco $pais order by rand() limit 0 , 15;";
    $pre = $db->prepare($querySql);
    $pre->execute();

    $ccslista = $pre->fetchAll(PDO::FETCH_ASSOC);

    if (empty($ccslista)){
        DellTalsk($chat_id , 'comprar');
        $msgconfsemlevel = getMessage('semccfull');
        $text = strtr($msgconfsemlevel['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);

        return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $msgconfsemlevel['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfsemlevel['format']
        ));
    }

    $proccesscard  = getMessage('processcard');
    $msgbot = bot('editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => strtr($proccesscard['msg'] , [
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]),
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $proccesscard['format']
        )
    );


    $message_ids = json_decode($msgbot , true)['result']['message_id'];
    $confchks = getCheckerType('checkerorder');

    foreach ($ccslista as $dadosFor){
        sale($dadosFor['id'] , 1);
        foreach ($confchks as $value) {
            $checker = checker($dadosFor['cc']."|".$dadosFor['mes']."|".$dadosFor['ano']."|".$dadosFor['cvv'] , $value['keychecker']  , 'compra de cc modo v2 | cc full' , $value);
            $url = $value['url'];
            if ($checker == 0){
                $dadoscc = $dadosFor;
                break 2;
            }else if ($checker == 1){
                $dadosFor['url'] = $url;
                $dadosFor['type_die'] = 'comprar-full';
                salveccdies($dadosFor);
                deleteccfull($dadosFor['id']);
                break;
            }
        }
        sale($dadosFor['id'] , 0);
    }

    if (!empty($dadoscc)){

        if (!removesaldo($chat_id , $valor)){
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
        }

        $type_sale = 'unitarias';
        $dadoscc['valor'] = $valor;

        salvacomprafull($dadoscc , $chat_id , $type_sale);
        deleteccfull($dadoscc['id']);

        $buttons = [];
        if (!empty($conf['reembolso'])){
            if ($conf['reembolso'] == true){
                $buttons[] = [["text" => getBtn('reembolso')['text'] , 'callback_data'=>"reembolso_{$dadoscc['id']}"]];
            }
        }

        if (!empty($conf['LinkOfClientes'])){
            if (strpos($conf['LinkOfClientes'] , 't.me')){
                $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
            }else{
                $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
            }
        }

        $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
        $info2 = getInfoUser($chat_id);

        $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;

        $confdrop = getMessage('formatdropfull');
        $textDrop = strtr($confdrop['msg'] , [
            '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
            '{id}' => $chat_id,
            '{saldo}' => $info2['saldo'],
            '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{banco}' => $dadoscc['banco'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{nomecc}' => $dadoscc['nome'],
            '{cpf}' => $dadoscc['cpf']
        ]);

        $btns = $confdrop['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btnordernow'){
                    $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                }
            }
        }

        $btns = array_merge($btns ,  $buttons );
        bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id' => $chat_id ,
                'text' => $textDrop,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confdrop['format']
            )
        );

        if (getMessageNoti('newcardvendido') == true){
            $confnotify = getMessage('newcardvendido');
            $notifyText = strtr($confnotify['msg'] , [
                '{data}' => date("d/m/Y H:i:s"),
                '{nome}' => strip_tags($info['nome']),
                '{id}' => $chat_id,
                '{valor}' => $valor,
                '{ban}' => $dadoscc['bandeira'],
                '{nivel}' => $dadoscc['nivel']
            ]);

            bot('sendMessage' , array(
                'chat_id' => $conf['notify'] ,
                'text' => $notifyText,
                'parse_mode' => $confnotify['format'],
                'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
            ));
        }

        if (!empty($conf['vendas'])){
            if ($conf['vendas'] == true){
                foreach ($conf['chats'] as $chatnot) {
                    $text = "🛒 Nova venda feita\n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n⚙Checker usado:\n -url: {$url}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                    bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                }
            }
        }

        DellTalsk($chat_id , 'comprar');
        return false;
    }else{

        $conferror = getMessage('errobuyccfullmod2');
        $textError = strtr($conferror['msg'] , [
            '{id}' => $chat_id,
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
            '{nivel}' => $nivel
        ]);

        $btns = $conferror['btns'];

        bot('editMessageText',array(
            'message_id' => $message_ids ,
            'chat_id'=> $chat_id ,
            'text' => $textError,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $conferror['format']
        ));

        DellTalsk($chat_id , 'comprar');
        return false;
    }
}

/**
 * @param $message
 * @param string $bin
 * @return bool|string
 * @throws ErrorException
 */
function buscabin($message , $bin = ''){
    $confmsg  = getMessage('selectseachbindb');

    preg_match('/[0-9]{6}/' , $message['text'] , $binArray);
    $binFound = $binArray[0];

    $btns = $confmsg['btns'];
    foreach ($btns as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'selectdbuni' || $btn['role'] == 'selectdbfull'){
                $btns[$a][$b]['callback_data'] = $btn['callback_data'].'_'.$binFound;
            }
        }
    }

    return bot('sendMessage' , [
        'chat_id' => $message['chat']['id'],
        'reply_to_message_id' => $message['message_id'] ,
        'message_id' => $message['message_id'],
        'parse_mode' => $confmsg['format'],
        'text' => $confmsg['msg'],
        'reply_markup' => ['inline_keyboard' => $btns
        ]
    ]);
}

/**
 * @param $message
 * @param $query
 * @param $args
 * @return bool|string
 * @throws ErrorException
 */
function buscarbinun($message , $query , $args){
    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['from']['first_name']);

    $db = getConnection();
    $info = getInfoUser($chat_id);
    $bin = $args[1];

    $confmsgbin = getMessage('processbin');
    $text = strtr($confmsgbin['msg'],[
        '{bin}'  => $bin ,
        '{id}'   => $chat_id ,
        '{nome}' => $nome
    ]);

    $msgbot = bot('editMessageText',array(
        'chat_id'=> $chat_id ,
        'text' => $text,
        'reply_to_message_id'=> $message['message_id'],
        'message_id'=> $message['message_id'],
        'parse_mode' => $confmsgbin['format']
    ));
    $message_id = json_decode($msgbot , true)['result']['message_id'];

    $result = [];
    $ids = [];


    foreach ($db->query("select * from ccs where substring(cc , 1,6) = '{$bin}' and sale = 0 ORDER BY rand()") as $rows) {
        $rows['bin'] = substr($rows['cc'] , 0,6).'**********';
        $result[] = $rows;
        $ids[] = $rows['id'];
    }

    if (empty($result)){
        $confmsgbinnotfound = getMessage('ccseachfound');
        $txt = strtr($confmsgbinnotfound['msg'],[
                '{nome}' => $nome,
                '{id}' => $chat_id,
                '{bin}'=> $bin
            ]
        );
        return bot('editMessageText',array( 'message_id' => $message_id , 'chat_id' => $chat_id , 'text' => $txt,'reply_markup' => ['inline_keyboard' => $confmsgbinnotfound['btns']],'reply_to_message_id'=> $message['message_id'],'parse_mode' => $confmsgbinnotfound['format']));
    }

    $confuser = confUsers($chat_id);
    $confuser['rows'] = [
        'type' => 'bin',
        'ids' => $ids
    ];
    salveConfUsers($chat_id , $confuser);

    $dadoscc = $result[0];
    $level = $dadoscc['nivel'];
    $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPrice($dadoscc['banco'] , false);
    $valorlevel = getPrice($level , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcard');

    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'btncomprar'){
                $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => $dadoscc['bin'],
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => strlen($dadoscc['cvv']) > 3 ? '****':'***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $info['saldo'],
        '{atual}' => '1',
        '{quantidade}' => sizeof($result),
        '{nome}' => $nome,
        '{id}' => $chat_id,
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message_id,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $args
 * @return bool|string
 * @throws ErrorException
 */
function buscarbinfull($message , $query , $args){
    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['from']['first_name']);

    $db = getConnection();
    $info = getInfoUser($chat_id);
    $bin = $args[1];

    $confmsgbin = getMessage('processbin');
    $text = strtr($confmsgbin['msg'],[
        '{bin}' => $bin ,
        '{id}' => $chat_id ,
        '{nome}' => $nome
    ]);

    $msgbot = bot('editMessageText',array(
        'chat_id'=> $chat_id ,
        'text' => $text,
        'reply_to_message_id'=> $message['message_id'],
        'message_id'=> $message['message_id'],
        'parse_mode' => $confmsgbin['format']
    ));
    $message_id = json_decode($msgbot , true)['result']['message_id'];

    $result = [];
    $ids = [];
    foreach ($db->query("select * from ccs_full where substring(cc , 1,6) = '{$bin}' and sale = 0 ORDER BY rand()") as $rows) {
        $rows['bin'] = substr($rows['cc'] , 0,6).'**********';
        $result[] = $rows;
        $ids[] = $rows['id'];
    }

    if (empty($result)){
        $confmsgbinnotfound = getMessage('ccseachfound');
        $txt = strtr($confmsgbinnotfound['msg'],[
                '{nome}' => $nome,
                '{id}' => $chat_id,
                '{bin}'=> $bin
            ]
        );
        return bot('editMessageText',array( 'message_id' => $message_id , 'chat_id' => $chat_id , 'text' => $txt,'reply_markup' => ['inline_keyboard' => $confmsgbinnotfound['btns']],'reply_to_message_id'=> $message['message_id'],'parse_mode' => $confmsgbinnotfound['format']));
    }

    $confuser = confUsers($chat_id);
    $confuser['rows_full'] = [
        'type' => 'bin',
        'ids' => $ids
    ];
    salveConfUsers($chat_id , $confuser);

    $dadoscc = $result[0];
    $level = $dadoscc['nivel'];
    $valorbin = getPriceFull(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPriceFull($dadoscc['banco'] , false);
    $valorlevel = getPriceFull($level , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcardccfull');

    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'btncomprarccfull'){
                $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => $dadoscc['bin'],
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => strlen($dadoscc['cvv']) > 3 ? '****':'***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $info['saldo'],
        '{atual}' => '1',
        '{quantidade}' => sizeof($result),
        '{nome}' => $nome,
        '{id}' => $chat_id,
        '{nomecc}' => (!empty($dadoscc['nome'])) ? maskstring($dadoscc['nome']) : '',
        '{cpf}'     => (!empty($dadoscc['cpf'])) ? maskstring($dadoscc['cpf']) : ''
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message_id,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @return bool|string
 * @throws ErrorException
 */
function bankseach($message){

    $chat_id = $message["chat"]["id"];
    $msgconf = getMessage('exBank');

    $txt = strtr($msgconf['msg'] ,[
        '{nome}'    =>  $message['from']['first_name'],
        '{id}'      =>  $chat_id
    ]);

    return bot('editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $msgconf['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param array $message
 * @return bool|string
 * @throws ErrorException
 */
function banco(array $message){
    $confmsg  = getMessage('selectseachbancodb');

    $btns = $confmsg['btns'];
    $userId = $message['chat']['id'];

    $query = buscap($message['text'] , ['/bank' , '/banco'] , ['banco']);
    if (empty($query)){

        $msgconf = getMessage('exBank');
        $txt = strtr($msgconf['msg'] ,[
            '{nome}'    =>  $message['from']['first_name'],
            '{id}'      =>  $userId
        ]);

        return bot('sendMessage',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $userId ,
                'text' => $txt,
                'reply_markup' => ['inline_keyboard' => $msgconf['btns']],
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $msgconf['format']
            )
        );
    }

    $conf = confUsers($userId);
    $conf['search'] = [
        'type' => 'bank',
        'value' => $query
    ];
    salveConfUsers($userId , $conf);

    return bot('sendMessage' , [
        'chat_id' => $userId,
        'reply_to_message_id' => $message['message_id'] ,
        'message_id' => $message['message_id'],
        'parse_mode' => $confmsg['format'],
        'text' => $confmsg['msg'],
        'reply_markup' => ['inline_keyboard' => $btns
        ]
    ]);
}

/**
 * @param $message
 * @param string $query
 * @return bool|string
 * @throws ErrorException
 */
function selectdbccunbank( $message , $query = '' ){

    $chat_id = $message['chat']['id'];
    $confuser = confUsers($chat_id);
    $query = $confuser['search']['value'];

    $msgbot = bot('editMessageText',
        array(
            'chat_id' => $chat_id ,
            'text' => '*🔎 AGUARDE ESTOU BUSCANDO PELO BANCO *_ '.$query.' _ 🏦',
            'reply_to_message_id' => $message['message_id'],
            'message_id' => $message['message_id'],
            'parse_mode' => 'Markdown'
        )
    );

    $message_id = json_decode($msgbot , true)['result']['message_id'];

    if (empty($query)){
        $message['message_id'] = $message_id;
        return bankseach($message);
    }

    $db = getConnection();
    $info = getInfoUser($chat_id);

    try{
        $result = [];
        $ccs = [];
        $sql = $db->prepare('SELECT * FROM `ccs` WHERE `banco` LIKE :query and sale = 0 ORDER BY rand()');
        $sql->execute([
            ':query' => '%'.antinjectionP($query).'%'
        ]);
        $ccsFecth = $sql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ccsFecth as $rows){
            $result[] = $rows['id'];
            $rows['bin'] = substr($rows['cc'] , 0,6).'**********';
            $ccs[] = $rows;
        }

        if (count($ccs) == 0 ){
            $confsembank = getMessage('semccbank');
            $text = strtr($confsembank['msg'],
                [
                    '{banco}' =>  $query ,
                    '{nome}' => strip_tags($message['from']['first_name']),
                    '{id}' => $chat_id
                ]
            );
            return bot('editMessageText',
                array(
                    'message_id' => $message_id ,
                    'chat_id'=> $chat_id ,
                    'text' => $text,
                    'parse_mode' => $confsembank['format'] ,
                    'reply_markup' => ['inline_keyboard' => $confsembank['btns']]
                )
            );
        }

        $confuser = confUsers($chat_id);
        $confuser['rows'] = [
            'type' => 'banco',
            'ids' => $result
        ];
        salveConfUsers($chat_id , $confuser);

        $dadoscc = $ccs[0];
        $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
        $valorbanco = getPrice($dadoscc['banco'] , false);
        $valorlevel = getPrice($dadoscc['nivel'] , true);

        if ($valorbin > 0){
            $valor = $valorbin;
        }else if ($valorbanco > 0){
            $valor = $valorbanco;
        }else{
            $valor = $valorlevel;
        }

        $msgconf = getMessage('previewcard');
        $btns = $msgconf['btns'];
        foreach ($msgconf['btns'] as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btncomprar'){
                    $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
                }
            }
        }

        $text = strtr($msgconf['msg'] , [
            '{bin}' => substr( $dadoscc['cc'] , 0 , 6).'**********',
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => '***',
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{level}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{saldo}' => $info['saldo'],
            '{atual}' => 1,
            '{quantidade}' => sizeof($ccs),
            '{nome}' => $info['nome'],
            '{id}' => $chat_id,
        ]);

        return bot(
            'editMessageText',
            array(
                'message_id' => $message_id,
                'chat_id' => $chat_id ,
                'text' => $text,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $msgconf['format']
            )
        );
    }catch (Exception | Throwable $e){
        $confsembank = getMessage('semccbank');
        $text = strtr($confsembank['msg'],
            [
                '{banco}' =>  $query ,
                '{nome}' => strip_tags($message['from']['first_name']),
                '{id}' => $chat_id
            ]
        );
        return bot('editMessageText',array( 'message_id' => $message_id , 'chat_id'=> $chat_id , 'text' => $text,'parse_mode' => $confsembank['format'] , 'reply_markup' => ['inline_keyboard' => $confsembank['btns']]));
    }
}

/**
 * @param $message
 * @param string $query
 * @return bool|string
 * @throws ErrorException
 */
function selectdbfullbank( $message , $query = '' ){

    $chat_id = $message['chat']['id'];
    $confuser = confUsers($chat_id);
    $query = $confuser['search']['value'];

    $msgbot = bot('editMessageText',
        array(
            'chat_id' => $chat_id ,
            'text' => '*🔎 AGUARDE ESTOU BUSCANDO PELO BANCO *_ '.$query.' _ 🏦',
            'reply_to_message_id' => $message['message_id'],
            'message_id' => $message['message_id'],
            'parse_mode' => 'Markdown'
        )
    );

    $message_id = json_decode($msgbot , true)['result']['message_id'];

    if (empty($query)){
        $message['message_id'] = $message_id;
        return bankseach($message);
    }

    $db = getConnection();
    $info = getInfoUser($chat_id);

    try{
        $result = [];
        $ccs = [];
        $sql = $db->prepare('SELECT * FROM `ccs_full` WHERE `banco` LIKE :query and sale = 0 ORDER BY rand()');
        $sql->execute([':query' => '%'.antinjectionP($query).'%']);
        $ccsFecth = $sql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ccsFecth as $rows){
            $result[] = $rows['id'];
            $rows['bin'] = substr($rows['cc'] , 0,6).'**********';
            $ccs[] = $rows;
        }

        if (count($ccs) == 0 ){
            $confsembank = getMessage('semccbank');
            $text = strtr($confsembank['msg'],
                [
                    '{banco}' =>  $query ,
                    '{nome}' => strip_tags($message['from']['first_name']),
                    '{id}' => $chat_id
                ]
            );
            return bot('editMessageText',
                array(
                    'message_id' => $message_id ,
                    'chat_id'=> $chat_id ,
                    'text' => $text,
                    'parse_mode' => $confsembank['format'] ,
                    'reply_markup' => ['inline_keyboard' => $confsembank['btns']]
                )
            );
        }

        $confuser = confUsers($chat_id);
        $confuser['rows_full'] = [
            'type' => 'banco',
            'ids' => $result
        ];
        salveConfUsers($chat_id , $confuser);

        $dadoscc = $ccs[0];
        $valorbin = getPriceFull(substr($dadoscc['cc'] , 0 , 6) , false);
        $valorbanco = getPriceFull($dadoscc['banco'] , false);
        $valorlevel = getPriceFull($dadoscc['nivel'] , true);

        if ($valorbin > 0){
            $valor = $valorbin;
        }else if ($valorbanco > 0){
            $valor = $valorbanco;
        }else{
            $valor = $valorlevel;
        }

        $msgconf = getMessage('previewcardccfull');
        $btns = $msgconf['btns'];
        foreach ($msgconf['btns'] as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btncomprarccfull'){
                    $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
                }
            }
        }

        $text = strtr($msgconf['msg'] , [
            '{bin}' => substr( $dadoscc['cc'] , 0 , 6).'**********',
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => '***',
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{level}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{saldo}' => $info['saldo'],
            '{atual}' => '1',
            '{quantidade}' => sizeof($result),
            '{nome}' => $info['nome'],
            '{id}'      => $chat_id,
            '{nomecc}' => (!empty($dadoscc['nome'])) ? maskstring($dadoscc['nome']) : '',
            '{cpf}'     => (!empty($dadoscc['cpf'])) ? maskstring($dadoscc['cpf']) : ''
        ]);

        return bot(
            'editMessageText',
            array(
                'message_id' => $message_id,
                'chat_id' => $chat_id ,
                'text' => $text,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $msgconf['format']
            )
        );
    }catch (Exception | Throwable $e){
        $confsembank = getMessage('semccbank');
        $text = strtr($confsembank['msg'],
            [
                '{banco}' =>  $query ,
                '{nome}' => strip_tags($message['from']['first_name']),
                '{id}' => $chat_id
            ]
        );
        return bot('editMessageText',array( 'message_id' => $message_id , 'chat_id'=> $chat_id , 'text' => $text,'parse_mode' => $confsembank['format'] , 'reply_markup' => ['inline_keyboard' => $confsembank['btns']]));
    }
}

/**
 * @param $message
 * @return bool|string
 * @throws ErrorException
 */
function paies($message){

    $chat_id = $message['chat']['id'];
    $db = getConnection();
    $cardsTotal = $db->prepare("SELECT COUNT(`cc`) as total FROM ccs where sale = 0");
    $cardsTotal->execute();
    $cardsTotal = $cardsTotal->fetch(PDO::FETCH_ASSOC)['total'];

    $buttons = [];
    $confUser = confUsers($chat_id);
    $confUser['pais']['paises'] = [];

    $key = 1;
    foreach ($db->query("SELECT DISTINCT `pais` FROM ccs where sale = 0") as $rows){
        if (!empty($rows['pais'])){
            $buttons[] = [
                'text' => strtoupper($rows['pais']),
                "callback_data" => "selecpais_".$key
            ];
            $confUser['pais']['paises'][$key] = $rows['pais'];
            ++$key;
        }
    }

    salveConfUsers($chat_id, $confUser);

    if (count($buttons) == 0){
        $menu['inline_keyboard'] = [[['text'=> '« volta','callback_data'=>"volta_loja"]] ];
        return bot(
            'editMessageText',array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $chat_id ,
                'text' => '* ❌ ESTOU SEM CARTÕES NO MOMENTO !*',
                "reply_markup" =>$menu,
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => 'Markdown'
            )
        );
    }


    $confmsg = getMessage('menupaises');

    $txt = strtr($confmsg['msg'] ,[
        '{total}' => $cardsTotal,
        '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
        '{id}' => $chat_id
    ]);

    $buttons = array_merge(array_chunk($buttons , 2) , $confmsg['btns']);
    return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $txt,
            'reply_markup' =>['inline_keyboard' => $buttons],
            'reply_to_message_id'=> $message['message_id'] ,
            'parse_mode' => $confmsg['format'])
    );
}

/**
 * @param $message
 * @param $query
 * @param $option
 * @return bool|string
 * @throws ErrorException
 */
function selecpais($message ,  $query , $option)
{
    $chat_id = $message["chat"]["id"];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $menu =  ['inline_keyboard' => [[], ]];
    $conf = openConf('confbot');
    $db = getConnection();

    $butoes = [];
    $confuser = confUsers($chat_id);

    $country = $confuser['pais']['paises'][$option];

    $cardsTotal = $db->prepare("SELECT COUNT(`cc`) as total FROM ccs WHERE `pais` = :country");
    $cardsTotal->execute([":country" => $country]);
    $cardsTotal = $cardsTotal->fetch(PDO::FETCH_ASSOC)['total'];

    $confmsgpaisselect = getMessage('selectnivelfrompais');

    $text = $confmsgpaisselect['msg'];

    $template = getstrBot($text , '{:' , ':}' , 1);
    $text = str_replace("{:".$template.":}" , '', $text);

    $table = '';
    $confuser['pais']['niveis'] = [];
    $k = 1;
    foreach ($db->query("SELECT DISTINCT `nivel` FROM ccs WHERE `pais` = '$country'") as $rows){

        $valor = getPrice($rows['nivel'] , true);
        $table .= strtr($template , [
                ':nivel' => strtoupper($rows['nivel']),
                ':valor' => $valor
            ])."\n";


        if (!empty($conf['showpricebtn']) and $conf['showpricebtn'] == true){
            $butoes[] = ['text'=> strtoupper($rows['nivel']). " - R$ {$valor}",'callback_data'=>"paiesnivel_{$option}_".$k];
        }else{
            $butoes[] = ['text'=> strtoupper($rows['nivel']),'callback_data'=>"paiesnivel_{$option}_".$k];
        }
        $confuser['pais']['niveis'][$k] = $rows['nivel'];
        ++$k;
    }

    salveConfUsers($chat_id , $confuser);

    $text = strtr($text ,[
        '{tabela}' => $table,
        '{nome}' => $nome,
        '{total}' => $cardsTotal,
        '{pais}' => $country,
        '{id}'  => $chat_id
    ]);

    if (count($butoes) == 0){
        $menu['inline_keyboard'] = [[['text'=>  '<< Volta','callback_data'=>"volta_loja"] , ['text'=> '🌎 Troca pais','callback_data'=>"paies"]]];
        $txt = "*❌ | OPS , ESTOU SEM CARTÕES COM ESTE LEVEL !*";
        return bot("editMessageText",array( "message_id" => $message['message_id'] , "chat_id"=> $chat_id , "text" => $txt,"reply_markup" =>$menu,"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown'));
    }

    $btns = array_merge(array_chunk($butoes , 2) , $confmsgpaisselect['btns']);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $confmsgpaisselect['format']
        )
    );

}

/**
 * @param $message
 * @param $query
 * @param $option
 * @param $nivel
 * @return bool|string
 * @throws ErrorException
 */
function paiesnivel($message , $query , $option , $nivel ){
    $chat_id = $message["chat"]["id"];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $idquery = $query['id'];
    $db = getConnection();
    $info = getInfoUser($chat_id);

    if ($info == null){
        bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro ,manda /start para se registra!!","show_alert"=> true,"cache_time" =>10));
        return false;
    }

    $confuser = confUsers($chat_id);
    $pais = $confuser['pais']['paises'][$option];
    $nivelString = $confuser['pais']['niveis'][$nivel];
    $confuser['pais']['bandeiras'] = [];
    $buttons = [];
    $key = 1;
    foreach ($db->query("SELECT distinct bandeira FROM ccs WHERE `pais` = '$pais' AND `nivel` = '$nivelString'") as $value) {
        $confuser['pais']['bandeiras'][$key] = $value['bandeira'];
        $buttons[] = [
            'text' => $value['bandeira'] ,
            "callback_data" => 'paisselec_'.$key.'_'.$nivel."_".$option
        ];
        ++$key;
    }
    salveConfUsers($chat_id, $confuser);
    $msgconfselecban = getMessage('paisselectbandeira');
    $text = strtr($msgconfselecban['msg'] , [
        '{pais}' => $pais,
        '{nivel}' => $nivelString ,
        '{nome}' => $nome ,
        '{id}' => $chat_id
    ]);

    $btns = $msgconfselecban['btns'];
    foreach ($btns as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'trocanivelpais'){
                $btns[$a][$b]['callback_data'] = str_replace('{option}' , $option , $btn['callback_data']);
            }
        }
    }

    $btns = array_merge(array_chunk($buttons , 2) , $btns);

    return bot('editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfselecban['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $bandeira
 * @param $nivel
 * @param $pais
 * @return bool|string
 * @throws ErrorException
 */
function paisselec($message , $query , $bandeira , $nivel , $pais){

    $chat_id = $message["chat"]["id"];
    $idquery = $query['id'];

    $db = getConnection();
    $ccs = [];
    $ids = [];

    $confuser = confUsers($chat_id);
    $bandeiraString = $confuser['pais']['bandeiras'][$bandeira];
    $nivelString    = $confuser['pais']['niveis'][$nivel];
    $paisString     = $confuser['pais']['paises'][$pais];

    foreach ($db->query("SELECT * FROM ccs WHERE `pais` = '$paisString' AND `nivel` = '$nivelString' AND `bandeira` = '$bandeiraString' and sale = 0 ORDER BY rand()") as $rows) {
        $rows['bin'] = substr($rows['cc'] , 0,6).'**********';
        $ccs[] = $rows;
        $ids[] = $rows['id'];
    }


    $info = getInfoUser($chat_id);
    if ($info == null){ bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro ,manda /start para se registra!!","show_alert"=> true,"cache_time" =>10));
        return false;
    }

    if (count($ccs) == 0 ){
        return bot("editMessageText",array( "message_id" => $message['message_id'] , "chat_id"=> $chat_id , "text" => mb_strtoupper("*❌ Desculpe , mas não ha nenhum cartão !*"),"parse_mode" => 'Markdown'));
    }

    $confuser['rows'] = [
        'type' => 'pais',
        'ids' => $ids
    ];

    salveConfUsers($chat_id , $confuser);

    $dadoscc = $ccs[0];
    $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPrice($dadoscc['banco'] , false);
    $valorlevel = getPrice($dadoscc['nivel'] , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcard');

    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'btncomprar'){
                $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
            }
        }
    }

    $nome = strip_tags($message['reply_to_message']['from']['first_name']);

    $text = strtr($msgconf['msg'] , [
        '{bin}' => $dadoscc['bin'],
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => preg_replace("/[0-9]/","*", $dadoscc['cvv'] ),
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $info['saldo'],
        '{atual}' => '1',
        '{quantidade}' => sizeof($ccs),
        '{nome}' => $nome,
        '{id}' => $chat_id,
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'],
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );

}

/**
 * @param $message
 * @param $query
 * @param $id
 * @param $position
 * @return bool|string
 * @throws ErrorException
 */
function ProcessOrder($message , $query , $id , $position){

    $chat_id = $message["chat"]["id"];
    $idquery = $query['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $conf = openConf('confbot');
    $confuser = confUsers($chat_id);

    $talsk = getTalsk($chat_id , 'comprar');
    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'comprar');
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Por favor , espere a compra anterior acabar.","show_alert"=> false,"cache_time" => 10));
        }
    }

    CreateTask($chat_id , 'comprar');

    $db = getConnection();
    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $sqlcc = $db->prepare('select * from ccs where id = :id');
    $sqlcc->execute(['id' => $id]);
    $dadoscc = $sqlcc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){
        DellTalsk($chat_id , 'comprar');

        $ids = $confuser['rows']['ids'];
        foreach ($ids as $key => $value) {
            if ($value == $id){
                unset($ids[$key]);
            }
        }

        $confuser['rows']['ids'] = array_values($ids);
        salveConfUsers($chat_id , $confuser);

        $confcardproccessed = getMessage('cardProcessed');
        $btns = $confcardproccessed['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if (str_contains($btn['callback_data'], 'altercard')){
                    $btns[$a][$b]['callback_data'] = str_replace('_0' , '_'.$position , $btn['callback_data']);
                }
            }
        }
        $text = strtr($confcardproccessed['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);
        return bot('editMessageText',array( 'message_id' => $message['message_id']  , 'chat_id'=> $chat_id , 'text' => $text,'reply_to_message_id'=> $message['message_id'], 'parse_mode' => $confcardproccessed['format'],'reply_markup' =>['inline_keyboard' => $confcardproccessed['btns']]));
    }

    if ($db->query("SELECT COUNT(*) as total FROM `ccscompradas` WHERE `idcc` = '{$dadoscc['id']}'")->fetch()['total'] > 0){
        DellTalsk($chat_id , 'comprar');
        $condcardsale = getMessage('cardsale');
        $text = strtr($condcardsale['msg'],[
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']) ,
            '{id}'  => $chat_id
        ]);
        bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $chat_id ,
                'text' => $text,
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $condcardsale['format']
            )
        );
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "cartão ja vendido!!","show_alert"=> true,"cache_time" => 10 ));
    }

    $level = $dadoscc['nivel'];
    $valorbin = getPrice(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPrice($dadoscc['banco'] , false);
    $valorlevel = getPrice($level , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    if ($valor > $info['saldo']){
        DellTalsk($chat_id , 'comprar');
        $txt = getMessage('semSaldo')['msg'];
        return bot('answerCallbackQuery',array("callback_query_id" => $idquery , "text" => $txt,"show_alert"=> true,"cache_time" => 10));
    }

    if (!empty($conf['checkorder']) and  $conf['checkorder'] == true){

        sale($id , 1);

        $confproccess = getMessage('processcard');
        $text = strtr($confproccess['msg'], [
                '{id}' => $chat_id ,
                '{nome}' => $nome
            ]
        );

        $msgbot = bot(
            'editMessageText',
            array(
                'message_id'=> $message['message_id'] ,
                'chat_id'=> $chat_id ,
                'text' => $text,
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confproccess['format']
            )
        );

        $message_ids = json_decode($msgbot , true)['result']['message_id'];
        $confchks = getCheckerType('checkerorder' );
        $checker = 2;

        foreach ($confchks as $value) {
            $checker = checker($dadoscc['cc']."|".$dadoscc['mes']."|".$dadoscc['ano']."|".$dadoscc['cvv'] , $value['keychecker']  , 'compra de cc' , $value);
            $url = $value['url'];
            if ($checker == 0 || $checker == 1){
                break;
            }
        }

        if ($checker == 0){
            if (!removesaldo($chat_id , $valor)){
                return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
            }
            $fakedados = json_decode(request('https://api.priv-serverbots.store/?api=dados'),true);
            $dadoscc['nome'] = $fakedados['nome'];
            $dadoscc['cpf'] = $fakedados['cpf'];
            $dadoscc['valor'] = $valor;
            $dadoscc['dt_nasc'] = $fakedados['dt_nasc'];
            $type_sale = $confuser['rows']['type'];

            salvacompra($dadoscc , $chat_id , $type_sale);
            deletecc($id);

            $buttons = [];
            if (!empty($conf['reembolso'])){
                if ($conf['reembolso'] == true){
                    $buttons[] = [['text' => getBtn('reembolso')['text'] , 'callback_data'=> 'reembolso_'.$dadoscc['id']]];
                }
            }

            if (!empty($conf['LinkOfClientes'])){
                if (strpos($conf['LinkOfClientes'] , 't.me')){
                    $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
                }else{
                    $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
                }
            }

            $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
            $info2 = getInfoUser($chat_id);

            $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
            $confdrop = getMessage('formatdrop');

            $textDrop = strtr($confdrop['msg'] , [
                '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
                '{id}' => $chat_id,
                '{saldo}' => $info2['saldo'],
                '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
                '{cc}' => $dadoscc['cc'],
                '{mes}' => $dadoscc['mes'],
                '{ano}' => $dadoscc['ano'],
                '{cvv}' => $dadoscc['cvv'],
                '{bandeira}' => $dadoscc['bandeira'],
                '{banco}' => $dadoscc['banco'],
                '{tipo}' => $dadoscc['tipo'],
                '{nivel}' => $dadoscc['nivel'],
                '{pais}' => $dadoscc['pais'],
                '{valor}' => $valor,
                '{nomecc}' => $fakedados['nome'],
                '{cpf}' => $fakedados['cpf'],
                '{dt_nasc}' => $fakedados['dt_nasc']
            ]);

            $btns = $confdrop['btns'];
            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btnordernow'){
                        $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                    }
                }
            }

            $btns = array_merge($btns ,  $buttons );
            bot('editMessageText',
                array(
                    'message_id' => $message['message_id'] ,
                    'chat_id' => $chat_id ,
                    'text' => $textDrop,
                    'reply_markup' => ['inline_keyboard' => $btns],
                    'reply_to_message_id'=> $message['message_id'],
                    'parse_mode' => $confdrop['format']
                )
            );

            if (getMessageNoti('newcardvendido') == true){
                $confnotify = getMessage('newcardvendido');
                $notifyText = strtr($confnotify['msg'] , [
                    '{data}' => date("d/m/Y H:i:s"),
                    '{nome}' => strip_tags($info['nome']),
                    '{id}' => $chat_id,
                    '{valor}' => $valor,
                    '{ban}' => $dadoscc['bandeira'],
                    '{nivel}' => $dadoscc['nivel']
                ]);

                bot('sendMessage' , array(
                    'chat_id' => $conf['notify'] ,
                    'text' => $notifyText,
                    'parse_mode' => $confnotify['format'],
                    'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
                ));
            }

            if (!empty($conf['vendas'])){
                if ($conf['vendas'] == true){
                    foreach ($conf['chats'] as $chatnot) {
                        $text = "🛒 Nova venda feita\n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n⚙Checker usado:\n -url: {$url}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                        bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                    }
                }
            }

            DellTalsk($chat_id , 'comprar');
            return false;
        }else if ($checker == 1){
            $dadoscc['url'] = $url;
            $dadoscc['type_die'] = 'comprar';
            salveccdies($dadoscc);
            deletecc($dadoscc['id']);

            $conccdie = getMessage('cccheckdieccun');
            $txt = strtr($conccdie['msg'] ,[
                '{user}' => $conf['userDono'],
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]);
            $btns = $conccdie['btns'];
            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btnescolheoutrocc'){
                        $btns[$a][$b]['callback_data'] = str_replace('{posstion}' , $position , $btn['callback_data']);
                    }
                }
            }

            bot('editMessageText',
                array(
                    'message_id' => $message_ids,
                    'chat_id' => $chat_id ,
                    'text' => $txt,
                    'reply_markup' =>['inline_keyboard' =>$btns],
                    'reply_to_message_id' => $message['message_id'],
                    'parse_mode' => $conccdie['format']
                )
            );

            $ids = $confuser['rows']['ids'];
            foreach ($ids as $key => $value) {
                if ($value == $id){
                    unset($ids[$key]);
                }
            }
            $confuser['rows']['ids'] = array_values($ids);
            salveConfUsers($chat_id , $confuser);

            DellTalsk($chat_id , 'comprar');
            return false;
        }else{
            sale($id , 0);
            $conferro = getMessage('errorchecker');
            $txt = strtr($conferro['msg'],[
                '{user}' => $conf['userDono'],
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]);
            $btns = $conferro['btns'];

            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btntentenovament'){
                        $btns[$a][$b]['callback_data'] = str_replace(['{idcard}' , '_0'] , [$id, '_'.$position] , $btn['callback_data']);
                    }
                    if ($btn['role'] == 'btnescolheoutrocc'){
                        $btns[$a][$b]['callback_data'] = str_replace('{posstion}' , $position , $btn['callback_data']);
                    }
                }
            }

            bot('editMessageText',
                array(
                    'message_id' => $message_ids,
                    'chat_id'=> $chat_id ,
                    'text' => $txt,
                    'reply_markup' => ['inline_keyboard' => $btns],
                    'reply_to_message_id'=> $message['message_id'],
                    'parse_mode' => $conferro['format']
                )
            );

            foreach ($conf['chats'] as $value) {
                bot("sendMessage" ,
                    array(
                        "chat_id" => $value , "text" => "❌ | possivel error no checker na comprar\n\nVerifique se os checkers estão ok\nVeja os logs para obter mais detalhes do erro!"));
            }

            DellTalsk($chat_id , 'comprar');
            return false;
        }
    }else{
        if (!removesaldo($chat_id , $valor)){
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
        }
        $fakedados = json_decode(request('https://api.priv-serverbots.store/?api=dados'),true);
        $dadoscc['nome'] = $fakedados['nome'];
        $dadoscc['cpf'] = $fakedados['cpf'];
        $dadoscc['valor'] = $valor;
        $dadoscc['dt_nasc'] = $fakedados['dt_nasc'];
        $type_sale = $confuser['rows']['type'];

        salvacompra($dadoscc , $chat_id , $type_sale);
        deletecc($id);

        $buttons = [];
        if (!empty($conf['reembolso'])){
            if ($conf['reembolso'] == true){
                $buttons[] = [["text" => getBtn('reembolso')['text'] , 'callback_data'=>"reembolso_{$dadoscc['id']}"]];
            }
        }

        if (!empty($conf['LinkOfClientes'])){
            if (strpos($conf['LinkOfClientes'] , 't.me')){
                $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
            }else{
                $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
            }
        }

        $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
        $info2 = getInfoUser($chat_id);

        $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
        $confdrop = getMessage('formatdrop');

        $textDrop = strtr($confdrop['msg'] , [
            '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
            '{id}' => $chat_id,
            '{saldo}' => $info2['saldo'],
            '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{banco}' => $dadoscc['banco'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{nomecc}' => $fakedados['nome'],
            '{cpf}' => $fakedados['cpf'],
            '{dt_nasc}' => $fakedados['dt_nasc']
        ]);

        $btns = $confdrop['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btnordernow'){
                    $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                }
            }
        }

        $btns = array_merge($btns ,  $buttons );
        bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id' => $chat_id ,
                'text' => $textDrop,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confdrop['format']
            )
        );

        if (getMessageNoti('newcardvendido') == true){
            $confnotify = getMessage('newcardvendido');
            $notifyText = strtr($confnotify['msg'] , [
                '{data}' => date("d/m/Y H:i:s"),
                '{nome}' => strip_tags($info['nome']),
                '{id}' => $chat_id,
                '{valor}' => $valor,
                '{ban}' => $dadoscc['bandeira'],
                '{nivel}' => $dadoscc['nivel']
            ]);

            bot('sendMessage' , array(
                'chat_id' => $conf['notify'] ,
                'text' => $notifyText,
                'parse_mode' => $confnotify['format'],
                'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
            ));
        }


        if (!empty($conf['vendas'])){
            if ($conf['vendas'] == true){
                foreach ($conf['chats'] as $chatnot) {
                    $text = "🛒 Nova venda feita\n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                    bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                }
            }
        }

        DellTalsk($chat_id , 'comprar');
        return false;
    }
}

/**
 * @param $message
 * @param $query
 * @param $level
 * @return bool|string
 * @throws ErrorException
 */
function compraccfull($message,$query,$level){

    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $idquery = $query['id'];

    $confbot = openConf('confbot');

    if (!empty($confbot['modevenda'])){
        if ($confbot['modevenda'] == 'v2'){
            return searchadfull($message , $query , $level);
        }
    }

    $db = getConnection();
    $info = getInfoUser($chat_id);
    $btnvolta = getBtn('btnvolta')['text'];
    $menu =  ['inline_keyboard' => [[],]];
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>'volta_loja']];

    if ($info == null){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" =>10));
    }

    $confusers = confUsers($chat_id);
    $levelString = $confusers['ccfull']['niveis'][$level];

    $buttons = [];
    $key = 1;
    $confusers['ccfull']['bandeiras'][$level] = [];
    foreach ($db->query("SELECT distinct bandeira FROM ccs_full WHERE  nivel = '$levelString' and sale = 0") as $value) {
        $confusers['ccfull']['bandeiras'][$key] = $value['bandeira'];
        $buttons[] = [
            "text" => $value['bandeira'] ,
            "callback_data" => 'viewcardfull_'.$key.'_'.$level
        ];
        $key++;
    }

    salveConfUsers($chat_id , $confusers);

    $menu['inline_keyboard'] = array_chunk($buttons , 2);
    $menu['inline_keyboard'][] = [['text'=> $btnvolta,'callback_data'=>'ccfull']];
    $msgconf = getMessage('textescolhebandeira');
    $txt = strtr($msgconf['msg'],[
        '{level}' => $levelString,
        '{id}' =>  $chat_id,
        '{nome}' =>  $nome
    ]);

    return bot('editMessageText',array(
        'message_id' => $message['message_id'] ,
        'chat_id'=> $chat_id ,
        'text' => $txt,
        'reply_markup' =>$menu,
        'reply_to_message_id'=> $message['message_id'],
        'parse_mode' => $msgconf['format']
    ));
}

/**
 * @param $message
 * @param $query
 * @param $band
 * @param $level
 * @return bool|string
 * @throws ErrorException
 */
function viewcardfull($message , $query , $band , $level){

    $chat_id = $message['chat']['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $idquery = $query['id'];
    $info = getInfoUser($chat_id);

    if ($info == null){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $confuser = confUsers($chat_id);
    $saldo = $info['saldo'];
    $cclista = [];
    $ids = [];
    $levelString = $confuser['ccfull']['niveis'][$level];
    $bandeira  = $confuser['ccfull']['bandeiras'][$band];

    $db = getConnection();

    foreach ($db->query("SELECT * FROM ccs_full WHERE  nivel = '$levelString' AND `bandeira` = '$bandeira' and sale = 0 ORDER BY rand()") as $value) {
        $value['bin'] = substr($value['cc'] , 0,6).'**********';
        $ids[]  = $value['id'];
        $cclista[] = $value;
    }

    if (empty($cclista)){
        $msgconfsemlevel = getMessage('semcclevel');
        $text = strtr($msgconfsemlevel['msg'],[
            '{nivel}' => $levelString,
            '{bandeira}' => $bandeira ,
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);

        return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $msgconfsemlevel['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfsemlevel['format']
        ));
    }

    $confuser['rows_full'] = [
        'type' => 'unitarias',
        'ids' => $ids
    ];

    salveConfUsers($chat_id , $confuser);

    $dadoscc = $cclista[0];
    $valorbin = getPriceFull(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPriceFull($dadoscc['banco'] , false);
    $valorlevel = getPriceFull($dadoscc['nivel'] , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcardccfull');

    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if ($btn['role'] == 'btncomprarccfull'){
                $btns[$a][$b]['callback_data'] = str_replace('{idcard}' , $dadoscc['id'] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => $dadoscc['bin'],
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => '***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $saldo,
        '{atual}' => '1',
        '{quantidade}' => count($cclista),
        '{nome}' => $nome,
        '{id}' => $chat_id,
        '{nomecc}' => (!empty($dadoscc['nome'])) ? maskstring($dadoscc['nome']) : '',
        '{cpf}'     => (!empty($dadoscc['cpf'])) ? maskstring($dadoscc['cpf']) : ''
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $type
 * @param $position
 * @param false $order
 * @return bool|string
 * @throws ErrorException
 */
function altercardfull($message , $query , $type , $position , $order = false){

    $chat_id = $message['chat']['id'];
    $idquery = $query['id'];
    $info = getInfoUser($chat_id);
    $nome = $info['nome'];
    $saldo = $info['saldo'];
    $searchs = confUsers($chat_id);
    $cclista = $searchs['rows_full']['ids'];

    if ($type == 'prox'){
        if (!empty($cclista[ $position + 1 ])){
            $postio4n = $position +1;
        }else{
            if ($order == 'true'){
                if (!empty($cclista[ $position - 1 ])){
                    $postio4n = $position -1;
                }else{
                    $postio4n = 0;
                }
            }else{
                return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Não a próximo cartão!","show_alert"=> false,"cache_time" => 10));
            }
        }
    }else{
        if (!empty($cclista[$position -1 ])){
            $postio4n = $position -1;
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Não a cartão anterior !","show_alert"=> false,"cache_time" => 10));
        }
    }


    if (empty($cclista[$postio4n])){
        $msgconfsemlevel = getMessage('semcc');
        $text = strtr($msgconfsemlevel['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);

        return bot('editMessageText',array(
            'message_id' => $message['message_id'] ,
            'chat_id'=> $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $msgconfsemlevel['btns']],
            'reply_to_message_id'=> $message['message_id'],
            'parse_mode' => $msgconfsemlevel['format']
        ));
    }

    $id = $cclista[$postio4n];

    $db = getConnection();
    $dadoscc = $db->prepare('select * from ccs_full where id = :id and sale = 0');
    $dadoscc->execute(['id' => $id]);
    $dadoscc = $dadoscc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){

        $ids = $searchs['rows_full']['ids'];
        foreach ($ids as $key => $value) {
            if ($value == $id){
                unset($ids[$key]);
            }
        }
        $searchs['rows_full']['ids']  = array_values($searchs);
        salveConfUsers($chat_id , $searchs);

        $confcardproccess = getMessage('cardProcessed');
        $btns = $confcardproccess['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if (str_contains($btn['callback_data'], 'altercardfull')){
                    $btns[$a][$b]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }
        $text = strtr($confcardproccess['msg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);
        return bot('editMessageText',array( 'message_id' => $message['message_id']  , 'chat_id'=> $chat_id , 'text' => $text,'reply_to_message_id'=> $message['message_id'], 'parse_mode' => $confcardproccess['format'],'reply_markup' =>['inline_keyboard' => $confcardproccess['btns']]));
    }

    $valorbin = getPriceFull(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPriceFull($dadoscc['banco'] , false);
    $valorlevel = getPriceFull($dadoscc['nivel'] , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    $msgconf = getMessage('previewcardccfull');
    $btns = $msgconf['btns'];
    foreach ($msgconf['btns'] as $a => $c){
        foreach ($c as $b => $btn){
            if (str_contains($btn['callback_data'], 'altercardfull')){
                $btns[$a][$b]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
            }

            if ($btn['role'] == 'btncomprarccfull'){
                $btns[$a][$b]['callback_data'] = str_replace( ['{idcard}' , '_0'], [$dadoscc['id'] , '_'.$postio4n] , $btn['callback_data']);
            }
        }
    }

    $text = strtr($msgconf['msg'] , [
        '{bin}' => substr( $dadoscc['cc'] , 0 , 6).'**********',
        '{mes}' => $dadoscc['mes'],
        '{ano}' => $dadoscc['ano'],
        '{cvv}' => '***',
        '{bandeira}' => $dadoscc['bandeira'],
        '{tipo}' => $dadoscc['tipo'],
        '{level}' => $dadoscc['nivel'],
        '{banco}' => $dadoscc['banco'],
        '{pais}' => $dadoscc['pais'],
        '{valor}' => $valor,
        '{saldo}' => $saldo,
        '{atual}' => $postio4n +1,
        '{quantidade}' => sizeof($cclista),
        '{nome}' => $nome,
        '{id}'      => $chat_id,
        '{nomecc}' => (!empty($dadoscc['nome'])) ? maskstring($dadoscc['nome']) : '',
        '{cpf}'     => (!empty($dadoscc['cpf'])) ? maskstring($dadoscc['cpf']) : ''
    ]);

    return bot(
        'editMessageText',
        array(
            'message_id' => $message['message_id'] ,
            'chat_id' => $chat_id ,
            'text' => $text,
            'reply_markup' => ['inline_keyboard' => $btns],
            'reply_to_message_id' => $message['message_id'],
            'parse_mode' => $msgconf['format']
        )
    );
}

/**
 * @param $message
 * @param $query
 * @param $id
 * @param $position
 * @return bool|string
 * @throws ErrorException
 */
function ProcessOrderfull($message , $query , $id , $position){

    $chat_id = $message['chat']['id'];
    $idquery = $query['id'];
    $nome = strip_tags($message['reply_to_message']['from']['first_name']);
    $conf = openConf('confbot');
    $confuser = confUsers($chat_id);
    
    $talsk = getTalsk($chat_id , 'comprar');
    if (!empty($talsk)){
        if ($talsk['time'] < time()){
            DellTalsk($chat_id , 'comprar');
        }else{
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "Por favor , espere a compra anterior acabar.","show_alert"=> false,"cache_time" => 10));
        }
    }

    CreateTask($chat_id , 'comprar');

    $db = getConnection();
    $info = getInfoUser($chat_id);

    if (empty($info)){
        return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem registro , manda /start para se registra!!","show_alert"=> true,"cache_time" => 10));
    }

    $sqlcc = $db->prepare('select * from ccs_full where id = :id and sale = 0');
    $sqlcc->execute(['id' => $id]);
    $dadoscc = $sqlcc->fetch(PDO::FETCH_ASSOC);

    if (empty($dadoscc)){
        DellTalsk($chat_id , 'comprar');

        $ids = $confuser['rows_full']['ids'];
        foreach ($ids as $key => $value) {
            if ($value == $id){
                unset($ids[$key]);
            }
        }
        $confuser['rows_full']['ids'] = array_values($ids);
        salveConfUsers($chat_id , $confuser);

        $confcardproccess = getMessage('cardProcessedfull');
        $btns = $confcardproccess['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if (str_contains($btn['callback_data'], 'altercard')){
                    $btns[$a][$b]['callback_data'] = str_replace(['_0' , 'altercard'] , ['_'.$position , 'altercardfull'] , $btn['callback_data']);
                }
            }
        }
        $text = strtr($confcardproccess['msçg'],[
            '{nome}' => $nome ,
            '{id}' => $chat_id
        ]);
        return bot('editMessageText',array( 'message_id' => $message['message_id']  , 'chat_id'=> $chat_id , 'text' => $text,'reply_to_message_id'=> $message['message_id'], 'parse_mode' => $confcardproccess['format'],'reply_markup' =>['inline_keyboard' => $confcardproccess['btns']]));
    }

    $sqlExist = 'SELECT COUNT(*) as total FROM `ccs_full_buys` WHERE `idcc` = "'.$dadoscc['id'].'"';
    if ($db->query($sqlExist)->fetch()['total'] > 0){
        DellTalsk($chat_id , 'comprar');
        deleteccfull($dadoscc['id']);

        $condcardsale = getMessage('cardsale');
        $text = strtr($condcardsale['msg'],[
            '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']) ,
            '{id}'  => $chat_id
        ]);

        return bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id'=> $chat_id ,
                'text' => $text,
                'reply_to_message_id' => $message['message_id'],
                'parse_mode' => $condcardsale['format']
            )
        );
    }

    $level = $dadoscc['nivel'];
    $valorbin = getPriceFull(substr($dadoscc['cc'] , 0 , 6) , false);
    $valorbanco = getPriceFull($dadoscc['banco'] , false);
    $valorlevel = getPriceFull($level , true);

    if ($valorbin > 0){
        $valor = $valorbin;
    }else if ($valorbanco > 0){
        $valor = $valorbanco;
    }else{
        $valor = $valorlevel;
    }

    if ($valor > $info['saldo']){
        DellTalsk($chat_id , 'comprar');
        $txt = getMessage('semSaldo')['msg'];
        return bot('answerCallbackQuery',array('callback_query_id' => $idquery , 'text' => $txt,'show_alert'=> true,'cache_time' => 10));
    }

    if (!empty($conf['checkorder']) and  $conf['checkorder'] == true){

        saleFull($id , 1);
        $confproccess = getMessage('processcard');
        $text = strtr($confproccess['msg'],
            [
                '{id}' => $chat_id ,
                '{nome}' => $nome
            ]
        );

        $msgbot = bot(
            'editMessageText',array(
                'message_id'=> $message['message_id'] ,
                'chat_id'=> $chat_id ,
                'text' => $text,
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confproccess['format']
            )
        );

        $message_ids = json_decode($msgbot , true)['result']['message_id'];

        $checker = 2;
        $confchks = getCheckerType('checkerorder' );

        foreach ($confchks as $value) {
            $checker = checker($dadoscc['cc']."|".$dadoscc['mes']."|".$dadoscc['ano']."|".$dadoscc['cvv'] , $value['keychecker']  , 'compra de cc', $value);
            $url = $value['url'];
            if ($checker == 0 || $checker == 1){
                break;
            }
        }

        if ($checker == 0){
            if (!removesaldo($chat_id , $valor)){
                return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
            }

            $dadoscc['valor'] = $valor;
            $type_sale = $confuser['rows_full']['type'];

            salvacomprafull($dadoscc , $chat_id , $type_sale);
            deleteccfull($id);

            $buttons = [];
            if (!empty($conf['reembolso'])){
                if ($conf['reembolso'] == true){
                    $buttons[] = [["text" => getBtn('reembolso')['text'] , 'callback_data'=>"reembolso_{$dadoscc['id']}_full"]];
                }
            }

            if (!empty($conf['LinkOfClientes'])){
                if (strpos($conf['LinkOfClientes'] , 't.me')){
                    $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
                }else{
                    $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
                }
            }

            $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
            $info2 = getInfoUser($chat_id);

            $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
            $confdrop = getMessage('formatdropfull');

            $textDrop = strtr($confdrop['msg'] , [
                '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
                '{id}' => $chat_id,
                '{saldo}' => $info2['saldo'],
                '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
                '{cc}' => $dadoscc['cc'],
                '{mes}' => $dadoscc['mes'],
                '{ano}' => $dadoscc['ano'],
                '{cvv}' => $dadoscc['cvv'],
                '{bandeira}' => $dadoscc['bandeira'],
                '{banco}' => $dadoscc['banco'],
                '{tipo}' => $dadoscc['tipo'],
                '{nivel}' => $dadoscc['nivel'],
                '{pais}' => $dadoscc['pais'],
                '{valor}' => $valor,
                '{nomecc}' => $dadoscc['nome'],
                '{cpf}' => $dadoscc['cpf']
            ]);

            $btns = $confdrop['btns'];
            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btnordernow'){
                        $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                    }
                }
            }

            $btns = array_merge($btns ,  $buttons );
            bot('editMessageText',
                array(
                    'message_id' => $message['message_id'] ,
                    'chat_id' => $chat_id ,
                    'text' => $textDrop,
                    'reply_markup' => ['inline_keyboard' => $btns],
                    'reply_to_message_id'=> $message['message_id'],
                    'parse_mode' => $confdrop['format']
                )
            );

            if (getMessageNoti('newcardvendido') == true){
                $confnotify = getMessage('newcardvendido');
                $notifyText = strtr($confnotify['msg'] , [
                    '{data}' => date("d/m/Y H:i:s"),
                    '{nome}' => strip_tags($info['nome']),
                    '{id}' => $chat_id,
                    '{valor}' => $valor,
                    '{ban}' => $dadoscc['bandeira'],
                    '{nivel}' => $dadoscc['nivel']
                ]);

                bot('sendMessage' , array(
                    'chat_id' => $conf['notify'] ,
                    'text' => $notifyText,
                    'parse_mode' => $confnotify['format'],
                    'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
                ));
            }

            if (!empty($conf['vendas'])){
                if ($conf['vendas'] == true){
                    foreach ($conf['chats'] as $chatnot) {
                        $text = "🛒 Nova venda feita - cc full\n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']} - {$dadoscc['nome']} {$dadoscc['cpf']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n⚙Checker usado:\n -url: {$url}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                        bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                    }
                }
            }

            DellTalsk($chat_id , 'comprar');
            return false;
        }else if ($checker == 1){
            $dadoscc['url'] = $url;
            $dadoscc['type_die'] = 'comprar-full';
            salveccdies($dadoscc);
            deleteccfull($dadoscc['id']);

            $conccdie = getMessage('cccheckdieccfull');
            $txt = strtr($conccdie['msg'] ,[
                '{user}', $conf['userDono'],
                '{nome}', strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}', $chat_id
            ]);
            $btns = $conccdie['btns'];
            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btnescolheoutrocc'){
                        $btns[$a][$b]['callback_data'] = str_replace('{posstion}' , $position , $btn['callback_data']);
                    }
                }
            }

            bot('editMessageText',
                array(
                    'message_id' => $message_ids,
                    'chat_id'=> $chat_id ,
                    'text' => $txt,
                    'reply_markup' =>['inline_keyboard' =>$btns],
                    'reply_to_message_id'=> $message['message_id'],
                    'parse_mode' => $conccdie['format']
                )
            );


            $ids = $confuser['rows_full']['ids'];
            foreach ($ids as $key => $value) {
                if ($value == $id){
                    unset($ids[$key]);
                }
            }
            $confuser['rows_full']['ids'] = array_values($ids);
            salveConfUsers($chat_id , $confuser);

            DellTalsk($chat_id , 'comprar');
            return false;
        }else{
            saleFull($id , 0);
            $conferro = getMessage('errorcheckerfull');
            $txt = strtr($conferro['msg'],[
                '{user}' => $conf['userDono'],
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name']),
                '{id}' => $chat_id
            ]);
            $btns = $conferro['btns'];

            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btntentenovament'){
                        $btns[$a][$b]['callback_data'] = str_replace(['{idcard}' , '_0'] , [$id, '_'.$position] , $btn['callback_data']);
                    }
                    if ($btn['role'] == 'btnescolheoutrocc'){
                        $btns[$a][$b]['callback_data'] = str_replace('{posstion}' , $position , $btn['callback_data']);
                    }
                }
            }

            bot('editMessageText',
                array(
                    'message_id' => $message_ids,
                    'chat_id'=> $chat_id ,
                    'text' => $txt,
                    'reply_markup' => ['inline_keyboard' => $btns],
                    'reply_to_message_id'=> $message['message_id'],
                    'parse_mode' => $conferro['format']
                )
            );

            foreach ($conf['chats'] as $value) {
                bot("sendMessage" , array("chat_id" => $value , "text" => "❌ | possivel error no checker na comprar\n\nVerifique se os checkers estão ok\nVeja os logs para obter mais detalhes do erro!"));
            }

            DellTalsk($chat_id , 'comprar');
            return false;
        }
    }else{
        if (!removesaldo($chat_id , $valor)){
            return bot("answerCallbackQuery",array("callback_query_id" => $idquery , "text" => "usuario sem saldo!","show_alert"=> false,"cache_time" => 10));
        }

        $dadoscc['valor'] = $valor;
        $type_sale = $confuser['rows_full']['type'];

        salvacomprafull($dadoscc , $chat_id , $type_sale);
        deleteccfull($id);

        $buttons = [];
        if (!empty($conf['reembolso'])){
            if ($conf['reembolso'] == true){
                $buttons[] = [["text" => getBtn('reembolso')['text'] , 'callback_data'=>"reembolso_{$dadoscc['id']}_full"]];
            }
        }

        if (!empty($conf['LinkOfClientes'])){
            if (strpos($conf['LinkOfClientes'] , 't.me')){
                $buttons[]  = [["text" => '👤 Grupo de clientes' , 'url'=> $conf['LinkOfClientes']]];
            }else{
                $buttons[] = [["text" => '👤 Grupo de clientes' , 'url'=> 't.me/'.$conf['LinkOfClientes']]];
            }
        }

        $bot = 't.me/'.json_decode(bot('getme' ,[]) , true)['result']['username'].'?start=recomeca';
        $info2 = getInfoUser($chat_id);

        $time = (!empty($conf['reembolso']['time'])) ? $conf['reembolso']['time'] : 5;
        $confdrop = getMessage('formatdropfull');

        $textDrop = strtr($confdrop['msg'] , [
            '{nomeuser}' => (!empty($info['nome']) ? strip_tags($info['nome']) : 'sem infor.'),
            '{id}' => $chat_id,
            '{saldo}' => $info2['saldo'],
            '{time}' => date('d/m/Y H:i' , strtotime("+{$time} minutes")),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{banco}' => $dadoscc['banco'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{pais}' => $dadoscc['pais'],
            '{valor}' => $valor,
            '{nomecc}' => $dadoscc['nome'],
            '{cpf}' => $dadoscc['cpf']
        ]);

        $btns = $confdrop['btns'];
        foreach ($btns as $a => $c){
            foreach ($c as $b => $btn){
                if ($btn['role'] == 'btnordernow'){
                    $btns[$a][$b]['url'] = str_replace('t.me/botuser' , $bot , $btn['url']);
                }
            }
        }

        $btns = array_merge($btns ,  $buttons );
        bot('editMessageText',
            array(
                'message_id' => $message['message_id'] ,
                'chat_id' => $chat_id ,
                'text' => $textDrop,
                'reply_markup' => ['inline_keyboard' => $btns],
                'reply_to_message_id'=> $message['message_id'],
                'parse_mode' => $confdrop['format']
            )
        );

        if (getMessageNoti('newcardvendido') == true){
            $confnotify = getMessage('newcardvendido');
            $notifyText = strtr($confnotify['msg'] , [
                '{data}' => date("d/m/Y H:i:s"),
                '{nome}' => strip_tags($info['nome']),
                '{id}' => $chat_id,
                '{valor}' => $valor,
                '{ban}' => $dadoscc['bandeira'],
                '{nivel}' => $dadoscc['nivel']
            ]);

            bot('sendMessage' , array(
                'chat_id' => $conf['notify'] ,
                'text' => $notifyText,
                'parse_mode' => $confnotify['format'],
                'reply_markup' => ['inline_keyboard' => $confnotify['btns']]
            ));
        }


        if (!empty($conf['vendas'])){
            if ($conf['vendas'] == true){
                foreach ($conf['chats'] as $chatnot) {
                    $text = "🛒 Nova venda feita - full \n\n👤 Usuario\n - id: {$chat_id}\n - nome: <a href='tg://user?id={$chat_id}'>".$info['nome']."</a>\n\n💰 Saldo\n - saldo antes da compra: {$info['saldo']}\n - valor: {$valor}\n - saldo restante: {$info2['saldo']}\n\n💳 Cartão:\n - cartão: {$dadoscc['cc']}|{$dadoscc['mes']}|{$dadoscc['ano']}|{$dadoscc['cvv']} - {$dadoscc['nome']} {$dadoscc['cpf']}\n - info: {$dadoscc['bandeira']}|{$dadoscc['tipo']}|{$dadoscc['nivel']}|{$dadoscc['banco']}|{$dadoscc['pais']}\n\n📅 Data da compra:\n - data: ".date('d/m/Y')."\n - hora: ".date('H:i:s')."\n";
                    bot("sendMessage" , ["chat_id" => $chatnot , "text" => $text , "parse_mode" => "html"]);
                }
            }
        }

        DellTalsk($chat_id , 'comprar');
        return false;
    }
}
<?php

set_time_limit(120);

function historico($message, $query, $args)
{
    $chat_id = $message['chat']['id'];
    $db = getConnection();
    if ($args[0] == 'pix') {
        $balance = [];
        $msgconf = getMessage('historicoPix');
        foreach ($db->query("SELECT * FROM recebidos WHERE chat_id = '$chat_id' order by id desc") as $value) {
            $balance[] = strtr($msgconf['msg'] , [
                '{id}' => !empty($value['txtid']) ? $value['txtid'] : $value['idtransacao'],
                '{valor}' => $value['valor'],
                '{type}'  => $value['payment'],
                '{data}' => date('d/m/Y' , strtotime($value['datapay'])),
                '{hora}' => date('H:i:s' , strtotime($value['datapay']))
            ]);
        }
        if (count($balance) <= 0) {
            $msgconf = getMessage('semSaldoCompra');
            return bot("editMessageText",
                array(
                    "message_id" => $message['message_id'],
                    "chat_id" => $chat_id,
                    "text" => $msgconf['msg'],
                    "reply_to_message_id" => $message['message_id'],
                    "parse_mode" => $msgconf['format'],
                    "reply_markup" => ['inline_keyboard' => $msgconf['btns']]
                )
            );
        }

        $split = array_chunk($balance, 4);
        $t = sizeof($split);
        $one = $split[0];
        $txt = "<b>🔎Mostrando 1 de {$t}</b>\n\n";
        $txt .= implode("\n", $one);
        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $msgconf['btns']],
            'parse_mode' => $msgconf['format']
        ]);

    } else if ($args[0] == 'gift') {
        $giftscomprados = [];
        $msgconf = getMessage('historiorecargamanual');
        foreach ($db->query("SELECT * FROM gifts WHERE cliente_id = '$chat_id' order by dt_used desc") as $value) {
            $giftscomprados[] = strtr($msgconf['msg'] , [
                    '{gift}' => $value['gift'],
                    '{valor}'   => $value['valor'],
                    '{vendedor}'    => $value['owner'],
                    '{data}' => date("d/m/Y H:i:s", $value['dt_used'])
                ])."\n";
        }

        if (count($giftscomprados) <= 0) {
            $msgconf = getMessage('semSaldoCompra');
            $txt = strtr($msgconf['msg'] ,[
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['chat']['first_name'])
            ]);
            return bot(
                'editMessageText',
                array(
                    'message_id' => $message['message_id'],
                    'chat_id' => $chat_id,
                    'text' => $txt,
                    'reply_to_message_id' => $message['message_id'],
                    'parse_mode' => $msgconf['format'],
                    'reply_markup' => ['inline_keyboard' => $msgconf['btns']]
                )
            );
        }
        $split = array_chunk($giftscomprados, 4);
        $t = sizeof($split);
        $one = $split[0];
        $txt = "<b>🔎Mostrando 1 de {$t}</b>\n\n";
        $txt .= implode('', $one);
        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $msgconf['btns']],
            'parse_mode' => $msgconf['format']
        ]);

    }else if ($args[0] == 'cc') {
        $msgconf = getMessage('cchistorico');
        $ccssql = $db->prepare("select * from ccscompradas c where cliente_id = '{$chat_id}' order by id desc limit 0,1;");
        $ccssql->execute();
        $dadoscc = $ccssql->fetch();
        $ccssqlt = $db->prepare("select count(*) as total from ccscompradas where cliente_id = '{$chat_id}'");
        $ccssqlt->execute();
        $total = $ccssqlt->fetch()['total'];

        if ($total <= 0) {
            $txtconf = getMessage('semComprascc');
            $txt = strtr($txtconf['msg'], [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name'])
            ]);

            return bot("editMessageText",
                array(
                    "message_id" => $message['message_id'],
                    "chat_id" => $chat_id, "text" => $txt,
                    "reply_to_message_id" => $message['message_id'],
                    "parse_mode" => 'html',
                    "reply_markup" => ['inline_keyboard' => $txtconf['btns']]
                )
            );
        }

        $txt = strtr($msgconf['msg'], [
            '{atual}' => '1',
            '{total}' => $total,
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{cpf}' => $dadoscc['cpf'],
            '{nome}' => $dadoscc['nome'],
            '{dt_nasc}' => $dadoscc['dt_nasc'],
            '{data}' => (!empty(explode(' ', $dadoscc['data'])[0]) ? explode(' ', $dadoscc['data'])[0] : ''),
            '{hora}' => (!empty(explode(' ', $dadoscc['data'])[1]) ? explode(' ', $dadoscc['data'])[1] : ''),
            '{valor}' => $dadoscc['valor_compra']
        ]);

        $btns = $msgconf['btns'];

        if ($dadoscc['timerefund'] > time() and $dadoscc['refund'] == 0) {
            $btnmsg = getBtn('reembolso');
            $btns[] = [[
                'text' => $btnmsg['text'] , 'callback_data' => strtr($btnmsg['data'] , [
                    '{id}' => $dadoscc['idcc']
                ])
            ]];
        }

        return bot('editMessageText',
            array(
                'message_id' => $message['message_id'],
                'chat_id' => $chat_id, "text" => $txt,
                'reply_to_message_id' => $message['message_id'],
                'reply_markup' => ['inline_keyboard' => $btns],
                'parse_mode' => $msgconf['format']
            )
        );

    }else if ($args[0] == 'mix'){
        $db = getConnectionSqlite();
        $sql = $db->prepare('SELECT idmix , COUNT(*) as totalcc, valor , MIN(date_compra) as datacompra   from mixs_vendidos mv WHERE cliente_id = :id GROUP by idmix ');
        $sql->execute([':id' => $chat_id]);
        $dadosmix = $sql->fetchAll(PDO::FETCH_ASSOC);

        if (count($dadosmix) <= 0 ){
            $txt = getMessage('semMixCompra');
            $text = strtr($txt['msg'], [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name'])
            ]);
            return bot(
                "editMessageText", [
                "message_id" => $message['message_id'],
                "chat_id" => $chat_id,
                "text" => $text,
                "reply_to_message_id" => $message['message_id'],
                "parse_mode" => $txt['format'],
                "reply_markup" => ['inline_keyboard' => $txt['btns']]
            ]);
        }

        $split = array_chunk($dadosmix , 4);
        $txt = "🔎 Mostrando 1 de ".count($split)."\n\n";
        $btns = [];
        foreach ($split[0] as $dadosmix){
            $txt .= "<b>🎲 Mix</b>\n<b>💈 Id:</b> {$dadosmix['idmix']}\n<b>🧮 Quantidade:</b> {$dadosmix['totalcc']} <b>(ccs)</b>\n<b>💵 Valor:</b> R$ {$dadosmix['valor']}\n<b>📅 Data da compra:</b> ".date('d/m/Y' , strtotime($dadosmix['datacompra'])).' ás '.date('H:i:s' , strtotime($dadosmix['datacompra']))."\n\n";
            $btns[] = [
                'text' => '📥 Baixa mix ('.$dadosmix['idmix'].')',
                'callback_data' => 'baixamix_'.$dadosmix['idmix']
            ];
        }

        $btns = array_chunk($btns , 2);
        $btns[] = [
            ['text' => '<<', 'callback_data' => 'balance_alterhistorico_ant_mix_0'] ,
            ['text' => '>>', 'callback_data' => 'balance_alterhistorico_prox_mix_0']
        ];
        $btns[] = [
            ['text' => getBtn('btnvolta')['text'], 'callback_data' => 'menu_infos']
        ];

        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $btns],
            'parse_mode' => 'html'
        ]);

    }else if ($args[0] == 'ccfull') {
        $msgconf = getMessage('cchistoricofull');
        $ccssql = $db->prepare("select * from ccs_full_buys c where cliente_id = '{$chat_id}' order by id desc limit 0,1;");
        $ccssql->execute();
        $dadoscc = $ccssql->fetch();

        $ccssqlt = $db->prepare("select count(*) as total from ccs_full_buys where cliente_id = '{$chat_id}'");
        $ccssqlt->execute();
        $total = $ccssqlt->fetch()['total'];

        if ($total <= 0) {
            $txtconf = getMessage('semComprascc');
            $txt = strtr($txtconf['msg'], [
                '{id}' => $chat_id,
                '{nome}' => strip_tags($message['reply_to_message']['from']['first_name'])
            ]);

            return bot("editMessageText",
                array(
                    "message_id" => $message['message_id'],
                    "chat_id" => $chat_id, "text" => $txt,
                    "reply_to_message_id" => $message['message_id'],
                    "parse_mode" => 'html',
                    "reply_markup" => ['inline_keyboard' => $txtconf['btns']]
                ));
        }

        $txt = strtr($msgconf['msg'], [
            '{atual}' => '1',
            '{total}' => $total,
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{cpf}' => $dadoscc['cpf'],
            '{nomecc}' => $dadoscc['nome'],
            '{data}' => (!empty(explode(' ', $dadoscc['data'])[0]) ? explode(' ', $dadoscc['data'])[0] : ''),
            '{hora}' => (!empty(explode(' ', $dadoscc['data'])[1]) ? explode(' ', $dadoscc['data'])[1] : ''),
            '{valor}' => $dadoscc['valor_compra']
        ]);

        $btns = $msgconf['btns'];

        if ($dadoscc['timerefund'] > time() and $dadoscc['refund'] == 0) {
            $btnmsg = getBtn('reembolso');
            $btns[] = [[
                'text' => $btnmsg['text'] , 'callback_data' => strtr($btnmsg['data'] , [
                    '{id}' => $dadoscc['idcc']
                ]).'_full'
            ]];
        }

        return bot('editMessageText',
            array(
                'message_id' => $message['message_id'],
                'chat_id' => $chat_id, "text" => $txt,
                'reply_to_message_id' => $message['message_id'],
                'reply_markup' => ['inline_keyboard' => $btns],
                'parse_mode' => $msgconf['format']
            )
        );

    }
}

/**
 * Metodo responsavel por muda a posição na lista do historio (ccs , pixs , mixs , gifts)
 * @param $message array do telegram
 * @param $query array do telegram
 * @param $args array { 0 => typeposition , 1 => typehistorico , 2 => position}
 */
function alterhistorico(array $message, array $query, array $args)
{
    $chat_id = $message['chat']['id'];
    $idquery = $query['id'];
    $type = $args[0];
    $typehistorico = $args[1];
    $position = $args[2];

    $db = getConnection();
    if ($typehistorico == 'pix') {
        $balance = [];
        $msgconf = getMessage('historicoPix');
        foreach ($db->query("SELECT * FROM recebidos WHERE chat_id = '$chat_id' order by id desc") as $value) {
            $balance[] = strtr($msgconf['msg'] , [
                '{id}' => !empty($value['txtid']) ? $value['txtid'] : $value['idtransacao'],
                '{valor}' => $value['valor'],
                '{type}'  => $value['payment'],
                '{data}' => date('d/m/Y' , strtotime($value['datapay'])),
                '{hora}' => date('H:i:s' , strtotime($value['datapay']))
            ]);
        }

        $split = array_chunk($balance, 4);
        $t = sizeof($split);
        if ($type == "prox") {
            if (!empty($split[$position + 1])) {
                $postio4n = $position + 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "fim do historico!", "show_alert" => false, "cache_time" => 10));
            }
        } else {
            if (!empty($split[$position - 1])) {
                $postio4n = $position - 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "Não a historico anterior!", "show_alert" => false, "cache_time" => 10));
            }
        }

        $one = $split[$postio4n];
        $txt = "<b>🔎 Mostrando</b> <i>" . ($postio4n + 1) . "</i> <b>de </b><i>{$t}</i>\n\n";
        $txt .= implode("\n", $one);
        $btns = $msgconf['btns'];
        foreach ($btns as $btnkey => $btnArray){
            foreach ($btnArray as $btnArrayKey => $btn){
                if (strpos($btn['callback_data'] , 'balance_alterhistorico') !== false){
                    $btns[$btnkey][$btnArrayKey]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }

        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $btns],
            'parse_mode' => $msgconf['format']
        ]);

    } else if ($typehistorico == 'gift') {
        $msgconf = getMessage('historiorecargamanual');
        foreach ($db->query("SELECT * FROM gifts WHERE cliente_id = '$chat_id' order by dt_used desc") as $value) {
            $giftscomprados[] = strtr($msgconf['msg'] , [
                    '{gift}' => $value['gift'],
                    '{valor}'   => $value['valor'],
                    '{vendedor}'    => $value['owner'],
                    '{data}' => date("d/m/Y H:i:s", $value['dt_used'])
                ])."\n";
        }

        $split = array_chunk($giftscomprados, 4);
        if ($type == "prox") {
            if (!empty($split[$position + 1])) {
                $postio4n = $position + 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "fim do historico!", "show_alert" => false, "cache_time" => 10));
            }
        } else {
            if (!empty($split[$position - 1])) {
                $postio4n = $position - 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "Não a historico anterior!", "show_alert" => false, "cache_time" => 10));
            }
        }

        $t = sizeof($split);
        $one = $split[$postio4n];
        $txt = "<b>🔎 Mostrando <i>" . ($postio4n + 1) . "</i> de {$t}</b>\n\n";
        $txt .= implode('', $one);
        $btns = $msgconf['btns'];

        foreach ($btns as $btnkey => $btnArray){
            foreach ($btnArray as $btnArrayKey => $btn){
                if (strpos($btn['callback_data'] , 'balance_alterhistorico') !== false){
                    $btns[$btnkey][$btnArrayKey]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }

        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $btns],
            'parse_mode' => $msgconf['format']
        ]);

    } else if ($typehistorico == 'cc') {

        $msgconf = getMessage('cchistorico');

        $split = [];
        foreach ($db->query("select * from ccscompradas c where cliente_id = '{$chat_id}' order by id desc") as $rows) {
            $split[] = $rows;
        }

        if ($type == "prox") {
            if (!empty($split[$position + 1])) {
                $postio4n = $position + 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "fim do historico!", "show_alert" => false, "cache_time" => 10));
            }
        } else {
            if (!empty($split[$position - 1])) {
                $postio4n = $position - 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "Não a historico anterior!", "show_alert" => false, "cache_time" => 10));
            }
        }

        $dadoscc = $split[$postio4n];
        $txt = strtr($msgconf['msg'], [
            '{atual}' => $postio4n+1,
            '{total}' => sizeof($split),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{cpf}' => $dadoscc['cpf'],
            '{nome}' => $dadoscc['nome'],
            '{dt_nasc}' => $dadoscc['dt_nasc'],
            '{data}' => (!empty(explode(' ', $dadoscc['data'])[0]) ? explode(' ', $dadoscc['data'])[0] : ''),
            '{hora}' => (!empty(explode(' ', $dadoscc['data'])[1]) ? explode(' ', $dadoscc['data'])[1] : ''),
            '{valor}' => $dadoscc['valor_compra']
        ]);

        $btns = $msgconf['btns'];

        if ($dadoscc['timerefund'] > time() and $dadoscc['refund'] == 0) {
            $btnmsg = getBtn('reembolso');
            $btns[] = [[
                'text' => $btnmsg['text'] , 'callback_data' => strtr($btnmsg['data'] , [
                    '{id}' => $dadoscc['idcc']
                ])
            ]];
        }

        foreach ($btns as $btnkey => $btnArray){
            foreach ($btnArray as $btnArrayKey => $btn){
                if (strpos($btn['callback_data'] , 'balance_alterhistorico') !== false){
                    $btns[$btnkey][$btnArrayKey]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }

        return bot('editMessageText',
            array(
                'message_id' => $message['message_id'],
                'chat_id' => $chat_id,
                'text' => $txt,
                'reply_to_message_id' => $message['message_id'],
                'reply_markup' => ['inline_keyboard' => $btns],
                'parse_mode' => $msgconf['format']
            )
        );
    }else if ($typehistorico == 'ccfull') {

        $msgconf = getMessage('cchistoricofull');

        $split = [];
        foreach ($db->query("select * from ccs_full_buys c where cliente_id = '{$chat_id}' order by id desc") as $rows) {
            $split[] = $rows;
        }

        if ($type == "prox") {
            if (!empty($split[$position + 1])) {
                $postio4n = $position + 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "fim do historico!", "show_alert" => false, "cache_time" => 10));
            }
        } else {
            if (!empty($split[$position - 1])) {
                $postio4n = $position - 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "Não a historico anterior!", "show_alert" => false, "cache_time" => 10));
            }
        }

        $dadoscc = $split[$postio4n];
        $txt = strtr($msgconf['msg'], [
            '{atual}' => $postio4n+1,
            '{total}' => sizeof($split),
            '{cc}' => $dadoscc['cc'],
            '{mes}' => $dadoscc['mes'],
            '{ano}' => $dadoscc['ano'],
            '{cvv}' => $dadoscc['cvv'],
            '{bandeira}' => $dadoscc['bandeira'],
            '{tipo}' => $dadoscc['tipo'],
            '{nivel}' => $dadoscc['nivel'],
            '{banco}' => $dadoscc['banco'],
            '{pais}' => $dadoscc['pais'],
            '{cpf}' => $dadoscc['cpf'],
            '{nomecc}' => $dadoscc['nome'],
            '{data}' => (!empty(explode(' ', $dadoscc['data'])[0]) ? explode(' ', $dadoscc['data'])[0] : ''),
            '{hora}' => (!empty(explode(' ', $dadoscc['data'])[1]) ? explode(' ', $dadoscc['data'])[1] : ''),
            '{valor}' => $dadoscc['valor_compra']
        ]);

        $btns = $msgconf['btns'];

        if ($dadoscc['timerefund'] > time() and $dadoscc['refund'] == 0) {
            $btnmsg = getBtn('reembolso');
            $btns[] = [[
                'text' => $btnmsg['text'] , 'callback_data' => strtr($btnmsg['data'] , [
                    '{id}' => $dadoscc['idcc']
                ]).'_full'
            ]];
        }

        foreach ($btns as $btnkey => $btnArray){
            foreach ($btnArray as $btnArrayKey => $btn){
                if (strpos($btn['callback_data'] , 'balance_alterhistorico') !== false){
                    $btns[$btnkey][$btnArrayKey]['callback_data'] = str_replace('_0' , '_'.$postio4n , $btn['callback_data']);
                }
            }
        }

        return bot('editMessageText',
            array(
                'message_id' => $message['message_id'],
                'chat_id' => $chat_id,
                'text' => $txt,
                'reply_to_message_id' => $message['message_id'],
                'reply_markup' => ['inline_keyboard' => $btns],
                'parse_mode' => $msgconf['format']
            )
        );
    }else if ($typehistorico == 'mix') {
        $db = getConnectionSqlite();
        $sql = $db->prepare('SELECT idmix , COUNT(*) as totalcc, valor , MIN(date_compra) as datacompra  from mixs_vendidos mv WHERE cliente_id = :id GROUP by idmix ');
        $sql->execute([':id' => $chat_id]);
        $dadosmix = $sql->fetchAll(PDO::FETCH_ASSOC);

        $split = array_chunk($dadosmix, 4);
        $t = sizeof($split);
        if ($type == "prox") {
            if (!empty($split[$position + 1])) {
                $postio4n = $position + 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "fim do historico!", "show_alert" => false, "cache_time" => 10));
            }
        } else {
            if (!empty($split[$position - 1])) {
                $postio4n = $position - 1;
            } else {
                return bot("answerCallbackQuery", array("callback_query_id" => $idquery, "text" => "Não a historico anterior!", "show_alert" => false, "cache_time" => 10));
            }
        }
        $txt = "<b>🔎 Mostrando " . ($postio4n + 1) . " de {$t}</b>\n\n";

        $menu = ['inline_keyboard' => [[['text' => '<<', 'callback_data' => 'balance_alterhistorico_ant_' . $typehistorico . '_' . $postio4n], ['text' => '>>', 'callback_data' => 'balance_alterhistorico_prox_' . $typehistorico . '_' . $postio4n],], [['text' => getMessage('btnbaixar'), 'callback_data' => 'download_' . $typehistorico . '_' . $chat_id]], [['text' => getMessage('btnvolta'), 'callback_data' => 'menu_infos']]]];
        $split = array_chunk($dadosmix , 4);
        $btns = [];
        foreach ($split[$postio4n] as $dadosmix){
            $txt .= "<b>🎲 Mix</b>\n<b>💈 Id:</b> {$dadosmix['idmix']}\n<b>🧮 Quantidade:</b> {$dadosmix['totalcc']} <b>(ccs)</b>\n<b>💵 Valor:</b> R$ {$dadosmix['valor']}\n<b>📅 Data da compra:</b> ".date('d/m/Y' , strtotime($dadosmix['datacompra'])).' ás '.date('H:i:s' , strtotime($dadosmix['datacompra']))."\n\n";
            $btns[] = [
                'text' => '📥 Baixa mix ('.$dadosmix['idmix'].')',
                'callback_data' => 'baixamix_'.$dadosmix['idmix']
            ];
        }

        $btns = array_chunk($btns , 2);
        $btns[] = [
            ['text' => '<<', 'callback_data' => 'balance_alterhistorico_ant_mix_'.$postio4n] ,
            ['text' => '>>', 'callback_data' => 'balance_alterhistorico_prox_mix_'.$postio4n]
        ];
        $btns[] = [
            ['text' => getBtn('btnvolta')['text'], 'callback_data' => 'menu_infos']
        ];

        return bot('editMessageText', [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => $txt,
            'reply_markup' => ['inline_keyboard' => $btns],
            'parse_mode' => 'html'
        ]);

    }
}
<?php

function queryInline($update){

    $text = strtolower($update['inline_query']['query']);
    preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
    $args = array_values(array_filter($args[0]));
    $cmd = $args[0];

    $chat_id = $update['inline_query']['from']['id'];
    $inlineid = $update['inline_query']['id'];

    $info  = getInfoUser($chat_id);

    if ($cmd == 'gift' and !empty($args[1])){

        if ($info['adm'] == false) {
            return;
        }

        $db = getConnection();

        $valor = (int) $args[1];

        if ($valor == 0){
            return;
        }

        $gift = l(6)."-".l(4)."-".l(4)."-".l(6);

        $nomecr = $info['nome'];
        $usernamecr = $info['username'];

        $inset = $db->prepare("INSERT INTO `gifts`(`gift`, `valor`, `date`, `used` , `owner`) VALUES ( :gift , :valor , :date , :used , :c)");
        $inset->execute([
            ":gift" => $gift,
            ":valor" => $valor ,
            ":date" => time(),
            ":c" => $nomecr . " - @".$usernamecr,
            ":used" => 0
        ]);

        if ($inset->rowCount() == 1){
            $result = json_decode(bot("getMe" , array("vel" => "")) , true);
            $userbot = $result['result']['username'];

            $confmsg = getMessage('newgiftgerado');

            $text = strtr($confmsg['msg'],[
                '{valor}' => $valor ,
                '{gift}' => $gift ,
                '{userbot}' => '@'.$userbot
            ]);

            $btns = $confmsg['btns'];
            foreach ($btns as $a => $c){
                foreach ($c as $b => $btn){
                    if ($btn['role'] == 'btnresgatargift'){
                        $btns[$a][$b]['url'] = str_replace(['{gift}' , '{userbot}'] , [$gift , $userbot] , $btn['url']);
                    }
                }
            }

            return bot('answerInlineQuery' , [
                'inline_query_id' => $inlineid,
                'results' => [
                    array(
                        'type' => 'article',
                        'id' => $inlineid,
                        'title' => 'Gift gerado !',
                        'description' => 'click para envia no chat valor '.$valor. ' - gift '.$gift,
                        'input_message_content' => array(
                            'message_text' => $text,   // synchronized text
                            'parse_mode' => $confmsg['format'],
                        ),
                        'reply_markup' => ['inline_keyboard' => $btns]
                    )
                ],'cache_time' => 1
            ]);
        }else{
            return bot('answerInlineQuery' , [
                'inline_query_id' => $inlineid,
                'results' => [
                    array(
                        "type" => "article",
                        "id" => $inlineid,
                        "title" => 'Error ao gerar o gift !',
                        "description" => 'valor '.$valor,
                        "input_message_content" => array(
                            "message_text" => $text,   // synchronized text
                            "parse_mode" => "markdown"
                        )
                    )
                ],'cache_time' => 1
            ]);
        }
    }
}
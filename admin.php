<?php

set_time_limit(0);

include dirname(__FILE__).'/zone.php';

function getstr($url,$start,$fim,$n){
    return explode($fim, explode($start, $url)[$n])[0];
}

function formatReal($valor){
    if ($valor == null){
        return '00.00';
    }
    return number_format($valor , 2);
}

function adm($message)
{

    $db = getConnection();

    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false || $info['adm'] == 0) {
        return bot('editMessageText', ['chat_id' => $chat_id, 'message_id' => $message['message_id'], 'text' => '❌ *|* Você não tem autorização ! ', 'parse_mode' => 'markdown']);
    }

    $cmd = 'admin';

    if ($cmd == "admin") {
        $text = "<b>Bem vindo ao painel 2.0</b>

<i>Utilize os botões abaixo para administrar o bot.</i>

♨ status - <i>Alterar o status do bot</i>  
👤 clientes - <i>Administrar os clientes</i>
💰 saldo - <i>Administrar o saldo dos clientes</i>
💵 Preços - <i>Editar preços</i>
📊 Admin - <i>Administrar o bot</i>
";

        $buttons = [
            'inline_keyboard' => [
                [
                    ['text' => '♨ status', 'callback_data' => 'admin_status'],
                    ['text' => '👤 cliente', 'callback_data' => 'admin_clientesadm'],
                ], [
                    ['text' => '💰 saldo', 'callback_data' => 'admin_clientessaldo'],
                    ['text' => '💵 Preços', 'callback_data' => 'admin_precos'],
                ], [
                    ['text' => '📊 Admin', 'callback_data' => 'admin_owner'],
                ]
            ]
        ];

        return bot("editMessageText",
            array("chat_id" => $chat_id,
                'message_id' => $message['message_id'],
                "text" => $text,
                'reply_markup' => $buttons,
                'parse_mode' => 'html'
            )
        );
    }
}

function histopay($message){

    $chat_id = $message['chat']['id'];
    $txt = "⚠ *| Sera mostrado os ultimos 10 pagamentos !*\n";

    $payments = (file_exists(dirname(__FILE__)."/system/payments.json")) ? json_decode(file_get_contents(dirname(__FILE__)."/system/payments.json") , true) : [];

    $json = (!empty($payments['historico'])) ? $payments['historico']:[];

    if (count($json) <= 0){
        $txt .= "\n❌ | Ainda não nenhum pagamento feito !";
    }else{
        $pays = array_chunk(array_reverse($json) , 3)[0];
        foreach ($pays as $pay ){

            $txt .= "\n✅ | pago ". "\n";
            $txt .= "💰 | valor: ".$pay['valor'] . "\n";
            $txt .= "📅 | pago em: ".date("d/m/Y H:i:s" , $pay['time'] ). "\n";

        }
    }

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_paymentsbot']
            ]
        ]
    ];
    return bot("editMessageText",array( "message_id" => $message['message_id'] , "chat_id"=> $chat_id , "text" => $txt,"reply_to_message_id"=> $message['message_id'],"parse_mode" => 'Markdown' , "reply_markup" =>$menu));
}

function confimPreco($message){
    $chat_id = $message['chat']['id'];
    $conf = openConf('confbot');
    $precoes = json_decode(file_get_contents(dirname(__FILE__)."/system/pre_precos.json") , true);

    foreach ($precoes as $table) {
        foreach ($table as $key => $value) {
            if (is_numeric($value)){
                $conf['tabelaprecos'][mb_strtolower($key)]['price'] = $value;
                $txt .= "$key - {$value} *[ alterado ]*\n\n";
            }else{
                $txt .= "$key - {$value} *[ não alterado/suportado ]*\n\n";
            }
        }
    }

    saveConf( 'confbot' , $conf);
    return bot("editMessageText" ,
        [ "message_id" => $message['message_id'],
            "text" => "{$txt}tabela tualiza !",
            "chat_id" => $chat_id,
            "parse_mode" => 'Markdown'
        ]
    );
}


function status($message,$query , $args = []){

    $db = getConnection();

    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'confbot')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $infos = openConf('confbot');
    $manutencao = ($infos['manutencao'] == true) ? "ativada ✅" : "desativada ❌";

    if ($infos['pixauto'] == true){

        if (!empty($infos['payments']['pagseguro'])){
            $type = 'PagSeguro';
        }else if (!empty($infos['payments']['juno'])){
            $type = 'Juno';
        }else if (!empty($infos['payments']['gerencianet'])){
            $type = 'Gerencia Net';
        }else if (!empty($infos['payments']['mercadopago'])){
            $type = 'Mercado Pago';
        }

        if (!empty($type)){
            $pix = "\n*💸 Pix*: Ativo\n* - Lara*: {$type} !";
        }else{
            $pix = "\n*💸 Pix*: Ativo\n* - Lara*: falta configurar !!";
        }

    }else{
        $pix = "\n*💸 Pix*: Desativado !";
    }

    $vendas = ($infos['vendas'] == true) ? "Sim" : "Não";
    $gifts = ($infos['gifts'] == true) ? "Sim" : "Não";

    $mix = '';

    if (!empty($infos['mixtabela']) and $infos['mixtabela'] == true){
        $mix =  '*💳 Mix:* tabela';
    }

    if (!empty($infos['mixcartoes']) and $infos['mixcartoes'] == true){
        $mix =  '*💳 Mix:* cartões';
    }

    if (!empty($infos['mixestoque']) and $infos['mixestoque'] == true){
        $mix =  '*💳 Mix:* estoque';
    }

    $checks = getCheckers();
    $chks = "*⚙ CHECKERS*\n* - Total de checkers:* ".sizeof((!empty($checks) ? $checks : []));

    $txt = "\n*🔔 Notificações:*\n* - Vendas:* {$vendas}\n* - Gifts Resgatados:* {$gifts}\n\n";

    $opsdd = ($infos['checkorder'] == false) ? "Não": "Sim";

    $txt .= '*🛒 Testar no ato da compra*: ' .$opsdd;
    $msg = "*✨ Status do bot*\n\n*👾 Manutenção*: {$manutencao}\n{$pix}\n{$mix}\n{$chks}\n{$txt}";
    $msg .= "\n\n _Use os botões abaixo para muda os status_";
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '👾 Status bot' , 'callback_data' => 'admin_alterconf_status'],
                ['text' => '💠 Status pix' , 'callback_data' => 'admin_alterconf_pix'],
            ],[
                ['text' => '🛒 Testar na compra' , 'callback_data' => 'admin_alterconf_order']
            ],[
                ['text' => '🔔 Vendas' , 'callback_data' => 'admin_alterconf_vendas'],
                ['text' => '🔔 Gifts' , 'callback_data' => 'admin_alterconf_gift'],
            ],[
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];
    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $msg ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'markdown',
        'reply_to_message_id' => $message['message_id']
    ]);
}


function alterconf($message , $query , $args){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $infos = openConf('confbot');

    if ($args[0] == 'status'){
        $status = ($infos['manutencao'] == true) ? "Sim": "Não";
        $msg  = "🤖<b>Altere o status do bot (manutenção)</b>\n\nManutenção:\n - {$status}\n\n<i>Use os botões abaixo para altera o status</i>";
    }

    if ($args[0] == 'pix'){
        $status = ($infos['pixauto'] == true) ? "Ativo": "Desativado";
        $msg  = "💠<b>Altere o recebimento via pix automático.</b>\n\nAtivo:\n - {$status}\n\n<i>Use os botões abaixo para altera o status</i>";
    }

    if ($args[0] == 'order'){
        $status = ($infos['checkorder'] == true) ? "Ativo": "Desativado";
        $msg  = "<b>🛒 Testar no ato da compra.</b>\n\nStatus\n - {$status}\n\n<i>Use os botões abaixo para altera o status</i>";
    }

    if ($args[0] == 'vendas'){
        $status = ($infos['vendas'] == true) ? "Ativo": "Desativado";
        $msg  = "<b>🔔 Notificações de vendas.</b>\n\nStatus\n - {$status}\n\n<i>Use os botões abaixo para altera o status</i>";
    }

    if ($args[0] == 'gift'){
        $status = ($infos['gifts'] == true) ? "Ativo": "Desativado";
        $msg  = "<b>🔔 Notificações de gifts.</b>\n\nStatus\n - {$status}\n\n<i>Use os botões abaixo para altera o status</i>";
    }

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '✅ Ativa' , 'callback_data' => 'admin_alterconfbot_'.$args[0].'_1'],
                ['text' => '❌ Desativa' , 'callback_data' => 'admin_alterconfbot_'.$args[0].'_0']
            ],[
                ['text' => '« Voltar' , 'callback_data' => 'admin_status']
            ]
        ]
    ];
    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $msg ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function alterconfbot($message , $query , $args){
    $db = getConnection();

    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $conf = openConf('confbot');

    if ($args[1] == 1){
        $value = true;
        $status = "Ativada";
    }else{
        $value = false;
        $status = "Desativada";
    }

    if ($args[0] == 'status'){
        $conf['manutencao'] = $value;
        $msg = "Manutenção: ".$status;
    }

    if ($args[0] == 'pix'){
        $conf['pixauto'] = $value;
        $msg = "Opção de Pix automatico: ".$status;
    }

    if ($args[0] == 'order'){
        $conf['checkorder'] = $value;
        $msg = "Opção de testar no ato da compra: ".$status;
    }

    if ($args[0] == 'vendas'){
        $conf['vendas'] = $value;
        $msg = "Opção de notificações de vendas: ".$status;
    }

    if ($args[0] == 'gifts'){
        $conf['gifts'] = $value;
        $msg = "Opção de notificações de gifts: ".$status;
    }

    saveConf('confbot' , $conf);
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_status']
            ]
        ]
    ];
    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $msg ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function clientesadm($message , $query , $args){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $conf = openConf('confbot');

    $text = "👤 <b>Administrar os clientes</b>\n\n";
    $text .= "/cliente - <i>obter informações de um cliente !</i>\n";
    $text .= "/ban - <i>banir um usuário de usa o bot !</i>\n";
    $text .= "/desban - <i>desbanir um usuário de usa o bot !</i>\n";
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function clientessaldo($message , $query , $args){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];

    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "👤 <b>Administrar o saldo dos clientes</b>\n\n";
    $text .= "/gift - <i>gerar um gift!</i>\n";
    $text .= "/addsaldo - <i>adiciona saldo a um usuário !</i>\n";
    $text .= "/resaldo - <i>remove saldo de um usuário !</i>\n";

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function precos($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "💸 <b>Edita preços</b>\n\n";
    $text .= "<i> - Você pode edita os valores sem a necessidade de entra no painel, basta escolhe o tipo do preço (banco, bin, nivel), e realizar a troca de valores</i>\n";
    $text.= "\n💈 - Escolha abaixa uma opção para continua:";

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '💎 Nivel' , 'callback_data' => 'admin_levelprice'],
                ['text' => '💳 Bin' , 'callback_data' => 'admin_binprice'],
                ['text' => '🏛 Banco' , 'callback_data' => 'admin_bancoprice'],
            ],
            [
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function levelprice($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'editapreco')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "💸 <u>Edita preços nivel</u>\n\n";
    $text .= "<i> - Para altera o valor do nivel use o camando /tabela [type] [nivel] [valor]</i>\n";
    $text .= "\n<i>⚠ Opções do comandos:</i>\n  [type] - indica o tipo do preço (nivel/bin/banco)\n  [nivel] - nivel do cartão\n  [valor] - novo valor do nivel\n\n";
    $text .= "<b>Exemplo:</b> <code>/tabela nivel black 30</code>\n";
    $text .= "\n🎁 <b>Bonus:</b> <i>O comando e multlinha , ou seja você pode envia +1 de nivel</i>\n";
    $text .= "\n<b>Exemplo 2:</b> <code>\n/tabela nivel\nblack 30\ninfinite 20\ngold 20</code>\n";
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '📄 lista do nivel disponiveis' , 'callback_data' => 'admin_listarprice_levelprice']
            ],[
                ['text' => '👀 Ver valores ja definidos' , 'callback_data' => 'admin_listarprecos_levelprice']
            ],
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_precos']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function binprice($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'editapreco')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "💸 <u>Edita preços bin</u>\n\n";
    $text .= "<i> - Para altera o valor da bin use o camando /tabela [type] [nivel] [valor]</i>\n";
    $text .= "\n<i>⚠ Opções do comandos:</i>\n  [type] - indica o tipo do preço (nivel/bin/banco)\n  [nivel] - nivel do cartão\n  [valor] - novo valor do nivel\n\n";
    $text .= "<b>Exemplo:</b> <code>/tabela bin 406669 30</code>\n";
    $text .= "\n🎁 <b>Bonus:</b> <i>O comando e multlinha , ou seja você pode envia +1 de nivel</i>\n";
    $text .= "\n<b>Exemplo 2:</b> <code>\n/tabela bin\n406669 30\n522840 20\n650516 20</code>\n";
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '📄 lista de bins disponiveis' , 'callback_data' => 'admin_listarprice_binprice']
            ],[
                ['text' => '👀 Ver valores ja definidos' , 'callback_data' => 'admin_listarprecos_binprice']
            ],
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_precos']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function bancoprice($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'editapreco')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "💸 <u>Edita preços banco</u>\n\n";
    $text .= "<i> - Para altera o valor do banco use o camando /tabela [type] [nivel] [valor]</i>\n";
    $text .= "\n<i>⚠ Opções do comandos:</i>\n  [type] - indica o tipo do preço (nivel/bin/banco)\n  [nivel] - nivel do cartão\n  [valor] - novo valor do nivel\n\n";
    $text .= "<b>Exemplo:</b> <code>/tabela bank banco santander brasil s.a. 30</code>\n";
    $text .= "\n<b>Atenção:</b>\n - coloque exatamente como o bot te enviou !\n - a função de multlinha não esta habilitado !";
    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '📄 Lista de bancos disponiveis' , 'callback_data' => 'admin_listarprice_bancoprice']
            ],[
                ['text' => '👀 Ver valores ja definidos' , 'callback_data' => 'admin_listarprecos_bancoprice']
            ],
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_precos']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function listarprice($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'editapreco')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $type = $args[0];

    if ($type == "levelprice"){
        $text = "💎 <u>LISTA DE NIVEIS</u>\n\n";
        $tabela = '';
        foreach ($db->query("select distinct nivel from ccs") as $nivel){
            $tabela .= "<pre>{$nivel['nivel']}</pre>";
        }

        if (empty($tabela)){
            $tabela = ' - sem cartões na base !';
        }
        $text .= $tabela;
    }else if ($type == 'binprice'){
        $text = "💳 <u>LISTA DE BINS</u>\n\n";
        $tabela = '';
        foreach ($db->query("select distinct substring(cc , 1,6) as nivel from ccs") as $nivel){
            $tabela .= "<pre>{$nivel['nivel']}</pre>";
        }

        if (empty($tabela)){
            $tabela = ' - sem cartões na base !';
        }
        $text .= $tabela;
    }else if ($type == "bancoprice"){
        $text = "🏛 <u>LISTA DE BANCOS</u>\n\n";
        $tabela = '';
        foreach ($db->query("select distinct banco as nivel from ccs") as $nivel){
            $tabela .= "<pre>{$nivel['nivel']}</pre>\n\n";
        }

        if (empty($tabela)){
            $tabela = ' - sem cartões na base !';
        }
        $text .= $tabela;
    }


    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_'.$type]
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function listarprecos($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'editapreco')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $type = $args[0];
    $valores = (file_exists(dirname(__FILE__).'/system/prices.json')) ? json_decode(file_get_contents(dirname(__FILE__).'/system/prices.json') , true): [];

    if ($type == "levelprice"){
        $text = "💸 <u>LISTA DE VALORES</u>\n\n";
        $tabela = '';

        if (!empty($valores['nivel'])){
            foreach ($valores['nivel'] as $nivel => $valor){
                $tabela .= $nivel.': R$ '.$valor."\n";
            }
        }

        if (empty($tabela)){
            $tabela = ' - sem valores definido !';
        }
        $text .= $tabela;
    }else if ($type == 'binprice'){
        $text = "💸 <u>LISTA DE VALORES</u>\n\n";
        $tabela = '';

        if (!empty($valores['bins'])){
            foreach ($valores['bins'] as $nivel => $valor){
                $tabela .= $nivel.': R$ '.$valor."\n";
            }
        }

        if (empty($tabela)){
            $tabela = ' - sem valores definido !';
        }
        $text .= $tabela;
    }else if ($type == "bancoprice"){
        $text = "💸 <u>LISTA DE VALORES</u>\n\n";
        $tabela = '';

        if (!empty($valores['bancos'])){
            foreach ($valores['bancos'] as $nivel => $valor){
                $tabela .= "Banco\n ├ ".$nivel."\n".' └ Valor: R$ '.$valor."\n\n";
            }
        }

        if (empty($tabela)){
            $tabela = ' - sem valores definido !';
        }
        $text .= $tabela;
    }


    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'admin_'.$type]
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}


function estoque($message , $query , $args = []){

    $db = getConnection();
    $dbd = getConnectionSqlite();

    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'estoque')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if ($args[0] == 'ccs'){
        $type = 'ccs';
        $txt = "<b><u>✨Estoque de cartões Disponíveis</u></b>\n\n";
        $tccs = 0;
        foreach ($db->query("select count(*) total , nivel from ccs group by nivel ") as $rows){
            $nivel = $rows['nivel'];
            $tccs += $rows['total'];
            $txt .= "<b>  - ".ucfirst($nivel).":</b> {$rows['total']}\n";
        }

        $txt .= "\n<b>📌Total de cc's disponivel:</b> {$tccs}";
    }else if ($args[0] == 'ccsfull'){
        $type = 'ccsfull';
        $txt = "<b><u>✨Estoque de cartões full Disponíveis</u></b>\n\n";
        $tccs = 0;
        foreach ($db->query("select count(*) total , nivel from ccs_full group by nivel ") as $rows){
            $nivel = $rows['nivel'];
            $tccs += $rows['total'];
            $txt .= "<b>  - ".ucfirst($nivel).":</b> {$rows['total']}\n";
        }

        $txt .= "\n<b>📌Total de cc's disponivel:</b> {$tccs}";
    }else if ($args[0] == 'vendidas'){
        $type = 'vendidas';
        $txt = "<b><u>💵 Historico de vendas</u></b>\n\n";
        $tccs = 0;
        foreach ($db->query("select count(*) total , nivel from ccscompradas group by nivel order by count(*) desc;") as $rows){
            $nivel = $rows['nivel'];
            $tccs += $rows['total'];
            $txt .= "<b>  - ".ucfirst($nivel).":</b> {$rows['total']}\n";
        }

        $txt .= "\n<b>📌Total de cc's vendidas:</b> {$tccs}\n";
        $ranksquery = $db->prepare("select count(*) as tcompras , c.cliente_id , u.nome as nome from ccscompradas c left join usuarios u on u.chat_id = c.cliente_id  group by c.cliente_id order by count(*) desc LIMIT 0 , 3;");
        $ranksquery->execute();
        $ranksArray = $ranksquery->fetchAll(PDO::FETCH_ASSOC);
        if (sizeof($ranksArray) > 0){
            $ranks = "\n";
            $r = sizeof($ranksArray);
            for ($i = 0; $i < $r; $i++){
                $element = $ranksArray[$i];
                $ranks .= "     <b>🔥Número</b> ".($i + 1)."°";
                $ranks .= "\n       ├ Nome: ".(!empty($element['nome']) ? $element['nome'] : 'SEM NOME');
                $ranks .= "\n       └  Total: ".$element['tcompras'];
                $ranks.= "\n\n";
            }
            $txt .= "\n*🔝 Rank de vendas:*";
            $txt .= $ranks."\n";
        }
    }else if ($args[0] == 'vendidasfull'){
        $type = 'vendidasfull';
        $txt = "<b><u>💵 Historico de vendas - cc full</u></b>\n\n";
        $tccs = 0;
        foreach ($db->query("select count(*) total , nivel from ccs_full_buys group by nivel order by count(*) desc;") as $rows){
            $nivel = $rows['nivel'];
            $tccs += $rows['total'];
            $txt .= "<b>  - ".ucfirst($nivel).":</b> {$rows['total']}\n";
        }

        $txt .= "\n<b>📌Total de cc's vendidas:</b> {$tccs}\n";
        $ranksquery = $db->prepare("select count(*) as tcompras , c.cliente_id , u.nome as nome from ccs_full_buys c left join usuarios u on u.chat_id = c.cliente_id  group by c.cliente_id order by count(*) desc LIMIT 0 , 3;");
        $ranksquery->execute();
        $ranksArray = $ranksquery->fetchAll(PDO::FETCH_ASSOC);
        if (sizeof($ranksArray) > 0){
            $ranks = "\n";
            $r = sizeof($ranksArray);
            for ($i = 0; $i < $r; $i++){
                $element = $ranksArray[$i];
                $ranks .= "     <b>🔥Número</b> ".($i + 1)."°";
                $ranks .= "\n       ├ Nome: ".(!empty($element['nome']) ? $element['nome'] : 'SEM NOME');
                $ranks .= "\n       └  Total: ".$element['tcompras'];
                $ranks.= "\n\n";
            }
            $txt .= "\n*🔝 Rank de vendas:*";
            $txt .= $ranks."\n";
        }
    }else if ($args[0] == 'dies'){
        $type = 'dies';
        $txt = "<b><u>🗑 Historico de dies</u></b>\n";
        foreach ($dbd->query("SELECT COUNT(*) as dies , (SELECT MIN(dt_cadsatro)  from ccsdies c2 WHERE c2.urlchecker = c.urlchecker) as firstdata , (SELECT MAX(dt_cadsatro)  from ccsdies c2 WHERE c2.urlchecker = c.urlchecker) as lastdata , c.urlchecker  from ccsdies c group by c.urlchecker ORDER by COUNT(*) DESC; ;") as $dies){
            $txt .= "\nChecker: ".$dies['urlchecker'];
            $txt .= "\n ├ Primeira die: ".date("d/m/Y H:i:s",strtotime($dies['firstdata']));
            $txt .= "\n ├ Ultima die: ".date("d/m/Y H:i:s",strtotime($dies['lastdata']));
            $txt .= "\n └ Total: ".$dies['dies']."\n";
        }
    }

    if ($type == 'ccs'){
        $emojiccs = '✅';
        $download = ' unitarias';
    }else{
        $emojiccs = '💳';
    }

    if ($type == 'ccsfull'){
        $emojiccsfull = '✅';
        $download = ' ccs full';
    }else{
        $emojiccsfull = '💳';
    }

    if ($type == 'vendidas'){
        $emojivendidas = '✅';
        $download = ' vendidas - unitarias';
    }else{
        $emojivendidas = '💵';
    }

    if ($type == 'vendidasfull'){
        $emojivendidasfull = '✅';
        $download = ' vendidas - full';
    }else{
        $emojivendidasfull = '💵';
    }

    if ($type == 'dies'){
        $emojidies = '✅';
        $download = 'dies';
    }else{
        $emojidies = '🗑';
    }

    $menu = ['inline_keyboard' => [
        [
            ['text' => $emojiccs.' CC UNITARIAS' , 'callback_data' => 'admin_estoque_ccs'],
            ['text' => $emojiccsfull.' CC FULL' , 'callback_data' => 'admin_estoque_ccsfull'],
        ],
        [
            ['text' => $emojivendidas.' Vendidas' , 'callback_data' => 'admin_estoque_vendidas'],
            ['text' => $emojivendidasfull.' Vendidas Full' , 'callback_data' => 'admin_estoque_vendidasfull'],
        ],
        [
            ['text' => $emojidies.' Dies' , 'callback_data' => 'admin_estoque_dies']
        ],
        [
            ['text' => '📥 Baixar '.$download , 'callback_data' => 'admin_export_'.$type],
            ['text' => '❌ Excluir '.$download , 'callback_data' => 'admin_AlertaExcluir_'.$type]
        ], [
            ['text' => '« Voltar' , 'callback_data' => 'admin_owner']
        ]]];

    return bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function AlertaExcluir($message , $query , $args){
    if ($args[0] == 'ccs'){
        $text = "❌ Você realmente deseja excluir as ccs disponives ?\n\n⚠ Lembre-se este e um processo que não pode ser desfeito !";
    }

    if ($args[0] == 'vendidas'){
        $text = "❌ Você realmente deseja excluir as ccs vendidas ?\n\n⚠ Lembre-se este e um processo que não pode ser desfeito !";
    }

    if ($args[0] == 'dies'){
        $text = "❌ Você realmente deseja excluir as ccs dies ?\n\n⚠ Lembre-se este e um processo que não pode ser desfeito !";
    }

    if ($args[0] == 'ccsfull'){
        $text = "❌ Você realmente deseja excluir as ccs full disponives ?\n\n⚠ Lembre-se este e um processo que não pode ser desfeito !";
    }

    if ($args[0] == 'vendidasfull'){
        $text = "❌ Você realmente deseja excluir as ccs full vendidas ?\n\n⚠ Lembre-se este e um processo que não pode ser desfeito !";
    }

    $menu = ['inline_keyboard' => [
        [
            ['text' => 'Cornfimar ✅' , 'callback_data' => 'admin_excluir_'.$args[0]],
        ],[
            ['text' => 'Cancelar ❌' , 'callback_data' => 'admin_estoque_'.$args[0]]
        ]
    ]];

    return bot('editMessageText' , ['chat_id' => $message['chat']['id'] , 'message_id' => $message['message_id']  , 'text' => $text ,'reply_markup' => $menu,]);
}

function excluir($message , $query , $args){
    $msg = bot('editMessageText' , ['chat_id' =>$message['chat']['id'] , 'message_id' => $message['message_id'] , 'text' => 'Exluindo ..']);

    if ($args[0] == 'ccs'){
        $db = getConnection();
        $db->query("delete from ccs");
    }

    if ($args[0] == 'ccsfull'){
        $db = getConnection();
        $db->query("delete from ccs_full");
    }

    if ($args[0] == 'vendidas'){
        $db = getConnection();
        $db->query("delete from ccscompradas");
    }

    if ($args[0] == 'vendidasfull'){
        $db = getConnection();
        $db->query("delete from ccs_full_buys");
    }

    if ($args[0] == 'dies'){
        $db = getConnectionSqlite();
        $db->query("drop table ccsdies ");
        createDbDies();
    }

    return estoque(json_decode($msg , true)['result'] , '' , [$args[0]]);
}

function export($message , $query , $args){
    $chat_id = $message['chat']['id'];
    $messagebot = bot('sendMessage' , ['chat_id' => $chat_id , 'text' => 'fazendo download ..']);
    if ($args[0] == 'ccs'){
        $db = getConnection();
        $arq = dirname(__FILE__).'/system/down-ccs-'.time().'.txt';
        $file = fopen($arq , 'a+');

        foreach ($db->query('select * from ccs where sale=0') as $ccs){
            fwrite($file , $ccs['cc'].'|'.$ccs['mes'].'|'.$ccs['ano'].'|'.$ccs['cvv'].' '.$ccs['bandeira'].' '.$ccs['tipo'].' '.$ccs['nivel'].' '.$ccs['banco'].' '.$ccs['pais']."\n");
        }

        senDocs('senddocument' , [
            'chat_id' => $chat_id,
            'file' => $arq,
            'type' => 'document',
            'caption' => 'TXT contendo as ccs disponiveis no formato CC|MES|ANO|CVV BANDEIRA TIPO NIVEL BANCO PAIS'
        ]);
        unlink($arq);
    }

    if ($args[0] == 'ccsfull'){
        $db = getConnection();
        $arq = dirname(__FILE__).'/system/down-ccs-'.time().'.txt';
        $file = fopen($arq , 'a+');

        foreach ($db->query('select * from ccs_full where sale=0') as $ccs){
            fwrite($file , $ccs['cc'].'|'.$ccs['mes'].'|'.$ccs['ano'].'|'.$ccs['cvv'].' '.(!empty($ccs['nome']) ? $ccs['nome'] : '').' '.(!empty($ccs['cpf']) ? $ccs['cpf'] : '').' '.$ccs['bandeira'].' '.$ccs['tipo'].' '.$ccs['nivel'].' '.$ccs['banco'].' '.$ccs['pais']."\n");
        }

        senDocs('senddocument' , [
            'chat_id' => $chat_id,
            'file' => $arq,
            'type' => 'document',
            'caption' => 'TXT contendo as ccs disponiveis no formato CC|MES|ANO|CVV BANDEIRA TIPO NIVEL BANCO PAIS'
        ]);
        unlink($arq);
    }

    if ($args[0] == 'vendidas'){
        $db = getConnection();
        $arq = dirname(__FILE__).'/system/down-vendidas-'.time().'.txt';
        $file = fopen($arq , 'a+');

        foreach ($db->query('select * from ccscompradas') as $ccs){
            fwrite($file , $ccs['cc'].'|'.$ccs['mes'].'|'.$ccs['ano'].'|'.$ccs['cvv'].' '.$ccs['bandeira'].' '.$ccs['tipo'].' '.$ccs['nivel'].' '.$ccs['banco'].' '.$ccs['pais']."\n");
        }
        senDocs('senddocument' , [
            'chat_id' => $chat_id,
            'file' => $arq,
            'type' => 'document',
            'caption' => 'TXT contendo as ccs compradas no formato CC|MES|ANO|CVV BANDEIRA TIPO NIVEL BANCO PAIS'

        ]);
        unlink($arq);
    }

    if ($args[0] == 'vendidasfull'){
        $db = getConnection();
        $arq = dirname(__FILE__).'/system/down-vendidasfull-'.time().'.txt';
        $file = fopen($arq , 'a+');

        foreach ($db->query('select * from ccs_full_buys') as $ccs){
            fwrite($file , $ccs['cc'].'|'.$ccs['mes'].'|'.$ccs['ano'].'|'.$ccs['cvv'].' '.(!empty($ccs['nome']) ? $ccs['nome'] : '').' '.(!empty($ccs['cpf']) ? $ccs['cpf'] : '').' '.$ccs['bandeira'].' '.$ccs['tipo'].' '.$ccs['nivel'].' '.$ccs['banco'].' '.$ccs['pais']."\n");
        }
        senDocs('senddocument' , [
            'chat_id' => $chat_id,
            'file' => $arq,
            'type' => 'document',
            'caption' => 'TXT contendo as ccs compradas no formato CC|MES|ANO|CVV BANDEIRA TIPO NIVEL BANCO PAIS'

        ]);
        unlink($arq);
    }

    if ($args[0] == 'dies'){
        $db = getConnectionSqlite();
        $arq = dirname(__FILE__).'/system/down-dies-'.time().'.txt';
        $file = fopen($arq , 'a+');

        foreach ($db->query('SELECT * from ccsdies c ') as $ccs){
            fwrite($file , $ccs['cc'].'|'.$ccs['mes'].'|'.$ccs['ano'].'|'.$ccs['cvv'].' '.$ccs['bandeira'].' '.$ccs['tipo'].' '.$ccs['nivel'].' '.$ccs['banco'].' '.$ccs['pais']."\n");
        }

        senDocs('senddocument' , [
            'chat_id' => $chat_id,
            'file' => $arq,
            'type' => 'document',
            'caption' => 'TXT contendo as ccs dies no formato CC|MES|ANO|CVV BANDEIRA TIPO NIVEL BANCO PAIS'
        ]);
        unlink($arq);
    }

    return bot('deleteMessage' , ['chat_id' => $chat_id  ,'message_id' => json_decode($messagebot , true)['result']['message_id']]);
}

function relatorio($message , $query , $args = []){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!getPermission($chat_id , 'relatorio')){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => "*📊 Relatório de Vendas*

_ℹ️ Novo relatório com mais informações sobre suas vendas _

*💵 Saldo:*
_   - aqui você pode ver quem adicionou saldo a quantidade de pixs recebidos e outras informações._
 
*👤 Usuários:*
_   - aqui você pode ver a quantidade de novos usuários , quem comprou mais e outras informações._

*💳 Cartões:*
_   - aqui você pode ver quantos cartões foram vendidos , a qtd de reembolso solicitadas , a rate do material etc._" ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => ['inline_keyboard' => [
            [['text' => '💵 Saldo', 'callback_data' => 'admin_relatoriosaldo']],
            [['text' => '👤 Usuários', 'callback_data' => 'admin_relatoriousers']],
            [['text' => '💳 Cartões', 'callback_data' => 'admin_relatoriocards']],
            [['text' => '📈 relatório antigo', 'callback_data' => 'admin_relatorioold']],
            [['text' => '<<', 'callback_data' => 'admin_owner']]
        ]],
        'parse_mode' => 'markdown',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function relatoriocards($message , $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!empty($args[0])){
        $timestamparg = $args[1];
        if ($args[0] == '1'){
            $date = date("d/m/Y",strtotime("-1 day", $timestamparg));
        }else if ($args[0] == '2'){
            $date = date("d/m/Y" , strtotime("-7 days", $timestamparg));
        }else if($args[0] == '3'){
            $date = date("d/m/Y" , strtotime("-1 month", $timestamparg));
        }else if($args[0] == '4'){
            if (date('m' , strtotime('now')) == date('m' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no mês atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 month", $timestamparg));
            }
        }else if($args[0] == '5'){
            if (date('d' , strtotime('now')) == date('d' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no dia atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 day", $timestamparg));
            }
        }

    }else{
        $date = date("d/m/Y");
    }

    $timestamp = strtotime(str_replace('/' , '-' , $date));


    $relatorio = "<b>💳 | Relatório de cartões</b>";

    $relatorio .= "\n\n";

    $sql = "select nivel,
       count(*) total,
       sum(valor_compra) soma
from ccscompradas c
where date_format(str_to_date(`data`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') = '".date('Y-m-d' , $timestamp)."'
group by nivel order by count(*) desc ;";
    $relatorio .= "<b>💳 Unitarias</b>\n ├ 💎 Nível | 💰 Soma total | 🧮 Total\n";
    $ccsUni = $db->prepare($sql);
    $ccsUni->execute();
    $ccsUni = $ccsUni->fetchAll();
    $cuni = count($ccsUni);
    foreach ($ccsUni as $k => $v){
        if ($k + 1 == $cuni){
            $relatorio .= " └ {$v['nivel']} |  {$v['soma']} |  {$v['total']}\n";
        }else{
            $relatorio .= " ├ {$v['nivel']} |  {$v['soma']} |  {$v['total']}\n";
        }
    }

    $sql2 = "select nivel,
       count(*) total,
       sum(valor_compra) soma
from ccs_full_buys c
where date_format(str_to_date(`data`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') = '".date('Y-m-d' , $timestamp)."'
group by nivel order by count(*) desc ;";
    $relatorio .= "\n\n<b>💳 CC Full</b>\n ├ 💎 Nível | 💰 Soma total | 🧮 Total \n";

    $ccsfull = $db->prepare($sql2);
    $ccsfull->execute();
    $ccsfull = $ccsfull->fetchAll();
    $cuni = count($ccsfull);
    foreach ($ccsfull as $k => $v2){
        if ($k + 1 == $cuni){
            $relatorio .= " └ {$v2['nivel']} |  {$v2['soma']} |  {$v2['total']}\n";
        }else{
            $relatorio .= " ├ {$v2['nivel']} |  {$v2['soma']} |  {$v2['total']}\n";
        }
    }

    $rem = getConnectionSqlite('reembolso');
    $rem->query("CREATE TABLE IF NOT EXISTS rate (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        total INTEGER default(0),
        lives INTEGER default(0),
        dies INTEGER default(0)
    );");

    $fecht = $rem->query("select * from rate where id = 1")->fetch(PDO::FETCH_ASSOC);
    if (empty($fecht)){
        $fecht = [
            'total' => 0,
            'lives' => 0,
            'dies'  => 0,
        ];
    }

    $rate = ($fecht['total'] > 0) ? round(($fecht['lives'] / $fecht['total'] * 100), 2): 0;
    $icon = ($rate >= 50 )? '📈' : '📉';
    $relatorio .= "\n\n<b>{$icon} Rate (venda):</b>\n ├ Total: {$fecht['total']}\n ├ Lives: {$fecht['lives']}\n ├ Dies: {$fecht['dies']}\n └ Rate: ".$rate."%";

    $rem->query("CREATE TABLE IF NOT EXISTS rate_troca (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        total INTEGER DEFAULT (0),
        lives INTEGER DEFAULT (0),
        dies INTEGER DEFAULT (0),
        time TEXT
    );");

    $trocas = $rem->query("select * from rate_troca where `time` = '".date('Y-m-d' , $timestamp)."'")->fetch(PDO::FETCH_ASSOC);

    if (empty($trocas)){
        $trocas = [
            'total' => 0,
            'lives' => 0,
            'dies'  => 0,
        ];
    }

    $ratetroca = ($trocas['total'] > 0) ? round(($trocas['lives'] / $trocas['total'] * 100), 2): 0;
    $iconra = ($ratetroca >= 50 )? '📈' : '📉';
    $relatorio .= "\n\n<b>{$iconra} Rate (troca):</b>\n ├ Total: {$trocas['total']}\n ├ Negadas: {$trocas['lives']}\n ├ Autorizadas: {$trocas['dies']}\n └ Rate: ".$ratetroca."%";

    $relatorio .= "\n\n<u>📅 Data: ".$date.'</u>';
    $relatorio .= "\n\n<i>Mude a data ultilizando os botões abaixa</i>";

    $menu = ['inline_keyboard' => [
        [
            ['text' => 'mês atual' , 'callback_data' => 'admin_relatoriocards'],
        ],[            ['text' => '⚠ zera rate' , 'callback_data' => 'admin_resetrate'],
        ],
        [
            ['text' => '« mês' , 'callback_data' => 'admin_relatoriocards_3_'.$timestamp ],
            ['text' => ' mês »' , 'callback_data' => 'admin_relatoriocards_4_'.$timestamp ]
        ],[
            ['text' => '« dia  ' , 'callback_data' => 'admin_relatoriocards_1_'.$timestamp ],
            ['text' => 'dia »' , 'callback_data' => 'admin_relatoriocards_5_'.$timestamp ]
        ],[
            ['text' => '« Voltar' , 'callback_data' => 'admin_relatorio']
        ]
    ]];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $relatorio ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function resetrate($message , $query , $args = []){
    $db = getConnectionSqlite('reembolso');
    $db->query("CREATE TABLE IF NOT EXISTS rate (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        total INTEGER default(0),
        lives INTEGER default(0),
        dies INTEGER default(0)
    );");

    $db->query("update rate set total = 0 , lives = 0 , dies =0 where id = 1");
    return relatoriocards($message , $query , $args);
}


function relatoriousers($message , $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!empty($args[0])){
        $timestamparg = $args[1];
        if ($args[0] == '1'){
            $date = date("d/m/Y",strtotime("-1 day", $timestamparg));
        }else if ($args[0] == '2'){
            $date = date("d/m/Y" , strtotime("-7 days", $timestamparg));
        }else if($args[0] == '3'){
            $date = date("d/m/Y" , strtotime("-1 month", $timestamparg));
        }else if($args[0] == '4'){
            if (date('m' , strtotime('now')) == date('m' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no mês atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 month", $timestamparg));
            }
        }else if($args[0] == '5'){
            if (date('d' , strtotime('now')) == date('d' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no dia atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 day", $timestamparg));
            }
        }

    }else{
        $date = date("d/m/Y");
    }

    $timestamp = strtotime(str_replace('/' , '-' , $date));
    $relatorio = "";

    $querUsers = $db->query("select count(*) as total , (select count(*) from usuarios u2 where date_format(u2.cadastro , '%Y-%m-%d')  = '".date("Y-m-d" , $timestamp)."') as totalnwuser from usuarios u;");
    $fecthusers = $querUsers->fetch();

    $querban = $db->query("select count(*) as t from usuarios u where is_banned = 1;");
    $fecthban = $querban->fetch();

    $relatorio .= "\n\n🎉 Novos usuários:\n └ Total: ".$fecthusers['totalnwuser'];
    $relatorio .= "\n\n🚫 Usuários banidos:\n └ Total: ".$fecthban['t'];
    $relatorio .= "\n\n👤 Total usuários:\n └ Total: ".$fecthusers['total'];

    $relatorio .= "\n\n🔝 Top 5 usuários:\n";

    foreach ($db->query("select chat_id ,nome, saldo , (select count(*)  from recebidos r where chat_id = u.chat_id) as totalpix , (select sum(valor) from recebidos r where chat_id = u.chat_id) as somapix , (
	select
		count(*)
	from
		ccscompradas c
	where
		c.cliente_id  = u.chat_id) as compras from usuarios u order by saldo desc limit 5;") as $v){
        $relatorio .= "\n    Usuário: <a href='tg://user?id={$v['chat_id']}'>".$v['nome'].'</a>';
        $relatorio .= "\n   ├ Saldo: ".$v['saldo'];
        $relatorio .= "\n   ├ ccs compradas: ".$v['compras'];
        $relatorio .= "\n   ├ Total Pix: ".$v['totalpix'];
        $relatorio .= "\n   └ Soma: ".$v['somapix']."\n";
    }

    $relatorio .= "\n\n📅 Data: ".$date;
    $relatorio .= "\n\n<i>Mude a data ultilizando os botões abaixa</i>";

    $menu = ['inline_keyboard' => [
        [
            ['text' => 'mês atual' , 'callback_data' => 'admin_relatoriousers']
        ],
        [
            ['text' => '« mês' , 'callback_data' => 'admin_relatoriousers_3_'.$timestamp ],
            ['text' => ' mês »' , 'callback_data' => 'admin_relatoriousers_4_'.$timestamp ]
        ],[
            ['text' => '« dia  ' , 'callback_data' => 'admin_relatoriousers_1_'.$timestamp ],
            ['text' => 'dia »' , 'callback_data' => 'admin_relatoriousers_5_'.$timestamp ]
        ],[
            ['text' => '« Voltar' , 'callback_data' => 'admin_relatorio']
        ]
    ]];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $relatorio ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function relatoriosaldo($message , $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!empty($args[0])){
        $timestamparg = $args[1];
        if ($args[0] == '1'){
            $date = date("d/m/Y",strtotime("-1 day", $timestamparg));
        }else if ($args[0] == '2'){
            $date = date("d/m/Y" , strtotime("-7 days", $timestamparg));
        }else if($args[0] == '3'){
            $date = date("d/m/Y" , strtotime("-1 month", $timestamparg));
        }else if($args[0] == '4'){
            if (date('m' , strtotime('now')) == date('m' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no mês atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 month", $timestamparg));
            }
        }else if($args[0] == '5'){
            if (date('d' , strtotime('now')) == date('d' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no dia atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 day", $timestamparg));
            }
        }

    }else{
        $date = date("d/m/Y");
    }

    $timestamp = strtotime(str_replace('/' , '-' , $date));

    $_hjquery = $db->query("select ifnull(SUM(`valor`) , 0)  as valor, COUNT(*) as total FROM recebidos WHERE date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') = '".date('Y-m-d' , $timestamp)."'");
    $_hjpix = $_hjquery->fetch(PDO::FETCH_ASSOC);
    $totalPixHj = $_hjpix['total'];
    $totalPixValorHj = $_hjpix['valor'];

    $sql7 = "select ifnull(SUM(`valor`) , 0) as valor, COUNT(*) as total from recebidos where date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s') , '%Y-%m-%d') between '".date("Y-m-d" , strtotime('-7 days'))."' and '".date('Y-m-d' , $timestamp)."'";
    $_7query = $db->query($sql7);
    $_7pix = $_7query->fetch(PDO::FETCH_ASSOC);
    $totalPix7 = $_7pix['total'];
    $totalPixValor7 = $_7pix['valor'];

    $queryMs = "select ifnull(SUM(`valor`) , 0) as valor, COUNT(*) as total from recebidos where date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') between '".date("Y-m" ,$timestamp)."-01' and '".date("Y-m" , $timestamp)."-31';";

    $_mquery = $db->query($queryMs);

    $_mpix = $_mquery->fetch(PDO::FETCH_ASSOC);
    $totalPixm = $_mpix['total'];
    $totalPixValorm = $_mpix['valor'];

    $infogift = $db->query("SELECT count(*) as total ,  sum(valor) as valor  FROM `gifts` WHERE `used` = 1 and DATE_FORMAT(FROM_UNIXTIME(`date`), '%Y-%m-%d')  = '".date('Y-m-d' , $timestamp)."' ORDER BY `date` DESC")->fetch();
    $totalGift = $infogift['total'];
    $totalGiftValor = $infogift['valor'];

    $relatorio = '*📊 Relatório de Vendas (saldo)*';

    $relatorio .= "\n\n*💰 Pix's recebidos:*\n ├ Total de pix's: ".$totalPixHj."\n └ Soma Total: R$ ".formatReal($totalPixValorHj);
    $relatorio .= "\n\n*💰 Pix's recebidos no últimos 7 dias:*\n ├ Total de pix's: ".$totalPix7."\n └ Soma Total: R$ ".formatReal($totalPixValor7);
    $relatorio .= "\n\n*💰 Pix's recebidos no mês:*\n ├ Total de pix's: ".$totalPixm."\n └ Soma Total: R$ ".formatReal($totalPixValorm);
    $relatorio .= "\n\n🏷 Gifts no hj:\n ├ Total : ".$totalGift."\n └ Soma Total: R$ ".formatReal($totalGiftValor);

    $relatorio .= "\n\n🔝 Rank de usuários";
    foreach ($db->query("select chat_id  , count(*) as totalpix, sum(valor) as totalvalor  from recebidos r where datapay like '%{$date}%' group by chat_id order by sum(valor) desc limit 5;") as $v){
        $relatorio .= "\n    Usuário: <a href='tg://user?id={$v['chat_id']}'>".getInfoUser($v['chat_id'])['nome'].'</a>';
        $relatorio .= "\n   ├ Total Pix: ".$v['totalpix'];
        $relatorio .= "\n   └ Soma: ".$v['totalvalor']."\n";
    }

    $relatorio .= "\n\n📅 Data: ".$date;
    $relatorio .= "\n\n_Mude a data ultilizando os botões abaixa_";

    $menu = ['inline_keyboard' => [
        [
            ['text' => 'mês atual' , 'callback_data' => 'admin_relatoriosaldo']
        ],
        [
            ['text' => '« mês' , 'callback_data' => 'admin_relatoriosaldo_3_'.$timestamp ],
            ['text' => ' mês »' , 'callback_data' => 'admin_relatoriosaldo_4_'.$timestamp ]
        ],[
            ['text' => '« dia  ' , 'callback_data' => 'admin_relatoriosaldo_1_'.$timestamp ],
            ['text' => 'dia »' , 'callback_data' => 'admin_relatoriosaldo_5_'.$timestamp ]
        ],[
            ['text' => '« Voltar' , 'callback_data' => 'admin_relatorio']
        ]
    ]];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $relatorio ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'markdown',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function relatorioold($message , $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (!empty($args[0])){
        $timestamparg = $args[1];
        if ($args[0] == '1'){
            $date = date("d/m/Y",strtotime("-1 day", $timestamparg));
        }else if ($args[0] == '2'){
            $date = date("d/m/Y" , strtotime("-7 days", $timestamparg));
        }else if($args[0] == '3'){
            $date = date("d/m/Y" , strtotime("-1 month", $timestamparg));
        }else if($args[0] == '4'){
            if (date('m' , strtotime('now')) == date('m' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no mês atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 month", $timestamparg));
            }
        }else if($args[0] == '5'){
            if (date('d' , strtotime('now')) == date('d' , $timestamparg)){
                return bot('answerCallbackQuery',array('callback_query_id' => $query['id'] , 'text' => "O relatorio já esta no dia atual !",'show_alert'=>false,'cache_time' => 10));

            }else{
                $date = date("d/m/Y" , strtotime("+1 day", $timestamparg));
            }
        }

    }else{
        $date = date("d/m/Y");
    }

    $timestamp = strtotime(str_replace('/' , '-' , $date));

    $_hjquery = $db->query("select ifnull(SUM(`valor`) , 0)  as valor, COUNT(*) as total FROM recebidos WHERE date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') = '".date('Y-m-d' , $timestamp)."'");
    $_hjpix = $_hjquery->fetch(PDO::FETCH_ASSOC);
    $totalPixHj = $_hjpix['total'];
    $totalPixValorHj = $_hjpix['valor'];

    $sql7 = "select ifnull(SUM(`valor`) , 0) as valor, COUNT(*) as total from recebidos where date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s') , '%Y-%m-%d') between '".date("Y-m-d" , strtotime('-7 days'))."' and '".date('Y-m-d' , $timestamp)."'";
    $_7query = $db->query($sql7);
    $_7pix = $_7query->fetch(PDO::FETCH_ASSOC);
    $totalPix7 = $_7pix['total'];
    $totalPixValor7 = $_7pix['valor'];

    $queryMs = "select ifnull(SUM(`valor`) , 0) as valor, COUNT(*) as total from recebidos where date_format(str_to_date(`datapay`, '%d/%m/%Y %H:%i:%s'), '%Y-%m-%d') between '".date("Y-m" ,$timestamp)."-01' and '".date("Y-m" , $timestamp)."-31';";

    $_mquery = $db->query($queryMs);

    $_mpix = $_mquery->fetch(PDO::FETCH_ASSOC);
    $totalPixm = $_mpix['total'];
    $totalPixValorm = $_mpix['valor'];

    $infogift = $db->query("SELECT count(*) as total ,  sum(valor) as valor  FROM `gifts` WHERE `used` = 1 and DATE_FORMAT(FROM_UNIXTIME(`date`), '%Y-%m-%d')  = '".date('Y-m-d' , $timestamp)."' ORDER BY `date` DESC")->fetch();
    $totalGift = $infogift['total'];
    $totalGiftValor = $infogift['valor'];

    $TotalCcsVendidas = $db->query("select  count(*) as total  FROM `ccscompradas` where STR_TO_DATE(`data` , '%d/%m/%Y') = '".date("Y-m-d" , $timestamp)."'")->fetch()['total'];
    $totalusuarios = $db->query("SELECT COUNT(*) as total FROM `usuarios` WHERE `cadastro` LIKE '%".date("Y-m-d" , $timestamp)."%'")->fetch()['total'];
    $TotalCcsVendidas2 = $db->query("SELECT COUNT(*) as total FROM `ccscompradas`")->fetch()['total'];
    $totalusuarios2 = $db->query("SELECT COUNT(*) as total FROM `usuarios`")->fetch()['total'];

    $relatorio = '*📊 Relatório de Vendas*';

    $relatorio .= "\n\n*💰 Pix's recebidos:*\n ├ Total de pix's: ".$totalPixHj."\n └ Soma Total: R$ ".formatReal($totalPixValorHj);
    $relatorio .= "\n\n*💰 Pix's recebidos no últimos 7 dias:*\n ├ Total de pix's: ".$totalPix7."\n └ Soma Total: R$ ".formatReal($totalPixValor7);
    $relatorio .= "\n\n*💰 Pix's recebidos no mês:*\n ├ Total de pix's: ".$totalPixm."\n └ Soma Total: R$ ".formatReal($totalPixValorm);
    $relatorio .= "\n\n🏷 Gifts no hj:\n ├ Total : ".$totalGift."\n └ Soma Total: R$ ".formatReal($totalGiftValor);
    $relatorio .= "\n\n💳 Cartões vendidos hj:\n └ Total: ".$TotalCcsVendidas;
    $relatorio .= "\n\n🎉 Novos usuarios hj:\n └ Total: ".$totalusuarios;
    $relatorio .= "\n\n💳 Total Cartões vendidos:\n └ Total: {$TotalCcsVendidas2}";
    $relatorio .= "\n\n👤 Total usuarios:\n └ Total: ".$totalusuarios2;
    $relatorio .= "\n\n📅 Data: ".$date;
    $relatorio .= "\n\n_Mude a data ultilizando os botões abaixa_";


    $menu = ['inline_keyboard' => [
        [
            ['text' => 'mês atual' , 'callback_data' => 'admin_relatorioold']
        ],
        [
            ['text' => '« mês' , 'callback_data' => 'admin_relatorioold_3_'.$timestamp ],
            ['text' => ' mês »' , 'callback_data' => 'admin_relatorioold_4_'.$timestamp ]
        ],[
            ['text' => '« dia  ' , 'callback_data' => 'admin_relatorioold_1_'.$timestamp ],
            ['text' => 'dia »' , 'callback_data' => 'admin_relatorioold_5_'.$timestamp ]
        ],[
            ['text' => '« Voltar' , 'callback_data' => 'admin_owner']
        ]
    ]];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $relatorio ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'markdown',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function extrator($message, $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "
<u>📃 Extrato</u>

<i>Agora você pode consulta as transações recebidas atras do id da transação</i>

<b>Exemplo:</b> /extrato [idtransacao]

⚠ observação: esta função so funciona na gerencianet e juno !

<i>Este comando está em fazer de teste, qualquer dúvida ou sugestão informa para o desenvolvido!</i>";

    $menu = ['inline_keyboard' => [[['text' => '« Voltar' , 'callback_data' => 'admin_owner']]]];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function sendMessage($message, $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $text = "
<u>📨 Send</u>

<i>Envie mensagem para seus usuario atraves do comandos /send</i>


<b>Exemplo:</b> /send texto 

<b>Exemplo:</b>
  - Para envia imagem siga os passos <a href='https://t.me/botstoreterror/60'>click-aqui</a> 
";

    $menu = ['inline_keyboard' => [[['text' => '« Voltar' , 'callback_data' => 'admin_owner']]]];
    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);
}

function linkpainel($message, $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $json = json_decode(bot('getwebhookinfo' , []) , true);

    $url = str_replace('asyn.php' , '',$json['result']['url']);
    $conect = $json['result']['max_connections'];
    $pedding = $json['result']['pending_update_count'];
    $text = "
<u>📎 Link do painel</u>    

<b>Url: </b> $url
<b>Máximo de conexão: </b> {$conect}
<b>Conexão pendentes: </b> {$pedding}
    ";
    $menu = ['inline_keyboard' => [[['text' => '« Voltar' , 'callback_data' => 'admin_owner']]]];
    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);
}

function paymentsbot($message, $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0 and $chat_id != '1093905382'){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $payments = (file_exists(dirname(__FILE__)."/system/payments.json")) ? json_decode(file_get_contents(dirname(__FILE__)."/system/payments.json") , true): [];

    $txt = "__💵 Payment__\n\n";
    if (empty($payments['pendente'])){
        $pp = (!empty($payments['next']['time'])) ? date("d/m/Y H:i:s" ,$payments['next']['time']) : "sem info";
        $pp2 = (!empty($payments['next']['valor'])) ? $payments['next']['valor'] : "sem info";
        $cotrato = (!empty($payments['contrato'])) ? $payments['contrato'] : "sem info";
        $txt .= "✅ *\|* pagamento ja foi realizado\n\n";
        $txt .= "📅 *\|* proximo pagamento: ". $pp ."\n\n";
        $txt .= "💰 *\|*valor: ".$pp2 ."\n\n";
        $txt .= "⏰ *\|* contrato: " . $cotrato."\n\n";
        $menu =  ['inline_keyboard' => [[[ "text" => "🔄 HISTORICO DE PAGAMENTOS" , "callback_data" => 'admin_histopay']], [['text' => '« Voltar' , 'callback_data' => 'admin_owner']]]];
    }else{
        $pp2 = (!empty($payments['next']['valor'])) ? $payments['next']['valor'] : "sem info";
        $cotrato = (!empty($payments['contrato'])) ? $payments['contrato'] : "sem info";
        $validade = (!empty($payments['next']['time'])) ? date('d/m/Y H:i' , $payments['next']['time']) : "sem info";
        $txt .= "⚠ *\|* pagamento pendente\!\n\n";
        $txt .= "💰 *\|* valor: ".$pp2 ."\n\n";
        $txt .= "💵 *\|* contrato: " . $cotrato."\n\n";
        $txt .= "⏰ *\|* data: " . $validade."\n\n";
        $menu =  ['inline_keyboard' => [[ ["text" => "💸 realiza pagamento" , "url" => "t.me/terrordelas"] ],[['text' => '« Voltar' , 'callback_data' => 'admin_owner']]]];
    }

    return bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'markdownv2',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);
}


function altersenha($message, $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    $conf = openConf('confbot');

    if ($info['adm'] == false|| $info['adm']== 0 and $chat_id != $conf['id']){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if ($chat_id != $conf['id']){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $txt = "<u>🔑 Senha</u>

<i>Para altera a senha do painel use o comando /senha </i>

<b>Exemplo: </b> /senha 101010

⚠ Observação: sera alterada / criada a senha para o painel para o use : $chat_id
";

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);
}

function owner($message , $query , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }


    $text = "
<u>📊 Administrar o bot</u>

<i>Ultilize os botões abaixo para administrar o bot</i>

<b>💳 Estoque</b> - <i>Veja os cartões disponíveis</i>
<b>📈 Relatorio</b> - <i>Veja o relatorio de vendas do bot</i>
<b>📃 Extrato</b> - <i>Obtenha o extrato de uma transação (juno , gerencianet)</i>
<b>📨 Send</b> - <i>Envie mensagem para todos os usuarios do bot</i>
<b>📎 Link</b> - <i>Link do painel</i>
<b>💵 Payment</b> - <i>Pagamentos do bot</i>
<b>🔑 Senha</b> - <i>alterar a senha do painel</i>
<b>💬 chat</b> - <i>obter seu id do telegram</i>
<b>⚙ Checkers</b> - <i>Ver os checkers</i>
";

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => '💳 Estoque' , 'callback_data' => 'admin_estoque_ccs'],
                ['text' => '📈 Relatorio' , 'callback_data' => 'admin_relatorio'],
            ],[
                ['text' => '📃 Extrato' , 'callback_data' => 'admin_extrator'],
                ['text' => '📨 Send' , 'callback_data' => 'admin_sendMessage'],
            ],[
                ['text' => '📎 Link' , 'callback_data' => 'admin_linkpainel'],
                ['text' => '💵 Payment' , 'callback_data' => 'admin_paymentsbot'],
            ],[
                ['text' => '🔑 Senha' , 'callback_data' => 'admin_altersenha'],
                ['text' => '💬 chat' , 'callback_data'=> 'chat'],
            ],[
                ['text' => '⚙ Checkers' , 'callback_data'=> 'admin_checkers'],
            ],
            [
                ['text' => '« Voltar' , 'callback_data' => 'adm']
            ]
        ]
    ];

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $text ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => $menu,
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id']
    ]);
}

function checkers($message , $args){
    $chat_id = $message["chat"]["id"];
    $checkers = getCheckers();
    $btns = [];
    $txt = '';
    foreach ($checkers as $k => $chk){
        $txt .= "🔗 Url: ".$chk['url']."\n";
        $txt .= "🚦 Status: ".$chk['status']."\n";
        $rate = ($chk['totalTest'] > 0) ? round(($chk['lives'] / $chk['totalTest'] * 100), 2): 0;
        $txt .= "📊 Rate: ".$rate."%\n";
        $txt .= "🗂 Tipos: ".implode(" , " , $chk['types'])."\n";
        $txt .= "\n";
        $btns[] = [
            'text' => $chk['url'],
            'callback_data' => 'admin_confchecker_'.$chk['id']
        ];
    }

    $btns = array_merge(array_chunk($btns , 1) ,[
        [
            ['text' => '<< volta', 'callback_data' => 'admin_owner']
        ]
    ]);

    return bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => ['inline_keyboard' => $btns],
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);


}

function confchecker($message , $query,$args){
    $chat_id = $message["chat"]["id"];
    $checkers = getCheckers();
    $btns = [];
    $txt = '';
    foreach ($checkers as $k => $chk){
        if ($chk['id'] == $args[0]){
            $conf= $chk;
            break;
        }
    }

    $txt .= "<b>⚠ Atenção</b>\n\n<i>Aqui você so pode ativa e desativa o checker , para um maior controle vai pelo paiel !</i>";

    if ($conf['status'] == 'on'){
        $btns[] = [
            'text' => '🔴 | Desativa checker',
            'callback_data' => 'admin_confchkstatus_'.$conf['id'].'_0'
        ];
    }else{
        $btns[] = [
            'text' => '🟢 | ativa checker',
            'callback_data' => 'admin_confchkstatus_'.$conf['id'].'_1'
        ];
    }

    $btns = array_merge(array_chunk($btns , 1) ,[
        [
            ['text' => '<< volta', 'callback_data' => 'admin_checkers']
        ]
    ]);

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => ['inline_keyboard' => $btns],
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);
}

function confchkstatus($message , $query, $args){
    $chat_id = $message["chat"]["id"];
    $checkers = getCheckers();
    $btns = [];
    $txt = '';
    foreach ($checkers as $k => $chk){
        if ($chk['id'] == $args[0]){
            $conf= $chk;
            break;
        }
    }

    $txt .= "🔄 Status atualizado ";

    if ($args[1] == 1){
        updateChecker($conf['keychecker'] , [
            'status' => 'on'
        ]);
    }else{
        updateChecker($conf['keychecker'] , [
            'status' => 'off'
        ]);
    }

    $btns = array_merge(array_chunk($btns , 1) ,[
        [
            ['text' => '<< volta', 'callback_data' => 'admin_confchecker_'.$conf['id']]
        ]
    ]);

    bot('editMessageText' , [
        'chat_id'=> $chat_id ,
        'text' => $txt ,
        'message_id' => $message['message_id'] ,
        'reply_markup' => ['inline_keyboard' => $btns],
        'parse_mode' => 'html',
        'reply_to_message_id' => $message['message_id'],
        'disable_web_page_preview' => true
    ]);

}

function clienterelatorio($message , $args){

    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false || $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (empty($args[1])){
        return bot('sendmessage'  , ['chat_id' =>$chat_id  , 'text' => "
<u>👤 Cliente</u>  

<i>Use este comando para obter informações dos clientes</i>

<b>Exemplo: </b> /cliente 1093905382      
<b>Exemplo: </b> /cliente @terrordelas

❌ nenhum parâmetro passado !      
        " , 'parse_mode' =>'html']);
    }

    $sendmessage = json_decode(bot('sendMessage' , ['chat_id' => $chat_id , 'text' => 'Obtendo informações , aguarde .' , 'reply_to_message_id'=> $message['message_id'],]) , true)['result'];

    if (is_numeric($args[1])){
        $value = trim($args[1]);
        $column = 'chat_id';
    }else{
        $value = str_replace('@' , '',trim($args[1]));
        $column = 'username';
    }

    $db = getConnection();

    if ($db->query("select count(*) as total from usuarios r where  $column = '$value'")->fetch()['total'] == 0){
        bot('editMessageText' , [
            'chat_id' => $chat_id,
            'message_id' => $sendmessage['message_id'],
            'text' => "❌ | Usuario não encontrado !"
        ]);
    }

    $info = $db->query("select * from usuarios r where  $column = '$value'")->fetch();

    if (empty($info['chat_id'])){
        return;
    }

    $idcliente = $info['chat_id'];

    $rece = "select count(*) as total , sum(valor) as soma from recebidos r where  chat_id = '{$idcliente}'";
    $receb = $db->query($rece);
    $receb->execute();
    $recebidos = $receb->fetch();

    $giftsq = "select count(*) as total , sum(valor) as soma  from gifts g where cliente_id = '{$idcliente}'";
    $giftsq = $db->query($giftsq);
    $giftsq->execute();
    $gifts = $giftsq->fetch();

    $ccscompradasq = "select count(*) as total  from ccscompradas c where cliente_id = '{$idcliente}'";
    $ccscompradasq = $db->query($ccscompradasq);
    $ccscompradasq->execute();
    $ccscompradas = $ccscompradasq->fetch();

    $ccscompradasqff = "select count(*) as total  from ccs_full_buys c where cliente_id = '{$idcliente}'";
    $ccscompradasqff = $db->query($ccscompradasqff);
    $ccscompradasqff->execute();
    $ccscompradasff = $ccscompradasqff->fetch();

    $text = "
<u>👤 Informações do cliente</u>

<b>Nome:</b> <a href='tg://user?id={$idcliente}'>{$info['nome']}</a>
<b>Username:</b> ".($info['username'] == 'undefined' ? '' : '@'.$info['username'])."
<b>ID:</b> ".($info['chat_id'])."
<b>Cadastro: </b> ".date("d/m/Y H:i:s" , strtotime($info['cadastro']))."
<b>Saldo: </b> {$info['saldo']}
<b>Pontos: </b> {$info['pontos_af']}
<b>Banido:</b> ".(($info['is_banned'] == 1)? "Sim": "Não")."
<b>Admin:</b> ".(($info['adm'] == 1)? "Sim": "Não")."
<b>Suporte:</b> ".(($info['is_suporte'] == 1)? "Sim": "Não")."

💸 <b>Recargas feitas</b> 
  ├ Total: {$recebidos['total']} 
  └ Soma: ".formatReal($recebidos['soma'])."

🎁 <b>Gifts resgatados</b> 
  ├ Total: {$gifts['total']} 
  └ Soma: ".formatReal($gifts['soma'])."
  
💳 <b>Cartões comprados</b> 
  └ Total: ".($ccscompradas['total'] + $ccscompradasff['total'])."
  
🎲 <b>Mix comprados</b> 
  └ Total: 0
  
📥 <i>Para baixa o historico completo click no botão baixo</i>
  ";

    $menu = [
        'inline_keyboard' => [
            [
                ['text' => 'Baixar histórico recargas' , 'callback_data' => 'download_pix_'.$idcliente]
            ],[
                ['text' => 'Baixar histórico gifts ' , 'callback_data' => 'download_gift_'.$idcliente]
            ],[
                ['text' => 'Baixar histórico cartões' , 'callback_data' => 'download_cc_'.$idcliente]
            ],[
                ['text' => 'Baixar histórico mixs' , 'callback_data' => 'download_mix_'.$idcliente]
            ]
        ]
    ];
    bot('editMessageText' , [
        'chat_id' => $chat_id,
        'message_id' => $sendmessage['message_id'],
        'text' => $text,
        'parse_mode' => 'html',
        'reply_to_message_id'=> $message['message_id'],
        'reply_markup' => $menu
    ]);
}

/**
 * ban usuario
 * @param $message array of telegram
 * @param array $args of params ban
 */

function bancliente($message , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (empty($args[1])){
        return bot('sendMessage' ,[
            'chat_id' => $chat_id,
            'text' => "
<u>👤 Banir usuario</u>

<i>Use este comando para banir um usuario de usa o bot.</i>    

<b>Exemplo: /ban [id|usernmae]</b>

<b>id</b> - <i>id do usuario</i>
<b>username</b> - <i>username do cliente</i>

<b>Exemplo2:</b>
    /ban 1093905382
    /ban @terrordelas",'parse_mode' => 'html' , 'reply_to_message_id' => $message['message_id']]);
    }

    if (is_numeric($args[1])){
        $user = $args[1];
        $where = 'chat_id = "'.$user.'"';
    }else{
        $user = str_replace('@','',$args[1]);
        $where = 'username = "'.$user.'"';
    }
    $db = getConnection();
    $count = $db->query("select count(*) as total from usuarios u where {$where}")->fetch();

    if ($count['total'] == 0){
        return bot('sendmessage' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => "❌ | Usuario não encontrado !"
        ]);
    }

    $info = $db->query("select * from usuarios u where {$where}")->fetch();

    $pre = $db->prepare("update usuarios set is_banned = true where chat_id = :id");
    $pre->execute(['id' => $info['chat_id']]);

    bot('sendmessage' , [
        'chat_id'=> $chat_id,
        'text' => "O usuario <a href='tg://user?id={$info['chat_id']}'>{$info['nome']}</a> foi banido",
        'parse_mode' => 'html'
    ]);

}

/**
 * desban usuario
 * @param $message array of telegram
 * @param array $args of params ban
 */

function desbancliente($message , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (empty($args[1])){
        return bot('sendMessage' ,[
            'chat_id' => $chat_id,
            'text' => "
<u>👤 Desbanir usuario</u>

<i>Use este comando para desbanir um usuario de usa o bot.</i>    

<b>Exemplo: /ban [id|usernmae]</b>

<b>id</b> - <i>id do usuario</i>
<b>username</b> - <i>username do cliente</i>

<b>Exemplo2:</b>
    /ban 1093905382
    /ban @terrordelas",'parse_mode' => 'html' , 'reply_to_message_id' => $message['message_id']]);
    }

    if (is_numeric($args[1])){
        $user = $args[1];
        $where = 'chat_id = "'.$user.'"';
    }else{
        $user = str_replace('@','',$args[1]);
        $where = 'username = "'.$user.'"';
    }
    $db = getConnection();
    $count = $db->query("select count(*) as total from usuarios u where {$where}")->fetch();

    if ($count['total'] == 0){
        return bot('sendmessage' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => "❌ | Usuario não encontrado !"
        ]);
    }

    $info = $db->query("select * from usuarios u where {$where}")->fetch();

    $pre = $db->prepare("update usuarios set is_banned = false where chat_id = :id");
    $pre->execute(['id' => $info['chat_id']]);

    bot('sendmessage' , [
        'chat_id'=> $chat_id,
        'text' => "O usuario <a href='tg://user?id={$info['chat_id']}'>{$info['nome']}</a> foi desbanido",
        'parse_mode' => 'html'
    ]);

}

/**
 * gerar gift
 * @param $message array of telegram
 * @param array $args of params ban
 */

function gerargift($message , $args = []){

    $chat_id = $message["chat"]["id"];
    $info = getInfoUser($chat_id);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if ( empty($args[1]) or !is_numeric($args[1]) or $args[1] < 1){
        return bot('editMessageText' ,[
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => "
<u>🎁 Gerar gift</u>

<i>Use este comando para gerar gifts sem precisa entra no painel</i>    

<b>Exemplo: /gift [valor]</b>

<b>valor</b> - <i>o valor do gift (saldo) , não a limite de valor , apenas valor minimo que e 1</i>

<b>Exemplo2:</b>
    /gift 10
    /gift 15

<i>Para bots com o comando inline ativado basta usa o @do bot + gift + o valor</i>
<b>Exemplo inline:</b>
<code>@stroretestbot gift 10</code>    
    ",'parse_mode' => 'html' , 'reply_to_message_id' => $message['message_id']]);
    }


    $db = getConnection();
    $valor = (int) $args[1];
    $gift = l(6)."-".l(4)."-".l(4)."-".l(6);

    $nomecr = $info['nome'];
    $usernamecr = $info['username'];

    if (empty($usernamecr)){$usernamecr = "";}

    $inset = $db->prepare("INSERT INTO `gifts`(`gift`, `valor`, `date`, `used` , `owner`) VALUES ( :gift , :valor , :date , :used , :c)");
    $inset->execute([
        ":gift" => $gift,
        ":valor" => $valor ,
        ":date" => time(),
        ":c" => $nomecr . " - @".$usernamecr,
        ":used" => 0
    ]);

    if ($inset->rowCount() == 1){
        $result = json_decode(bot("getMe" ,[]) , true);
        $userbot = $result['result']['username'];
        $confmsg = getMessage('newgiftgerado');

        $text = strtr($confmsg['msg'],[
            '{valor}' => $valor ,
            '{gift}' => $gift ,
            '{userbot}' => '@'.$userbot
        ]);

        return bot('editMessageText',
            array(
                'chat_id' => $chat_id ,
                'message_id' => $message['message_id'],
                'text' => $text ,
                'parse_mode' => $confmsg['format'],
            )
        );
    }else{
        return bot("editMessageText",array("chat_id" => $chat_id , 'message_id' => $message['message_id'],"text" => "Error ao Gera Gift !!" , "parse_mode" => "html"));
    }

}


/**
 * addsaldo usuario
 * @param $message array of telegram
 * @param array $args of params ban
 */

function addsaldo($message , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (empty($args[1]) or empty($args[2]) or !is_numeric($args[2])){
        return bot('sendMessage' ,[
            'chat_id' => $chat_id,
            'text' => "
<u>💰 Adiciona saldo</u>

<i>Use este comando para adiciona saldo a um usuario.</i>    

<b>Exemplo: /addsaldo [id|usernmae] [saldo]</b>

<b>id</b> - <i>id do usuario</i>
<b>username</b> - <i>username do cliente</i>
<b>saldo</b> - <i>saldo que o usuario ira receber</i>

<b>Exemplo2:</b>
    /addsaldo 1093905382
    /addsaldo @terrordelas",'parse_mode' => 'html' , 'reply_to_message_id' => $message['message_id']]);
    }

    if (is_numeric($args[1])){
        $user = $args[1];
        $where = 'chat_id = "'.$user.'"';
    }else{
        $user = str_replace('@','',$args[1]);
        $where = 'username = "'.$user.'"';
    }


    $db = getConnection();
    $count = $db->query("select count(*) as total from usuarios u where {$where}")->fetch();

    if ($count['total'] == 0){
        return bot('sendmessage' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => "❌ | Usuario não encontrado !"
        ]);
    }

    $info = $db->query("select * from usuarios u where {$where}")->fetch();

    $saldo = $info['saldo'] + $args[2];

    $pre = $db->prepare("update usuarios set saldo = :saldo where chat_id = :id");
    $pre->execute(['id' => $info['chat_id'] , 'saldo' => $saldo]);

    bot('sendmessage' , [
        'chat_id'=> $chat_id,
        'text' => "
✅ Sucesso saldo adicionado !

👤 Usuario <a href='tg://user?id={$info['chat_id']}'>{$info['nome']}</a> 
💵 Valor: {$args[2]}
💸 saldo anterior: {$info['saldo']}
💰 novo saldo: {$saldo}
",
        'parse_mode' => 'html'
    ]);
    return logs('logs','['.date('d/m/Y H:i:s').'] o admin '.$chat_id.' adicionou '.$args[2].' de saldo para o susuario '. $user."\n");

}

/**
 * resaldo usuario
 * @param $message array of telegram
 * @param array $args of params ban
 */

function resaldo($message , $args = []){
    $db = getConnection();
    $chat_id = $message["chat"]["id"];
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    if (empty($args[1]) or empty($args[2]) or !is_numeric($args[2])){
        return bot('sendMessage' ,[
            'chat_id' => $chat_id,
            'text' => "
<u>💰 Remover saldo</u>

<i>Use este comando para adiciona saldo a um usuario.</i>    

<b>Exemplo: /resaldo [id|usernmae] [saldo]</b>

<b>id</b> - <i>id do usuario</i>
<b>username</b> - <i>username do cliente</i>
<b>saldo</b> - <i>saldo que o usuario ira receber</i>

<b>Exemplo2:</b>
    /resaldo 1093905382
    /resaldo @terrordelas",'parse_mode' => 'html' , 'reply_to_message_id' => $message['message_id']]);
    }

    if (is_numeric($args[1])){
        $user = $args[1];
        $where = 'chat_id = "'.$user.'"';
    }else{
        $user = str_replace('@','',$args[1]);
        $where = 'username = "'.$user.'"';
    }

    $db = getConnection();
    $count = $db->query("select count(*) as total from usuarios u where {$where}")->fetch();

    if ($count['total'] == 0){
        return bot('sendmessage' , [
            'chat_id' => $chat_id,
            'message_id' => $message['message_id'],
            'text' => "❌ | Usuario não encontrado !"
        ]);
    }

    $info = $db->query("select * from usuarios u where {$where}")->fetch();

    $saldo = $info['saldo'] - $args[2];

    $pre = $db->prepare("update usuarios set saldo = :saldo where chat_id = :id");
    $pre->execute(['id' => $info['chat_id'] , 'saldo' => $saldo]);

    bot('sendmessage' , [
        'chat_id'=> $chat_id,
        'text' => "
✅ Sucesso saldo removido !

👤 Usuario <a href='tg://user?id={$info['chat_id']}'>{$info['nome']}</a> 
💵 foi removido: {$args[2]}
💸 saldo anterior: {$info['saldo']}
💰 novo saldo: {$saldo}
",
        'parse_mode' => 'html'
    ]);
    return logs('logs' , "[".date('d/m/Y H:i:s')."] o admin {$chat_id} removeu {$args[2]} de saldo do usuario {$args[1]}\n");
}

function tabelanivel($message , $args){
    $chat_id = $message['chat']['id'];

    $db = getConnection();
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    unset($args[0]);
    $type = $args[1];
    unset($args[1]);
    $args = array_values($args);
    $count = (count($args)/2);
    $tabela = [];
    for ($i = 0; $i < $count; $i++){
        $tabela[] = [
            "nivel" => current($args),
            "valor" => next($args)
        ];
        next($args);
    }
    $preview = "<b>💸 | Nova tabela de valores</b>\n\n";
    foreach ($tabela as $value){
        if (empty($value['nivel']) || empty($value['valor'])){
            return bot ('sendmessage' , ['chat_id' => $chat_id , 'text'=> "❌ | Error\n\nFoi encontrado um erro na nova tabela !"]);
        }else{
            $preview.= ucfirst($value['nivel']).": R$ {$value['valor']}\n";
        }
    }
    if (empty($tabela)){
        return bot ('sendmessage' , ['chat_id' => $chat_id , 'text'=> "❌ | Error\n\nA nova tabela está vazia !!"]);
    }
    $preview .= "\n<i>Caso os valores estejam corretos click no botão abaixo</i>";
    $menu= [
        'inline_keyboard' => [[['text' => '🔄 Atualizar' , 'callback_data' => 'admin_attprice']]]];

    saveConf('newprice' , [
        'type' => $type,
        'prices' => $tabela
    ]);

    return bot ('sendmessage' , ['chat_id' => $chat_id , 'text'=> $preview , 'parse_mode'=> 'html' , 'reply_markup' => $menu , 'reply_to_message_id' => $message['message_id']]);
}

function tabelabank($message , $args){
    $chat_id = $message['chat']['id'];

    $db = getConnection();
    $infoquery = $db->prepare('select * from usuarios where chat_id = :id');
    $infoquery->execute(['id' => $chat_id]);
    $info = $infoquery->fetch(PDO::FETCH_ASSOC);

    if ($info['adm'] == false|| $info['adm']== 0){
        return bot('editMessageText' , ['chat_id' => $chat_id, 'message_id' => $message['message_id'],'text' => '❌ *|* Você não tem autorização ! ' ,'parse_mode' => 'markdown' ]);
    }

    $args = explode(' ' , $message['text']);
    unset($args[0]);
    unset($args[1]);
    $args = array_values($args);
    $valor = end($args);
    unset($args[array_search($valor , $args)]);
    $banco = join(' ' , $args);

    $preview = "<b>💸 | Nova tabela de valores</b>\n\n";

    if (empty($banco) || empty($valor)){
        return bot ('sendmessage' , ['chat_id' => $chat_id , 'text'=> "❌ | Error\n\nA nova tabela está vazia !!"]);
    }
    $preview .= "🏛 Banco: {$banco}\n";
    $preview .= "💵 Valor: {$valor}\n\n";
    $preview .= "\n<i>Caso os valores estejam corretos click no botão abaixo</i>";
    $menu= [
        'inline_keyboard' => [[['text' => '🔄 Atualizar' , 'callback_data' => 'admin_attprice']]]];

    saveConf('newprice' , [
        'type' => 'banco',
        'prices' => [
            'banco' => $banco,
            'valor' => $valor
        ]
    ]);

    return bot ('sendmessage' , ['chat_id' => $chat_id , 'text'=> $preview , 'parse_mode'=> 'html' , 'reply_markup' => $menu , 'reply_to_message_id' => $message['message_id']]);
}

function attprice($message , $query , $args = []){
    $chat_id = $message['chat']['id'];

    $newprices = openConf('newprice');
    $prices = file_exists(dirname(__FILE__).'/system/prices.json') ? json_decode(file_get_contents(dirname(__FILE__).'/system/prices.json') , true) : [];

    if ($newprices['type'] == 'nivel'){
        foreach ($newprices['prices'] as $value){
            $prices['nivel'][trim(mb_strtolower($value['nivel']))] = trim($value['valor']);
        }
    }

    if ($newprices['type'] == 'bin'){
        foreach ($newprices['prices'] as $value){
            $prices['bins'][trim(mb_strtolower($value['nivel']))] = trim($value['valor']);
        }
    }

    if ($newprices['type'] == 'banco'){
        $value = $newprices['prices'];
        $prices['bancos'][trim(mb_strtolower($value['banco']))] = trim($value['valor']);
    }

    file_put_contents(dirname(__FILE__).'/system/prices.json' , json_encode($prices , JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    return bot ('editMessageText' , ['chat_id' => $chat_id , 'text'=> '<b>🔄 Tabela atualizada !</b>' , 'parse_mode'=> 'html' , 'message_id' => $message['message_id']]);

}

function ExtratorExecute($message , $args = []){

    $chat_id = $message['chat']['id'];
    if (empty($args[1])){
        $mds = json_decode(bot('sendMessage' , ['chat_id' => $chat_id , 'text' => '🔥' , 'reply_to_message_id' => $message['message_id']]) , true)['result'];
        return extrator($mds , null , []);
    }

    $conf = openConf('confbot');

    if (!empty($conf['payments']['juno'])) {

        include(dirname(__FILE__)."/paysApis/index.php");

        $conf = openConf('confbot');
        $confjuno = $conf['payments']['juno'];
        $juno = new Juno($confjuno['cliente_id'] ,$confjuno['secret'] ,  $confjuno['tokenpriv'], $confjuno['chavepix']);

        $dados = json_decode($juno->query($args[1]),true);

        if ($dados['title'] == 'CobNaoEncontrado')  {
            return bot("sendmessage",array("chat_id" => $chat_id ,"text" => "Transação não encontrada , Reveja o id da transação" , "parse_mode" => "html", "reply_to_message_id"=> $message['message_id']));
        }

        $status = $dados['status'] == "CONCLUIDA" ? "paga" :  $staus = $dados['status'] == "ATIVA"  ? "Nao paga" : $dados['status'];

        $html = "*Transação encontrada*\n";
        $html .= "*Id da transação: {$args[1]}*\n";
        $html .= "*Id do cliente: {$dados['solicitacaoPagador']}*\n";


        $DataCriado = date("d/m/Y",strtotime(explode("T", $dados['calendario']['criacao'])[0]))." ".explode(".", explode("T", $dados['calendario']['criacao'])[1])[0];

        $html .= "*criada: {$DataCriado}*\n";
        $html .= "*valor: {$dados['valor']['original']}*\n";
        $html .= "*Status: $status*\n";
        if ($dados['pix']) {
            $horarioPago = date("d/m/Y",strtotime(explode("T",  $dados['pix'][0]['horario'])[0]))." ".explode(".", explode("T",  $dados['pix'][0]['horario'])[1])[0];

            $endToEndId = $dados['pix'][0]['endToEndId'];

            $html .= "*Horario do pagamento: $horarioPago*\n";
            $html .= "*endToEndId: $endToEndId*\n";
        }
        return bot("sendmessage",array("chat_id" => $chat_id ,"text" => mb_strtoupper($html) , "parse_mode" => "markdown", "reply_to_message_id"=> $message['message_id']));
    }
    else if (!empty($conf['payments']['gerencianet'])) {


        include(dirname(__FILE__)."/paysApis/index.php");

        $conf = openConf('confbot');
        $confjuno = $conf['payments']['juno'];
        $juno = new Juno($confjuno['cliente_id'] ,$confjuno['secret'] ,  $confjuno['tokenpriv'], $confjuno['chavepix']);

        $dados = json_decode($juno->queryPayment($args[1]),true);

        if ($dados['title'] == 'CobNaoEncontrado')  {
            return bot("sendmessage",array("chat_id" => $chat_id ,"text" => "Transação não encontrada , Reveja o id da transação" , "parse_mode" => "html", "reply_to_message_id"=> $message['message_id']));
        }

        $status = $dados['status'] == "CONCLUIDA" ? "paga" :  $staus = $dados['status'] == "ATIVA"  ? "Nao paga" : $dados['status'];

        $html = "*Transação encontrada*\n";
        $html .= "*Id da transação: {$args[1]}*\n";
        $html .= "*Id do cliente: {$dados['solicitacaoPagador']}*\n";


        $DataCriado = date("d/m/Y",strtotime(explode("T", $dados['calendario']['criacao'])[0]))." ".explode(".", explode("T", $dados['calendario']['criacao'])[1])[0];

        $html .= "*criada: {$DataCriado}*\n";
        $html .= "*valor: {$dados['valor']['original']}*\n";
        $html .= "*Status: $status*\n";
        if ($dados['pix']) {
            $horarioPago = date("d/m/Y",strtotime(explode("T",  $dados['pix'][0]['horario'])[0]))." ".explode(".", explode("T",  $dados['pix'][0]['horario'])[1])[0];

            $endToEndId = $dados['pix'][0]['endToEndId'];

            $html .= "*Horario do pagamento: $horarioPago*\n";
            $html .= "*endToEndId: $endToEndId*\n";
        }

        return bot("sendmessage",array("chat_id" => $chat_id ,"text" => mb_strtoupper($html) , "parse_mode" => "markdown", "reply_to_message_id"=> $message['message_id']));
    }else{
        return bot("sendmessage",array("chat_id" => $chat_id ,"text" => 'A sua lara atual não suporta esat opção !' , "parse_mode" => "markdown", "reply_to_message_id"=> $message['message_id']));

    }

}

/**
 * Fucção responsavel por seta o pagamento e agendar o novo pagamento
 * @param array $message of telegram
 * @return bool
 */
function setPaid(array $message){
    $conf = json_decode(file_get_contents(dirname(__FILE__).'/system/payments.json') , true);

    if ($conf['contrato'] == 'semanal'){
        $time = strtotime("+1 week");
    }else if ($conf['contrato'] == '15 dias'){
        $time = strtotime("+15 days");
    }else{
        $time = strtotime("+1 month");
    }

    unset($conf['pendente']);

    $conf['next']['time'] = $time;
    $conf['historico'][] = [
        "valor" => $conf['next']['valor'],
        "time" => time()
    ];

    file_put_contents(dirname(__FILE__).'/system/payments.json' , json_encode($conf , JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    bot('sendMessage',[
        'chat_id' => $message['chat']['id'],
        'text' => 'Pagamento feito !'
    ]);

    return true;
}

/**
 * Configura o pagamentpo do bot
 */

function setPayment(array $message){
    $text = strtolower($message['text']);
    preg_match_all('/[a-z-A-Z-0-9]*+/', $text, $args);
    $args = array_values(array_filter($args[0]));

    if (empty($args[1])){
        return bot('sendMessage' , [
            'chat_id' => $message['chat']['id'],
            'text' => "❌ | erro user o comando +1 o tipo do contrato\n\nExemplo:\n<code>/setpay 1</code>   ( 7 dias )\n<code>/setpay 2</code>   ( 15 dias )<code>\n/setpay 3</code>   ( 31 dias )",
            'parse_mode' => 'html'
        ]);
    }
    $type = $args[1];

    if ($type == 1){
        $time = strtotime('+1 week');
        $contrato = 'semanal';
        $valor = 100;
    }else if($type == 2){
        $time = strtotime('+15 days');
        $contrato = '15 dias';
        $valor = 200;
    }else{
        $time = strtotime('+1 month');
        $contrato = 'mensal';
        $valor = 400;
    }

    $open = fopen(dirname(__FILE__).'/system/payments.json' , 'w');
    fwrite($open , json_encode([
        "contrato" => $contrato,
        'next' => [
            'valor' =>  $valor,
            'time' => $time
        ],
        'historico' => [
            [
                'time' => time(),
                'valor' => $valor
            ]
        ]
    ] , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));

    return bot('sendMessage' , ['chat_id' => $message['chat']['id'] , 'text' => 'Pagamento salvo com sucesso']);
}

?>
<?php

include dirname(__FILE__).'/zone.php';

set_time_limit(0);

$db = explode("\\" , dirname(__FILE__));
$bancodedados = str_replace(['-'] , ['_'] , $db[sizeof($db) -1]);
$username = "root";
$password = "";

try {
    $conn = new PDO('mysql:host=localhost;dbname='.$bancodedados, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    if (strpos($e , 'Unknown database') !==false){
        $conn = new PDO('mysql:host=localhost;', $username, $password);
        $conn->query("CREATE DATABASE {$bancodedados}");
    }
}


$conf = openConf("confbot");

if (empty($conf['database'])){

    $conf['database'] = [
        "host" => "localhost",
        "dbname" => $bancodedados,
        "username" => "root",
        "password" => $password
    ];

    $conf['updateSql'] = 0;
    saveConf("confbot" , $conf);
}

$db = new PDO('mysql:host=localhost;dbname='.$bancodedados, $username, $password);

$db->query("CREATE TABLE IF NOT EXISTS `usuarios` (
  `chat_id` varchar(200) NOT NULL,
  `nome` varchar(30) DEFAULT NULL,
  `saldo` decimal(10,2) NOT NULL,
  `last_msg` timestamp NOT NULL DEFAULT current_timestamp(),
  `username` varchar(30) DEFAULT NULL,
  `adm` tinyint(1) NOT NULL DEFAULT 0,
  `senha` varchar(200) DEFAULT NULL,
  `country` varchar(30) DEFAULT NULL,
  `cadastro` timestamp NOT NULL DEFAULT current_timestamp(),
  `cadastro_admin` date DEFAULT NULL,
  `is_suporte` tinyint(1) NOT NULL DEFAULT 0,
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `af_id` VARCHAR(255) DEFAULT NULL,
  `pontos_af` int(11) DEFAULT 0,
  PRIMARY KEY (`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
);


$db->query("CREATE TABLE IF NOT EXISTS `ccs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cc` varchar(200) NOT NULL,
  `mes` varchar(200) NOT NULL,
  `ano` varchar(200) NOT NULL,
  `cvv` varchar(200) NOT NULL,
  `bandeira` varchar(200) DEFAULT NULL,
  `nivel` varchar(200) NOT NULL,
  `tipo` varchar(200) DEFAULT NULL,
  `banco` varchar(200) DEFAULT NULL,
  `pais` varchar(200) DEFAULT NULL,
  `countrycc` varchar(200) DEFAULT NULL,
  `data_upload` timestamp NULL DEFAULT current_timestamp(),
  `sale` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `cc` (`cc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
);

$db->query("CREATE TABLE IF NOT EXISTS `gifts` (
  `gift` varchar(200) NOT NULL,
  `valor` int(200) NOT NULL,
  `date` varchar(200) DEFAULT NULL,
  `owner` varchar(200) DEFAULT NULL,
  `used` tinyint(1) DEFAULT NULL,
  `cliente` varchar(200) DEFAULT NULL,
  `cliente_id` varchar(200) NOT NULL DEFAULT 0,
  `dt_used` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`gift`),
  KEY `idx_uses_gifts` (`cliente_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$db->query("CREATE TABLE IF NOT EXISTS `ccscompradas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idcc` int(10) unsigned DEFAULT NULL,
  `cc` varchar(200) DEFAULT NULL,
  `mes` varchar(200) DEFAULT NULL,
  `ano` varchar(200) DEFAULT NULL,
  `cvv` varchar(200) DEFAULT NULL,
  `bandeira` varchar(200) DEFAULT NULL,
  `nivel` varchar(200) DEFAULT NULL,
  `tipo` varchar(200) DEFAULT NULL,
  `banco` varchar(200) DEFAULT NULL,
  `pais` varchar(200) DEFAULT NULL,
  `countrycc` varchar(200) DEFAULT NULL,
  `cliente_id` varchar(200) NOT NULL DEFAULT 0,
  `cpf` varchar(200) DEFAULT NULL,
  `dt_nasc` varchar(100) DEFAULT NULL,
  `nome` varchar(200) DEFAULT NULL,
  `data` varchar(200) DEFAULT NULL,
  `timerefund` varchar(200) DEFAULT NULL,
  `refund` tinyint(1) DEFAULT 0,
  `valor_compra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `type_of_sale` varchar(100) DEFAULT 'unitaria',
  `data_upload` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idxccs_orders_buy` (`idcc`),
  KEY `idx_uses_orders` (`cliente_id`),
  KEY `idx_ccscomprdas` (`cc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->query("CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chat_id` varchar(200) NOT NULL,
  `valor` int(200) NOT NULL,
  `cents` varchar(200) DEFAULT NULL,
  `idtransacao` varchar(200) DEFAULT NULL,
  `qr` varchar(200) DEFAULT NULL,
  `txtid` varchar(200) DEFAULT NULL,
  `data_create` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_expiracao` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$db->query("
CREATE TABLE `recebidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chat_id` varchar(200) NOT NULL,
  `valor` int(200) NOT NULL,
  `cents` varchar(200) DEFAULT NULL,
  `idtransacao` varchar(200) DEFAULT NULL,
  `nameBank` varchar(200) DEFAULT NULL,
  `document` varchar(200) DEFAULT NULL,
  `nameOrigin` varchar(200) DEFAULT NULL,
  `datapay` varchar(200) DEFAULT NULL,
  `status` varchar(200) DEFAULT NULL,
  `txtid` varchar(200) DEFAULT NULL,
  `data_create` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_expiracao` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment` varchar(200) DEFAULT NULL,
  `dt_pay` date DEFAULT curdate(),
  PRIMARY KEY (`id`),
  KEY `idx_users_orders_pix` (`chat_id`),
  KEY `recebidos_txtid_IDX` (`txtid`,`chat_id`,`idtransacao`) USING BTREE
  KEY `recebidos_relatoriodatapay_IDX` (`datapay`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->query("
CREATE TABLE IF NOT EXISTS `ccs_full` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cc` varchar(200) NOT NULL,
  `mes` varchar(200) NOT NULL,
  `ano` varchar(200) NOT NULL,
  `cvv` varchar(200) NOT NULL,
  `bandeira` varchar(200) DEFAULT NULL,
  `nivel` varchar(200) NOT NULL,
  `tipo` varchar(200) DEFAULT NULL,
  `banco` varchar(200) DEFAULT NULL,
  `pais` varchar(200) DEFAULT NULL,
  `data_upload` timestamp NULL DEFAULT current_timestamp(),
  `sale` tinyint(1) NOT NULL DEFAULT 0,
  `nome` varchar(100) DEFAULT NULL,
  `cpf` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cc` (`cc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->query("
CREATE TABLE IF NOT EXISTS `ccs_full_buys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idcc` int(10) unsigned DEFAULT NULL,
  `cc` varchar(200) DEFAULT NULL,
  `mes` varchar(200) DEFAULT NULL,
  `ano` varchar(200) DEFAULT NULL,
  `cvv` varchar(200) DEFAULT NULL,
  `bandeira` varchar(200) DEFAULT NULL,
  `nivel` varchar(200) DEFAULT NULL,
  `tipo` varchar(200) DEFAULT NULL,
  `banco` varchar(200) DEFAULT NULL,
  `pais` varchar(200) DEFAULT NULL,
  `countrycc` varchar(200) DEFAULT NULL,
  `cliente_id` varchar(200) NOT NULL DEFAULT '0',
  `cpf` varchar(200) DEFAULT NULL,
  `dt_nasc` varchar(100) DEFAULT NULL,
  `nome` varchar(200) DEFAULT NULL,
  `data` varchar(200) DEFAULT NULL,
  `timerefund` varchar(200) DEFAULT NULL,
  `refund` tinyint(1) DEFAULT 0,
  `valor_compra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `type_of_sale` varchar(100) DEFAULT 'unitaria',
  `data_upload` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idxccs_orders_buy` (`idcc`),
  KEY `idx_uses_orders` (`cliente_id`),
  KEY `idx_ccscomprdas` (`cc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$db->query("
CREATE INDEX transactions_chat_id_IDX USING BTREE ON transactions (chat_id,valor,idtransacao,txtid);
CREATE INDEX recebidos_txtid_IDX USING BTREE ON recebidos (txtid,chat_id,idtransacao);
CREATE INDEX ccs_full_bandeira_IDX USING BTREE ON ccs_full (bandeira,nivel,banco,sale);
CREATE INDEX ccs_bandeira_IDX USING BTREE ON ccs (bandeira,nivel,banco,sale);
CREATE INDEX usuarios_nome_IDX USING BTREE ON usuarios (nome,saldo,username);");
$db = null;
<?php

include dirname(__DIR__).'/zone.php';
include dirname(__FILE__)."/index.php";
include dirname(__DIR__).'/fun.php';


set_time_limit(0);
//error_reporting(0);


$conf = openConf('confbot');

if ($conf['pixauto'] == true){
	if (!empty($conf['payments']['pagseguro'])){
		$confpag = $conf['payments']['pagseguro'];
		$pagv1 = new PagseguroV1($confpag['chavepix'] , $confpag['tipo_chave']);
		$pagv1->transactions();
	}else if (!empty($conf['payments']['gerencianet'])){
		$confgerencianet = $conf['payments']['gerencianet'];
		$gerencianet = new Gerencianet($confgerencianet['cliente_id'] , $confgerencianet['client_secret'] , $confgerencianet['chavepix']);
		$gerencianet->transactions();

	}else if (!empty($conf['payments']['juno'])){
		$confjuno = $conf['payments']['juno'];
		$juno = new Juno($confjuno['secret'] , $confjuno['cliente_id'] , $confjuno['tokenpriv'], $confjuno['chavepix']);
		$juno->transactions();
	
	}else if (!empty($conf['payments']['mercadopago'])){
		$mercadopagocn = $conf['payments']['mercadopago'];
		$mercadopago = new MercadoPago($mercadopagocn['app_user']);
		$mercadopago->transactions();

	}else if (!empty($conf['payments']['pagsegurov2'])){
        $pagv2 = $conf['payments']['pagsegurov2'];
        $pagv2c = new PagSeguroV2($pagv2['cliente_id'],$pagv2['client_secret'] , $pagv2['chavepix'] , [
            dirname(__DIR__).'/paysApis/files/cert.pem',
            dirname(__DIR__).'/paysApis/files/cert.key'
        ]);
        $pagv2c->transactions();
	}else if (!empty($conf['payments']['asaas'])){
        $confAsaas = $conf['payments']['asaas'];
        $asaas = new Asaas($confAsaas['token']);
        $asaas->transactions();
	}

}
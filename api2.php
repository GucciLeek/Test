
<?php

 error_reporting(0);

// sleep(rand(1,6));

$lista =  preg_replace('/\s+/', '',$_GET['lista']);
$regex = str_replace(array(':',";","|",",","=>","-"," ",'/','|||'), "|", $lista);

if (!preg_match("/[0-9]{15,16}\|[0-9]{1,2}\|[0-9]{2,4}\|[0-9]{3,4}/", $regex,$lista)){
    die(json_encode(array("code" => 2 , "message" => "lista invalida  !")));
}

function n($size){
    $str = '';
    $numbes = '0123456789';
    for ($i=0; $i < $size; $i++) {
        $str.= $numbes[rand(0, strlen($numbes) - 1)];
    }
    return $str;
}

function Check($num){
    $num = str_replace(array(' ',''),'',$num);
    $str = '';
    foreach(array_reverse(str_split($num)) as $i => $c) $str .= ($i % 2 ? $c * 2 : $c );
    return array_sum( str_split($str) ) % 10 == 0;

}

function luhn_check($number) {

    $number=preg_replace('/\D/', '', $number);
    $number_length=strlen($number);
    $parity=$number_length % 2;
    $total=0;
    for ($i=0; $i<$number_length; $i++) {
        $digit=$number[$i];
        if ($i % 2 == $parity) {
            $digit*=2;
            if ($digit > 9) {
                $digit-=9;
            }
        }
        $total+=$digit;
    }
    return ($total % 10 == 0) ? TRUE : FALSE;
}

function getstr($url,$start,$fim,$n){
    return explode($fim, explode($start, $url)[$n])[0];
}

function validaCPF($cpf) {

    // Extrai somente os números
    $cpf = preg_replace( '/[^0-9]/is', '', $cpf );

    // Verifica se foi informado todos os digitos corretamente
    if (strlen($cpf) != 11) {
        return false;
    }

    // Verifica se foi informada uma sequência de digitos repetidos. Ex: 111.111.111-11
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }

    // Faz o calculo para validar o CPF
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;

}

// variables

$lista = $lista[0];
$cc = explode("|", $lista)[0];
$mes = explode("|", $lista)[1];
$ano = explode("|", $lista)[2];
$cvv = explode("|", $lista)[3];

if (strlen($ano) == 2){
    $anoVer = "20$ano";
}else{
    $anoVer = $ano;
}

if (strlen($mes) == 1){
    $mesVer = "0$mes";
}else{
    $mesVer = $mes;
}

if ( $mesVer < date("m") && $anoVer == date("Y") or $anoVer < date("Y") ){
    die(json_encode(array("code" => 1 , "message" => "cc: {$lista} retorno: cartão expirado !")));
}

if (!luhn_check($cc)){
    die(json_encode(array("code" => 1 , "message" => "cc: {$lista} retorno: cartão invalido !")));
}

if (!Check($cc)){
    die(json_encode(array("code" => 1 , "message" => "cc: {$lista} retorno: cartão invalido !")));
}

$bin = substr(trim($cc), 0,6);
$binchk = file_get_contents('https://api.priv-serverbots.store/?api=bin&bin='.$bin);
$binresult = json_decode($binchk , true);

if ($binresult['code'] == '400'){
    $msg = $binresult['message'];
    die(json_encode(array("code" => 2 , "message" => "{$lista} --- ". $msg)));
}


$cpf = null;

if (preg_match( '/\d{3}\.\d{3}\.\d{3}-\d{2}/', $_GET['lista'] , $cpf)){
    if (!validaCPF($cpf[0])){
        die(json_encode(array("code" => 1 , "message" => "{$_GET['lista']} cpf invalido !")));
    }else{
        $cpf = $cpf[0];
    }
}else{
    $cpf = null;
}

if (empty($cpf)){
    $p = preg_match_all('/\d{11}/is' ,$_GET['lista'], $cpf2);
    if (validaCPF($cpf2[0][1])){
        $cpf = $cpf2[0][1];
    }else{
        $cpf = null;
    }
}

include '../../fun.php';


$nome = null;

$text = preg_replace('/[^a-zA-Z\s]/' , '' , $_GET['lista']);

if (preg_match("/[a-zA-ZáàâãéèêíïóôõöúçñÁÀÂÃÉÈÍÏÓÔÕÖÚÇÑ\s]+/uis" , $text, $nome)){
    if (!empty($nome[0])){
        $nome = trim(tirarAcentos(str_replace("|"," ",$nome[0])));
    }else{
        $nome = null;
    }
}

if ($_GET['addname'] == 'true'){
   if (empty($nome)){
       die(json_encode(array("code" => 2 , "message" => "{$_GET['lista']} nome não informado !!")));
   }
}

if ($_GET['addcpf'] == 'true'){
    if (empty($cpf)){
        die(json_encode(array("code" => 2 , "message" => "{$_GET['lista']} cpf não informado !!")));
    }
}

$ban =  $binresult['bandeira'];
$banco = $binresult['banco'];
$pais = $binresult['pais'];
$pais = str_replace("BRAZIL", "BRASIL", strtoupper($pais));
$type = $binresult['tipo'];
$nivel = $binresult['nivel'];


if (empty(trim($nivel)) || empty(trim($pais))){
    die(json_encode(array("code" => 2 , "message" => "cc {$lista} não adicionada error: nivel ou pais não encontrado !")));
}

if (strlen($mes) == 1){
    $mes = "0$mes";
}

if (strlen($ano) == 2){
    $ano = "20$ano";
}


$nivel = htmlspecialchars_decode($nivel);
$nivelE = openConf('niveisAlter');
$nivel = str_replace(['\/' , "\/"] , '/' , $nivel);

if (!empty($nivelE[$nivel])){
    $nivel = $nivelE[$nivel];
}


try {

    $db = getConnection();

    if (filter_var($_GET['verificaadd'], FILTER_VALIDATE_BOOLEAN)){
        if ($db->query("SELECT COUNT(*) as total FROM ccs_full WHERE cc = '$cc'")->fetch()['total'] > 0){
            die(json_encode(array("code" => 1 , "message" => "cc {$lista} ja foi adicionada  !!")));
        }
    }

    if (filter_var($_GET['verificavendido'], FILTER_VALIDATE_BOOLEAN)){
        if ($db->query("SELECT COUNT(*) as total FROM ccs_full_buys WHERE cc = '$cc'")->fetch()['total'] > 0){
            die(json_encode(array("code" => 1 , "message" => "cc {$lista} ja foi adicionada e vendida !")));
        }
    }

    if (filter_var($_GET['verifydie'], FILTER_VALIDATE_BOOLEAN)){
        $db2 = getConnectionSqlite();
        if ($db2->query("SELECT count(*) as total from ccsdies c WHERE cc = '$cc'")->fetch()['total'] > 0){
            die(json_encode(array("code" => 1 , "message" => "cc {$lista} ja foi adicionada testada e esta die !")));
        }
    }

    $sql = $db->prepare("INSERT INTO `ccs_full`(`cc`, `mes`, `ano`, `cvv`, `bandeira`, `nivel`, `tipo`, `banco`, `pais`, `cpf` , `nome`) VALUES (:cc , :mes , :ano , :cvv , :bandeira , :nivel , :tipo , :banco , :pais , :cpf , :nome)");

    $sql->execute([
        ":cc" =>        mb_strtolower(trim($cc)),
        ":mes" =>       mb_strtolower(trim($mes)),
        ":ano" =>       mb_strtolower(trim($ano)) ,
        ":cvv" =>       mb_strtolower(trim($cvv)),
        ":bandeira" =>  mb_strtolower(trim($ban)),
        ":nivel" =>     mb_strtolower(trim($nivel)),
        ":tipo" =>      mb_strtolower(trim($type)),
        ":banco" =>     mb_strtolower(trim($banco)),
        ":pais" =>      mb_strtolower(trim($pais)),
        ":cpf" =>       $cpf,
        ":nome" =>      $nome

    ]);

    die(json_encode(array("code" => 0 , "message" => "cc {$lista} foi adicionada [ {$ban} $type ".strtoupper($nivel)." ".trim($banco)." {$pais} ] <span class='btn-sm text-white btn-info'>nome: {$nome}</span> | <span class='btn-sm text-white btn-success'>cpf: {$cpf}</span>! ")));

} catch (Exception $e) {
    $error = $e->getMessage();
    if (strpos($error  , '1062 Duplicate entry') !==false){
        die(json_encode(array("code" => 1 , "message" => "cc {$lista} ja foi adicionada !")));
    }else if (strpos($error , "no such table: ccsdies") !== false) {
        createDbDies();
        die(json_encode(array("code" => 2 , "message" => "Erro ao adiciona cc: {$lista} !")));
    } else{
        die(json_encode(array("code" => 2 , "message" => "error: {$lista}<br>".$error."<br>")));

    }

}catch(Throwable $e){
    $error = $e->getMessage();
    if (strpos($error  , '1062 Duplicate entry') !==false){
        die(json_encode(array("code" => 1 , "message" => "cc {$lista} ja foi adicionada !")));
    }else if (strpos($error , "no such table: ccsdies") !== false) {
        createDbDies();
        die(json_encode(array("code" => 2 , "message" => "Erro ao adiciona cc: {$lista} !")));
    } else{
        die(json_encode(array("code" => 2 , "message" => "error: {$lista}<br>".$error."<br>")));

    }
}


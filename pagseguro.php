<?php

error_reporting(0);
session_start();

$page = $_SERVER['SCRIPT_FILENAME'];
$scripts = explode("/" , $page);
$dir = explode('\\' , $_SESSION['path']);
$dir = $dir[ count($dir) -2];

if (!in_array($dir , $scripts)){
    header("Location: ../../$dir");
}

if (!$_SESSION['id']){
    header("Location: ./index.php");
    die;

}

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['pagamentos'] != true){
    header('Location: ./');
    die();
}

include dirname(__DIR__).'/fun.php';

$type = $_GET['v'];

if ($type != 'v1' and $type != 'v2'){
    die('erro version');
}

if ($type == 'v1'){
    $conf = openConf('confbot')['payments']['pagseguro'];
}else{
    $conf = openConf('confbot')['payments']['pagsegurov2'];
}


?>

<!DOCTYPE html>
<html>
<head>
    <title>PAGAMENTOS</title>

    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js" ></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <br>
    <div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
    <div class="row ">
        <h5 class="card-title">CONFIGURAÇÕES</h5>
        <hr>
    </div>

    <div class="row" id="content">

        <div class="card">

            <div class="card-body">

                <?php if ($type == 'v1'):?>
                    <form id="envio">
                        <h5 class="card-title">PAGSEGURO <?php echo strtoupper($type) ?></h5>
                        <br>
                        <input type="hidden" name="forma" id="forma" value="pagseguro">
                        <label>Tipo de chave:</label>
                        <select name="tipo_chave" id="tipo_chave" class="form-select mb-3">
                            <option value="ale">Aleatorio</option>
                            <option value="tell">Telefone</option>
                            <option value="email">Email</option>
                            <option value="cpf">CPF</option>
                            <option value="cnpj">CNPJ</option>
                        </select>

                        <div class="mb-3">
                            <label for="token" class="form-label">Token</label>
                            <input type="text" class="form-control" name="token" id="token" placeholder="xxxxxx-xxxx-xxxx-xxxx-xxxxxxx" value="<?php echo $conf['token']?>">
                        </div>

                        <div class="mb-3">
                            <label for="chavepix" class="form-label">ChavePix da conta</label>
                            <input type="text" class="form-control" name="chavepix" id="chavepix" placeholder="17ebfbe5-5927-46ef-8a9a-1431f84bc1c0"  value="<?php echo $conf['chavepix']?>" >
                        </div>
                        <p>Como pega o token ? <a href="https://dev.pagseguro.uol.com.br/v1/reference/como-obter-token-de-autenticacao">Click aqui</a>
                        </p><br>
                        <button type="button" onclick="salva()" class="btn btn-success">Salva</button>&nbsp;&nbsp;
                        <button type="button" onclick="(function(){ window.location.href='./pagamentos.php' })();"class="btn btn-warning">Volta</button>&nbsp;&nbsp;
                        <button type="button" class="btn btn-danger" onclick="desativa()">Desativa</button>
                    </form>
                <?php else:?>
                    <form id="upload">

                        <h5 class="card-title">PAGSEGURO <?php echo strtoupper($type) ?></h5>
                        <br>
                        <input type="hidden" name="type" id="type" value="addpagv2">

                        <div class="mb-3">
                            <label for="cliente_id" class="form-label">Client Id</label>
                            <input type="text" class="form-control" name="cliente_id" id="cliente_id" placeholder="xxxxx" value="<?php echo $conf['cliente_id']?>">
                        </div>

                        <div class="mb-3">
                            <label for="client_secret" class="form-label">Client Secret</label>
                            <input type="text" class="form-control" name="client_secret" id="client_secret" placeholder="xxxxx" value="<?php echo $conf['client_secret']?>" >
                        </div>

                        <div class="mb-3">
                            <label for="chavepix" class="form-label">ChavePix da conta</label>
                            <input type="text" class="form-control" name="chavepix" id="chavepix" placeholder="17ebfbe5-5927-46ef-8a9a-1431f84bc1c0"  value="<?php echo $conf['chavepix']?>" >
                        </div>

                        <div class="mb-3">
                            <label for="certpem" class="form-label labelfiles">Certificado pem (arquivo): </label>
                            <input class="form-control" type="file" id="certpem" name="certpem" required>
                        </div>

                        <div class="mb-3">
                            <label for="certkey" class="form-label labelfiles">Certificado key (arquivo): </label>
                            <input class="form-control" type="file" id="certkey" name="certkey" required>
                        </div>
                        <button type="submit" class="btn btn-success">Salva</button>&nbsp;&nbsp;
                        <button type="button" onclick="(function(){ window.location.href='./pagamentos.php' })();"class="btn btn-warning">Volta</button>&nbsp;&nbsp;
                        <button type="button" class="btn btn-danger" onclick="desativa()">Desativa</button>
                    </form>
                <?php endif;?>
                </form>
            </div>
        </div>
    </div>
    <br>
    <br>
</div>
</body>
</html>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/4b324138d1.js" ></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>

<script type="text/javascript">

</script>

<script type="text/javascript">


    $("#upload").submit(function(e){

        e.preventDefault();

        var data = new FormData($("#upload")[0]);
        $.ajax({
            type: "POST",
            enctype: 'multipart/form-data',
            url: "api.php",
            data: data,
            processData: false, // impedir que o jQuery tranforma a "data" em querystring
            contentType: false, // desabilitar o cabeçalho "Content-Type"
            timeout: 600000
            ,beforeSend:function(){

            },
            success:function(data){
                msgs("configuração salvas !" , "success" , "green");

                setTimeout(function () {
                    window.location.reload();
                },2000);
            },error:function(error){
                return msgs(error.responseJSON['message']);
            }
        })

    });
    function msgs(msg,title,cor){

        var id = Math.floor(Math.random() * 100);
        var idbr = Math.floor(Math.random() * 100);
        if (!title || title == '' || title == undefined || title == null || title == NaN) {
            title = "Erro";
        }else{
            title =title;
        }
        if (!cor || cor == '' || cor == undefined || cor == null || cor == NaN) {
            cor = "red";
        }else{
            cor =cor;
        }

        $("#error").fadeIn(0);

        var html = `
			<div  id = '${id}'style="display: inline; padding: 10px;margin-top: 10px;border-radius: 5px;padding: 10px;background: ${cor};color: white; float: right;">
				<b>${title}</b></br>
				<span id="stats">${msg}</span>
			</div><br id="${idbr}">`;

        $('#msgs').prepend(html);
        $(`#${id}`).fadeOut(5500,function(){
            document.getElementById(`${id}`).remove()
            document.getElementById(`${idbr}`).remove()
        })

    }

    function salva (){

        $.ajax({
            url: "./api.php",
            type: "POST",
            data: {
                "type" : "pay",
                "forma": $("#forma").val(),
                "tipo_chave" : $("#tipo_chave").val(),
                "token": $("#token").val(),
                "chavepix" : $("#chavepix").val()
            },
            success:function(r){
                msgs("CONFIGURAÇÕES SALVAS" , "success" , "green");
            },error:function(er){
                msgs(er['responseJSON']['message'] , "Erro:");
            }
        });
    }

    function desativa (){

        $.ajax({
            url: "./api.php",
            type: "POST",
            data: {
                "type" : "desativapay",
                "forma": $("#forma").val()
            },
            success:function(r){
                setTimeout(()=>{
                    window.location.reload();
                } , 2500);
                msgs("CONFIGURAÇÕES SALVAS" , "success" , "green");
            },error:function(er){
                msgs(er['responseJSON']['message'] , "Erro:");
            }
        });
    }

    $("#tipo_chave").on('change' , function (){
        var e = $(this);
        if (e.val() === 'tell'){
            $('#chavepix').attr('placeholder' , '98985917894');
        }

        if (e.val() === 'ale'){
            $('#chavepix').attr('placeholder' , 'xxxxxxx-xxxx-xxxx-xxxx-xxxxxxx');
        }

        if (e.val() === 'email'){
            $('#chavepix').attr('placeholder' , 'testemail@gmail.com');
        }

        if (e.val() === 'cpf'){
            $('#chavepix').attr('placeholder' , '75754690444');
        }

        if (e.val() === 'cnpj'){
            $('#chavepix').attr('placeholder' , '99999999999999');
        }
    });


</script>
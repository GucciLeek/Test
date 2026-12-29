<?php

date_default_timezone_set("America/Los_Angeles");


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

include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot')['payments']['asaas'];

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
        <div class="col-6">
            <h5 class="card-title">CONFIGURAÇÕES</h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = './pagamentos.php'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
    </div>

    <div class="row" id="content">

        <div class="card">

            <div class="card-body">
                <form id="envio">
                    <h5 class="card-title">Asaas</h5>
                    <br>
                    <input type="hidden" name="forma" id="forma" value="asaas">

                    <div class="mb-3">
                        <label for="token" class="form-label">TOKEN DA CONTA </label>
                        <input type="text" class="form-control" name="token" id="token" placeholder="" value="<?php echo $conf['token']?>">
                    </div>

                    <button type="button" onclick="salva()" class="btn btn-success">Salva</button>&nbsp;&nbsp;
                    <button type="button" onclick="(function(){ window.location.href='./pagamentos.php' })();"class="btn btn-warning">Volta</button>&nbsp;&nbsp;
                    <button type="button" class="btn btn-danger" onclick="desativa()">Desativa</button>
                    <br>
                    <br>
<!--                    <a target="_blank" href="https://www.mercadopago.com.br/settings/account/credentials" style="color: white;">LOCAL PARA PEGA AS CREDENCIAS</a>-->
                </form>
            </div>
        </div>
    </div>
    <br><br>
</div>
</body>
</html>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>

<script type="text/javascript">

</script>

<script type="text/javascript">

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
                "token" : $("#token").val()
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
</script>
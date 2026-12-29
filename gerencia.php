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

include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot')['payments']['gerencianet'];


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
                <form id="upload">
                    <h5 class="card-title">GERENCIA NET</h5>
                    <br>
                    <input type="hidden" name="forma" id="forma" value="gerencianet">
                    <input type="hidden" name="type" id="type" value="addgerecianet">
                    <div class="mb-3">
                        <label for="Cliente" class="form-label">Cliente id</label>
                        <input type="text" class="form-control" name="Cliente" id="Cliente" value="<?php echo $conf['cliente_id']?>">
                    </div>
                    <div class="mb-3">
                        <label for="senha" class="form-label">Cliente secret</label>
                        <input type="text" class="form-control" name="senha" id="senha" placeholder="terrordelas" value="<?php echo $conf['client_secret']?>" >
                    </div>
                    <div class="mb-3">
                        <label for="chavepix" class="form-label">ChavePix da conta</label>
                        <input type="text" class="form-control" name="chavepix" id="chavepix" placeholder="17ebfbe5-5927-46ef-8a9a-1431f84bc1c0"  value="<?php echo $conf['chavepix']?>" >
                    </div>
                    <div class="mb-3">
                        <label for="formFile" class="form-label labelfiles">Certificado p12 (arquivo): </label>
                        <input class="form-control" type="file" id="formFile" name="formFile">
                    </div>
                    <a target="_blank" href="https://dev.gerencianet.com.br/docs/api-pix-autenticacao-e-seguranca"> onde pego essas coisas ?</a>
                    <br>
                    <br>
                    <button type="submit" class="btn btn-success">Salva</button>&nbsp;&nbsp;
                    <button type="button" onclick="(function(){ window.location.href='./pagamentos.php' })();"class="btn btn-warning">Volta</button>&nbsp;&nbsp;
                    <button type="button" class="btn btn-danger" onclick="desativa()">Desativa</button>
                </form>
            </div>
        </div>
    </div>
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
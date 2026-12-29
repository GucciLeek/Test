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

include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot');

$valorminio = (!empty($conf['payments']))? $conf['payments']['valorminimo'] : '';
$valormaximo = (!empty($conf['payments'])) ? $conf['payments']['valormaximo']: '';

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
<svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
    <symbol id="check-circle-fill" fill="currentColor" viewBox="0 0 16 16">
        <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
    </symbol>
    <symbol id="info-fill" fill="currentColor" viewBox="0 0 16 16">
        <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/>
    </symbol>
    <symbol id="exclamation-triangle-fill" fill="currentColor" viewBox="0 0 16 16">
        <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
    </symbol>
</svg>

<div class="container">

    <br>
    <div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>
    <div class="row ">
        <h5 class="card-title">CONFIGURAÇÕES DAS LARAS</h5>
        <hr>
    </div>

    <div class="row mb-3">
        <div class="col-12">
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <svg class="bi flex-shrink-0 me-2" width="24" height="24" role="img" aria-label="Danger:"><use xlink:href="#exclamation-triangle-fill"/></svg>
                <div>
                    <a style="text-decoration: none; color:#842029;" href="./System.php">Para desativa o pix automatico acesse as configurações do bot ! </a>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-3">
                            <input type="text" data-type="valorminimo" placeholder="Valor minimo do pagamento default 8" class="form-control" value="<?php echo $valorminio?>">
                        </div>
                        <div class="col-3">
                            <input type="text" data-type="valormaximo" placeholder="Valor maximo do pagamento default 500" class="form-control" value="<?php echo $valormaximo?>">
                        </div>
                        <div class="col-6">
                            <i title="Volta" onclick="(function (){ window.location.href = './index.php'})();" style="float: right;" class=" btn btn-danger fa-solid fa-arrow-left"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="content">
        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">PagSeguroV1</h5>
                    <?php

                        if ($conf['pixauto'] == true and $conf['payments']['pagseguro']['type'] == 'pagseguro'){
                            echo '<span class="btnsuccess">Ativo</span>';
                        }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="pagseguro.php?v=v1" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">
                <div class="card-body">
                    <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                    <h5 class="card-title">PagSeguroV2</h5>
                    <?php

                    if ($conf['pixauto'] == true and $conf['payments']['pagsegurov2']['type'] == 'pagsegurov2'){
                        echo '<span class="btnsuccess">Ativo</span>';
                    }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="pagseguro.php?v=v2" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">
                <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                <div class="card-body">
                    <h5 class="card-title">MercadoPag</h5>
                    <?php

                    if ($conf['pixauto'] == true and $conf['payments']['mercadopago']['type'] == 'mercadopago'){
                        echo '<span class="btnsuccess">Ativo</span>';
                    }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="mercadopago.php" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">

                <div class="card-body">
                    <h5 class="card-title">Gerencia Net </h5>
                    <?php

                    if ($conf['pixauto'] == true and $conf['payments']['gerencianet']['type'] == 'gerencianet'){
                        echo '<span class="btnsuccess">Ativo</span>';
                    }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="gerencia.php" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">

                <div class="card-body">
                    <h5 class="card-title">Juno</h5>
                    <?php

                    if ($conf['pixauto'] == true and $conf['payments']['juno']['type'] == 'juno'){
                        echo '<span class="btnsuccess">Ativo</span>';
                    }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="juno.php" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">

                <div class="card-body">
                    <h5 class="card-title">Asaas</h5>
                    <?php

                    if ($conf['pixauto'] == true and $conf['payments']['asaas']['type'] == 'asaas'){
                        echo '<span class="btnsuccess">Ativo</span>';
                    }
                    ?>
                    <p class="card-text">edita configuracoes</p>
                    <a href="asaas.php" class="btn btn-primary">conf</a>
                </div>
            </div>
        </div>
        <br>
        <br><br>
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


    $('input[type="text"]').on('change' , function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'editavalorpay',
                opt: $(this).attr('data-type'),
                valor: $(this).val()
            }
        });
    })
</script>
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
    header("Location: ../index.php");
    die;

}

// if (!$_SESSION['superadmin']){
// 	header("Location: ../index.php");
// 	die;
// }

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['bonus'] != true){
    header('Location: ./');
    die();
}

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}

include dirname(__DIR__).'/fun.php';
$conf = openConf('bonus');


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <title>SISTEMA DE BONUS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

</style>
<body onload="stop()">
<div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>

<div class="onloadclass">
    <div class="lds-dual-ring"></div>
</div>

<div class="container">
    <div class="row" style="margin-top: 2%;">
        <div class="col-6">
            <h3><strong>Bonus de recarga</strong></h3>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-sm-12 col-md-12 col-lg-6 mb-3">
                                <h5 class="text-card text-warning">
                                    O sistema de bonus está em fase de teste.
                                </h5>
                                <strong>O sistema está funcionado da seguinte forma</strong>
                                <ol>
                                    <li>Ative o sistema</li>
                                    <li>Defina o valor do bonus (%) , ex : 50% do valor ou 100% para saldo em dobro</li>
                                    <li>Defina o valor minimo para pode receber o bonus</li>
                                    <li>Defina a expiração do bonus</li>
                                    <li>Defina se a recarga e unica.</li>
                                </ol>
                            </div>
                            <div class="col-sm-12 col-md-12 col-lg-6">
                                <div class="col-12">
                                    <div class="col-12 mb-3 btncheck">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="bonusStatus">
                                            <label class="form-check-label" for="bonusStatus">Sistema de bonus ativo ?</label>
                                            <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Status" data-bs-content="ative ou desative o bonus nas recargas dos clientes. Sempre que esta opção e reativa/ativa o historico de bonus sera junto com as configurações anterios"></i>

                                        </div>
                                    </div>
                                    <div class="col-12" id="moreInformation" style="display: none">
                                        <div class="row">
                                            <div class="col-sm-12 col-md-12 col-lg-6 mb-3">
                                                <br>
                                                <strong>Tipo do bonus:</strong>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="typebonus" id="porcento" value="porcento" checked>
                                                    <label class="form-check-label" for="porcento">
                                                        Porcentagem (%)&nbsp;&nbsp;
                                                        <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Bonus porcentagem" data-bs-content="defina % de saldo que o usuario ira receber na recarga"></i>
                                                    </label>
                                                </div>
                                                <!--                                            <div class="form-check">-->
                                                <!--                                                <input class="form-check-input" type="radio" name="typebonus" id="valor" value="valor">-->
                                                <!--                                                <label class="form-check-label" for="valor">-->
                                                <!--                                                    valor fixo (saldo)&nbsp;&nbsp;-->
                                                <!--                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Bonus valor" data-bs-content="defina o valor fixo que o usuario ira receber na recarga"></i>-->
                                                <!--                                                </label>-->
                                                <!--                                            </div>-->
                                            </div>
                                            <div class="col-sm-12 col-md-12 col-lg-6 mb-3" id="altervalor">
                                                <div class="row">
                                                    <div class="col-6">
                                                        <div class="mb-3">
                                                            <input type="number" class="form-control" id="valorbonus" placeholder="0">
                                                            <small class="text-muted" id="testepc">Este será o valor quer o usuario ira receber em %</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="mb-3">
                                                            <input type="number" class="form-control" id="valorteste" placeholder="0">
                                                            <small class="text-muted">use este campo para testa o bonus</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <div class="mb-3">
                                                            <input type="number" class="form-control" id="resultado" placeholder="resultado" disabled>
                                                            <!--                                                        <small class="text-muted">use este campo para testa o bonus</small>-->
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-md-6 col-lg-6 mb-3">
                                                <label>Valor minimo: </label>
                                                <div class="btn-group" role="group" aria-label="Basic example">
                                                    <input type="number" class="form-control" id="valorminimo" placeholder="10">
                                                    <i style="float: right;margin-top: 10px; margin-left: 5px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Valor minimo" data-bs-content="Defina o valor minimo para pode ganha o bonus"></i>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-md-6 col-lg-6">
                                                <label>Data de expiração: </label>
                                                <div class="btn-group" role="group" aria-label="Basic example">
                                                    <input type="datetime-local" id="timexpire" name="expiração" class="form-control">
                                                    <i style="float: right;margin-top: 10px; margin-left: 5px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Data Expiração" data-bs-content="Defina a data que a promoção ira acaba "></i>
                                                </div>
                                            </div>
                                            <div class="col-7">
                                                <div class="col-8 btncheck">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" role="switch" name="recargaunica" id="recargaunica">
                                                        <label class="form-check-label" for="recargaunica">Recarga unica ?</label>
                                                        <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Recarga unica" data-bs-content="Defina se você quer que o usuario receba +1 vez o bonus na recarga , se ativo o usuario ira receber apenas na primeira recarga deste bonus !"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.10.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>
<script type="text/javascript">

    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl)
    })

    $(".container").fadeOut(0);
    function stop(){
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
            setTimeout(function (){
                $(".container").fadeIn("slow");
            } , 1000);
        }, 1000);
    }

    var conf = <?php echo json_encode($conf)?>;
    $(window).ready(function (){
        if (conf.status == true){
            $("#bonusStatus").click();
            $("#moreInformation").css('display', 'block');
            if (conf.valor !== ''){
                $("#valorbonus").val(conf.valor);
            }

            if (conf.type !== ''){
                if (conf.type === 'porcento'){
                    $("#porcento").click();
                }else{
                    $("#valor").click();
                }
            }

            if (conf.valorminimo !== ''){
                $("#valorminimo").val(conf.valorminimo)
            }

            if (conf.timeexpire !== '' && conf.timeexpire != null){
                var date = "<?php echo date('Y-m-d' , $conf['timeexpire']).'T'.date('H:i' , $conf['timeexpire'])?>"
                $("#timexpire").val(date);
            }

            if (conf.recargaunic){
                $('#recargaunica').click();
            }

        }else{
        }
    });

    $("#bonusStatus").on("change" , function (){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                type: "changeBonus",
                status:  $("#bonusStatus").is(":checked")
            },success: function (data){
                if($("#bonusStatus").is(":checked")){
                    $("#moreInformation").css('display' , 'block');
                }else{
                    $("#moreInformation").css('display' , 'none');
                    $.ajax({
                        url: 'api.php',
                        type: 'POST',
                        data:{
                            type: 'dropbonus'
                        }
                    });
                }
            }
        });
    });

    $("#valorteste").on("change" , function (){
        if ($("input[name='typebonus']:checked").val() === 'porcento'){
            let valor = $("#valorbonus");
            if (valor.val() === 0 || valor.val() === ""){
                return msgs('Valor não pode ser vazio');
            }
            let valorteste = $('#valorteste').val();
            let bonus = valorteste * valor.val() / 100;
            $("#resultado").val(Math.round(parseInt(valorteste) + parseFloat(bonus)));
        }else{
            let valorteste = $('#valorteste').val();
            let bonus = $('#valorbonus').val();

            $("#resultado").val(parseInt(valorteste) + parseInt(bonus));
        }
    });

    $("input[name='typebonus']").on("change" , function (){
        if ($("input[name='typebonus']:checked").val() === 'porcento'){
            $("#testepc").html('Este será o valor quer o usuario ira receber em %');

        }else{
            $("#testepc").html('Este será o valor quer o usuario ira receber');
        }
    });

    $("#valorbonus").on("change", function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'addvalorbonus',
                valor: $('#valorbonus').val(),
                typebonus: $("input[name='typebonus']:checked").val()
            }
        });
    });

    $("#valorminimo").on("change", function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'addvalormin',
                valor: $('#valorminimo').val()
            }
        });
    });

    $("#timexpire").on("change", function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'timexpirebunos',
                valor: $('#timexpire').val()
            },success: function (d){
                if (d === 'time expired'){
                    return msgs('Data de expiração invalida !');
                }
            }
        });
    });

    $("#recargaunica").on("change" , function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'recargaunicbonus',
                valor: $('#recargaunica').is(":checked")
            }
        });
    });

    $("input[name='typebonus']").on("change" , function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'typevalorbonus',
                valor: $("input[name='typebonus']:checked").val()
            }
        });
    });
</script>
</html>
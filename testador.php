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
if ($modulos[$id]['testador'] != true){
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
$conf = openConf('confbot');

$conf['testador'] = (!empty($conf['testador'])) ? $conf['testador'] : [];

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <title>SISTEMA DE TESTA VIA BOT ( CC )</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body onload="stop()">
<div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>

<div class="onloadclass">
    <div class="lds-dual-ring"></div>
</div>

<div class="container" style="margin-top: 2%;">
    <div class="row" style="">
        <div class="row" >
            <h3><strong>CONFIGURAÇÕES DE TESTA CC VIA BOT </strong></h3>
        </div>
        <hr>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                    </div>
                    <div class="card-body" id="cardinfo">
                        <div class="col-12 mb-3 btncheck">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="status" role="switch" id="TestadorStatus">
                                <label class="form-check-label" for="TestadorStatus">Testa cc via bot ?</label>
                                <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Ativa / Desativa Testador" data-bs-content="Os clientes poderão testar as cc compra pelo próprio bot via comando !"></i>
                            </div>
                        </div>
                        <div class="row" id="TestadorInfos">
                            <form id="formSet">
                                <div class="col-12 col-sm-12 col-md-12 col-md-12 mb-3">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="col-12 mb-3 btncheck">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox"  role="switch" id="MinValue">
                                                    <label class="form-check-label" for="MinValue">Valor minimo para poder testa ? </label>
                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Aviso" data-bs-content="O bot exigirá Um saldo mínimo para poder liberar o acesso a função /chk (não será  o valor cobrado do cliente ! ) " ></i>
                                                </div>
                                            </div>
                                            <div class="col-6" id="TextMinValue">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="col-12 mb-3 btncheck">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="changeDebit">
                                                    <label class="form-check-label" for="changeDebit">Desconta saldo ?</label>
                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Aviso" data-bs-content="Defina um valor a ser cobrado quando de live no bot !"></i>
                                                </div>
                                            </div>
                                            <div class="col-6" id="DebitValue">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="col-12 mb-3 btncheck">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="ccBase">
                                                    <label class="form-check-label" for="ccabse">Testa cc sem ser do bot ? </label>
                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Aviso" data-bs-content="O cliente poderá testar cc sem ser da base ou dele , assim qualquer cc poderá ser testada via bot  !  " ></i>
                                                </div>
                                            </div>
                                            <div class="col-6" id="TextMinValue">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="col-12 mb-3 btncheck">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="limite">
                                                    <label class="form-check-label" for="limite">Limita numeros de teste  ?</label>
                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Aviso" data-bs-content="O bot irá limitar o número de teste de cada cliente assim o valor que for definido será o número de vezes que cada cliente poderá testar por dia (mesmo dando live ou die )!"></i>
                                                </div>
                                            </div>
                                            <div class="col-6" id="Idlimite">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <a class="btn btn-success" title="salva" onclick="SetGeral()"><i class="fa-solid fa-circle-check"></i></a>
                        <a title="Volta" onclick="(function (){ window.location.href = './index.php'})();" class="btn btn-danger"><i class="fa-solid fa-arrow-left"></i></a>
                        <span style="float: right;" class="text-warning"><i style="margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info"></i> Caso ative teste via bot e não marca nenhuma opção, o chk será basicamente free </span>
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

    let confs = <?php echo json_encode($conf['testador'])?>
</script>
<script>
    var testador = $("#TestadorStatus");



    if (confs.length == 0 ){
        $("#TestadorInfos").remove();
    }else if (confs.status == false) {
        $("#TestadorInfos").remove();
    }
    else{

        if (confs.status == true){


            testador.click();
            setTimeout(function (){

                if (confs.miniValue){

                    $("#MinValue").click();

                    $("#IdValorMinimo").val(confs.miniValue);
                }

                if (confs.tarifa){

                    $("#changeDebit").click();

                    $("#IdSaldoDesconta").val(confs.tarifa);
                }

                if (confs.limite){

                    $("#limite").click();

                    $("#LimiteValue").val(confs.tarifa);
                }


            } , 500)
        }else if (confs.Allcc){
            $("#ccBase").click();
        }else{
            $("#TestadorInfos").remove();
        }
    }


    $("#TestadorStatus").on("change" , function (){

        if ($("#TestadorStatus").is(":checked")){
            $("[name='status']").val("on");
            checker = "on";
        }else{
            checker = "off";
            $("[name='status']").val("off");
            $("#TestadorInfos").remove();
        }

        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'testadorOption',
                change: "enabled",
                status: checker
            },success:function (){
                // window.location.reload();
            }
        });
    });




    $("#MinValue").on('change' , function (){
        if ($(this).is(':checked') == true){
            $('#TextMinValue').html(`<div class="input-group mb-3">
                                    <input type="text" id="IdValorMinimo" name="ValorMinimo" class="form-control" placeholder="Saldo mínimo do usuário" onchange="SetValuemin()">
                               </div>`);
        }else{
            $('#TextMinValue').html(``);
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "disabledMinValue",
                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });
        }
    });

    $("#changeDebit").on('change' , function (){
        if ($(this).is(':checked') == true){
            $('#DebitValue').html(`<div class="input-group mb-3">
                                    <input type="text" id="IdSaldoDesconta" name="TarifaLive" class="form-control" placeholder="Saldo a desconta em live" onchange="SetValue()">
                               </div>`);
        }else{
            $('#DebitValue').html(``);
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "disabledTarifa",
                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });
        }
    });


    function SetValue(){

        var str =  $("#IdSaldoDesconta").val().replace(/[^0-9]/gi, "");

        $(`#IdSaldoDesconta`).val(str);

        if ($("#IdSaldoDesconta").val() == "" || $("#IdSaldoDesconta").val() == undefined || $("#IdSaldoDesconta").val() == 0 ) {
            return;
        }

        if ($("#IdSaldoDesconta").val() > 0 ) {
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "testadorOptionDebit",
                    valorDesconta:$("#IdSaldoDesconta").val(),

                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });
        }
    }


    function SetValuemin(){

        var str =  $("#IdValorMinimo").val().replace(/[^0-9]/gi, "");

        $(`#IdValorMinimo`).val(str);

        if ($("#IdValorMinimo").val() == "" || $("#IdValorMinimo").val() == undefined || $("#IdValorMinimo").val() == 0 ) {
            return;
        }

        if ($("#IdValorMinimo").val() > 0 ) {
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "testadorOptionMinValue",
                    IdValorMinimo: $("#IdValorMinimo").val(),
                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });

        }
    }

    $("#ccBase").on("change" , function (){

        if ($("#ccBase").is(":checked")){
            $("[name='Allcc']").val("on");
            checker = "on";
        }else{
            $("[name='Allcc']").val("off");
            checker = "off";

        }

        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'testadorOption',
                mode: checker,
                change: "ccBase"
            },success:function (){
                msgs("Alteracao feita" , "sucesso" , "green");
            }
        });
    });

    $("#limite").on('change' , function (){
        if ($(this).is(':checked') == true){
            $('#Idlimite').html(`<div class="input-group mb-3">
                                    <input type="text" id="LimiteValue" name="LimiteTeste" class="form-control" placeholder="Numero de teste por cliente !" onchange="SetLimte()">
                               </div>`);
        }else{
            $('#Idlimite').html(``);
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "disabledLimite",
                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });
        }
    });

    function SetLimte(){

        var str =  $("#LimiteValue").val().replace(/[^0-9]/gi, "");

        $(`#LimiteValue`).val(str);

        if ($("#LimiteValue").val() == "" || $("#LimiteValue").val() == undefined || $("#LimiteValue").val() == 0 ) {
            return;
        }

        if ($("#LimiteValue").val() > 0 ) {
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'testadorOption',
                    change: "LimitedChecker",
                    limite: $("#LimiteValue").val(),
                },success:function (){
                    msgs("Alteracao feita" , "sucesso" , "green");
                }
            });

        }
    }

    function SetGeral (){
        console.log();
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:$("#formSet").serialize() +"&allcc="+$("#ccBase").is(":checked")+"&status="+$("#TestadorStatus").is(":checked")+"&type=testadorOption&change=all"
            ,success:function (){
                msgs("Alteracao feita" , "sucesso" , "green");
            }
        });
    }
</script>
</html>
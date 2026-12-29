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
if ($modulos[$id]['afiliados'] != true){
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
$conf = openConf('conf');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Sistema de afiliados</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body onload="stop()">
<div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>

<div class="onloadclass">
    <div class="lds-dual-ring"></div>
</div>

<div class="container">
    <div class="row" style="margin-top: 2%;">
        <div class="col-6">
            <h3><strong>Sistema de afiliados</strong></h3>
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
                            <div class="col-12">
                                <div class="row">
                                    <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                                        <div class="btncheck">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" data-type="status_af" role="switch" id="status_af">
                                                <label class="form-check-label" for="status_af">Sistema Afiliados?</label>
                                                <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Status" data-bs-content="ative ou desative o sistema de afiliados"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div id="statusdiv"></div>
                                    </div>
                                    <div class="col-12 mb-2" id="information" style="display: none">
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="row">
                                                    <div class="col-sm-6 col-md-6 col-lg-3">
                                                        <div class="form-group">
                                                            <label for="" class="mb-1 m-1">Valor da Indicação (pontos)</label>
                                                            <input type="text"  class="form-control" data-type="valorindicacao" placeholder="0">
                                                            <small class="text-muted">Definar o valor que o cliente ira receber quando alguem usar seu link de indicação</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-6 col-md-6 col-lg-3">
                                                        <div class="form-group">
                                                            <label for="" class="mb-1 m-1">Valor Indicado (pontos)</label>
                                                            <input type="text"  class="form-control" data-type="valorindicado" placeholder="0">
                                                            <small class="text-muted">Definar o valor que o cliente ira receber por ter usado o link de outra pesssoa</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-md-6 col-lg-3">
                                                <div class="form-group">
                                                    <label for="" class="mb-1 m-1">Valor minimo (pontos)</label>
                                                    <input type="text"  class="form-control" data-type="valorminimo" placeholder="0">
                                                    <small class="text-muted">Definar o valor minimo de pontos para realiza a troca por saldo</small>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-md-6 col-lg-3">
                                                <div class="form-group">
                                                    <label for="" class="mb-1 m-1">Valor do saldo</label>
                                                    <input type="text" class="form-control" data-type="valorsaldo" placeholder="0">
                                                    <small class="text-muted">Definar o valor que o usuario ira receber quando atingir o valor minimo de pontos.</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-12 col-md-6 col-lg-6">
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <label for="" class="mb-1 m-1"></label>
                                                        <div class="btncheck">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox" role="switch" data-type="status_bonus" id="status_bonus">
                                                                <label class="form-check-label" for="status_bonus">Bonus na recarga dos afiliados ?</label>
                                                                <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Bonus na recarga dos afiliados" data-bs-content="caso esta função esteja ativa o usuario que indicou ira receber % de quando um dos seus afiliados recarrega."></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12" style="display: none" id="bonusrecarga">
                                                    <br>
                                                    <div class="row">
                                                        <div class="col-sm-12 col-md-12 col-lg-6">
                                                            <div class="form-group">
                                                                <label for="" class="mb-1 m-1">Valor da recargar para receber o bonus</label>
                                                                <input type="text" class="form-control" data-type="valorbonus" placeholder="0">
                                                                <small class="text-muted">defina o valor da % que o cliente ira receber.</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-12 col-md-12 col-lg-6">
                                                            <br>
                                                            <div class="btncheck">
                                                                <div class="form-check form-switch">
                                                                    <input class="form-check-input" type="checkbox" data-type="recargaunic" role="switch" id="recargaunic">
                                                                    <label class="form-check-label" for="recargaunic">recarga unica ?</label>
                                                                    <i style="float: right;margin-top: 6px; color: #0dcaf0" class="fa-solid fa-circle-info" data-bs-placement="bottom" data-bs-toggle="popover" title="Recarga unica" data-bs-content="caso esta função esteja ativa o usuario que indicou ira receber % apenas na primeira recarga dos seus afiliados"></i>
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

    $(window).ready(function (){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                type: "getConfAfiliados"
            },success:(result)=>{
                result = JSON.parse(result);
                if (result.status_af === true){
                    $("#status_af").prop('checked' , true);
                    $("#information").css("display" , "block");
                    $("#statusdiv").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: #00d25b; border-radius: 3px; float: right; color:white; padding-left: 8px; padding-right: 8px;" >Ativo</span>`);
                    $('input[data-type="valorminimo"').val((result.valorminimo != null) ? result.valorminimo : 0);
                    $('input[data-type="valorsaldo"').val((result.valorsaldo != null) ? result.valorsaldo : 0);
                    $('input[data-type="valorbonus"').val((result.valorbonus != null) ? result.valorbonus : 0);
                    $('input[data-type="valorindicacao"').val((result.valorindicacao != null) ? result.valorindicacao : 0);
                    $('input[data-type="valorindicado"').val((result.valorindicado != null) ? result.valorindicado : 0);
                    if (result.status_bonus == true){
                        $("#status_bonus").prop('checked' , true);
                        $("#bonusrecarga").css('display','block');
                    }else{
                        $("#bonusrecarga").css('display','none');
                    }

                    if (result.recargaunic == true){
                        $('#recargaunic').prop('checked' , true);
                    }
                }else{
                    $("#information").css("display" , "none");
                    $("#statusdiv").html(`<span style="border: solid 1px  #dc3545; background-color: #fc424a; border-radius: 3px; float: right; color:white; padding-left: 8px; padding-right: 8px;" >Desativado</span>`);
                }
            }
        });
    });

    $("#statusbonus").on("change" , function (){
        console.log($(this).is(':checked'))
        if ($(this).is(':checked')){
            $("#bonusrecarga").css('display','block');
            $.ajax({url: 'api.php',type: "POST", data:{type: 'statusbonusaf', value: 'on'}});

        }else{
            $("#bonusrecarga").css('display','none');
            $.ajax({url: 'api.php',type: "POST", data:{type: 'statusbonusaf', value: 'off'}});
        }
    });

    $('input[type="text"]').on('blur' , function (){
        var input = $(this);
        let type = input.attr('data-type');
        let value = input.val();
        $.ajax({
            url: 'api.php',
            type: "POST",
            data:{
                type: 'altervaluesafiliados',
                input: type,
                value: value
            }
        });
    })

    $("input[type='checkbox']").on('change' , function (){
        $.ajax({
            url: 'api.php',
            type: "POST",
            data:{
                type: 'alterstatusaf',
                input: $(this).attr('data-type'),
                value: $(this).is(':checked')
            },success:function (){
                window.location.reload();
            }
        });
    });
</script>
</html>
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

//if (!empty($_SESSION['time'])){
//    if ($_SESSION['time'] < time()){
//        session_destroy();
//        header('Location: ../');
//        die();
//    }
//}


$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['checker'] != true){
    header('Location: ./');
    die();
}

include dirname(__DIR__).'/fun.php';

$checker = getChecker(antinjectionP($_GET['key']))[0];


if ($checker['status'] =='on'){
    $checker['status'] = '<span class="text-white btn-success btn-sm">On</span>';
    $btn = '<button class="btn btn-danger" onclick="turn(1)"><i class="fas fa-power-off"></i></button>';
}else{
    $btn = '<button class="btn btn-success" onclick="turn(0)"><i class="fas fa-power-off"></i></button>';
    $checker['status'] = '<span class="text-white btn-danger btn-sm">Off</span>';
}


?>

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/html" xmlns="http://www.w3.org/1999/html">
<head>
    <title>CHECKERS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js" ></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .swal2-confirm{
            background-color:#198754 !important;
        }
        .swal2-cancel{
            background-color: #dc3545 !important;
        }
    </style>
</head>
<body onload="stop()">

<div id="alert" style=" position: fixed; z-index: 999; right: 10px;"></div>
<div class="onloadclass">
    <center>
        <div class="lds-dual-ring"></div>
    </center>
</div>

<div class="containnne" style="display: none">
    <input type="hidden" name="keychecker" id="keychecker" value="<?php echo $checker['keychecker'];?>">
    <div class="row" id="contentD" >
        <div class="card col-12 mx-auto">
            <div class="card-header">
                <h4><strong>Configurar o checker</strong></h4>
            </div>
            <div class="card-body" id="contentE">
                <div class="group mb-3">
                    <label for="urlchk" class="form-label">Url do checker:</label>
                    <input type="text" class="form-control" name="urlchk" id="urlchk" value="<?php echo $checker['url']?>" >
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="group mb-3">
                            <label for="msglive" class="form-label">Mesagem de live/aprovada:</label>
                            <input type="text" class="form-control" name="msglive" id="msglive" onkeyup="addmsg()" value="<?php echo base64_decode($checker['msglive'])?>" placeholder="para desativa e so deixa vazio !">
                            *so modifique se soube o que esta fazendo !*
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="group mb-3">
                            <label for="msglive" class="form-label">Mesagem de die/reprovada:</label>
                            <input type="text" class="form-control" name="msgdie" id="msgdie" onkeyup="addmsgdie()" value="<?php echo base64_decode($checker['msgdie'])?>" placeholder="para desativa e so deixa vazio !">
                            *so modifique se soube o que esta fazendo !*
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <div class="mb-3">
                            <label for="diestotal" class="form-label">limite de dies</label>
                            <input type="number" class="form-control" id="diestotal" placeholder="15" value="<?php echo $checker['limite']?>">
                        </div>
                    </div>
                    <div class="col-12 d-flex">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="acaochecker" id="desativachecker" <?php echo ($checker['acao'] == 0?'checked' : '')?>>
                            <label class="form-check-label" for="desativachecker">
                                Desativa checker
                            </label>
                        </div>
                        <div class="form-check" style="margin-left: 0.5rem!important;">
                            <input class="form-check-input" type="radio" name="acaochecker" id="alertachecker" <?php echo ($checker['acao'] == 1?'checked' : '')?>>
                            <label class="form-check-label" for="alertachecker">
                                soltar alerta
                            </label>
                        </div>
                    </div>
                    <span class="text-muted">Apos o checker atingir o limite de dies ele irá executar a ação acima</span>
                </div>
                <label for="">Tipo do checker:</label>
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="all" value="all">
                        <label class="form-check-label" for="all">Testar todos</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="checkerorder" value="checkerorder">
                        <label class="form-check-label" for="checkerorder">Testar na comprar</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="refused">
                        <label class="form-check-label" for="refused">Testar no reembolso</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="checkerClient">
                        <label class="form-check-label" for="checkerClient">Testar no /chk</label>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <span class="text-warning">STATUS DO CHK: <?php echo ($checker['status'])?></>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <a class="btn btn-outline-danger" href="./logs.php?key=<?php echo $checker['keychecker']?>" style="text-decoration: none;">
                            <i class="fas fa-bug"></i>&nbsp;VER LOGS DO CHECKER
                        </a>
                        <a class="btn btn-primary" target="_blank" href="./logs.php?key=<?php echo $checker['keychecker']?>&t=download"title="baixa log"><i class="fa-solid fa-download"></i></a>
                    </div>
                </div>
                <button type="button"  onclick = "dellurl()" class="btn btn-danger" title="Deletar chk"><i class="fas fa-trash-alt"></i></button>
                <?php echo $btn?>
                <button type="button" onclick="delllogs()" class="btn btn-warning text-white" title="Deletar logs"><i class="fas fa-trash-alt"></i></button>
                <button class="btn btn-danger" >
                    <i  title="Volta" onclick="(function (){ window.location.href = './checkers.php'})();"  class="fa-solid fa-arrow-left"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script type="text/javascript">

    var checkerConfTypes = <?php echo json_encode($checker['types'])?>;
    function stop(){
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
            $(".containnne").css('display' , 'block');
        }, 500);
    }

    function updateAcao(){
        var key = $('#keychecker').val()
        var limite = $('#diestotal').val()
        var acao = $('input[name="acaochecker"]:checked').attr('id');
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: {
                type: 'editAcaoChecker',
                keychecker: key,
                limite:limite,
                acao: acao
            }
        })
    }

    $('#diestotal , input[name="acaochecker"]').on('change' , function(){
        var key = $('#keychecker').val()
        var limite = $('#diestotal').val()
        var acao = $('input[name="acaochecker"]:checked').attr('id');
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: {
                type: 'editAcaoChecker',
                keychecker: key,
                limite:limite,
                acao: acao
            },success:function (e){
                msgs('staus do checker alterado ')
            }
        })
    });

    $('input[type="checkbox"]').on('change' , function (){
        var $x = $(this);
        if ($x.is(':checked')){
            status = 1;
        }else{
            status = 0;
        }
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'editTypeChecker',
                status: status,
                typeChecker: $x.attr('id'),
                keychecker: $('#keychecker').val()
            }
        })
    })

    checkerConfTypes.forEach(function (e){
        $(`#${e}`).attr('checked' , true)
    });

    function turn(status){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'statuschk',
                status: status,
                key: $('#keychecker').val()
            },success:()=>{
                Swal.fire('Status do checker alterado!', '', 'success').then((e)=>{
                    window.location.reload();
                })
                setTimeout(()=>{window.location.reload();} , 2500);
            }
        })
    }

    function delllogs(){
        Swal.fire({
            title: 'Atenção',
            text: 'Você realmente deseja deletar os logs do checker ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'cancelar',
        }).then((result) => {
            /* Read more about isConfirmed, isDenied below */
            if (result.isConfirmed) {
                $.ajax({
                    url: 'api.php',
                    type: 'POST',
                    data:{
                        type: 'delllogs',
                        key: $('#keychecker').val()
                    },
                    success:function (){
                        Swal.fire('Deletando!', '', 'success')
                    }
                })
            }
        })
    }

    function dellurl(){
        Swal.fire({
            title: 'Atenção',
            text: 'Você realmente deseja deletar o checker ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'cancelar',
        }).then((result) => {
            /* Read more about isConfirmed, isDenied below */
            if (result.isConfirmed) {
                $.ajax({
                    url: 'api.php',
                    type: 'POST',
                    data:{
                        type: 'dellurl',
                        key: $('#keychecker').val()
                    },
                    success:function (){
                        Swal.fire('Deletando!', '', 'success').then((e)=>{
                            window.location.href = './checkers.php';
                        })
                        setTimeout(()=>{window.location.href = './checkers.php';} , 2000);
                    }
                })
            }
        })
    }

    $("#urlchk").on("blur" , function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                type: 'edittypeurl',
                key: $('#keychecker').val(),
                url: $('#urlchk').val()
            }
        })
    })

    function addmsg(){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                "type" : "addmsglive",
                "msg": $("#msglive").val(),
                "key": $("#keychecker").val()
            },success: function(){
                // msgs("Mensagem salva" , "sucesso" , "green");
            }

        });
    }

    function addmsgdie(){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                "type" : "addmsgdie",
                "msg": $("#msgdie").val(),
                "key": $("#keychecker").val()
            },success: function(){
                // msgs("Mensagem salva" , "sucesso" , "green");
            }

        });
    }
</script>
</body>
</html>
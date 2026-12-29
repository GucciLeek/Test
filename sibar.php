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

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}


$id = $_SESSION['id'];
$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);

include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot');

?>

<!DOCTYPE html>
<html>
<head>
    <title>dash</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href='http://fonts.googleapis.com/css?family=Roboto:400,100,100italic,300,300italic,400italic,500,500italic,700,700italic,900italic,900' rel='stylesheet' type='text/css'>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.3/css/jquery.dataTables.min.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .seach{
            background-color: transparent;
            border: none;
            color: white;
            position: absolute;
            padding-left: 7px;
        }

        .seach:focus{
            outline: none;
        }

        .seachcontent{
            padding-bottom: 6px;
            padding-top: 6px;
            padding-left: 12px;
            padding-right: 12px;
            position: relative;
        }
    </style>
</head>

<body class="body">
<div id="msgs" style=" position: fixed; z-index: 999; right: 10px;"></div>
<div class="container">
    <br>
    <div class="row ">
        <h5 class="card-title mb-3" id="title">Dash <i style="float: right; cursor: pointer;" onclick="sair()" class="fa-solid fa-arrow-right-from-bracket"></i></h5>
        <div class="col-4 mb-3">
            <div class="form-control seachcontent" >
                <label for="search"><i class="fas fa-search"></i></label>
                <input id="search" type="text" class="seach">
            </div>
        </div>
        <hr>
    </div>
    <div class="row">
        <?php if (isset($_SESSION['superadmin'])): ?>
            <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                <div class="card" style="height: 160px;">
                    <div class="card-body">
                        <h5 class="card-title">System bot</h5>
                        <p class="card-text">Editar as configurações do bot</p>
                        <a href="System.php" class="btn btn-primary"><i class="fa-solid fa-cog fa-spin"></i></a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
            <div class="card" style="height: 160px;">
                <div class="card-body">
                    <h5 class="card-title">Online</h5>
                    <p class="card-text">colocar o bot online</p>
                    <a href="?type=online" class="btn btn-primary"><i class="fa-solid fa-power-off"></i></a>
                </div>
            </div>
        </div>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['users']){?>
            <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                <div class="card" style="height: 160px;">
                    <div class="card-body">
                        <h5 class="card-title">Usuarios do bot</h5>
                        <p class="card-text">ver / edita os usuarios cadastrados no bot !</p>
                        <a href="users.php"  class="btn btn-primary"><i class="fa-solid fa-cog fa-spin"></i></a>
                    </div>
                </div>
            </div>
            <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                <div class="card" style="height: 160px;">
                    <div class="card-body">
                        <h5 class="card-title">Usuarios offs</h5>
                        <p class="card-text">ver os usuarios off do bot !</p>
                        <a href="usersOff.php"  class="btn btn-primary"><i class="fa-solid fa-cog fa-spin"></i></a>
                    </div>
                </div>
            </div>
        <?php }}?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['checker']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                        <div class="card-body">
                            <h5 class="card-title">Checkers</h5>
                            <p class="card-text">Edita as configuracões dos checkers</p>
                            <a href="checkers.php" class="btn btn-primary"><i class="fa-solid fa-pen-to-square fa-beat"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['reembolso']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                        <div class="card-body">
                            <h5 class="card-title">REEMBOLSO</h5>
                            <p class="card-text">Click para configurar o reembolso</p>
                            <a href="reembolso.php"  class="btn btn-primary"><i class="fa-solid fa-pen-to-square fa-beat"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['addcc']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Adiciona cartões</h5>
                            <p class="card-text">Adiciona novas cc's</p>
                            <a href="./index"  class="btn btn-primary"><i class="fa-solid fa-arrow-up-from-bracket fa-bounce"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['ccfull']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Adiciona cartões FULL</h5>
                            <p class="card-text">Adiciona novas cc's FULL</p>
                            <a href="./index/full.php"  class="btn btn-primary"><i class="fa-solid fa-arrow-up-from-bracket fa-bounce"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['modvender']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                        <div class="card-body">
                            <h5 class="card-title">Modo de venda</h5>
                            <p class="card-text">Click para configurar o modo de venda!</p>
                            <a onclick="modeuni()" class="btn btn-primary"><i class="fa-solid fa-cart-shopping fa-bounce"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <!-- </div> -->
        <!-- <br> -->
        <!-- <div class="row"> -->
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['addmix']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <!-- <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span> -->
                        <div class="card-body">
                            <h5 class="card-title">adicona mix's</h5>
                            <p class="card-text">click no botão abaixo para configura o mix</p>
                            <a href="mixsconf.php"  class="btn btn-primary"><i class="fa-solid fa-cog fa-spin"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['gifts']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Gift</h5>
                            <p class="card-text">Gerar , ver os gifts!</p>
                            <a onclick="gift()" class="btn btn-primary"><i class="fa-solid fa-gift fa-shake" style="--fa-animation-delay: 3s; --fa-animation-duration: 2s;"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <!-- </div> -->
        <!-- <br> -->
        <!-- <div class="row"> -->
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['estoque']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">CC'S</h5>
                            <p class="card-text">ver as cc's que ainda tem no estoque</p>
                            <a href="ccsestoque.php"  class="btn btn-primary"><i class="fa-solid fa-eye fa-fade"></i></a>
                        </div>
                    </div>
                </div>
        <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
        if ($modulos[$id]['estoquefull']){?>
            <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                <div class="card" style="height: 160px;">
                    <div class="card-body">
                        <h5 class="card-title">CC'S FULL</h5>
                        <p class="card-text">ver as cc's que ainda tem no estoque FULL</p>
                        <a href="ccsfullestoque.php"  class="btn btn-primary"><i class="fa-solid fa-eye fa-fade"></i></a>
                    </div>
                </div>
            </div>
        <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['ccsdies']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">CC'S DIES </h5>
                            <p class="card-text">ver as cc's repovadas nos checkers !</p>
                            <a href="ccsdies.php"  class="btn btn-primary"><i class="fa-solid fa-eye fa-fade"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <!-- </div> -->
        <!-- <br> -->
        <!-- <div class="row"> -->
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['messages']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                         <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                        <div class="card-body">
                            <h5 class="card-title">Mensagem</h5>
                            <p class="card-text">Edita as mensagem que são exibidas no bot</p>
                            <a href="message.php"  class="btn btn-primary"><i class="fa-solid fa-pen-to-square fa-beat"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['pagamentos']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                        <div class="card-body">
                            <h5 class="card-title">PAGAMENTOS</h5>
                            <p class="card-text">Click para configura o pix automatico</p>
                            <a href="pagamentos.php"  class="btn btn-primary"><i class="fa-brands fa-pix fa-flip" style="--fa-animation-duration: 3s;"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <!-- </div> -->
        <!-- <div class="row"> -->
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['notificacoes']){?>

                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Notificações</h5>
                            <p class="card-text">Click no botão abaixo para configura</p>
                            <a href="notificacoes.php" class="btn btn-primary"><i class="fa-solid fa-bell fa-shake" style="--fa-animation-delay: 3s; --fa-animation-duration: 2s;"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['editapreco']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Edita preços</h5>
                            <p class="card-text">click no botão abaixo para edita os preços das ccs !</p>
                            <a href="./preco" class="btn btn-primary"><i class="fa-solid fa-wallet"></i></a>
                        </div>
                    </div>
                </div>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>

                            <h5 class="card-title">Edita preços CC FULL</h5>
                            <p class="card-text">click no botão abaixo para edita os preços das ccs  ful!</p>
                            <a href="./preco/index2.php" class="btn btn-primary"><i class="fa-solid fa-wallet"></i></a>
                        </div>
                    </div>
                </div>
            <?php }}?>
        <!-- </div> -->
        <!-- <div class="row"> -->
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['transacoes']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <h5 class="card-title">Transações</h5>
                            <p class="card-text">Click no botão abaixo para ver as transações do bot !</p>
                            <a onclick="viewTypeTransation()" class="btn btn-primary"><i class="fa-solid fa-money-bill-trend-up"></i></a>
                        </div>
                    </div>
                </div>

            <?php }}?>
        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['testador']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                            <h5 class="card-title">Testador via bot </h5>
                            <p class="card-text">Click no botão abaixo para configurar</p>
                            <a href="testador.php" class="btn btn-primary"><i class="fa-solid fa-credit-card"></i></a>
                        </div>
                    </div>
                </div>

            <?php }?>
        <?php }?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['bonus']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                            <h5 class="card-title">Bonus de recarga </h5>
                            <p class="card-text">click no botão abaixo para ver as opções!</p>
                            <a href="bonus.php" class="btn btn-primary"><i class="fa-solid fa-cog fa-spin"></i></a>
                        </div>
                    </div>
                </div>

            <?php }?>
        <?php }?>

        <?php if (in_array($id , array_keys($modulos))){
            if ($modulos[$id]['afiliados']){?>
                <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;">
                    <div class="card" style="height: 160px;">
                        <div class="card-body">
                            <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>
                            <h5 class="card-title">Afiliados </h5>
                            <p class="card-text">click no botão abaixo para ver as opções!</p>
                            <a href="afiliados.php" class="btn btn-primary"><i class="fa-solid fa-user-plus fa-beat"></i></a>
                        </div>
                    </div>
                </div>
            <?php }?>
        <?php }?>

    </div>
    <br>
    <br>
</div>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<!-- <script src="https://kit.fontawesome.com/4b324138d1.js" ></script> -->
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>

</body>

<?php if ($_SESSION['id'] == "admin"){?>

    <script type="text/javascript">
        swal({ title: "Error", text: 'Atenção , apos configura o bot , o acesso admin  e admin sera desativado! , voce pode ta criando um usuario e senha pelo bot , comando: /senha', icon: "warning", button: "Ok"}).then((willDelete) => {
            if (willDelete) {
                return;
            }else{ setTimeout(function(){ window.location.href = "./";}, 2000);}
        });
    </script>
<?php  }?>

<input type="hidden" id="profildddd" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Modal title</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modal-body">
                ...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" id="cancel" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" onclick="salva(event)" id ="salva" class="btn btn-success">Confirmar</button>
            </div>
        </div>
    </div>
</div>

</html>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script src="https://cdn.datatables.net/1.11.3/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.0/clipboard.min.js"></script>
<script type="text/javascript">

    function viewTypeTransation(){
        $(".container").html(`<br> <div class="row"> <h3><strong>Transações</strong></h3> <hr> </div> <div class="row" id="transaction"> <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;"> <div class="card"> <div class="card-body"> <h5 class="card-title">Pagamentos ja recebido</h5> <p class="card-text">click no botão abaixo para ver as transações do bot !</p> <a onclick="ViewRecevid()" class="btn btn-primary"><i class="fa-solid fa-eye fa-fade"></i></a> </div> </div> </div> <div class=" col-sm-6 messagecontent" style="margin-bottom: 10px;"> <div class="card"> <div class="card-body"> <h5 class="card-title">Pagamentos pendentes</h5> <p class="card-text">click no botão abaixo para ver as transações do bot !</p> <a onclick="viewTransactionpedding()" class="btn btn-primary"><i class="fa-solid fa-eye fa-fade"></i></a> </div> </div> </div> </div>`);
    }

    function viewTransactionpedding(argument) {
        $('#transaction').html(`<div class="col-12"> <div class="card"> <div class="card-body"> <div class="row"> <div class="col-12"> <h5><strong>Pagamentos pendentes</strong></h5> </div> <hr> <br> </div> <div class="row"> <div class="col-sm-8 col-md-8 col-lg-8 col-lx-8"> <select class="form-control" id = "tselectpendetes" style="background-color: #313235; color: #d3fbff; width: 50px;"> <option value="10">10</option> <option value="25">25</option> <option value="50">50</option> <option value="75">75</option> <option value="all">todos</option> </select> </div> <div class="col-sm-4 col-md-4 col-lg-4 col-lx-4"> <input class="form-control" id ="seacrtransactionpen" style="background-color: #313235; color: #d3fbff;" placeholder="nome , id , valor"> </div> </div> <br> <div class="row"> <div class="col-12"> <div class="table-responsive" style="border-radius: 5px;"> <table class="table" id="tablerecee" style="color: #d3fbff; background-color: #363840; border-radius: 5px;"> <thead> <tr> <th scope="col">ClienteId</th> <th scope="col">Valor</th> <th scope="col">Id transação</th> <th scope="col">criada</th> <th scope="col">Lara</th> <th scope="col">Acão</th> </tr> </thead> <tbody id="tablepayspede"> </tbody> </table> </div> </div> </div> <div class="row"> <div class=" col-sm-6 messagecontent col-md-6 col-lg-8 col-lx-8" id="detalhesregistros"> </div> <div class="col-sm-3 col-md-3 col-lg-3 col-lx-3" id="buttonstablepeddgetOrdespende" > </div> </div> </div> </div></div>`);
        $("#seacrtransactionpen").on("change",function (){
            $.ajax({
                "url": "api.php",
                "type": "POST",
                beforeSend: ()=>{
                    $("#tablepayspede").html("buscando ..");
                },
                "data": {
                    "type": "getOrdespende",
                    "pag": "1",
                    "search": $("#seacrtransactionpen").val(),
                    "total": $("#tselectpendetes").val(),
                },"success": function(result){

                    res = JSON.parse(result)

                    if (res['table'] == ''){
                        result = 'nenhum registro encontrado !';
                    }else{
                        result = res['table']
                    }

                    $("#tablepayspede").html(result);
                    $("#buttonstablepeddgetOrdespende").html(res['buttons']);
                    $('#detalhesregistros').html(res['detalhes'])
                }
            });
        });

        $("#tselectpendetes").on("change" , function (){
            $.ajax({
                "url": "api.php",
                "type": "POST",
                "data": {
                    "type": "getOrdespende",
                    "pag": "1",
                    "total": $("#tselectpendetes").val()
                },"success": function(result){
                    res = JSON.parse(result)
                    $("#tablepayspede").html(res['table']);
                    $("#buttonstablepeddgetOrdespende").html(res['buttons']);
                    $('#detalhesregistros').html(res['detalhes'])
                }
            });
        });

        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": {
                "type": "getOrdespende",
                "pag": "1",
                "total": $("#tselectpendetes").val(),
            },"success": function(result){
                res = JSON.parse(result)

                if (res['table'] == ''){
                    result = 'nenhum registro encontrado !';
                }else{
                    result = res['table']
                }

                $("#tablepayspede").html(result);
                $("#buttonstablepeddgetOrdespende").html(res['buttons']);
                $('#detalhesregistros').html(res['detalhes'])
            }
        });


    }

    function delltransaction(id) {
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                'type': 'getorderPen',
                'order':id
            },success:function(data){
                data = JSON.parse(data);
                $("#staticBackdropLabel").html('Deleta transação');
                $('.modal-body').html(`<form id="form"> <input type="hidden" name="type" value="delltransaction"> <input type="hidden" name="id" value="${id}"> <div class="row"> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Id transação:</label><input name="id" id="idtransation" class="form-control" value="${data['idtransacao']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Valor:</label> <input name="id" id="idtransation" class="form-control" value="${data['valor']}" disabled></div> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Cliente:</label><input name="id" id="idtransation" class="form-control" value="${data['cliente']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Client Id:</label> <input name="id" id="idtransation" class="form-control" value="${data['chat_id']}" disabled></div> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Criado:</label> <input name="id" id="idtransation" class="form-control" value="${data['data']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Expira:</label> <input name="id" id="idtransation" class="form-control" value="${data['dataex']}" disabled></div> <div class="col-12"><label for="idtransation">QR (copia e cola):</label> <textarea name="id" id="idtransation" class="form-control" disabled>${data['qr']}</textarea></div> </div> </form>`);
                $('#profildddd').click();
                $('#cancel').html('<i class="fas fa-times-circle"></i>');
                $("#salva").html('<i class="fas fa-check-circle"></i>');
            }
        });
    }

    function paid(id) {
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data:{
                'type': 'getorderPen',
                'order':id
            },success:function(data){
                data = JSON.parse(data);
                $("#staticBackdropLabel").html('Aprova transação?');
                $('.modal-body').html(`<form id="form"> <input type="hidden" name="type" value="paid"> <input type="hidden" name="id" value="${id}"> <div class="row"> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Id transação:</label><input name="id" id="idtransation" class="form-control" value="${data['idtransacao']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Valor:</label> <input name="id" id="idtransation" class="form-control" value="${data['valor']}" disabled></div> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Cliente:</label><input name="id" id="idtransation" class="form-control" value="${data['cliente']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Client Id:</label> <input name="id" id="idtransation" class="form-control" value="${data['chat_id']}" disabled></div> <div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Criado:</label> <input name="id" id="idtransation" class="form-control" value="${data['data']}" disabled></div><div class=" col-sm-6 messagecontent col-md-6 col-lg-6 col-lx-6 mb-2"><label for="idtransation">Expira:</label> <input name="id" id="idtransation" class="form-control" value="${data['dataex']}" disabled></div> <div class="col-12"><label for="idtransation">QR (copia e cola):</label> <textarea name="id" id="idtransation" class="form-control" disabled>${data['qr']}</textarea></div> </div> </form>`);

                $('#profildddd').click();
                $('#cancel').html('<i class="fas fa-times-circle"></i>');
                $("#salva").html('<i class="fas fa-check-circle"></i>');
            }
        });
    }

    function passPosition2(position , total){
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": {
                "type": "getOrdespende",
                "pag": position,
                "total": $("#tselectpendetes").val()
            },"success": function(result){
                res = JSON.parse(result)
                $("#tablepayspede").html(res['table']);
                $("#buttonstablepeddgetOrdespende").html(res['buttons'])
                $('#detalhesregistros').html(res['detalhes'])
            }
        });
    }

    function ViewRecevid(){
        $('#transaction').html(` <div class="col-12"> <div class="card"> <div class="card-body"> <div class="row"> <div class="col-12"> <h5><strong>Historio de Pagamentos</strong></h5> </div> <hr> <br> </div> <div class="row"> <div class="col-sm-8 col-md-8 col-lg-8 col-lx-8"> <select class="form-control" id = "tselect" style="background-color: #313235; color: #d3fbff; width: 50px;"> <option value="10">10</option> <option value="25">25</option> <option value="50">50</option> <option value="75">75</option> <option value="all">todos</option> </select> </div> <div class="col-sm-4 col-md-4 col-lg-4 col-lx-4"> <input class="form-control" id ="seacrtransaction" style="background-color: #313235; color: #d3fbff;" placeholder="nome , id , valor , cliente_id"> </div> </div> <br> <div class="row"> <div class="col-12"> <div class="table-responsive"> <table class="table" id="tablerecee" style="color: #d3fbff; background-color: #363840; border-radius: 5px;"> <thead> <tr> <th scope="col">ClienteId</th> <th scope="col">Nome</th> <th scope="col">Cpf</th> <th scope="col">Banco</th> <th scope="col">Valor</th> <th scope="col">Data</th> <th scope="col">Lara</th> </tr> </thead> <tbody id="tablepaysrecevid"> </tbody> </table> </div> </div> </div> <div class="row"> <div class=" col-sm-6 messagecontent col-md-6 col-lg-8 col-lx-8" id="detalhesregistros"> </div> <div class="col-sm-3 col-md-3 col-lg-3 col-lx-3" id="buttonstable" > </div> </div> </div> </div> </div>`);

        $("#seacrtransaction").on("change",function (){
            $.ajax({
                "url": "api.php",
                "type": "POST",
                beforeSend: ()=>{
                    $("#tablepaysrecevid").html("buscando ..");
                },
                "data": {
                    "type": "getOrders",
                    "pag": "1",
                    "search": $("#seacrtransaction").val(),
                    "total": $("#tselect").val(),
                },"success": function(result){

                    res = JSON.parse(result)

                    if (res['table'] == ''){
                        result = 'nenhum registro encontrado !';
                    }else{
                        result = res['table']
                    }

                    $("#tablepaysrecevid").html(result);
                    $("#buttonstable").html(res['buttons']);
                    $('#detalhesregistros').html(res['detalhes'])
                }
            });
        });

        $("#tselect").on("change" , function (){
            $.ajax({
                "url": "api.php",
                "type": "POST",
                "data": {
                    "type": "getOrders",
                    "pag": "1",
                    "total": $("#tselect").val()
                },"success": function(result){
                    res = JSON.parse(result)
                    $("#tablepaysrecevid").html(res['table']);
                    $("#buttonstable").html(res['buttons']);
                    $('#detalhesregistros').html(res['detalhes'])
                }
            });
        });
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": {
                "type": "getOrders",
                "pag": "1",
                "total": $("#tselect").val()
            },"success": function(result){
                res = JSON.parse(result)
                $("#tablepaysrecevid").html(res['table']);
                $("#buttonstable").html(res['buttons']);
                $('#detalhesregistros').html(res['detalhes'])
            }
        });
    }

    function passPosition(position , total){
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": {
                "type": "getOrders",
                "pag": position,
                "total": $("#tselect").val()
            },"success": function(result){
                res = JSON.parse(result)
                $("#tablepaysrecevid").html(res['table']);
                $("#buttonstable").html(res['buttons'])
                $('#detalhesregistros').html(res['detalhes'])
            }
        });
    }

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

        $("#msgs").fadeIn(0);

        window.scroll({
            top: 0,
            left: 0,
            behavior: 'smooth'
        });

        var html = `<div id = '${id}'style="display: inline; padding: 10px;margin-top: 10px;border-radius: 5px;padding: 10px;background: ${cor};color: white; float: right;"> <b>${title}</b></br> <span id="stats">${msg}</span> </div><br id="${idbr}">`;

        $('#msgs').prepend(html);
        $(`#${id}`).fadeOut(5500,function(){
            document.getElementById(`${id}`).remove()
            document.getElementById(`${idbr}`).remove()
        })

    }


    function opensystem(){
        $(".container").html('');
    }

    $("#chat").click(()=>{
        var x = Math.floor((Math.random() * 10000) + 1);

        $("#chatsid").append(`<div class="form-group" style="margin-bottom:10px;"><input type="text" class="form-control" id="chats" name="chatid_${x}" aria-describedby="" placeholder="-1008237253453"></div>`);
    });

    $("#form").on('change', "#checkedbot", function() {
        if ($('#checkedbot').is(":checked") == true){
            $("#spanbot").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
        }else{
            $("#spanbot").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });

    $("#form").on('change', "#notvenda", function() {
        if ($('#notvenda').is(":checked") == true){
            $("#spanvendas").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
        }else{
            $("#spanvendas").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });

    $("#form").on('change', "#gifts", function() {
        if ($('#gifts').is(":checked") == true){
            $("#spangifts").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
        }else{
            $("#spangifts").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });


    $("#form").on('change', "#pixauto", function() {
        if ($('#pixauto').is(":checked") == true){
            $("#pixautosapn").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span><br><b>lembrese de configura-lo ! , ultima opção do menu !</b>`);
        }else{
            $("#pixautosapn").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });


    $("#form").on('change', "#reembolso", function() {
        if ($('#reembolso').is(":checked") == true){
            $("#spanreembolso").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
        }else{
            $("#spanreembolso").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });

    $("#form").on('change', "#checkorder", function() {
        if ($('#checkorder').is(":checked") == true){
            $("#spancheckorder").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
        }else{
            $("#spancheckorder").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);
        }
    });


    $("#form").submit((event)=>{
        event.preventDefault();

        $.ajax({

            "url": "api.php",
            "type": "POST" ,
            "data": $("#form").serialize(),
            success:function(s){
                setTimeout(()=>{
                    window.location.reload();
                },2000);

                msgs("configuração editada !" , "success" , "green");

            },error:function(e){
                console.log(e)
            }
        });
    });

    $("#form").on('change', "#accessdefault", function() {
        if ($('#accessdefault').is(":checked") == true){
            $("#spanaccessdefault").html(`<span style="border: solid 1px  rgb(25 135 84); background-color: rgb(25 135 84); border-radius: 3px; float: right; color:white;" padding: 2px;>sim</span>`);
            $.ajax({

                "url": "api.php",
                "type": "POST" ,
                "data": {"type": "alterdefaultaccess","e": "ativo"},

            });

        }else{
            $("#spanaccessdefault").html(`<span style="border: solid 1px rgb(220 53 69); background-color: rgb(220 53 69); border-radius: 3px; float: right; color:white;"; padding: 10px;>nao</span>`);

            $.ajax({

                "url": "api.php",
                "type": "POST" ,
                "data": {"type": "alterdefaultaccess","e": "nativo"},

            });

        }
    });

</script>

<script type="text/javascript">
    function gift(){

        // window.scrollTo(0, 0);
        // $('.body').prepend(`<div class="onloadclass">
        // <center>
        // <div class="lds-dual-ring"></div>
        // </center>
        // </div>`);

        $(".container").html(`<div class="row" style="margin-bottom: 10px;"> <div class="card col-11 mx-auto"> <div class="card-body"> <div class="row"> <h4 class="card-title mb-3">Gifts</h4> <div class="col-4 mb-3"> <label for="valor">Valor:</label> <div class="input-group mb-3"> <span class="input-group-text">$</span> <input type="text" onkeyup='removerr()' class="form-control" aria-label="Amount (to the nearest dollar)" id="valorgift" placeholder="55"> <span class="input-group-text">.00</span> </div> </div> <div class="col-4 mb-3"> <label for="valor"></label> <div class="input-group mb-3"> <button class="btn btn-success" type="button" id="gerfitvalor"> <i class="fa-solid fa-cog fa-spin"></i> </button> <input type="text" class="form-control" placeholder="" id="codigo" aria-label="" aria-describedby="" disabled> <button class="btn" type="button" id="copia" data-clipboard-target="#codigo"> <i class="far fa-copy"></i> </button> </div> </div> <div class="col-12"> <button type="button" onclick="(()=>{window.location.reload();})()" class="btn btn-danger" id="volta"><i class="fa-solid fa-arrow-left"></i></button> </div> <div class="table-responsive"> <table id="tablegifts" class="table text-black" style="color: #d3fbff;"> <thead> <tr> <th scope="col">Gift</th> <th scope="col">Valor</th> <th scope="col">Criador</th> <th scope="col">Data criado</th> <th scope="col">Usado</th> <th scope="col">Cliente</th> <th scope="col">Data uso</th> <th scope="col">acão</th> </tr> </thead> <tbody id="gifts"> </tbody> </table> </div> </div> </div> </div> </div> <br><br> <script type="text/javascript">new ClipboardJS('#copia');$("#copia").click(()=>{if ($("#codigo").val() == ""){return;}msgs("codigo copiado !" , "info" , "#06968b");});$("#gerfitvalor").click(()=>{var valor = $("#valorgift").val();if (valor == '' || valor == NaN || valor == undefined){return msgs("valor esta vazio !");} $.ajax({url: "api.php",type: "POST",data:{"type": "geragift","valor": valor},success:function (data) {json = JSON.parse(data);$("#codigo").val(json['message']);msgs("Gift gerado com sucesso" , "success" , "green");},error:function(er){msgs(er['responseJSON']['message'] , "Erro:");}});});setTimeout(function(){ $(".onloadclass").fadeOut("slow"); } , 2500); <\/script>`);

        setTimeout(function(){
            $.ajax({
                url: "api.php",
                type: "POST",
                data:{
                    "type": "getgifts"
                },success:function(data){
                    var json = JSON.parse(data);
                    for (i in json) {
                        $("#gifts").append(`<tr id="${json[i]['gift']}"><td>${json[i]['gift']}</td><td>${json[i]['valor']}</td><td>${json[i]['owner']}</td><td>${json[i]['date']}</td><td>${json[i]['used']}</td><td>${json[i]['cliente']}</td><td>${json[i]['dt_used']}</td><td><span class="btn btn-danger" onclick="Delete('${json[i]['gift']}')" ><i class="fas fa-trash-alt"></i></span></td></tr>`);
                    }
                }
            });
        },700);

    }

    function removerr(){
        var v = $("#valor").val();
        var d  = v.replace(/\D/ , '');
        $("#valor").val(d);
    }

    function Delete(key){
        // console.log(key);
        $(`#${key}`).remove();

        $.ajax({
            url: "api.php",
            type: "POST",
            data:{
                type: "dellgift",
                key: key
            },success:function(){
                msgs("gift deletado com sucesso" , "success" , "green");
            },error:function(){
                msgs(er['responseJSON']['message'] , "Erro:");
            }
        });
    }
</script>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<?php

if ($_GET['type'] == "online"){

//	$conf = json_decode(file_get_contents("../system/conf_System_Bot_manager.json") ,true);
    if ($conf['token'] == ""){
        echo '<script type="text/javascript">swal({ title: "Error", text: "Você deve entra nas configurações e coloca um token !", icon: "error", button: "Ok"}).then((willDelete) => {if (willDelete) { window.location.href= "./";}else{ setTimeout(function(){ window.location.href = "./";}, 2000);}});</script>';
        die();
    }else{
        $token = $conf['token'];
    }

    $dir = str_replace('painel/index.php', 'asyn.php', $_SERVER['PHP_SELF']);

    $server = $_SERVER['SERVER_NAME'];

    // if (!$_SERVER['HTTP_X_FORWARDED_PROTO'] and $_SERVER['HTTP_X_FORWARDED_PROTO'] != "https" ){
    //     echo '<script type="text/javascript">swal({ title: "Error", text: "A url do bot deve ser https !", icon: "error", button: "Ok"}).then((willDelete) => {if (willDelete) { window.location.href = "./";}else{ setTimeout(function(){ window.location.href = "./";}, 2000);}}); </script>';
    //     die();
    // }

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, 'http://localhost:9999/bot'.$token.'/setwebhook?url='."http://".$server.$dir."&max_connections=500&drop_pending_updates=true");
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($curl, CURLOPT_TIMEOUT, 30);

    $res = curl_exec($curl);


    if ($res){
        if (strpos($res, 'Webhook was set') !==false || strpos($res, 'Webhook is already set')!==false){

            echo '<script type="text/javascript">swal({ title: "sucesso", text: "bot online , caso ele não responda certifique-se de altera o token e que ele esta correto !", icon: "success", button: "Ok"}).then((willDelete) => {
		         if (willDelete) { window.location.href = "./";
		         }else{ setTimeout(function(){ window.location.href = "./";}, 2000);}});</script>';
            die();

        }else{

            echo '<script type="text/javascript">swal({ title: "Error", text: "'."ocooreu um erro: ".json_decode($res,true)['description'].'", icon: "error", button: "Ok"}).then((willDelete) => {if (willDelete) { window.location.href = "./";}else{ setTimeout(function(){ window.location.href = "./";}, 2000);}});</script>';die();

        }

    }else{
        echo '<script type="text/javascript">swal({ title: "Error", text: "Ocorreu um erro inesperado !", icon: "error", button: "Ok"}).then((willDelete) => {if (willDelete) { window.location.href = "./";}else{ setTimeout(function(){ window.location.href = "./";}, 2000);}}); </script>';
        die();

    }
}

?>

<script type="text/javascript">
    function modeuni() {

        $('html,body').scrollTop(0);

        $('.body').prepend(`<div class="onloadclass"><center><div class="lds-dual-ring"></center></div>`);

        $(".container").html(`<br><span style="position: fixed; z-index: 999; left: 15px; padding-left: 9px; bottom: 0; margin-bottom: 20px;" class="btn btn-danger" onclick="(function(){window.location.href = './';})();">VOLTA</span><div class="row"><h5 class="card-title" id="title">MODO DE VENDA DAS UNITARIAS</h5><hr></div><div class="row"><div class="col-12" style="margin-bottom: 10px;"><div class="card"><div class="card-body"><strong>O bot opera com dois modos de vendas das unitarias</strong><br><span class="text-card text-warning">Os modos são:</span><li>MODO V1</li><li>MODO V2</li><br><strong>MODO V1:</strong><p class="text-card text-warning"> O cliente podera escolhe qual cartão deseja compra com o nivel , bandeira , banco etc ...</p><strong>MODO V2:</strong><p class="text-card text-warning">no modo v2 o usuario ira escolhe o nivel , bandeira etc.. ,</p></div></div><br><div class="card"><div class="card-header">configuração dos modos</div><div class="card-body"><span class="card-text">SELECIONE UM MODO:</span><div class="form-check"><input class="form-check-input" type="radio" name="selectmode" id="modov1" checked value="modov1"><label class="form-check-label" for="modov1">Modo V1 ( <span class="text-card text-warning">padrão</span> )</label></div><div class="form-check"><input class="form-check-input" type="radio" name="selectmode" id="modov2" value="modov2"><label class="form-check-label" for="modov2">Modo v2</label></div><br><strong>MODO ATIVO:</strong><span id="modeativo" class="text-primary">Modo V1</span><br><b class="text-danger"> O BOT IRA ESPERA POR NO MAXIMO 30 segundos PELA RESPOSTA DO CHECKER !</b></div></div><br></div></div>`);

        setTimeout(function(){
            $.ajax({
                "url": "api.php",
                "type": "post",
                "data": {
                    "type": "getmethodveda",
                    "method": ""
                },success:function(res){
                    if (res == 'modoV1'){
                        $('input[value="modov1"]').attr("checked" , true);
                        $("#modeativo").html("<b>MODO V1</b>");
                    }else{
                        $('input[value="modov2"]').attr("checked" , true);
                        $("#modeativo").html("<b>MODO V2</b>");
                    }

                    $(".onloadclass").fadeOut("slow");


                }
            });
        } , 500);

    }
    $(".container").on("change" , function(){

        if ($('input[name="selectmode"]:checked').val() == "modov2"){
            $.ajax({
                "url": "api.php",
                "type": "post",
                "data": {
                    "type": "editmodovenda",
                    "method": "v2"
                },error:function (e){
                    msgs('Ative o teste no ator da compra para pode usa este modo !' , 'Ops');
                },success:function (){
                    return msgs("alteração salva !" ,"success" , "green");
                }
            });
            $("#modeativo").html("modo v2");

        }else if ($('input[name="selectmode"]:checked').val() == "modov1"){
            $.ajax({
                "url": "api.php",
                "type": "post",
                "data": {
                    "type": "editmodovenda",
                    "method": "v1"
                }
            });
            $("#modeativo").html("modo v1");
            console.log("aqui");
            return msgs("alteração salva !" ,"success" , "green");
        }else{

            return;
        }
    });

    function sair(){
        $.ajax({
            "url": "api.php",
            "type": "post",
            "data": {
                "type": "sair",
            },success: function(){
                window.location.reload();
            }

        });
    }

    function salva(event){
        event.preventDefault();
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: $("#form").serialize(),
            success: function (data){
                window.location.reload();
            }
        });
    }


    $('.seach').on('keyup' , function(){
        var value = $(this).val();
        if (value == '' || value == null){
            var mensagens = $('.messagecontent');
            for (mensagen of mensagens) {
                $(mensagen).css('display' , 'block');
            }
            return;
        }

        var mensagens = $('.messagecontent');
        for (mensagen of mensagens) {
            var a = $(mensagen);
            if (a.text().toLowerCase().indexOf(value) > 1){
                a.css('display' , 'block');
            }else{
                a.css('display' , 'none');
            }
        }
    });

</script>
</html>
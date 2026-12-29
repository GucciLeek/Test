<?php

include_once "../fun.php";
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

if (!$_SESSION['id']){
    header("Location: ../index.php");
    die;

}

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['users'] != true){
    header('Location: ./');
    die();
}



$con = getConnection();
$id = antinjectionP($_GET['user']);

if (empty($id)){
    header('Location: ./');
    die();
}

try{
    $sql = $con->prepare("select * from usuarios where chat_id =:user");
    $sql->execute([
        ':user' => $id
    ]);

    if ($sql->rowCount() == 1){
        $userInfo = $sql->fetch(PDO::FETCH_ASSOC);
    }else{
        header('Location: ./');
        die();
    }
}catch (Exception $e){
    header('Location: ./');
    die();
}


?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <title>Editar Usuário</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.3/css/jquery.dataTables.min.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-control:read-only{
            background-color: #00000087;
            cursor: not-allowed;
        }
    </style>

</head>
<body >

<div class="container" id="container">
    <div class="row">
        <form id="form">
            <input type="hidden" name="type" value="edituser">
            <input type="hidden" name="iduser" id="iduser" value="<?php echo $userInfo['chat_id']?>">

            <div class="card">
                <div class="card-header">
                    <h5>Editar usuário</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-lg-3 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="iduser" class="form-label">Id:</label>
                                <input type="text" class="form-control" id="iduser" value="<?php echo $userInfo['chat_id']?>" placeholder="terrodelas" disabled>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome:</label>
                                <input type="text" class="form-control" id="nome" value="<?php echo $userInfo['nome']?>" placeholder="terrodelas" disabled>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username:</label>
                                <input type="text" class="form-control" id="username" value="<?php echo $userInfo['username']?>" placeholder="terrodelas" disabled>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="casdatro" class="form-label">Cadastro:</label>
                                <input type="text" class="form-control" id="casdatro" placeholder="terrodelas" value="<?php echo date('d/m/Y H:i' , strtotime($userInfo['cadastro']))?>" disabled>
                            </div>
                        </div>
                        <div class="col-lg-4 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="pontos" class="form-label">Pontos:</label>
                                <input type="text" class="form-control" id="pontos" name="pontos" placeholder="" value="<?php echo $userInfo['pontos_af']?>">
                            </div>
                        </div>
                        <div class="col-lg-4 col-sm-6 col-md-3">
                            <div class="mb-3">
                                <label for="saldo" class="form-label">Saldo:</label>
                                <input type="text" class="form-control" id="saldo" name="saldo" placeholder="terrodelas" value="<?php echo $userInfo['saldo']?>">
                            </div>
                        </div>
                        <div class="col-lg-4 col-sm-6 col-md-3" style="margin-top: 2.5rem!important;">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="banido" <?php echo ($userInfo['is_banned'] == true) ? 'checked': ''?>>
                                <label class="form-check-label" for="banido">Banido ?</label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-4 col-sm-6 col-md-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="suporte">
                                <label class="form-check-label" for="suporte">Suporte ?</label>
                            </div>
                        </div>
                        <div class="col-12 d-none" id="contentsuporte">
                            <div class="col-lg-4 col-sm-6 col-md-3">
                                <div class="mb-3">
                                    <label for="textsuporte" class="form-label">Texto botão:</label>
                                    <input type="text" class="form-control" id="textsuporte" placeholder="👤 suporte" value="👤 Suporte">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-lg-4 col-sm-6 col-md-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" name="adm" type="checkbox" role="switch" id="admin">
                                <label class="form-check-label" for="admin">Admin ?</label>
                            </div>
                        </div>
                        <div class="col-12 d-none" id="adminconf">
                            <label for="senhaadmin" id="labelsenhaadmin" class="form-label">Senha</label>
                            <input type="text" class="form-control" name="senha" id="senhaadmin" placeholder="**********">
                            <br class="mod">
                            <strong class="mod">
                                <label class="mod">Modulos de acessos</label>
                            </strong>
                            <div class="row mod">
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" name="makeall" type="checkbox" id="makeall" >
                                        <label class="form-check-label" for="makeall">Marcar todos</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[checker]" type="checkbox" id="checker" >
                                        <label class="form-check-label" for="checker">Checker</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[reembolso]" type="checkbox" id="reembolso">
                                        <label class="form-check-label" for="reembolso">Reembolso</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[afiliados]" type="checkbox" id="afiliados">
                                        <label class="form-check-label" for="afiliados">afiliados</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[addmix]" type="checkbox" id="addmix">
                                        <label class="form-check-label" for="addmix">Mix's</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[gifts]" type="checkbox" id="gifts">
                                        <label class="form-check-label" for="gifts">Gifts</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[addcc]" type="checkbox" id="addcc">
                                        <label class="form-check-label" for="addcc">Add cartão</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[pagamentos]" type="checkbox" id="pagamentos" >
                                        <label class="form-check-label" for="pagamentos">Pagamentos</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[messages]" type="checkbox" id="messages" >
                                        <label class="form-check-label" for="messages">Mensagens</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[ccsdies]" type="checkbox" id="ccsdies" >
                                        <label class="form-check-label" for="ccsdies">Ccs dies</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[notificacoes]" type="checkbox" id="notificacoes" >
                                        <label class="form-check-label" for="notificacoes">Notificações</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[editapreco]" type="checkbox" id="editapreco" >
                                        <label class="form-check-label" for="editapreco">Edita preços</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[transacoes]" type="checkbox" id="transacoes" >
                                        <label class="form-check-label" for="transacoes">Transações</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[estoque]" type="checkbox" id="estoque" >
                                        <label class="form-check-label" for="estoque">Estoque</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[estoquefull]" type="checkbox" id="estoquefull" >
                                        <label class="form-check-label" for="estoquefull">Estoque Full</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[bonus]" type="checkbox" id="bonus" >
                                        <label class="form-check-label" for="bonus">bonus</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[testador]" type="checkbox" id="testador" >
                                        <label class="form-check-label" for="testador">testador</label>
                                    </div>
                                </div>
                                <!--                        </div>-->
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="for-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[modvender]" type="checkbox" id="modvender">
                                        <label class="form-check-label" for="modvender">Modo de venda</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="for-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[users]" type="checkbox" id="users">
                                        <label class="form-check-label" for="users">Usuários</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="for-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[ccfull]" type="checkbox" id="ccfull">
                                        <label class="form-check-label" for="ccfull">Adiciona info full</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="for-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[relatorio]" type="checkbox" id="relatorio">
                                        <label class="form-check-label" for="relatorio">relatorio (bot)</label>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-sm-6 col-md-3">
                                    <div class="for-check form-switch">
                                        <input class="form-check-input permissionInput" name="modulos[confbot]" type="checkbox" id="confbot">
                                        <label class="form-check-label" for="confbot">altera status (bot)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col">
                            <button id="salva" type="submit" class="btn btn-sm btn-success">Salvar</button>
                            <button  title="Volta" onclick="(function (){ window.location.href = '../'})();" class="btn btn-danger fa-solid fa-arrow-left"></button>

                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</body>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.3/js/jquery.dataTables.min.js"></script>
<script>

    $(window).ready(function (){
        var suporte = <?php echo $userInfo['is_suporte']?>;
        var admin = <?php echo $userInfo['adm']?>;

        if (admin === 1){
            $('#admin').attr('checked' , true);
            $('#adminconf').removeClass('d-none').addClass('d-block');
            // $('#senhaadmin').val('**********');
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'getPermission',
                    user: $('#iduser').val()
                },success:function (data){
                    var permissions = JSON.parse(data);
                    Object.keys(permissions).forEach(function (permission){
                        if (permissions[permission] === true){
                            $(`input[name='modulos[${permission}]']`).attr('checked' , true);
                        }
                    })
                }
            });
        }

        if (suporte === 1){
            $('#suporte').attr('checked' , true);
            $('#contentsuporte').removeClass('d-none').addClass('d-block');
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data:{
                    type: 'getTextSuporte',
                    user: $('#iduser').val()
                },success:function (data){
                    $('#textsuporte').val(data)
                }
            });
        }
    })

    $('#suporte , #textsuporte').on('change' , function (){
        if ($('#suporte').is(':checked')){
            $('#contentsuporte').removeClass('d-none').addClass('d-block');
            $.ajax({
                url: 'api.php',
                type: "POST",
                data:{
                    type: 'setsuporte',
                    user: $('#iduser').val(),
                    text: $('#textsuporte').val(),
                    username: $('#username').val()
                },success:function (result){

                }
            });
        }else{
            $('#contentsuporte').removeClass('d-block').addClass('d-none')
            $.ajax({
                url: 'api.php',
                type: "POST",
                data:{
                    type: 'removesuporte',
                    user: $('#iduser').val(),
                },success:function (result){

                }
            });
        }
    })

    $('#admin').on('change' , function (){
        var input = $(this);
        if (input.is(':checked')){
            $('#adminconf').removeClass('d-none').addClass('d-block');
        }else{
            $('#adminconf').removeClass('d-block').addClass('d-none');
            $.ajax({
                url: 'api.php',
                type: "POST",
                data:{
                    type: 'removeAdmin',
                    user: $('#iduser').val(),
                }
            });
        }
    })

    $('#banido').on('change' , function (){
        var input = $(this);
        if (input.is(':checked')){
            $.ajax({
                url: 'api.php',
                type: "POST",
                data:{
                    type: 'ban',
                    user: $('#iduser').val(),
                }
            });
        }else{
            $.ajax({
                url: 'api.php',
                type: "POST",
                data:{
                    type: 'desban',
                    user: $('#iduser').val(),
                }
            });
        }
    })

    $('#form').on('submit' , function (e){
        e.preventDefault();

        if ($('#admin').is(':checked')){
            if($('#senhaadmin').val() === ''){
                alert('Definar uma senha !');
                return;
            }
        }

        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: $('#form').serialize(),
            success:function (data){
                swal({ title: "Sucesso", text: "Usuário editado", icon: "success", button: "Ok"}).then(
                    (willDelete) => {
                        if (willDelete) {
                            window.location.reload();
                        }else{
                            setTimeout(function(){ window.location.reload();
                        }, 2000);
                        }
                    });
            }
        });
    });

    $('#makeall').change(function(){
        var x = $(this);
        var $inputs = $('.permissionInput');
        for (const $input of $inputs) {
            $input.click();
        }
    });

</script>
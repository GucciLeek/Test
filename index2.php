<?php

error_reporting(0);
session_start();

if (!$_SESSION['id']){
    header("Location: ../index.php");
    die;

}

$modulos = json_decode(file_get_contents(pathinfo(dirname(__DIR__))['dirname']."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['editapreco'] != true){
    header('Location: ../index.php');
    die();
}


if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}
include '../../fun.php';
$conf = openConf('confbot');

$separados = openConf('separarfull');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edita preços da full</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<style>

    .nav-link{
        color: #ffffff;
    }

    #myTab .active{
        background-color: rgb(25 28 36);
        color: #ffffff;
        border-bottom: 1px solid transparent;
    }
    .btned{
        font-size: 12px;
        width: 40px;
        text-align: center;
    }

</style>
<body>
<br>
<div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
<div class="container">

    <br>
    <div class="row">
        <div class="col-6">
            <h5>Edita valores CC FULL</h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" style="float: right;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
    </div>
    <div class="row" >
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="level-tab" data-bs-toggle="tab" data-bs-target="#level" type="button" role="tab" aria-controls="level" aria-selected="true">Level/nivel</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="bancos-tab" data-bs-toggle="tab" data-bs-target="#bancos" type="button" role="tab" aria-controls="bancos" aria-selected="false">Banco</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="bin-tab" data-bs-toggle="tab" data-bs-target="#bin" type="button" role="tab" aria-controls="bin" aria-selected="false">Bin</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="outros-tab" data-bs-toggle="tab" data-bs-target="#outros" type="button" role="tab" aria-controls="outros" aria-selected="false">Outros</button>
            </li>
        </ul>
        <div class="tab-content" id="myTabContent">
            <div class="tab-pane fade show active" id="level" role="tabpanel" aria-labelledby="level-tab">
                <div class="row">
                    <div class="card">
                        <div class="card-body">
                            <div class="row d-flex">
                                <div class="col-12 col-sm-12 col-md-6 col-lg-6">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                            <tr>
                                                <th scope="col">Level</th>
                                                <th scope="col">Valor atual</th>
                                                <th scope="col">Ação</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            $db = getConnection();
                                            $sql = 'SELECT DISTINCT nivel FROM `ccs_full`';
                                            foreach ($db->query($sql) as $row):?>
                                                <tr>
                                                    <th scope="row"><?php echo $row['nivel']?></th>
                                                    <td>R$ <?php echo $valor = getPriceFull($row['nivel'],true)?></td>
                                                    <td>
                                                        <!--                                                        <div class="row">-->
                                                        <div class="row d-flex">
                                                            <div class="col-6 mb-1">
                                                                <button class="btn btn-info text-white btned" data-valor="<?php echo $valor?>" data-type="editvalue" data-level="<?php echo $row['nivel']?>" data-bs-toggle="modal" data-bs-target="#modal"><i class="fas fa-edit"></i></button>
                                                            </div>
                                                            <div class="col-6 mb-1">
                                                                <button class="btn btn-warning text-white btned" data-type="editstr" data-level="<?php echo $row['nivel']?>" data-bs-toggle="modal" data-bs-target="#modal"><i class="fas fa-cog"></i></button>
                                                            </div>
                                                        </div>
                                                        <!--                                                        </div>-->
                                                    </td>
                                                </tr>
                                            <?php endforeach;?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-12 col-md-6 col-lg-6">
                                    <div class="card">
                                        <di6 class="card-body" style="border-radius: 5px;">
                                            <div class="col-12 mb-2">
                                                <div class="form-check form-switch">
                                                    <?php
                                                    if ($conf['showpricemenu'] == true){
                                                        echo '<input class="form-check-input" type="checkbox" id="pricemenu" checked>';
                                                    }else{
                                                        echo '<input class="form-check-input" type="checkbox" id="pricemenu">';
                                                    }
                                                    ?>
                                                    <label class="form-check-label" for="pricemenu">Mostra preços no menu?:</label>
                                                    <span id="infobtn">
                                                    <?php
                                                    if ($conf['showpricemenu'] == true){
                                                        echo '<span style="background-color: #198754;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">ativo</span>';
                                                    }else{
                                                        echo '<span style="background-color: #dc3545;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">desativado</span>';
                                                    }
                                                    ?>
                                                </span>
                                                </div>
                                            </div>
                                            <div class="col-12 mb-2">
                                                <div class="form-check form-switch">
                                                    <?php
                                                    if ($conf['showpricebtn'] == true){
                                                        echo '<input class="form-check-input" type="checkbox" id="pricebtn" checked>';
                                                    }else{
                                                        echo '<input class="form-check-input" type="checkbox" id="pricebtn">';
                                                    }
                                                    ?>
                                                    <label class="form-check-label" for="pricebtn">Mostra preços no botão?:</label>
                                                    <span id="infobtn2">
                                                    <?php
                                                    if ($conf['showpricebtn'] == true){
                                                        echo '<span style="background-color: #198754;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">ativo</span>';
                                                    }else{
                                                        echo '<span style="background-color: #dc3545;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">desativado</span>';
                                                    }
                                                    ?>
                                                </span>
                                                </div>
                                            </div>
                                            <div class="col-12 mb-2">
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <label for="valorpadrao" style="margin-bottom: 2px;">Valor padrão:</label>
                                                        <input type="text" class="form-control" onkeyup="verifique(event)" id="valorpadrao" aria-describedby="helpValor" placeholder="15" value="<?php echo getPriceFull('teste' , true)?>">
                                                        <small id="helpValor" class="form-text text-muted">Este sera o valor atribuido ao novos level sem valor definido.</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </di6>
                                        <div class="col-8">
                                            <ul><li class="text-warning">Atenção o bot ira usa a seguinte ordem para obter o valor do cartão !</li>
                                                <ol>
                                                    <li>banco</li>
                                                    <li>bin</li>
                                                    <li>level/nivel</li>
                                                </ol>
                                                <li class="text-warning">se o valor por banco for 0 , tente o da bin se for 0 tbm , pegue o do level se ainda não foi definido pegue o valor padrão.</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="bancos" role="tabpanel" aria-labelledby="bancos-tab">
                <div class="row">
                    <div class="card">
                        <div class="card-body">
                            <div class="row d-flex">
                                <div class="col-6 col-sm-12 col-md-12 col-lg-6">
                                    <div class="col-6 d-flex">
                                        <div class="col-11">
                                            <input type="text" id="valorseachBanco" class="form-control" placeholder="Busca banco">
                                        </div>
                                        <div class="col-1">
                                            <button class="btn btn-success" id="buscabanco" style="width: 50px; margin-left: 10px;"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                            <tr>
                                                <th>Banco</th>
                                                <th>Valor atual</th>
                                                <th>Ação</th>
                                            </tr>
                                            </thead>
                                            <tbody id="tablebanco">
                                            <?php foreach ($db->query('SELECT DISTINCT banco from ccs_full') as $row):?>
                                                <tr>
                                                    <td><?php echo $row['banco']?></td>
                                                    <td><?php echo $valor = getPriceFull($row['banco'] , false)?></td>
                                                    <td><button class="btn btn-info text-white btned" data-valor="<?php echo $valor?>" data-type="editvaluebanco" data-banco="<?php echo $row['banco']?>" data-bs-toggle="modal" data-bs-target="#modal"><i class="fas fa-edit"></i></button></td>
                                                </tr>
                                            <?php endforeach;?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-6 mb-1" style="margin-top: 50px;">
                                    <li class="text-warning mb-2">O valor definido aqui sera acresentado ao valor do level/nivel !</li>
                                    <li class="text-warning mb-2">so sera acresentado caso seja o mesmo banco !</li>
                                    <li class="text-warning mb-2">Para desativa o valor por banco informe o valor 0 para ele !</li>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="bin" role="tabpanel" aria-labelledby="bin-tab">
                <div class="row">
                    <div class="card">
                        <div class="card-body">
                            <div class="row d-flex">
                                <div class="col-6 col-sm-12 col-md-12 col-lg-6">
                                    <div class="col-6 d-flex">
                                        <div class="col-11 mb-2">
                                            <input type="text" id="valorseachbin" class="form-control" placeholder="Busca bin">
                                        </div>
                                        <div class="col-1">
                                            <button class="btn btn-success" id="buscabin" style="width: 50px; margin-left: 10px;"><i class="fa-solid fa-magnifying-glass"></i></button>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                            <tr>
                                                <th>Bin</th>
                                                <th>Valor atual</th>
                                                <th>Ação</th>
                                            </tr>
                                            </thead>
                                            <tbody id="tablebin">
                                            <?php foreach ($db->query('SELECT DISTINCT SUBSTRING(`cc` , 1 , 6) as bin from ccs_full') as $row):?>
                                                <tr>
                                                    <td><?php echo $row['bin']?></td>
                                                    <td><?php echo $valor = getPriceFull($row['bin'] , false)?></td>
                                                    <td><button class="btn btn-info text-white btned" data-valor="<?php echo $valor?>" data-type="editvaluebin" data-bin="<?php echo $row['bin']?>" data-bs-toggle="modal" data-bs-target="#modal"><i class="fas fa-edit"></i></button></td>
                                                </tr>
                                            <?php endforeach;?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-6 mb-1" style="margin-top: 50px;">
                                    <li class="text-warning mb-2">O valor definido aqui sera acresentado ao valor do level/nivel !</li>
                                    <li class="text-warning mb-2">So sera acresentado caso seja a mesma bin !</li>
                                    <li class="text-warning mb-2">Para desativa o valor por bin informe o valor 0 para a bin !</li>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="outros" role="tabpanel" aria-labelledby="outros-tab">
                <div class="row">
                    <div class="card">
                        <div class="card-body">
                            <div class="row d-flex">
                                <div class="col-6">
                                    <strong class="text-info" style="margin-left: 5px;">Separados</strong>
                                    <button data-type="criaSepara" data-bs-toggle="modal" data-bs-target="#modal" class="bg-success btned" style="float: right; font-size: 18px; padding-top: 5px; padding-bottom: 5px; border-radius: 5px; cursor: pointer; border: none; margin-left: -40px;"><i class="fas fa-plus-circle text-white"></i>
                                    </button>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                            <tr>
                                                <th>Texto</th>
                                                <th>Tipo</th>
                                                <th>Ação</th>
                                            </tr>
                                            </thead>
                                            <tbody id="tablebanco">
                                            <?php foreach ($separados as $row):?>
                                                <tr>
                                                    <td><?php echo $row['text']?></td>
                                                    <td><?php echo $row['type']?></td>
                                                    <td>
                                                        <div class="row">
                                                            <div class="row col-6 col-sm-6 col-md-12 col-lg-6">
                                                                <!--                                                                <div class="col-12 col-sm-6 mb-1">-->
                                                                <!--                                                                    <button class="btn btn-info text-white btned" data-conf="--><?php //echo str_replace('"' , "'" , json_encode($row))?><!--" data-type="editSepara" data-bs-toggle="modal" data-bs-target="#modal"><i class="fas fa-edit"></i></button>-->
                                                                <!--                                                                </div>-->
                                                                <div class="col-12 col-sm-6 mb-1">
                                                                    <button class="btn btn-danger text-white btned" data-type="deletarseparar" data-bs-toggle="modal" data-bs-target="#modal" data-conf="<?php echo str_replace('"' , "'" , json_encode($row))?>"><i class="fas fa-trash-alt"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach;?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="col-12">
                                        <div>
                                            <label class="text-warning">Essas opções iram aparece la em unitarias  , como um novo nivel , so faça se soube o que esta fazendo!</label>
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

<!-- Modal -->
<div class="modal fade" id="modal" tabindex="-1" aria-labelledby="modaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form">
                <div class="modal-header">
                    <h5 class="modal-title" id="modaLabel">Modal title</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">fecha</button>
                    <button type="submit" class="btn btn-success" id="submit" >Salva</button>
                </div>
            </form>
        </div>
    </div>
</div>
<br><br>
</body>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="../js/script.js"></script>
<script type="text/javascript">

    $(document).on('click' , 'button[data-bs-toggle="modal"]' , function (){
        let element = $(this);
        if (element.attr('data-type') === 'editvalue'){
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Editar valor`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="editValueNivelFull">
                    <div class="row mb-2">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Level</label>
                                <input class="form-control nivel" value="${element.attr('data-level')}" disabled>
                                <input type="hidden" name="nivel" value="${element.attr('data-level')}">
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Valor atual</label>
                                <input class="form-control nivel" value="${element.attr('data-valor')}" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Novo valor</label>
                                <input class="form-control" name="valor" id="valor">
                            </div>
                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') === 'editstr'){
            $('#modaLabel').html(`<i class="fas fa-cog" aria-hidden="true"></i>&nbsp;Editar Level`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="editNivelFull">
                    <div class="row mb-2">
                    <li>Editar o nivel/level</li>
                    <li>Todas as ccs com este level seram alteradas para o novo level</li>
                    <li>Ao adiciona novas ccs com o level atual , sera substituido pelo novo</li>
                    <br><br><br>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level" style="margin-left: 3px; margin-bottom: 3px;">Level atual</label>
                                <input class="form-control nivel" value="${element.attr('data-level')}" disabled>
                                <input type="hidden" name="nivel" value="${element.attr('data-level')}">
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level" style="margin-left: 3px; margin-bottom: 3px;">Novo Level</label>
                                <input class="form-control nivel" name="novolevel" placeholder="gold">
                            </div>
                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') == 'editvaluebanco'){
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Editar valor`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="editValueBankFull">
                    <div class="row mb-2">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Banco</label>
                                <input class="form-control nivel" value="${element.attr('data-banco')}" disabled>
                                <input type="hidden" name="banco" value="${element.attr('data-banco')}">
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Valor atual</label>
                                <input class="form-control nivel" value="${element.attr('data-valor')}" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Novo valor</label>
                                <input class="form-control" name="valor" id="valor">
                            </div>
                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') == 'editvaluebin'){
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Editar valor`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="editValuebinFull">
                    <div class="row mb-2">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Bin</label>
                                <input class="form-control nivel" value="${element.attr('data-bin')}" disabled>
                                <input type="hidden" name="bin" value="${element.attr('data-bin')}">
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Valor atual</label>
                                <input class="form-control nivel" value="${element.attr('data-valor')}" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Novo valor</label>
                                <input class="form-control" name="valor" id="valor">
                            </div>
                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') === 'editSepara'){
            let conf = JSON.parse(element.attr('data-conf').replaceAll("'" , '"'));
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Editar Conf`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="editconsperar">
                    <div class="row mb-2">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Texto</label>
                                <input class="form-control nivel" value="${conf.text}" disabled>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Type</label>
                                <input class="form-control nivel" value="${conf.type}" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="texto">Novo Texto</label>
                                <input class="form-control" name="text" id="texto">
                            </div>
                        </div>
                        <div class="col-6 mb-2">
                            <div style="margin-left: 5px;">
                                <label for="texto">Novo Type</label>
                                <select class="form-select"  name="typeseparar" id="typeselecct" onchange="getValues()">
                                    <option value="0">Seleciona</option>
                                    <option value="1">Banco</option>
                                    <option value="2">Bin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12" id="selectVal">

                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') === 'criaSepara'){
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Criar`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="criasperar">
                    <div class="row">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="texto">Novo Texto</label>
                                <input class="form-control" name="text" id="texto">
                            </div>
                        </div>
                        <div class="col-6 mb-2">
                            <div style="margin-left: 5px;">
                                <label for="texto">Novo Type</label>
                                <select class="form-select"  name="typeseparar" id="typeselecct" onchange="getValues()">
                                    <option value="0">Seleciona</option>
                                    <option value="1">Banco</option>
                                    <option value="2">Bin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12" id="selectVal">

                        </div>
                    </div>
            `);
        }else if (element.attr('data-type') === 'deletarseparar'){
            let conf = JSON.parse(element.attr('data-conf').replaceAll("'" , '"'));
            $('#modaLabel').html(`<i class="fas fa-edit"></i>&nbsp;Editar Conf`);
            $(".modal-body").html(`
                    <input type="hidden" name="type" value="dellsperar">
                    <input type="hidden" name="id" value="${conf.id}">
                    <div class="row mb-2">
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Texto</label>
                                <input class="form-control nivel" value="${conf.text}" disabled>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="margin-left: 5px;">
                                <label for="level">Type</label>
                                <input class="form-control nivel" value="${conf.type}" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <div style="margin-left: 5px;">
                                <label for="level">Texto</label>
                                <input class="form-control nivel" value="${conf.valor}" disabled>
                            </div>
                        </div>
                    </div>
            `);

            $("#submit").text("Confirma");
        }else{
            console.log('no type selected')
        }
    });

    function getValues(){
        let element = $("#typeselecct");

        if (element.val() === "0"){
            return;
        }
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                type: 'getValuesFull',
                value: element.val()
            },success:function (data){
                let datajson = JSON.parse(data);
                if (data.length === 0){
                    return;
                }

                let opt = ``;

                datajson.forEach(function (i , e){
                    if (element.val() == 1 || element.val() == "1"){
                        opt += `<option value="${i['banco']}">${i['banco']}</option>`;
                    }else{
                        opt += `<option value="${i['bin']}">${i['bin']}</option>`;
                    }
                });

                $("#selectVal").html(`<div style="margin-left: 5px;">
                                <label for="texto" style="margin-bottom: 3px">Valor</label>
                                <select class="form-select" name="valor">
                                    <option value="0">Seleciona</option>
                                    ${opt}
                                </select>
                            </div>`);
            }
        });
    }

    $("#pricemenu").on('change', function() {
        if ($('#pricemenu').is(":checked") === true){
            $("#infobtn").html(`<span style="background-color: #198754;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">ativo</span>`);
            $.ajax({"url": "../api.php","type": "POST" ,"data": {"type": 'altershowmenu', 'mode': 'ativa'}});
        }else{
            $("#infobtn").html(`<span style="background-color: #dc3545;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">desativado</span>`);
            $.ajax({"url": "../api.php","type": "POST" ,"data": {"type": 'altershowmenu', 'mode': 'desativa'}});
        }
    });

    $("#pricebtn").on('change', function() {
        if ($('#pricebtn').is(":checked") === true){
            $("#infobtn2").html(`<span style="background-color: #198754;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">ativo</span>`);
            $.ajax({"url": "../api.php","type": "POST" ,"data": {"type": 'altershowbtn', 'mode': 'ativa'}});
        }else{
            $("#infobtn2").html(`<span style="background-color: #dc3545;font-size: 12px; padding: 5px; color: white; border-radius: 5px;">desativado</span>`);
            $.ajax({"url": "../api.php","type": "POST" ,"data": {"type": 'altershowbtn', 'mode': 'desativa'}});
        }
    });

    function verifique(event){
        let a = $(event.target);
        let v = a.val();
        let d  = v.replace(/\D/ , '');
        a.val(d);
    }

    $("#valorpadrao").on("change" , function (){
        let e = $(this);
        $.ajax({
            url: "../api.php",
            type: "POST",
            data:{
                type: 'editValueDefaultFull',
                value: e.val()
            },success:function (){
                window.location.reload()
            }
        });
    });

    $("#form").on("submit",function (e){
        e.preventDefault();
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: $("#form").serialize(),
            success: function (data){
                window.location.reload();
            }
        });
    });

    $("#buscabanco").click(function (){
        let input = $('#valorseachBanco');
        if (input.val() === 0 || input.val() === ""){
            return false;
        }
        $('#tablebanco').html('<tr><td></td><td>Buscando ..</td><td></td></tr>');
        $.ajax({
            url: "api.php",
            type: 'POST',
            data: {
                type: 'seachbancofull',
                value: input.val()
            },success:(data)=>{
                $('#tablebanco').html(data)
            }
        });

    });

    $("#buscabin").click(function (){
        let input = $('#valorseachbin');
        if (input.val() === 0 || input.val() === ""){
            return false;
        }
        $('#tablebin').html('<tr><td></td><td>Buscando ..</td><td></td></tr>');
        $.ajax({
            url: "api.php",
            type: 'POST',
            data: {
                type: 'seachbinfull',
                value: input.val()
            },success:(data)=>{
                $('#tablebin').html(data)
            }
        });

    });

</script>
</html>
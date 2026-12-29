<?php
error_reporting(0);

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

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['users'] != true){
    header('Location: ./');
    die();
}

if (!empty($_REQUEST['dowload'])){

    $file = dirname(__FILE__)."/users.txt";

    $con = getConnection();
    file_put_contents($file , "ID | NOME | USERNAME | SALDO | CADASTRO\n");
    foreach ($con->query("select * from usuarios")as $v){
        $data = $v['chat_id']."|".str_replace('|' , '' ,$v['nome'])."|".str_replace(['|', 'underfined'] , '' ,$v['username'])."|".$v['saldo'].'|'.$v['cadastro']."\n";
        file_put_contents($file, $data, FILE_APPEND);
    }

    if (!file_exists($file)) {
        echo "arquivo não exit!";
        exit;
    }

    $novoNome = 'ccdies-'.date("d-m").".txt";
    header('Content-Description: File Transfer');
    header('Content-Disposition: attachment; filename="users.txt"');
    header('Content-Type: application/octet-stream');
    header('Content-Transfer-Encoding: binary');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');
    readfile($file);
    unlink($file);
    die();
}

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <title>Usuarios</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.3/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="style.css">

    <style>
        select[name="DataTables_Table_0_length"]{
            color: white;
            border: none;
            background-color: #191c24;
        }

        select[name="DataTables_Table_0_length"] option{
            color: white;
            border: none;
            background-color: #191c24;
        }

        input[type="search"]{
            color: white;
        }

        .edituser{
            cursor: pointer;
        }
    </style>
</head>
<body onload="stop()" >
<div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
<div class="container" id="container" style="display: block">
    <br>
    <div class="row">
        <input type="hidden" id="modalopen"  data-bs-toggle="modal" data-bs-target="#modalpreco">
        <div class="card">
            <div class="card-header">
                <h3><b>Lista de usuários</b></h3>
            </div>
            <div class="card-body">
                <div class="col-12 mb-3">
                    <a href="users.php?dowload=true" class="btn btn-primary"><i class="fas fa-file-download" aria-hidden="true"></i></a>
<!--                    <button id="filtro" class="btn btn-success"><i class="fa-solid fa-filter"></i></button>-->
                    <a href="./" class="btn btn-danger"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
                </div>
                <div class="col-12 mb-3" id="contentfilter">
                    <div class="d-flex">
                        <div class="col-2">
                            <select name="type" id="type" class="form-select">
                                <option value="users" selected>Usuários</option>
                                <option value="admins">Admins</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-12 mb-3">
                    <div class="table-responsive">
                        <table class="table text-black">
                            <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Nome</th>
                                <th scope="col">Saldo</th>
                                <th scope="col">Username</th>
                                <th scope="col">Admin</th>
                                <th scope="col">Suporte</th>
                                <th scope="col">Banido</th>
                                <th scope="col">cadastro</th>
                                <th scope="col">Ação</th>
                            </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.3/js/jquery.dataTables.min.js"></script>
<script>
    function stop(){
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
            $(".container").css('display' , 'block');
        }, 500);
    }

    var table = $('.table').DataTable({
        dom: "<'row'<'col-sm-9'l><'col-sm-3'f>>" +
            "<'row'<'col-sm-12'tr>>" +
            "<'row'<'col-sm-5'i><'col-sm-7'p>>",
        "processing": true,
        "serverSide": true,
        "searching": true,
        "stateSave": false,
        "order": [[0, 'DESC']],
        "lengthMenu": [
            [ 10, 25, 50, 100, -1 ],
            [ '10', '25', '50', '100', 'TODAS']
        ],
        "ajax": {
            url: "./grids/grid_users.php",
            type: "POST",
            data: function(d) {
                d.type = $('#type').val()
            }
        },
        "language": {
            "sEmptyTable": "Nenhum registro encontrado",
            "sInfo": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            "sInfoEmpty": "Mostrando 0 até 0 de 0 registros",
            "sInfoFiltered": "(Filtrados de _MAX_ registros)",
            "sInfoPostFix": "",
            "sInfoThousands": ".",
            "sLengthMenu": "_MENU_ resultados por página",
            "sLoadingRecords": "Carregando...",
            "sProcessing": "Processando...",
            "sZeroRecords": "Nenhum registro encontrado",
            "sSearch": "Pesquisar",
            "oPaginate": {
                "sNext": "Próximo",
                "sPrevious": "Anterior",
                "sFirst": "Primeiro",
                "sLast": "Último"
            },
            "oAria": {
                "sSortAscending": ": Ordenar colunas de forma ascendente",
                "sSortDescending": ": Ordenar colunas de forma descendente"
            }
        }
    });

    $('#type').on('change' , function (){
        table.draw();
    })

</script>
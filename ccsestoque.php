<?php

error_reporting(0);
session_start();

include dirname(__DIR__).'/zone.php';

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}

$page = $_SERVER['SCRIPT_FILENAME'];
$scripts = explode("/" , $page);
$dir = explode('\\' , $_SESSION['path']);
$dir = $dir[ count($dir) -2];

if (!in_array($dir , $scripts)){
    header("Location: ../../$dir");
}

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['estoque'] != true){
    header('Location: ./');
    die();
}

if (isset($_POST)){

    $page = $_SERVER['SCRIPT_FILENAME'];
    $scripts = explode("/" , $page);
    $dir = explode('\\' , $_SESSION['path']);
    $dir = $dir[ count($dir) -2];

    if (!in_array($dir , $scripts)){
        header("Location: ../../$dir");
        die();
    }

    if (!$_SESSION['id']){
        header("Location: ./index.php");
        die;

    }

    if ($_POST['type'] == 'baixaccschecked'){

        $temp = rand(0000,9999);

        include dirname(__DIR__).'/fun.php';

        $db = getConnection();

        foreach ($_POST['listaccs'] as $key => $value){
            $id = antinjectionP($value);
            $dados = $db->query("SELECT * FROM ccs WHERE id = '$id'")->fetch();
            $data = $dados['cc']."|".$dados['mes']."|".$dados['ano']."|".$dados['cvv']." ".$dados['bandeira'] . " ".$dados['tipo']." ".$dados['nivel']." ".$dados['banco']." ".$dados['pais'];
            file_put_contents("./{$temp}.txt" , $data."\n" , FILE_APPEND);
        }

        if (!file_exists(dirname(__file__)."/{$temp}.txt")){
            unset($_POST);
            header("Location: ./ccsestoque.php");
            die;
        }else{

            $novoNome = 'ccs-'.date("d-m")."-".$dados['nivel'].".txt";

            header('Content-Description: File Transfer');
            header('Content-Disposition: attachment; filename="'.$novoNome.'"');
            header('Content-Type: application/octet-stream');
            header('Content-Transfer-Encoding: binary');
            header('Content-Length: ' . filesize("./{$temp}.txt"));
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Expires: 0');
            readfile(dirname(__file__)."/{$temp}.txt");
            unlink(dirname(__file__)."/{$temp}.txt");
            unset($_POST);
        }
    }

}

?>
<!DOCTYPE html>
<html>
<head>
    <title>ccs</title>

    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js" ></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.3/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .dataTables_wrapper .dataTables_length select {
            color: white;
            border: 1px solid white;
            background-color: #191c24 !important;
        }

        select[name="DataTables_Table_0_length"] option{
            color: white;
            border: none;
            background-color: #191c24 !important;
        }

        input[type="search"]{
            color: white !important;
        }
    </style>
</head>
<body>
    <div class="onloadclass">
        <center>
            <div class="lds-dual-ring"></div>
        </center>
    </div>
    <div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Deleta cc </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ...
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" id="btnhidden" data-bs-dismiss="modal">fecha</button>
                    <button type="button" id="okdelete" class="btn btn-danger" onclick="dell()">deleta</button>
                </div>
            </div>
        </div>
    </div>
    <br>
    <div class="row d-flex">
        <div class="col-6">
            <h5 class="card-title">CC'S EM ESTOQUE</h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = './index.php'})();" style="float: right;" class=" btn btn-danger fa-solid fa-arrow-left"></i>
        </div>
        <hr>
    </div>
    <div class="row d-flex" id="content">

    </div>
    <br>
</div>
</body>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.3/js/jquery.dataTables.min.js"></script>

<script type="text/javascript">

    setTimeout(function(){
        $(".onloadclass").fadeOut("slow");
    } , 1000);


    $("#content").on('change', "#marcatodas", function() {
        if ($('#marcatodas').is(":checked") == true){

            var table = document.getElementById("tablecards");

            for (var i = 1, row; row = table.rows[i]; i++) {

                row.cells[8].lastElementChild.firstElementChild.setAttribute("checked" , true);

            }
        }else{
            var table = document.getElementById("tablecards");

            for (var i = 1, row; row = table.rows[i]; i++) {

                row.cells[8].lastElementChild.firstElementChild.removeAttribute("checked");

            }
        }
    });


    $( document ).ready(function() {
        $.ajax({
            url: "api.php",
            type: "POST",
            data:{
                type: "getallccs"
            },success:function(data){
                for (var obj in data){
                    var total = data[obj]['total'];
                    var json = obj;
                    var html = `
                        <div class="col-6 col-lg-3 mb-2">
                            <div class="card"><div class="card-body"><h5 class="card-title">${json}</h5>
<!--                                <i class="card-text">${obj}</i><br>-->
                                <i class="card-text">cc's em estoque: ${total}</i><br><br>
                                <a target="_blank" onclick="view('${json}','${obj}')" class="btn btn-primary">ver</a>
                            </div>
                            </div>
                        </div>`;
                    $("#content").append(html);

                }
            },error:function(e){
                console.log(e)
            }
        });
    });

    function view(level , country) {

        $.ajax({
            url: "api.php",
            type: "POST",
            data:{
                type: "getccs",
                level: level,
                country: country
            },success:function(data){
                var tabela = `<div class="table-responsive" style="border-radius: 10px"><table id="tablecards" class="table text-black"><thead><tr><th scope="col">cc</th><th scope="col">mes/ano</th><th scope="col">cvv</th><th scope="col">bandeira</th><th scope="col">nivel</th><th scope="col">tipo</th><th scope="col">banco</th><th scope="col">pais</th><th scope="col"></th></tr></thead><tbody>`;

                for (obj in data) {
                    var obj2 = data[obj];
                    tabela += `<tr id="${obj2['key']}"> <td class="text-truncate; width: 100px;">${obj2['cc']}</td> <td class="text-truncate; width: 100px;">${obj2['mes']}/${obj2['ano']}</td> <td class="text-truncate; width: 100px;">${obj2['cvv']}</td> <td class="text-truncate; width: 100px;">${obj2['bandeira']}</td> <td class="text-truncate; width: 100px;">${obj2['nivel']}</td> <td class="text-truncate; width: 100px;">${obj2['tipo']}</td> <td class="text-truncate; width: 100px;">${obj2['banco']}</td> <td class="text-truncate; width: 100px;">${obj2['pais']}</td> <td class="text-truncate; width: 100px;"><div class="form-check"><input class="form-check-input" type="checkbox" name="listaccs[]" id="${obj2['id']}" value="${obj2['id']}"><label class="form-check-label" for="flexCheckDefault"></label></div> </td></tr>`;
                }

                tabela += '</tbody></table></div><br><br>';

                $("#content").html(`<div class="row"><form method="post" id="formccsdell" action="ccsestoque.php"><input type="hidden" name="type" id="typeformccs" value="baixaccschecked"/><div class="card"><div class="card-body"><div class="row"><div class="col-md-10"><button type="button" class="btn btn-warning" onclick="(function(){window.location.href= './ccsestoque.php'})();"><i class="fas fa-arrow-circle-left"></i></button>&nbsp;<button type="submit" class="btn btn-primary"><i class="fas fa-file-download"></i></button>&nbsp;<button type="button" style="width:70px;" data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="deletecc()" class="btn btn-danger"><i class="fas fa-trash-alt"></i></button>&nbsp;</div><div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" id="marcatodas"><label class="form-check-label" for="marcatodas">Marcar todas</label></div></div><br><br><div class="col-md-12">${tabela}</div></div></div></div></form></div>`);

                var table = $('.table').DataTable({
                    dom: "<'row'<'col-sm-9'l><'col-sm-3'f>>" +
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row'<'col-sm-5'i><'col-sm-7'p>>",
                    "processing": true,
                    "searching": true,
                    "stateSave": false,
                    "lengthMenu": [
                        [ 10, 25, 50, 100, -1 ],
                        [ '10', '25', '50', '100', 'TODAS']
                    ],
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
            },error:function(e){
                console.log(e)
            }
        });
    }


    function volta() {
        window.location.reload();
    }

    function deletecc(){
        // console.log(info);
        $("#typeformccs").val("dellallcccs");
        $(".modal-body").html(`
			<b>Você realmente deseja apaga todas as ccs marcas</b> ?
		`);

    }

    function deleteccdies(){

        $('.modal-title').html("Deleta ccs dies")
        $(".modal-body").html(`
			<b>Você realmente deseja apaga todas as ccs dies</b> ?
		`);
        $("#okdelete").attr("onclick" , "deleteccs()");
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

        $("#error").fadeIn(0);

        window.scroll({
            top: 0,
            left: 0,
            behavior: 'smooth'
        });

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

    function dell(){

        $("#okdelete").attr("disabled" , true);
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": $("#formccsdell").serialize()
            ,success:function (data) {
                $("#btnhidden").click();
                msgs("ccs deletadas" , "success","green");
                setTimeout(function () {
                    window.location.reload();

                } , 2500);
                $(`#${key}`).remove();
            },error:function(er){
                msgs(er['responseJSON']['message'] , "Erro:");
            }
        });
    }

</script>
</html>
<?php
error_reporting(0);

if (isset($_POST) and !empty($_POST)){
    include_once "../fun.php";

    $con = getConnectionSqlite();

    $ids = explode("," , $_POST['ids']);

    if (dirname(__FILE__)."/ccdies.txt"){
        unlink(dirname(__FILE__)."/ccdies.txt");
    }

    file_put_contents(dirname(__FILE__)."/ccdies.txt" , "CC | MES | ANO | CVV | BIN | DATA_TESTADA | TIPO DIE |CHECKER\n" , FILE_APPEND);

    foreach ($ids as $id){
        $value = explode('-' , base64_decode(explode("-" , $id)[1] ));
        $cc = $value[0];
        $type = $value[1];

        $value = $con->query("select * from ccsdies where cc = '{$cc}'and type_die = '{$type}'")->fetch();

        if (!empty($value)){
            file_put_contents(dirname(__FILE__)."/ccdies.txt" , $value['cc']."|".$value['mes']."|".$value['ano']."|".$value['cvv']." ".$value['bandeira']." ".$value['tipo']." ".$value['nivel']." ".$value['banco']." ".$value['pais']." | ".date('d/m/Y H:i' , strtotime($value['dt_cadsatro']))." | ".$value['type_die']." | ".$value['urlchecker']."\n" , FILE_APPEND);
        }
    }

    $aquivoNome = dirname(__FILE__)."/ccdies.txt";
    $arquivoLocal = dirname(__FILE__)."/ccdies.txt";
    if (!file_exists($arquivoLocal)) {
        echo "arquivo não exit!";
        exit;
    }
    $novoNome = 'ccdies-'.date("d-m").".txt";
    header('Content-Description: File Transfer');
    header('Content-Disposition: attachment; filename="'.$novoNome.'"');
    header('Content-Type: application/octet-stream');
    header('Content-Transfer-Encoding: binary');
    header('Content-Length: ' . filesize($aquivoNome));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');
    readfile($aquivoNome);
    unlink($arquivoLocal);

    die();
}

?>

<html>
<head>
    <title>ccs</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" />
    <link rel="stylesheet" href="style.css">
    <style>
        .available , .daterangepicker th.month{
            color: black;
        }

        .daterangepicker .calendar-table th, .daterangepicker .calendar-table td{
            color: black;
        }

    </style>
</head>
<body class="" style="">
<div class="onloadclass" style="display: none;">
    <center>
        <div class="lds-dual-ring"></div>
    </center>
</div>
<div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Deleta ccs dies</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <b>Você realmente deseja apaga todas as ccs dies</b> ?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="btnhidden" data-bs-dismiss="modal">fecha</button>
                <button type="button" id="okdelete" class="btn btn-danger" onclick="deleteccs()">deleta</button>
            </div>
        </div>
    </div>
</div>
<br>
<div class="row d-flex">
    <div class="col-6">
        <h5 class="card-title">Cartões Dies</h5>
    </div>
    <div class="col-6">
        <i title="Volta" onclick="(function (){ window.location.href = './index.php'})();" style="float: right;" class=" btn btn-danger fa-solid fa-arrow-left"></i>
    </div>
    <hr>
</div>
<div class="row d-flex" id="content">
    <div class="row">
        <div class="card">
            <div class="card-body">
                <div class="row">

                    <div class="col-12 mb-2">
                        <button onclick="downloaddies()" class="btn btn-primary"><i class="fas
                        fa-file-download" aria-hidden="true"></i></button>
                        <button id="filtro" class="btn btn-success"><i class="fa-solid fa-filter"></i></button>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                onclick="deleteccdies()" class="btn btn-danger"><i class="fas
                                fa-trash-alt" aria-hidden="true"></i></button>


                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="flexSwitchCheckDefault">
                            <label class="form-check-label" for="flexSwitchCheckDefault">Default switch checkbox input</label>
                        </div>

                    </div>
                    <div class="row mb-3 d-none" id="contentfilter">
                        <div class="col-lg-2 col-md-6 col-sm-12 mb-2">
                           <div class="col-12">
                               <select name="" id="selecttype" class="form-select">
                                   <option value="">selecione o tipo de die</option>
                                   <option value="comprar">compra</option>
                                   <option value="trocar">troca</option>
                                   <option value="comprar-full">comprar full</option>
                                   <option value="troca-full">troca full</option>
                               </select>
                           </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12 mb-2">
                            <div class="col-lg-5 col-md-12 col-sm-12" >
                                <input  type="text" class="form-control" name="daterange" value="" placeholder="Selecione uma data">
                            </div>
                        </div>
                    </div>
                    <br><br>
                    <div class="col-12">
                        <div class="table-responsive" style="border-radius: 10px">
                            <table class="table text-black">
                                <thead>
                                <tr>
                                    <th class="no-sort"><input type="checkbox" id="checkerall" name="checkerall"></th>
                                    <th scope="col">Cartão</th>
                                    <th scope="col">Validade</th>
                                    <th scope="col">Cvv</th>
                                    <th scope="col">Bin</th>
                                    <th scope="col">Dados</th>
                                    <th scope="col">Tipo Die</th>
                                    <th scope="col">Data</th>
                                    <th scope="col">Checker</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                        <br><br>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<script type="text/javascript">


    $('#filtro').on('click' , function (){
        var div = $('#contentfilter');
        if (div.hasClass('d-none')){
            div.removeClass('d-none').addClass('d-flex');
        }else{
            div.removeClass('d-flex').addClass('d-none');
        }
    })

    function deleteccs() {
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data":{
                "type": "dellccsdies",
            },success:function (data) {
                window.location.reload();
            }
        });
    }

    var arrayListCheckeds = [];


    setTimeout(function(){
        $(".onloadclass").fadeOut("slow");
    } , 2500);

    var table = $('.table').DataTable({
        dom: "<'row'<'col-sm-9'l><'col-sm-3'f>>" +
            "<'row'<'col-sm-12'tr>>" +
            "<'row'<'col-sm-5'i><'col-sm-7'p>>",
        "processing": true,
        "serverSide": true,
        "searching": true,
        "stateSave": false,
        "order": [[1, 'DESC']],
        "lengthMenu": [
            [ 10, 25, 50, 100, -1 ],
            [ '10', '25', '50', '100', 'TODAS']
        ],
        "ajax": {
            url: "./grids/grid_ccsdies.php",
            type: "POST",
            data: function(d) {
                if (localStorage.getItem('/filter_dies/type')){
                    d.type = localStorage.getItem('/filter_dies/type')
                }

                if (localStorage.getItem('/filter_dies/date')){
                    d.dates = localStorage.getItem('/filter_dies/date')
                }
            }
        },
        "columnDefs": [ {
            "targets"  : 'no-sort',
            "orderable": false,
        }],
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

    table.on('draw' , function (){
        var allcheckers  = $('input[name="checkerValue"]');
        if ( $('#checkerall').is(':checked')){
            for (const checker of allcheckers) {
                $(checker).attr('checked' , true);
                arrayListCheckeds.push($(checker).attr('id'));
            }
        }

        var allcheckers  = $('input[name="checkerValue"]');

        for (const checkers of allcheckers) {
            var input = $(checkers);
            if (arrayListCheckeds.includes(input.attr('id'))){
                input.attr('checked' , true)
            }
        }

    })

    $('#checkerall').on("change" , function (){
        var allcheckers  = $('input[name="checkerValue"]');
        if ($(this).is(':checked')){
            for (const checker of allcheckers) {
                $(checker).attr('checked' , true);
                arrayListCheckeds.push($(checker).attr('id'));
            }
        }else{
            for (const checker of allcheckers) {
                $(checker).attr('checked' , false);
                arrayListCheckeds = [];
            }
        }
    })

    function setvaluechecked(id){
        var input = $('#checker-'+id)
        if (input.is(':checked')){
            if (!arrayListCheckeds.includes(input.attr('id'))){
                arrayListCheckeds.push(input.attr('id'));
            }
        }else{
            const index = arrayListCheckeds.indexOf(input.attr('id'));
            if (index > -1) { // only splice array when item is found
                arrayListCheckeds.splice(index, 1);
                console.log(index)
            }
        }
    }

    function downloaddies(){
        if (arrayListCheckeds.length === 0){
            alert("Para baixa você precisa seleciona a die");
            return;
        }
        var form = document.createElement("form");
        form.setAttribute("method", "POST");
        form.setAttribute("action", './ccsdies.php');

        var hiddenField = document.createElement("input");
        hiddenField.setAttribute("type", "hidden");
        hiddenField.setAttribute("name", 'ids');
        hiddenField.setAttribute("value", arrayListCheckeds);

        form.appendChild(hiddenField);
        document.body.appendChild(form);
        form.submit();

    }

    $('#selecttype').on("change" , function (){
        if ($(this).val() == null){
            localStorage.removeItem('/filter_dies/type');
            table.draw();
            return;
        }
        localStorage.setItem('/filter_dies/type' , $(this).val());
        table.draw();
    })

    $('input[name="daterange"]').daterangepicker({
        timePicker: true,
        autoUpdateInput: false,
        timePicker24Hour: true,
        locale: {
            cancelLabel: 'cancelar',
            format: 'DD/MM/YY HH:mm'
        }
    }).on('apply.daterangepicker', function(ev, picker) {
        localStorage.setItem('/filter_dies/date', JSON.stringify({'datestart': picker.startDate.format('YYYY-MM-DD HH:mm:ss') , 'dateend': picker.endDate.format('YYYY-MM-DD HH:mm:ss')}));
        $(this).val(picker.startDate.format('MM/DD/YY HH:mm') + ' - ' + picker.endDate.format('MM/DD/YY HH:mm'));
        table.draw();
    }).on('cancel.daterangepicker', function(ev, picker) {
        localStorage.removeItem('/filter_dies/date');
        table.draw();
        $(this).val('');
    });

    if (localStorage.getItem('/filter_dies/type')){
        $('#selecttype').val(localStorage.getItem('/filter_dies/type'));
        $('#contentfilter').removeClass('d-none').addClass('d-flex');
    }
    if (localStorage.getItem('/filter_dies/date')){
        var dates = JSON.parse(localStorage.getItem('/filter_dies/date'));

        var datestart = new Date(dates.datestart);
        var formattedDate = datestart.getDate()+'/'+datestart.getMonth() + 1 +'/'+ datestart.getFullYear()+' '+ datestart.getHours()+':'+datestart.getMinutes();

        var dateend = new Date(dates.dateend);
        var formatteddateend = dateend.getDate()+'/'+dateend.getMonth() + 1 +'/'+ dateend.getFullYear()+' '+ dateend.getHours()+':'+dateend.getMinutes();

        $('input[name="daterange"]').val(formattedDate+' - '+formatteddateend);
        $('#contentfilter').removeClass('d-none').addClass('d-flex');
    }

</script>
</html>
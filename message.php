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

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){
        session_destroy();
        header('Location: ../');
        die();
    }
}


$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['messages'] != true){
    header('Location: ./');
    die();
}

$msgde = json_decode(file_get_contents("./mensagem.json") , true);
$msuser = json_decode(file_get_contents("../system/messages.json") , true);
$map = $msgde;

?>

<!DOCTYPE html>
<html>
<head>
    <title>mensagem</title>

    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
    <link href="style.css" rel="stylesheet">
    <style>
        .seach{
            background-color: transparent;
            border: none;
            color: white;
            position: absolute;
            padding-left: 7px;
            width: 60%;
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
<body>
<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div id = 'control' class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>

            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Modal title</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modal-body">
                ...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal" style="width:120px;"><i class="far fa-times-circle"></i>&nbsp;Cancelar</button>
                <button type="submit" onclick="salva()" id ="salva" style="width:100px;" class="btn btn-success"><i class="far fa-save"></i>&nbsp;Salvar</button>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="msgs" id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>
    <br>
    <div class="row">
        <div class="col-sm-12 col-md-9">
            <h5 class="card-title">Mensagens</h5>
        </div>
        <div class="col-sm-12 col-md-3">
            <div class="row d-flex ">
                <div class="col-9">
                    <div class="form-control seachcontent" >
                        <label for="search"><i class="fas fa-search"></i></label>
                        <input id="search" type="text" class="seach">
                    </div>
                </div>
                <div class="col-3">
                    <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" class="btn btn-danger fa-solid fa-arrow-left"></i>
                </div>
            </div>
        </div>
    </div>
    <hr>

    <div class="row" id="content">
        <?php foreach ($map as$k => $value):
            if ($value['pass'] == true){continue;} ?>
            <div class="col-sm-6 col-md-6 mb-2 messagecontent">
                <div class="card">
                    <div class="card-body">
                        <?php
                        if ($value['new'] == true){
                            echo '<span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>';
                        }
                        ?>
                        <h5 class="card-title"><?php echo $value['title']?></h5>
                        <p class="card-text format" >
                            <?php
                                if (empty($msuser[$value['role']])){
                                    if (empty($msuser[$value['role']]['msg'])){
                                        $msuser[$value['role']]['msg'] = $msuser[$value['role']];
                                    }
                                }
                                $msg =  ($msuser[$value['role']]['msg']) ? $msuser[$value['role']]['msg'] : $msgde[$value['role']]['msg'];
                                $msg = strip_tags($msg);
                                if (strlen($msg) > 70){
                                    echo substr($msg, 0,70) . " ...................";
                                }else{
                                    echo $msg;
                                }
                            ?>
                        </p>
                        <br>
<!--                        <button data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="modalopen('/*<?php //echo $value['role']?>*/')" class="btn btn-primary"><i class="far fa-edit"></i></button>-->
                      <a class="btn btn-success" href="./neweditor.php?role=<?php echo $value['role']?>"><i class="far fa-edit"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach;?>
    </div>
</div>
<br>
</div>

</body>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.min.js"></script>
<script src="js/script.js"></script>

<script type="text/javascript">

    function modalopen(argument) {
        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data": {
                "type": "getmsgnew",
                "opt": argument
            },success:function(data){
                var data = JSON.parse(data);
                var msg = data['msg'];
                var title = data['title'];
                var opts = data['opts'];
                var format = data['format'];

                if (opts.length >  5){
                    $('#control').addClass('modal-fullscreen');
                }else{
                    $('#control').removeClass('modal-fullscreen');
                }

                var opttext = '';
                var formattext = '';

                for (var i in opts) {
                    opttext += '<p class="card-text">' + opts[i] +'</p>'
                }

                for (var i  in format) {
                    formattext += '<p class="card-text">' + format[i] +'</p>'
                }

                var width = ( msg.length / 10 ) + 'em';

                $("#staticBackdropLabel").html(title);
                $("#modal-body").html(`
                        <form id="form">
						<div class="row d-flex">
                                <input type = "hidden" name ="opt" id="opt" value="${argument}">
                                <input type = "hidden" name ="type" id="gravamsg" value='gravamsg'>
                                <div class="col-6">
                                    <b>Opções:</b>
                                    ${opttext}
                                </div>
                                <div class="col-6">
                                    <b>formatação:</b>
                                    ${formattext}
                                </div>
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label for="message" class="form-label">Mensagem:</label>
                                        <textarea class="form-control" name="message" id="message" style="height: ${width};">${msg}</textarea>
                                    </div>
                                </div>
                        </div>
                    </form>
					`);
            }
        });
    }

    function salva(){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: $("#form").serialize(),
            success:(data)=>{
                successMsg('Mensagem alterada' , "success");
                // setTimeout(()=>{ window.location.reload()} , 1000);
            },error:(e)=>{
                errorMsg(`${e['responseJSON']['message']}` , 'Ops');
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
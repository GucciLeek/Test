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
if ($modulos[$id]['checker'] != true){
    header('Location: ./');
    die();
}

include dirname(__DIR__).'/fun.php';

createDbChckers();

$confbot = openConf('confbot');

if (empty($confbot['path'])){
    $confbot['path'] = substr(md5(time() * time()) , 0 , 16);
}

saveConf('confbot' , $confbot);

$confBot = openConf('confbot');
$keys = [];
$path = $confBot['path'];

if (!is_dir(dirname(__DIR__).'/system/'.$path)){
    mkdir(dirname(__DIR__).'/system/'.$path , 0777 , true);
    file_put_contents(dirname(__DIR__).'/system/'.$path.'/index.php' , '<!DOCTYPE HTML PUBLIC "-//IETF//DTD HTML 2.0//EN"><html><head><title>404 Not Found</title></head><body><h1>Not Found</h1><p>The requested URL was not found on this server.</p><hr><address>Apache/2.4.48 (Win64) OpenSSL/1.1.1k PHP/8.0.8 Server at <?php error_reporting(0); echo $_SERVER["SERVER_NAME"];?> Port 80</address></body></html>');
}

$checkers = getCheckers();
foreach ($checkers as $value) {
    $keys[] = $value['keychecker'];
}

foreach (scandir("../system/{$path}") as $key => $value) {
    if (strpos($value , ".txt") !== false){
        if (!in_array(explode( "." , $value )[0] , $keys)){
            unlink("../system/{$path}/{$value}");
        }
    }
}

$conf2 = openConf('confbot');

?>

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/html" xmlns="http://www.w3.org/1999/html">
<head>
    <title>CHECKERS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js" ></script>
    <link rel="stylesheet" href="style.css">
</head>
<body onload="stop()">

<div id="alert" style=" position: fixed; z-index: 999; right: 10px;"></div>
<div class="onloadclass">
    <center>
        <div class="lds-dual-ring"></div>
    </center>
</div>

<div class="containnne" style="display: none">
    <div class="row ">
        <div class="col-6">
            <h5 class="card-title">CHECKERS</h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="modal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Adiciona checker</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="url" class="form-label">Url</label>
                        <input type="email" class="form-control" id="url" placeholder="https://techcheckers.xyz/apis/full.php?lista=">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">cancela</button>
                    <button type="button" id = "salva" class="btn btn-success">salva</button>&nbsp;
                </div>
            </div>
        </div>
    </div>
    <div class="row" id="contentD" >
        <div class="col-sm-6" style="margin-bottom: 10px;">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Geral</h5>
                    <p class="card-text">Total de chks: <?php echo sizeof( ($checkers) ? : [] )?></p>
                    <span class="text-warning">Tipos:</span>
                    <ul>
                        <li>all ->Testar todos</li>
                        <li>refused ->Testar reembolso</li>
                        <li>checkerorder -> Testar na comprar</li>
                        <li>checkerClient -> Testar no /chk </li>
                    </ul>
                    <a class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal" style="margin-bottom: 5px;"><i class="fas fa-plus-circle"></i></a>&nbsp;
                    <a class="btn btn-danger" href = "./" style="margin-bottom: 5px;"><i class="fas fa-arrow-circle-left"></i></a>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="randomchecker" <?php echo ($conf2['randomChecker'] == true) ? 'checked':''?>>
                        <label class="form-check-label" for="randomchecker">randonizar os checkers</label>
                    </div>
                </div>
            </div>
        </div>
        <?php foreach ($checkers as $value):
//            die(json_encode($value));
            ?>
            <div class="col-sm-6" style="margin-bottom: 10px;" id="<?php echo $value['keychecker'];?>">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Checker</h5>
                        <p class="card-text"><i><strong>URL:</strong></i> <?php echo $value['url'];?></p>
                        <p class="card-text"><i><strong>Status</strong>: <?php echo $value['status']?></i></p>
                        <p class="card-text"><i><strong>Limite dies</strong>: <?php echo $value['reprovadas'].'/'.$value['limite']?></i></p>
                        <p class="card-text"><i><strong>Tipo</strong>: <?php echo implode(' , ' , $value['types'])?></i></p>
                        <p class="card-text"><i><strong>Rate:</strong> <?php echo ($value['totalTest'] > 0) ? round(($value['lives'] / $value['totalTest'] * 100), 2): 0?>%</i></p>
                        <a href="./checker.php?key=<?php echo $value['keychecker']?>" style="margin-bottom: 5px;" class="btn btn-success"><i class="fas fa-cogs"></i></a> &nbsp;
                    </div>
                </div>
            </div>
        <?php endforeach;?>
    </div>
    <br><br>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.min.js"></script>
<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script type="text/javascript">


    function stop(){
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
            $(".containnne").css('display' , 'block');
        }, 500);
    }


</script>

<script type="text/javascript">

    $("#addurl").click(function(){
        $("#lista").append('<input style="margin-top:5px;" type="text" class="form-control" id="urldochecker" placeholder="https://techcheckers.ml/apifull.php?lista=">');
    });

    $("#salva").click(()=>{
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                "type" : "addurlchk",
                "url": $("#url").val()
            },success:function (data) {
                window.location.reload();
            },error:function(er){
                msgs(er['responseJSON']['message'] , "Erro:");
            }

        });
    });

    $('#randomchecker').on('change' , function (){
        $x = $(this);
        if ($x.is(':checked')){
            $.ajax({
                url: "api.php",
                type: "POST",
                data: {
                    "type" : "randomchecker",
                    "status": 1
                }
            });
        }else{
            $.ajax({
                url: "api.php",
                type: "POST",
                data: {
                    "type" : "randomchecker",
                    "status": 0
                }
            });
        }
    })
</script>
</body>
</html>
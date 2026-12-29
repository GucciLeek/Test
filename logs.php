<?php

error_reporting(0);
session_start();

$page = $_SERVER['SCRIPT_FILENAME'];
$scripts = explode("/" , $page);
$dir = explode('\\' , $_SESSION['path']);
$dir = $dir[ count($dir) -2];


if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}

if (!in_array($dir , $scripts)){
    header("Location: ../../$dir");
}

if (!$_SESSION['id']){
    header("Location: ./index.php");
    die;

}

if (empty($_GET['key'])){
    header("Location: ./index.php");
    die;
}

$key = $_GET['key'];

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['checker'] != true){
    header('Location: ./');
    die();
}

function utf8ize($d) {
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } else if (is_string ($d)) {
        return utf8_encode($d);
    }
    return $d;
}

include dirname(__DIR__).'/fun.php';

$confchks = openConf('confbot');

$getChecker = getChecker($key);

if (empty($getChecker[0])){
    header('Location: ./checkers.php');
    die();
}

$file = dirname(__DIR__).'/system/'.$confchks['path'].'/'.$key.'.txt';

$logs = file_get_contents($file);

$flags = array_reverse(
    str_replace(
        ["\n"],["<br>"],
        explode("======================================================" , $logs)
    )
);

$flags = array_values(array_filter($flags));

$url = $getChecker[0]['url'];

if ($_GET['t'] == 'download'){

    file_put_contents(dirname(__FILE__)."/logs.txt" , "CHECKER: {$url}\n\n" , FILE_APPEND);
    foreach ($flags as $logsgg) {
        file_put_contents(dirname(__FILE__)."/logs.txt" , str_replace(['<br>' , '<BR>'] , "\n" , $logsgg)."\n" , FILE_APPEND);
    }

    $aquivoNome = dirname(__FILE__)."/logs.txt";

    $arquivoLocal = dirname(__FILE__)."/logs.txt";

    if (!file_exists($arquivoLocal)) {
        echo "arquivo não exit!";
        exit;
    }

    $novoNome = 'logs-'.date("d.m.i").".txt";
    header('Content-Description: File Transfer');
    header('Content-Disposition: attachment; filename="'.$novoNome.'"');
    header('Content-Type: application/octet-stream');
    header('Content-Transfer-Encoding: binary');
    header('Content-Length: ' . filesize($aquivoNome));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');
    // Envia o arquivo para o cliente
    readfile($aquivoNome);

    unlink($arquivoLocal);
    exit();
}


?>

<!doctype html>
<html lang="en">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Logs do checker</title>
</head>
<style>
    .btndanger , .btnwarning,.btnsuccess{
        float: none !important;
    }

</style>
<body>
<div class="container">
    <br>
    <br>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-8">
                    <h3><strong>Logs do checker</strong></h3><h5><strong><?php echo $url; ?></strong></h5>
                </div>
                <div class="col-4 row justify-content-end">
                    <div class="col-6 col-sm-12">
                        <select name="logType" id="logType" class="form-select">
                            <option value="0">Selecione</option>
                            <option value="1">Ver so dies</option>
                            <option value="2">Ver so lives</option>
                            <option value="3">Ver so Erros</option>
                        </select>
                    </div>
                    <div class="col-2 col-sm-12">
                        <i  title="Volta" onclick="(function (){ window.location.href = './checker.php?key=<?php echo $key?>'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left "></i>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="reloadauto">
                            <label class="form-check-label" for="reloadauto">Refresh page after 10s</label>
                        </div>
                    </div>
                </div>
                <hr>
            </div>
            <div class="row">
                <div class="col-12" id="content">
                    <br>
                    <h6><strong>Ultima resposta do checker:</strong></h6>
                    <div class="spinner-border text-light" role="status" style="align-content: center;margin-left: 45%;font-size: 19px;padding: 1em" id="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <br>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script>
    let logs = <?php echo json_encode(utf8ize($flags))?>;
    let logsApr = [];
    let logsRp = [];
    let logsErr = [];

    setTimeout(function (){
        $('#status').remove();
        for (var i = 0; i< logs.length; i++){
            var html = ``;
            let log = logs[i];
            if (log.indexOf('aprovada') > 0){
                log = log.replace('aprovada' , '<span class="btnsuccess">Aprovada</span>')
                logsApr.push(log)
            }else if (log.indexOf('reprovada') > 0){
                log = log.replace('reprovada' , '<span class="btndanger">Reprovada</span>')
                logsRp.push(log)
            }else if (log.indexOf('error no chk') > 0){
                log = log.replace('error no chk' , '<span class="btnwarning">Error no chk</span>')
                logsErr.push(log)
            }

            html += log;
            html += '<hr>';
            $('#content').append(html);
        }
    } , 500);

    $('#logType').on('change' , function(){
        var x = parseInt($(this).val());
        $('#content').html('');
        if (x === 1){
            for (const logsdiesElement of logsRp) {
                $('#content').append(logsdiesElement+'<hr>');
            }
        }

        if (x === 2){
            for (const logsApElement of logsApr) {
                $('#content').append(logsApElement+'<hr>');
            }
        }

        if (x === 3){
            for (const logsErrElement of logsErr) {
                $('#content').append(logsErrElement+'<hr>');
            }
        }

        if (x === 0){
            window.location.reload();
        }
    })

    $("#reloadauto").on('change' , function (){
        if ($("#reloadauto").is(':checked')){
            setTimeout(()=>{
                window.location.reload();
            } , 10000);
            localStorage.setItem('loopLogs' , true);
            console.log('ok')
        }else{
            localStorage.removeItem('loopLogs');
        }
    })

    if (localStorage.getItem('loopLogs') != null){
        $("#reloadauto").click();
    }


</script>
</body>
</html>

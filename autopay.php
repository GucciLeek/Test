<?php

error_reporting(0);
session_start();

include "../fun.php";

$conf = openConf('confbot');

$payment = json_decode(file_get_contents('../system/payments.json') , true);

$valor = $payment['next']['valor'];
$contrato = $payment['contrato'];
$vencimento = date("d/m/Y H:i:s" , $payment['next']['time']);

if ($_POST['type'] == 'createpay'){
    $res =json_decode(request('https://api.priv-serverbots.store/space/create.php?valor='.$valor), true);
    $res['expire'] =  date("d/m/Y H:i:s" , strtotime('+30 minutes'));
    echo json_encode($res);
    exit;
}

if ($_POST['type'] == 'checkerpay'){
    $res =json_decode(request('https://api.priv-serverbots.store/space/transactions.php?id='.$_POST['id']), true);

    if ($res['code'] ==200){
        $conf = json_decode(file_get_contents('../system/payments.json') , true);

        if ($conf['contrato'] == 'semanal'){
            $time = strtotime("+1 week");
        }else if ($conf['contrato'] == '15 dias'){
            $time = strtotime("+15 days");
        }else{
            $time = strtotime("+1 month");
        }

        unset($conf['pendente']);

        $conf['next']['time'] = $time;
        $conf['historico'][] = [
            "valor" => $conf['next']['valor'],
            "time" => time()
        ];

        file_put_contents('../system/payments.json' , json_encode($conf , JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
        request('https://api.telegram.org/bot5671152238:AAF3rLpBlZtRAqg1j1ABGtbPuK6IRsa2OHA/sendMessage?chat_id=1093905382&text=Bot foi pagon pelo painel '.__DIR__);
        echo json_encode($res);

    }else{
        echo json_encode($res);
    }
    exit;
}

?>

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/html" xmlns="http://www.w3.org/1999/html">
<head>
    <title>PAY</title>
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
            <h5 class="card-title">Fazer pagamento </h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
    </div>
    <div class="row" id="contentD" >
        <div class="col-12 d-flex align-items-start justify-content-center" style="margin-bottom: 10px;">
           <div class="col-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row mb-3 formid" id="formid">
                            <div class="col-sm-4 col-md-4 col-lg-4">
                                <label for="">Contrato:</label>
                                <input type="text" class="form-control" value="<?php echo $contrato?>" readonly>
                            </div>
                            <div class="col-sm-4 col-md-4 col-lg-4">
                                <label for="">Valor:</label>
                                <input type="text" class="form-control" value="<?php echo $valor?>" readonly>
                            </div>
                            <div class="col-sm-4 col-md-4 col-lg-4">
                                <label for="">Vecimento:</label>
                                <input type="text" class="form-control" value="<?php echo $vencimento?>" readonly>
                            </div>
                        </div>
                        <div class="row mb-4" id="pixarea">
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 col-md-4 col-lg-4">
                                <button  id ="gerarpay" class="btn btn-success">gerar pagamento</button>
                            </div>
                        </div>
                    </div>
                </div>
           </div>
        </div>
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

    $('#gerarpay').click(function (){
        $.ajax({
            url: 'autopay.php',
            type: 'POST',
            data:{
                type: 'createpay'
            },success:function (response){
                response = JSON.parse(response);
                html = `<div class="col-12">
                                <textarea style="height: 100px !important;" name="" class="form-control" id="" cols="30" rows="30">${response['qrCodeText']}</textarea>
                            </div>
                            <div class="col-sm-6 col-md-6 col-lg-6">
                                <div style="margin-top: 3px">Id transação: ${response['identifier']}</div>
                                <div style="margin-top: 3px">Expiração: ${response['expire']}</div>
                            </div>`;
                $('#pixarea').html(html);
                $('#gerarpay').hide();

                var e = setInterval(()=>{
                    $.ajax({
                        url: 'autopay.php',
                        type: 'POST',
                        data:{
                            type: 'checkerpay',
                            id: response['identifier']
                        },success:function (res){
                           res = JSON.parse(res);
                           if (res.code == '200'){
                               clearInterval(e);
                               $("#formid").prepend(`<div class="alert alert-success" role="alert">
                                Pagamento recebido
                            </div>`)
                           }
                        }
                    });
                } , 6000);
            }
        });
    });

</script>
</body>
</html>
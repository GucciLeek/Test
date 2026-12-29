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


$conf = json_decode(file_get_contents("../system/mixs_conf.json") , true);

$modulos = json_decode(file_get_contents(dirname(__DIR__)."/system/modulos.json") , true);
$id = $_SESSION['id'];
if ($modulos[$id]['addmix'] != true){
    header('Location: ./');
    die();
}


?>

<!DOCTYPE html>
<html>
<head>
    <title>MIX</title>

    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link href="style.css" rel="stylesheet">
</head>
<body onload="stop()">

<div class="onloadclass">
    <center>
        <div class="lds-dual-ring"></div>
    </center>
</div>

<div id="msgs" style=" position: fixed; z-index: 999; right: 10px;"></div>
<div class="container">
    <br>
    <div class="row">
        <div class="col-6">
            <h5 class="card-title">CONFIGURAÇÕES DO MIX</h5>
        </div>
        <div class="col-6">
            <i  title="Volta" onclick="(function (){ window.location.href = '../'})();" style="float: right; width: 50px;" class=" btn btn-danger fa-solid fa-arrow-left btned"></i>
        </div>
        <hr>
    </div>

    <div class="row" id="content">

        <div class="col-sm-5" style="margin-bottom: 10px;">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">MIX TABELA</h5>
                    ATIVO:
                    <?php
                    if ($conf['mixtabela'] == true){
                        echo '<span class="btnsuccess">Sim</span>';
                    }else{
                        echo '<span class="btndanger">Não</span>';
                    }
                    ?>
                    <br>
                    <p class="card-text">
                    </p>
                    <!-- <i class="card-text">cc's em estoque: ${total}</i><br><br> -->
                    <a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="editamixtablea()" class="btn btn-primary">Edita</a>
                </div>
            </div>
        </div>

        <!-- jsfsgdfsfsf -->

<!--        <div class="col-sm-5" style="margin-bottom: 10px;">-->
<!--            <div class="card">-->
<!--                <div class="card-body">-->
<!--                    <h5 class="card-title">MIX CARTÕES</h5>-->
<!--                    ATIVO:-->
<!--                    --><?php
//                    if ($conf['mixcartoes'] == true){
//                        echo '<span class="btnsuccess">Sim</span>';
//                    }else{
//                        echo '<span class="btndanger">Não</span>';
//                    }
//                    ?>
<!---->
<!--                    <p class="card-text">-->
<!---->
<!--                    </p>-->
<!--                     <i class="card-text">cc's em estoque: ${total}</i><br><br> -->
<!--                    <a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="mixtabela()" class="btn btn-primary">Edita</a>-->
<!--                </div>-->
<!--            </div>-->
<!--        </div>-->
        <br>

        <!-- jsfsgdfsfsf -->

        <div class="col-sm-5" style="margin-bottom: 10px;">
            <div class="card">

                <span style="position:absolute; color: lime; font-weight: bold; z-index: 1; width: 60px; right:0;"> NOVO </span>

                <div class="card-body">
                    <h5 class="card-title">MIX ESTOQUE</h5>
                    ATIVO:
                    <?php
                    if ($conf['mixestoque'] == true){
                        echo '<span class="btnsuccess">Sim</span>';
                    }else{
                        echo '<span class="btndanger">Não</span>';
                    }
                    ?>
                    <p class="card-text">
                    </p>
                    <a onclick="estoque()" class="btn btn-primary">Edita</a>
                </div>
            </div>
        </div>

        <div class="col-sm-5" style="margin-bottom: 10px;">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Desativa venda por mix</h5>
                    <button class="btn btn-danger" onclick="demix()"><i class="fa-solid fa-power-off"></i></button>
                </div>
            </div>
        </div>
        <br>
        <b>*apenas um pode fica ativo !*</b>
    </div>
    <br>
</div>

</body>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.min.js"></script>
<script type="text/javascript">

    function stop(){
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
        }, 500);
    }

    function editamixtablea() {

        $(".container").fadeOut();
        $(".onloadclass").fadeIn(0);
        stop();
        $(".container").fadeIn(100);
        $.ajax({
            'url': 'api.php',
            'type': 'POST',
            'data':{
                'type': 'gettabelamix'
            },success:function(res){
                $("#content").html(`

					<div class="card" >
						<div class="card-body">

							<b>formatação:</b>
							<p class="card-text">*texto* <b>-</b> texto ficara em negrito</p>
							<p class="card-text">_texto_ <b>-</b> texto ficara em italico</p>
							<p class="card-text">´texto´ <b>-</b> texto ficara em monospace</p>
							<div class="mb-3">
								<label for="tabela" class="form-label">TABELA:</label>
								<textarea class="form-control" style="height: 30%;" id="tabela" rows="6" cols="6" placeholder="3mixs - r$ 34">${res}</textarea>
							</div>

							<div class="mb-3">
								<button type="button" class="btn btn-primary" onclick="salva()">salva</button>
								<button type="button" class="btn btn-warning" onclick="(function(){
									window.location.reload();
								})();">volta</button>
							</div>
						</div>
					</div>
				`);
            }
        });
    }

</script>

<script type="text/javascript">

    function demix() {

        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                "type": "dellmixs"
            },
            success:(data)=>{
                setTimeout(()=>{ window.location.reload()} , 1000);
                msgs(`mixs desativados` , "success" , "green");
            },error:(e)=>{
                msgs(`${e['responseJSON']['message']}`);
            }
        });
    }

    function salva(){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                "type": "addmixtabela",
                "tabela": $("#tabela").val()
            },
            success:(data)=>{
                setTimeout(()=>{ window.location.reload()} , 1000);
                msgs(`${data['message']}` , "success" , "green");
            },error:(e)=>{
                msgs(`${e['responseJSON']['message']}`);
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

        $("#error").fadeIn(0);

        // window.scroll({
        // 		top: 0,
        // 		left: 0,
        // 		behavior: 'smooth'
        // 	});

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

    function msgmenuloja() {
        $.ajax({
            url: "mix.php",
            type: "GET",
            success:(data)=>{
                $("#content").html(data);
            }
        });
    }

    function estoque(){
        $(".container").fadeOut();
        $(".onloadclass").fadeIn(0);
        stop();
        $(".container").fadeIn(100);
        $.ajax({
            "url":"api.php",
            "data":{
                "type": "gettabelaestoque"
            },
            "type": "POST",
            success: function(response){
                $("#content").html(`<br><div class="row" ><div class="card col-11 mx-auto" style="margin-bottom: 10px"><div class="card-body"><h5 class="card-title">Adiciona mix's estoque</h5><!-- <br> --><!-- <h6 class="card-subtitle mb-2 text-muted"></h6> --><p class="card-text">Aqui você pode esta configurando os valores dos mixs e a quntidade</p><p class="card-text text-warning">Obs: o bot so ira gera o mix se tive a quandade do mix e +50 cartões disponiveis , uma forma de evita que o bot fica sem cartões</p><p class="card-text text-warning">Obs2: por conta das novas opções com teste e sem teste , quando um usuario escolhe com teste , o bot tera que ter +200 ccs dispoiniveis !</p>

					<br>
					Opção 1: apenas um botão confirmar<br>
                    Opção 2: mostras opções de teste e sem teste<br>
					<br>
					<span>Opção ativa:</span><br>
					<div class="form-check form-check-inline">
						<input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio1" value="option1" >
						<label class="form-check-label" for="inlineRadio1">Opção: 1</label>
					</div>
					<div class="form-check form-check-inline">
						<input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio2" value="option2" >
						<label class="form-check-label" for="inlineRadio2">Opção: 2</label>
					</div>
					<br>
					</div></div><div class="card col-11 mx-auto"><div class="card-body"><h5 class="card-title">Tabela</h5><h6 class="card-subtitle mb-2 text-muted"></h6><br><div class="row text-info"><div class="col"><b>Valor do mix ( saldo )</b></div><div class="col"><b>Quantidade de cartoes</b></div><div class="col"><b>acão</b></div></div><br><form id="form">

					<input type="hidden" name="type" value="mixestoque"><div class="mb-3" id="mixs">

					</div><button type="button" onclick="addmix1()" class="btn btn-primary"><i class="fas fa-plus-circle"></i></button><br><br><button type="submit" class="btn btn-success" onsubmit="salvasdsdds(e)" >Salva</button>&nbsp;&nbsp;<button type="button" class="btn btn-danger" onclick="(function() {
						window.location.href = './mixsconf.php';})();">Volta</button></form></div></div></div><br><br><script type='text/javascript'>$("#form").submit(function(e){e.preventDefault();$.ajax({url: "api.php",type: "POST",data: $('#form').serialize(),success:function(){
							msgs('success' , 'nova tabela salva !' , 'green');
						}});});<\/script>`);

                setTimeout(function(){
                    var da = JSON.parse(response);
                    var json = JSON.parse(response)['tabela'];

                    if (da['mode'] == 'v1'){
                        $("#inlineRadio1").attr("checked" , true);
                    }else{
                        $("#inlineRadio2").attr("checked" , true);
                    }

                    for (i in json){
                        $('#mixs').append(`<div class="row" id="${i}"><div class="col">
						<input type="text" name = "valormix_${i}" class="form-control" placeholder="50" value="${json[i]['valormix']}">
						</div>
						<div class="col">
						<input type="text" name = "valorquantia_${i}" class="form-control" placeholder="3" value="${json[i]['valorquantia']}"></div>
						<div class="col">
							<button type="button" onclick="delmixestoque(${i})" class="btn btn-danger"><i class="fas fa-trash-alt"></i></button>
						</div>
						</div><br id="br_t_${i}">`);
                    }

                } , 400);
            }
        });
    }

    function addmix1(){
        var idbr = Math.floor(Math.random() * 1000);

        $("#mixs").append(`
			<div class="row" id="${idbr}"><div class="col">
      			<input type="text" name = 'valormix_${idbr}' class="form-control" placeholder="50">
    		</div>
    		<div class="col">
      			<input type="text" name = 'valorquantia_${idbr}' class="form-control" placeholder="3">
    		</div>

    		<div class="col">
				<button type="button" onclick="delmixestoque(${idbr})" class="btn btn-danger"><i class="fas fa-trash-alt"></i></button>
			</div>

  		</div><br id="br_t_${idbr}">`);
    }


    $(document).on("change","input[name=inlineRadioOptions]" , function(e){
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                type: "editmodemix",
                mode: e.currentTarget.value
            }
        });
    });


    function delmixestoque(key){
        $(`#${key}`).remove();
        $(`#br_t_${key}`).remove();
        $.ajax({
            url: "api.php",
            type: "POST",
            data: {
                type: "delmixestoque",
                key:key
            },
            success:(data)=>{
                msgs(`${data['message']}` , "success" , "green");
            },error:(e)=>{
                msgs(`${e['responseJSON']['message']}`);
            }
        });

    }

</script>

<script type="text/javascript">

    function mixtabela(){
        $(".container").fadeOut();
        $(".onloadclass").fadeIn(0);
        stop();
        $(".container").fadeIn(100);

        $("#content").html(`<br><br><div class="content"><div class="row" ><div class="card col-11 mx-auto"><div class="card-body"><h5 class="card-title">Adiciona mix's</h5><h6 class="card-subtitle mb-2 text-muted"></h6><br><div class="mb-3"><label for="valormixcartoes" class="form-label">Valor do mix</label><input type="tel" class="form-control" onkeyup='numberformat()' id="valormixcartoes" placeholder="55" ></div><div class="mb-3"><label for="textarea" class="form-label">Lista de cartões:</label><textarea class="form-control" id="textareamixcaroes" rows="3" placeholder="5447315702284672|07|27|048" ></textarea></div><button type="button" class="btn btn-success" onclick="salvamixcartoes()" id="salva">Salva</button>&nbsp;&nbsp;<button type="button" class="btn btn-danger" onclick="(function() {window.location.reload();})();">Volta</button></div></div></div></div>`);
    }

    function salvamixcartoes() {
        var lista = $("#textareamixcaroes").val().split("\n");
        let array = new Array();
        var valor = $("#valormixcartoes").val();
        lista.forEach(function(value , index){
            if (value){
                array.push(value)
            }
        });

        if (array.length <= 0 ){
            msgs("lista nao pode ser vazia !")
            return;
        }

        if (valor == "" || valor == NaN || valor == undefined){
            msgs("valor do mix nao pode ser vazio");
            return;
        }

        msgs("aguarde !" , "info" , "#d9670b");
        $("#salva").attr("disabled" , true);
        $("#volta").attr("disabled" , true);

        $.ajax({
            "url": "api.php",
            "type": "POST",
            "data":{
                "type": "addmix",
                "mixqnt": array.length,
                "mix": array.join("\n"),
                "valor": valor
            },success:function(data){
                // console.log(data);
                msgs("mix salvo !" , "success" , "green");
                $("#textarea").val('');
                $("#valormix").val('');
                $("#salva").attr("disabled" , null);
                $("#volta").attr("disabled" , null);

            },error:function(er){
                $("#salva").attr("disabled" , null);
                $("#volta").attr("disabled" , null);
                msgs(er['responseJSON']['message'] , "Erro:");
            }

        });
    }
</script>
<script type="text/javascript">

    function numberformat(){
        var v = $("#valormixcartoes").val();
        var d  = v.replace(/\D/ , ``);
        $("#valormix").val(d);
    }

</script>
</html>
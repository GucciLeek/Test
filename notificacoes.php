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
if ($modulos[$id]['notificacoes'] != true){
	header('Location: ./');
	die();
}

$msgde = json_decode(file_get_contents("./mensagem.json") , true);
$msuser = json_decode(file_get_contents("../system/messages.json") , true);
include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot');

?>

<!DOCTYPE html>
<html>
<head>
	<title>mensagem</title>

	<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
	<script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<input type="hidden" id="profildddd" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="staticBackdropLabel">Modal title</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modal-body">
        ...
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" onclick="salva()" id ="salva" class="btn btn-primary">salva</button>
      </div>
    </div>
  </div>
</div>

<div class="container">
		<div id="msgs" style=" position: fixed; z-index: 999; right: 10px;"></div>
		
	 	<div class="row ">
	 		<h5 class="card-title">Mensagens</h5>
	 		<hr>
		</div>

		<div class="row" id="content">
			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Informações</h5>
                        <hr>
						<p class="card-text">As notificações são uma forma de divulgação</p>
						<p class="card-text">As mensagem seram enviadas para seu grupo ou canal</p>
						<p class="card-text">Esta messagem são destinadas para usuarios comuns!</p>
						<p class="card-text text-warning">atenção no uso de canais use o @ dele como chat_id !</p>
                        <p class="card-text text-warning">O bot dever ser um admin do canal/grupo !</p>
					</div>
				</div>
			</div>
			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<form id="form">
							<h5 class="card-title">Chat</h5>
                            <hr>
							<input type="hidden" name="type" value="chatnotify">
							<input type="text" class="form-control" name="chatid" placeholder="chat_id" value="<?php echo $conf['notify']?>">
                            <p class="card-text text-warning">informe o id do grupo ou o @ do canal</p>
                            <p class="card-text text-danger">Lembre-se de add o bot como admin !</p>
                            <br>
							<button type="button" onclick="salva()" class="btn btn-success">salva</button>
                            <button type="button" onclick="(function (){ window.location.href = './index.php'})();" class="btn btn-danger"><i title="Volta" style="font-size: 18px;" class="fa-solid fa-arrow-left"></i></button>
						</form>
					</div>
				</div>
			</div>

			<!-- =================================================================================== -->

			<br>

			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Novo gift resgatado</h5>
						<p class="card-text">
							<?php 
								echo ($msuser['newgiftnoti']) ? $msuser['newgiftnoti']['msg']: $msgde['newgiftnoti']['msg'];
							?></p>
						<!-- <i class="card-text">cc's em estoque: ${total}</i><br><br> -->
<!--						<a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="newgift()" class="btn btn-primary">Edita</a>-->
                        <a class="btn btn-success" href="./neweditor.php?role=newgiftnoti"><i class="far fa-edit"></i></a>
                    </div>
				</div>
			</div>

			<!-- =================================================================================== -->
			<br>

			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Novo cartão vendido</h5>
						<p class="card-text">
							<?php 
								echo ($msuser['newcardvendido']) ? $msuser['newcardvendido']['msg']: $msgde['newcardvendido']['msg'];
							?></p>
                            <a class="btn btn-success" href="./neweditor.php?role=newcardvendido"><i class="far fa-edit"></i></a>
                        <!--						<a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="card()" class="btn btn-primary">Edita</a>-->
					</div>
				</div>
			</div>

			<!-- =================================================================================== -->
			<br>

			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Nova recarga feita ( pix )</h5>
						<p class="card-text">
							<?php 
								echo ($msuser['newpixnoti']) ? $msuser['newpixnoti']['msg']: $msgde['newpixnoti']['msg'];
							?></p>
						<!-- <i class="card-text">cc's em estoque: ${total}</i><br><br> -->
<!--						<a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="pix()" class="btn btn-primary">Edita</a>-->
                        <a class="btn btn-success" href="./neweditor.php?role=newpixnoti"><i class="far fa-edit"></i></a>
                    </div>
				</div>
			</div>

			<!-- =================================================================================== -->
			<br>
			
						<!-- =================================================================================== -->
			<br>

			<div class="col-sm-6" style="margin-bottom: 10px;">
				<div class="card">
					<div class="card-body">
						<h5 class="card-title">Mix vendido</h5>
						<p class="card-text">
							<?php 
								echo ($msuser['mixvendido']) ? $msuser['mixvendido']['msg']: $msgde['mixvendido']['msg'];
							?></p>
						<!-- <i class="card-text">cc's em estoque: ${total}</i><br><br> -->
<!--						<a data-bs-toggle="modal" data-bs-target="#staticBackdrop" onclick="mixvendido()" class="btn btn-primary">Edita</a>-->
                        <a class="btn btn-success" href="./neweditor.php?role=mixvendido"><i class="far fa-edit"></i></a>

                    </div>
				</div>
			</div>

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


	function card(){
		$.ajax({
			url: "api.php",
			type: "POST",
			data:{
				type: "getmsgnew",
				opt: 'newcardvendido'
			},success:function(data){
                data = JSON.parse(data)
				var msg = data['msg'];
				$("#staticBackdropLabel").html("Edita mensagem de novo cartão vendido");
                $("#modal-body").html(`
                <form id="form">
                    <div class="row">
                        <input type = "hidden" name ="type" id="gravamsg" value='gravamsg'>
                        <input type = "hidden" name ="opt" id="opt" value="newcardvendido">
                        <div class="col-6">
                            {nome} - será substituído pelo nome do usuário<br>
                            {id} - será substituído pelo id do usuário<br>
                            {valor} - será substituído pelo valor do cartao<br>
                            {data} - será substituída pela data atual<br>
                            {nivel} - será substituído pelo nivel do cartao<br>
                            {ban} - será substituído pela bandeira do cartao<br><br>
                        </div>
                        <div class="col-6">
                        <b>formatação:</b><br>
                            &nbsp;&nbsp;&nbsp;*texto* - texto ficara em negrito<br>
                            &nbsp;&nbsp;&nbsp;_texto_ - texto ficara em italico<br>
                            &nbsp;&nbsp;&nbsp;´texto´ - texto ficara em monospace<br>
                            &nbsp;&nbsp;&nbsp; <a href='https://core.telegram.org/bots/api#formatting-options'>mas informações</a>

                        </div>
                        <div class="mb-3">
                            <label for="message"  class="form-label">Mensagem:</label>
                            <textarea class="form-control" name="message" id="message" rows="8" style="height: 10em;">${msg}</textarea>
                        </div>
                    </div>
                </form>
                `);
			}
		});
		
	}

	function mixvendido(){
		$.ajax({
			url: "api.php",
			type: "POST",
			data:{
				type: "getmsgnew",
				opt: 'mixvendido'
			},success:function(data){
				 data = JSON.parse(data)
				var msg = data['msg'];
				$("#staticBackdropLabel").html("Edita mensagem de novo gift vendido");
                $("#modal-body").html(`
                    <form id="form">
                        <div class="row">
                        <input type = "hidden" name ="type" id="gravamsg" value='gravamsg'>
                        <input type = "hidden" name ="opt" id="type" value="mixvendido">
                        <div class="col-6">
                            {nome} - será substituído pelo nome do usuário<br>
                            {id} - será substituído pelo id do usuário<br>
                            {valor} - será substituído pelo valor do cartao<br>
                            {data} - será substituída pela data atual<br>
                            {nivel} - será substituído pelo nivel do cartao<br>
                            {ban} - será substituído pela bandeira do cartao<br><br>
                        </div>
                        <div class="col-6">
                            <b>formatação:</b><br>
                            &nbsp;&nbsp;&nbsp;*texto* - texto ficara em negrito<br>
                            &nbsp;&nbsp;&nbsp;_texto_ - texto ficara em italico<br>
                            &nbsp;&nbsp;&nbsp;´texto´ - texto ficara em monospace<br>
                            &nbsp;&nbsp;&nbsp; <a href='https://core.telegram.org/bots/api#formatting-options'>mas informações</a>
                        </div>
                        <div class="mb-3">
                            <label for="message"  class="form-label">Mensagem:</label>
                            <textarea class="form-control" name="message" id="message" rows="8" style="height: 10em;" ">${msg}</textarea>
                        </div>
                        </div>
                    </form>
                `);
			}
		});
		
	}

	function pix(){

		$.ajax({
			url: "api.php",
			type: "POST",
			data:{
				type: "getmsgnew",
				opt: 'newpixnoti'
			},success:function(data){
				 data = JSON.parse(data)
				var msg = data['msg'];
				$("#staticBackdropLabel").html("Edita mensagem de novo pix recebido");
				$("#modal-body").html(`
					<form id="form">
                        <div class="row">
                        <input type = "hidden" name ="type" id="gravamsg" value='gravamsg'>
						<input type = "hidden" name ="opt" id="opt" value="newpixnoti">
						<div class="col-6">
                            {nome} - será substituído pelo nome do usuário<br>
                            {id} - será substituído pelo id do usuário<br>
                            {valor} - será substituído pelo valor do pix<br>
                            {data} - será substituída pela data atual<br>
                        </div>
                        <div class="col-6">
                            <b>formatação:</b><br>
                            &nbsp;&nbsp;&nbsp;*texto* - texto ficara em negrito<br>
                            &nbsp;&nbsp;&nbsp;_texto_ - texto ficara em italico<br>
                            &nbsp;&nbsp;&nbsp;´texto´ - texto ficara em monospace<br>
                            &nbsp;&nbsp;&nbsp; <a href='https://core.telegram.org/bots/api#formatting-options'>mas informações</a>
                        </div>
						<div class="mb-3">
							<label for="message"  class="form-label">Mensagem:</label>
							<textarea class="form-control" name="message" id="message" rows="8" style="height: 10em;">${msg}</textarea>
						</div>
                    </div>
					</form>
				`);
			}});
	}

	function newgift(){

		$.ajax({
			url: "api.php",
			type: "POST",
			data:{
				type: "getmsgnew",
				opt: 'newgiftnoti'
			},success:function(data){
                data = JSON.parse(data)
				var msg = data['msg'];
				$("#staticBackdropLabel").html("Edita mensagem de Novo gift resgatado..");
				$("#modal-body").html(`
					<form id="form">
                    <div class="row">
                        <input type = "hidden" name ="opt" id="opt" value="newgiftnoti">
                        <input type = "hidden" name ="type" id="gravamsg" value='gravamsg'>

                        <div class="col-6 mb-3">
                            <p class="card-text">{nome} - será substituído pelo nome do usuário</p>
                            <p class="card-text">{id} - será substituído pelo id do usuário</p>
                            <p class="card-text">{valor} - será substituído pelo valor do gift</p>
                            <p class="card-text">{gift} - será substituída pelo codigo ofuscado!</p>
                            <p class="card-text">{data} - será substituída pela data atual</p>
                        </div>
                        <div class="col-6 mb-3">
                            <b>formatação:</b><br>
                            &nbsp;&nbsp;&nbsp;*texto* - texto ficara em negrito<br>
                            &nbsp;&nbsp;&nbsp;_texto_ - texto ficara em italico<br>
                            &nbsp;&nbsp;&nbsp;´texto´ - texto ficara em monospace<br>
                            &nbsp;&nbsp;&nbsp; <a href='https://core.telegram.org/bots/api#formatting-options'>mas informações</a>
                        </div>
                        <div class="mb-3">
                            <label for="message"  class="form-label">Mensagem:</label>
                            <textarea class="form-control" name="message" id="message" rows="8" style="height: 10em;">${msg}</textarea>
                        </div>
                    </div>
					</form>
				`);
			}});

		
	}

	function salva(){
		$.ajax({
			url: "api.php",
			type: "POST",
			data: $("#form").serialize(),
			success:(data)=>{
				setTimeout(()=>{ window.location.reload()} , 1000);
				msgs(`${data['message']}` , "success" , "green");
			},error:(e)=>{
				$("#profildddd").click();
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

		$("#msgs").fadeIn(0);	

		var html = `
				<div  id = '${id}'style="display: inline; padding: 10px;margin-top: 10px; border-radius: 10px 0px 0px 10px; padding: 10px;background: ${cor};color: white; float: right; border-bottom: 1px solid black;">
					<b >${title.toUpperCase()}</b></br>
					<span style="float:right;">${msg}</span>
				</div><br id="${idbr}">`;

		$('#msgs').prepend(html);
		$(`#${id}`).fadeOut(5500,function(){
		document.getElementById(`${id}`).remove()
		document.getElementById(`${idbr}`).remove()
		}) 

	}

</script>

</html>
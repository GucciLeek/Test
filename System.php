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
    header("Location: ../index.php");
    die;

}

if (!empty($_SESSION['time'])){
    if ($_SESSION['time'] < time()){

        session_destroy();
        header('Location: ../');
        die();
    }
}

if (!$_SESSION['superadmin']){
    header("Location: ../index.php");
    die;
}

include dirname(__DIR__).'/fun.php';
$conf = openConf('confbot');

?>


<!DOCTYPE html>
<html>
<head>
    <title>System bot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body onload="stop()">

<div class="onloadclass">
    <center>
        <div class="lds-dual-ring"></div>
    </center>
</div>

<div class="container display" style="display: none">
    <div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>
    <div class="row">
        <input type="hidden" id="modalopen"  data-bs-toggle="modal" data-bs-target="#modalpreco">
        <form id="form">
            <div class="card col-12 mx-auto" >
                <div class="card-header">
                    <h4 class="card-text">Configurações do bot</h4>
                </div>
                <hr>
                <input type="hidden" name="type" value="editconfbot">
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-12 col-md-6 col-lg-6">
                            <div class="mb-3">
                                <label for="username" class="form-label"><strong>Seu @ do telegram:</strong></label>
                                <input type="text" name="userDono" value="<?php echo $conf['userDono'];?>" class="form-control" id="username" placeholder="terrordelas">
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-6 col-lg-6">
                            <div class="mb-3">
                                <label for="IdTelegram" class="form-label"><strong>Seu id do telegram:</strong></label>
                                <input type="text" name="idtelegram" class="form-control" name="IdTelegram" id="IdTelegram" value="<?php echo $conf['id'];?>" placeholder="027645235" >
                                <small class="form-text text-muted">envie /chat no bot para sabe qual e o seu !</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-12 col-md-6 col-lg-6">
                            <div class="mb-3">
                                <label for="IdTelegram" class="form-label"><strong>Token do bot:</strong></label>
                                <input type="text" class="form-control" name="token" value="<?php echo $conf['token']?>" id="token" placeholder="1764948745:AAFCaCx5lLQbdAYD-0qj5Tm6uThcYN6SRSc">
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-6 col-lg-6">
                            <div class="mb-3">
                                <label for="IdTelegram" class="form-label"><strong>Link grupo de clientes:</strong></label>
                                <input type="text" class="form-control" name="LinkOfClientes" value="<?php echo $conf['LinkOfClientes']?>" id="LinkOfClientes" placeholder="t.me/terrordelasClientes">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="row">
                                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                                    <div class="card btncheck" style="">
                                        <div class="form-check form-switch" >
                                            <label class="form-check-label"  for="checkedbot">Bot em Manutencao:</label>
                                            <input class="form-check-input" type="checkbox" name="manutencao" id="checkedbot" <?php echo ($conf['manutencao']== true) ? "checked" : "null" ?>>
                                            <span id="spanbot">
												<?php
                                                if ($conf['manutencao'] == true){
                                                    echo '<span class="btnsuccess">Sim</span>';
                                                }else{
                                                    echo '<span class="btndanger">Não</span>';
                                                }
                                                ?>
											</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                                    <div class="card btncheck">
                                        <div class="form-check form-switch">
                                            <label class="form-check-label" for="notvenda">Receber notificações  de vendas:</label>
                                            <input class="form-check-input" name="vendas" type="checkbox" id="notvenda" <?php echo ($conf['vendas']== true) ? "checked" : "null" ?>>
                                            <span id="spanvendas">
													<?php
                                                    if ($conf['vendas'] == true){
                                                        echo '<span class="btnsuccess">Sim</span>';
                                                    }else{
                                                        echo '<span class="btndanger">Não</span>';
                                                    }
                                                    ?>
											</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                                    <div class="card btncheck">
                                        <div class="form-check form-switch">
                                            <label class="form-check-label" for="gifts">Receber notificações regastes de gifts:</label>
                                            <input class="form-check-input" name="gifts" type="checkbox" id="gifts" <?php echo ($conf['gifts']== true) ? "checked" : "null" ?>>
                                            <span id="spangifts">
											<?php
                                            if ($conf['gifts'] == true){
                                                echo '<span class="btnsuccess">Sim</span>';
                                            }else{
                                                echo '<span class="btndanger">Não</span>';
                                            }
                                            ?>
										</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                                    <div class="card btncheck">
                                        <div class="form-check form-switch">
                                            <label class="form-check-label" for="checkorder">testa no ato da compra ?:</label>
                                            <input class="form-check-input" name="checkorder" type="checkbox" id="checkorder" <?php echo ($conf['checkorder'] == true ) ? "checked" : "null" ?>>
                                            <span id="spancheckorder">
											<?php
                                            if ($conf['checkorder'] == true){
                                                echo '<span class="btnsuccess">Sim</span>';
                                            }else{
                                                echo '<span class="btndanger">Não</span>';
                                            }
                                            ?>
										</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card btncheck">
                                <div class="form-check form-switch">
                                    <label class="form-check-label" for="pixauto">pix automatico ativo ?:</label>
                                    <input class="form-check-input" name="pixauto" type="checkbox" id="pixauto" <?php echo ($conf['pixauto'] == true ) ? "checked" : "null" ?>>
                                    <span id="pixautosapn">
									<?php
                                        if ($conf['pixauto'] == true){
                                            echo '<span class="btnsuccess">Sim</span>';
                                        }else{
                                            echo '<span class="btndanger">Não</span>';
                                        }
                                    ?>
									</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <br>
                    <h6><strong>CHATS DE NOTIFICAÇÕES ( Administração ):</strong></h6>
                    <div class="col-md-4" >
							<span id="chatsid">
							<?php
                            $chats = [];
                            $chatsc = array_filter(($conf['chats'])? $conf['chats']:[]);
                            if (sizeof($chatsc) > 0){
                                $chats = $conf['chats'];
                            }else{
                                if (!empty($conf['id'])){
                                    $chats[] = $conf['id'];
                                }
                            }
                            foreach ($chats as $key => $value) {
                                $rnd = rand(0000,9999);
                                echo '<div class="row" style="margin-bottom: 10px;">
											<div class="col-8">
												<input type="text" class="form-control" id="chats" name="chatid_'.$rnd.'" aria-describedby="" placeholder="-1008237253453" value="'.$value.'">
											</div>
											<div class="col-2">
												<span class="btn btn-danger" onclick="dellchatid(`'.$value.'`)"><i class="fas fa-trash-alt"></i></span>
											</div>
									</div>';
                            }
                            ?>
							</span>
                        <span id ="chat" style="border: none; cursor: pointer; background-color: rgb(25 135 84); border-radius: 5px;  color:white; padding: 3px; padding-left: 10px; padding-right: 10px; padding-top: 5px; padding-bottom: 5px;"><i class="fa-solid fa-circle-plus"></i> CHAT</span>
                    </div>

                    <br>
                    <button type="button" onclick="(()=>{
					window.location.href='./';
				})()" class="btn btn-danger" id="volta">Volta <i class="fa-solid fa-circle-xmark"></i></button>
                    <button type="submit" class="btn btn-success" id="salva">Salva <i class="fa-solid fa-circle-check"></i></button>

                </div>
            </div>
            <br>
        </form>
    </div>
</div>
<!-- Modal -->
<div class="modal fade" id="modalpreco" tabindex="-1" aria-labelledby="modalprecoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalprecoLabel">Modal title</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalcopobody">

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">fecha</button>
                <button type="button" class="btn btn-primary" id="submit" >Salva</button>
            </div>
        </div>
    </div>
</div>

</body>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/ee646fa5d3.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>
<script type="text/javascript">

    $('.container').fadeOut(0);

    function stop(){
        window.scrollTo(0 , 0);
        setTimeout(function(){
            $(".onloadclass").fadeOut("slow");
            $(".display").css("display" , "block");

        }, 500);


    }

    $("#chat").click(()=>{
        var x = Math.floor((Math.random() * 10000) + 1);

        $("#chatsid").append(`<div class="row" style="margin-bottom:10px;">
				<div class="col-8">
					<input type="text" class="form-control" id="chats" name="chatid_${x}" aria-describedby="" placeholder="-1008237253453">
				</div>
			</div>`);
    });

    $("#form").on('change', "#checkedbot", function() {
        if ($('#checkedbot').is(":checked") == true){
            $("#spanbot").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#spanbot").html(`<span class="btndanger">Não</span>`);
            salvaBruto();
        }
    });

    $("#form").on('change', "#notvenda", function() {
        if ($('#notvenda').is(":checked") == true){
            $("#spanvendas").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#spanvendas").html(`<span class="btndanger">Não</span>`);
            salvaBruto();
        }
    });

    $("#form").on('change', "#gifts", function() {
        if ($('#gifts').is(":checked") == true){
            $("#spangifts").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#spangifts").html(`<span class="btndanger">Não</span>`);
            salvaBruto();
        }
    });


    $("#form").on('change', "#pixauto", function() {
        if ($('#pixauto').is(":checked") == true){
            $("#pixautosapn").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#pixautosapn").html(`<span class="btndanger">Não</span>`);
            salvaBruto();
        }
    });


    $("#form").on('change', "#reembolso", function() {
        if ($('#reembolso').is(":checked") == true){
            $("#spanreembolso").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#spanreembolso").html(`H`);
            salvaBruto();
        }
    });

    $("#form").on('change', "#checkorder", function() {
        if ($('#checkorder').is(":checked") == true){
            $("#spancheckorder").html(`<span class="btnsuccess">Sim</span>`);
            salvaBruto();
        }else{
            $("#spancheckorder").html(`<span class="btndanger">Não</span>`);
            salvaBruto();
        }
    });


    $("#form").submit((event)=>{
        event.preventDefault();

        $.ajax({

            "url": "api.php",
            "type": "POST" ,
            "data": $("#form").serialize(),
            success:function(s){
                setTimeout(()=>{
                    window.location.reload();
                },2000);

                msgs("configuração editada !" , "success" , "green");

            },error:function(e){
                console.log(e)
            }
        });
    });



    function salvaBruto(){
        $.ajax({
            "url": "api.php",
            "type": "POST" ,
            "data": $("#form").serialize(),
            success:function(s){

                msgs("configuração editada !" , "success" , "green");

            },error:function(e){
                console.log(e)
            }
        });
    }

    function dellchatid(chatid) {
        $.ajax({
            "url": "api.php",
            "type": "POST" ,
            "data": {
                'type': 'dellchatid',
                'chatid': chatid
            },
            success:function(s){
                msgs("chatid foi deletado !" , "success" , "green");
                setTimeout(function() {
                    window.location.reload();
                } , 2500);
            },error:function(e){
                console.log(e)
            }
        });
    }

</script>
</html>
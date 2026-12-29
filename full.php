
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

 $modulos = json_decode(file_get_contents("../../system/modulos.json") , true);
 $id = $_SESSION['id'];
 if ($modulos[$id]['addcc'] != true){
     header('Location: ../../');
     die();
 }
include '../../fun.php';
createDbDies();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Adiciona cartões</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link rel="stylesheet" href="../style.css">
</head>

<style type="text/css">
    #content{
        margin: 10px;
    }
    #textarea{
        height: 20em;
        color: #6c7293 !important;
    }

    #textarea:disabled{
        background-color: transparent;
        cursor: not-allowed;
        color: #3a4155;
    }
    #carregadas{
        padding-left: 4px;
        padding-right: 4.1px;
        background-color: #11e6ed;
        border-radius: 3px;
        color: white;
    }

    #Aprovadas{
        padding-left: 4px;
        padding-right: 4.1px;
        background-color: #31c431;
        border-radius: 3px;
        color: white;
    }

    #Reprovadas{
        padding-left: 4px;
        padding-right: 4.1px;
        background-color: #d61f15;
        border-radius: 3px;
        color: white;
    }

    #Testadas{
        padding-left: 4px;
        padding-right: 4.1px;
        background-color: #d67215;
        border-radius: 3px;
        color: white;
    }

    .msgs {
        /*background-color: red;*/
        padding: 2px;
        margin: 10px;

    }

    .up:hover{
    }

    #copiar{
        top: 46px;
        position: absolute;
        right:5px;
    }

    #deleteapr{
        top: 46px;
        position: absolute;
        right:51px;
    }

    #deleterepr{
        top: 46px;
        position: absolute;
        right:5px;
    }

    #deleteerros{
        top: 46px;
        position: absolute;
        right:5px;
    }

    .nav-link{
        color: #d3fbff;
    }

    #myTab .active{
        background-color: #191c24;
        color: #d3fbff;
        border-bottom: 1px solid transparent;
    }

    .up{
        margin-bottom: 8px;
    }

</style>
<body class="body">
<div id="msgs" style=" position: fixed; z-index: 999; right: 10px;"></div>
<div class="onloadclass">
    <center>
        <div class="lds-dual-ring">
    </center>
</div>
<br>
<br>
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Modal title</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                ...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary">Save changes</button>
            </div>
        </div>
    </div>
</div>

<div class="content" style="display: none;">
    <div class="container-fluid" >
        <div class="row">
            <div class="col-lg-6 col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">STORE BOT - full </h5>
                    </div>
                    <div class="card-body">
                        <textarea class="form-control" id="textarea" placeholder="Format xxxxx |xx|xxxx|xxx nome cpf" id="floatingTextarea"></textarea>
                    </div>
                </div>
                <br>
            </div>
            <div class="col-lg-6 col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Informações</h5>
                    </div>
                    <div class="card-body">
                        &nbsp;<span class="card-text"><i class="fas fa-tasks"></i>&nbsp;Carregadas:</span> <span id = "carregadas">0</span>&nbsp;<br>
                        &nbsp;<span class="card-text"><i class="fas fa-check"></i>&nbsp;cc's adicionadas:</span> <span id = "Aprovadas">0</span><br>
                        &nbsp;<span class="card-text"><i class="fas fa-times"></i>&nbsp;cc's nao add:</span> <span id = "Reprovadas" >0</span><br>
                        &nbsp;<span class="card-text"><i class="fas fa-spinner"></i>&nbsp;enviadas:</span> <span id = "Testadas" >0</span>

                        <div class="form-check" style="margin-top: 5px;">
                            <input class="form-check-input" type="checkbox" value="" checked id="verificaadd">
                            <label class="form-check-label" for="verificaadd">
                                Verificador se ja foi adicionado ?
                            </label>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" checked value="" id="verificavendido">
                            <label class="form-check-label" for="verificavendido">
                                Verificador se ja foi vendido ?
                            </label>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" checked value="" id="verifydie">
                            <label class="form-check-label" for="verifydie">
                                Verificador se ja foi testada e esta na db de dies ?
                            </label>
                        </div>
                        <hr>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" checked value="" id="addname">
                            <label class="form-check-label" for="addname">
                                Adiciona com nome ?
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" checked value="" id="addcpf">
                            <label class="form-check-label" for="addcpf">
                                adiciona com cpf ?
                            </label>
                        </div>



                        <button type="button" id ="btninicia" class="btn btn-success">Inicia&nbsp;<i class="fas fa-rocket"></i></button>&nbsp;
                        <button type="button" id='btnpara' class="btn btn-danger">Para&nbsp;<i class="fas fa-ban"></i></button>&nbsp;
                        <button type="button" class="btn btn-primary" id="btnlimpa" onclick="limpalista()">Limpa&nbsp;<i class="fas fa-trash-alt"></i></button>&nbsp;
                        <button type="button" onclick="(()=>{window.location.href= '../';})()" class="btn btn-danger">Volta</button>

                    </div>
                </div>
            </div>
        </div>
        <br>
        <div class="card" >

            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#home" type="button" role="tab" aria-controls="home" aria-selected="true">cc's adicionadas</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab" aria-controls="profile" aria-selected="false">cc's nao adicionadas</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="errorsDiv-tab" data-bs-toggle="tab" data-bs-target="#errorsDiv" type="button" role="tab" aria-controls="errorsDiv" aria-selected="false">Erros</button>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                <div class="tab-pane fade show active" id="home" role="tabpanel" aria-labelledby="home-tab">

                    <button type="button" id="copiar" class="btn btn-primary" data-clipboard-target="#aprovadas_l"><i class="fas fa-copy"></i></button>

                    <button type="button" id="deleteapr" class="btn btn-danger"><i class="fas fa-trash-alt"></i></button>
                    <div id="aprovadas_l" class="msgs"><br></div>
                </div>
                <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="profile-tab">

                    <button type="button" id="deleterepr" class="btn btn-danger"><i class="fas fa-trash-alt"></i></button>
                    <div id="reprovadas_l" class="msgs"><br></div>
                </div>
                <div class="tab-pane fade" id="errorsDiv" role="tabpanel" aria-labelledby="contact-tab">
                    <div id="errors_l" class="msgs"><br></div>
                </div>
            </div>
        </div>
    </div>
</div>
<br><br>

</body>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/4b324138d1.js" ></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.0/clipboard.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>



<script type="text/javascript" src="../js/script.js"></script>
<script type="text/javascript">

    setTimeout(function(){
        $(".onloadclass").fadeOut("slow");
        $(".content").attr('style' , '');
    } , 2500);


    function limpalista(){
        // console.log("lista limpa !");
        $('#textarea').val('');
        msgs("Lista Limpa !", "info" , '#04879c');
    }

    $("#copiar").click(function(){
        msgs("cc's copiadas !", "info" , 'green');
    });

    $("#deleteapr").click(function(){

        $("#aprovadas_l").html('<br>');
        msgs("cc's limpas !", "info" , '#04879c');
    });

    $("#deleterepr").click(function(){

        $("#reprovadas_l").html('<br>');
        msgs("cc's limpas !", "info" , '#04879c');
    });

    $("#deleteerros").click(function(){

        $("#errors_l").html('<br>');
        msgs("logs limpos !", "info" , '#04879c');
    });



    new ClipboardJS('#copiar');

    $("#btnpara").attr("disabled",true);

    function filtrar() {

        var lista = [];
        var linha = $("#textarea").val().split("\n");
        linha = linha.filter( function( item, index, inputArray ) {
            return inputArray.indexOf(item) == index;
        });

        linha.forEach(function (linha) {

            if (!linha) {

            }else{
                lista.push(linha);
            }

        });

        $("#textarea").val("");
        lista.forEach(function (linha) {
            $("#textarea").val($("#textarea").val() + linha + "\r\n")
        });

    }

    function contar_conteudo() {
        var linha = $("#textarea").val().split("\n");
        return linha.length;
    }

    function remover_linha() {
        var linha = $("#textarea").val().split('\n');
        linha.splice(0, 1);
        $("#textarea").val(linha.join("\n"));
    }

    function check(){

        if(!iniciar) {
            return false;
        }

        filtrar();
        $("#btninicia").attr("disabled",true);
        $("#btninicia").html('iniciador&nbsp;<i class="fas fa-rocket"></i>');
        $("#btnpara").html('Parar&nbsp;<i class="fas fa-ban"></i>');
        $("#textarea").attr("disabled",true);
        $("#btnpara").attr("disabled",null);
        $("#btnlimpa").attr("disabled", true);
        $("#carregadas").html(contar_conteudo() -1 );
        $("#Testadas").html(0);
        $("#Aprovadas").html(0);
        $("#Reprovadas").html(0);
        $("#errors").html(0);
        $('#errors_l').html('<br>');
        $('#reprovadas_l').html('<br>');

        var apr = 0;
        var rpr = 0;
        var errorrr = 0;
        var tes = 0;
        var tol = contar_conteudo() - 1;

        var verificaadd = $("#verificaadd").is(':checked');
        var verificavendido = $("#verificavendido").is(':checked');
        var verifydie = $("#verifydie").is(':checked');

        var linha = $("#textarea").val().split("\n");
        linha.forEach(function (linha, index) {
            var setTime = setTimeout(function(){
                if (linha == ''){
                    return;
                }
                if(!iniciar) {
                    return false;
                }
                var ajax = $.ajax({
                    url: "api2.php",
                    type: "GET",
                    data: {
                        lista: linha,
                        verificaadd: verificaadd,
                        verificavendido: verificavendido,
                        verifydie: verifydie,
                        addname: $("#addname").is(':checked'),
                        addcpf: $("#addcpf").is(':checked')
                    },
                    async: true,
                    success: function (data) {
                        json = JSON.parse(data)
                        tes ++;
                        if(json['code'] == 0) {
                            apr++;
                            $("#Aprovadas").text(apr);
                            $("#aprovadas_l").append("<div class='up'>" + json['message'] + "</div><br>");
                            // success('+1 adicionada','Success',"green");

                        }else if(json['code'] == 1) {
                            rpr++;
                            $("#Reprovadas").text(rpr);
                            $("#reprovadas_l").append("<span class='up'>" + json['message'] + "</span><br>");

                        }else if(json['code'] == 2) {
                            rpr++;
                            $("#Reprovadas").text(rpr);
                            $("#errors_l").append("<span class='up'>" + json['message'] + "</span><br>");

                        }

                        remover_linha();
                        $("#Testadas").html(tes);

                        if($("#textarea").val().split('\n') == ''){
                            $("#btnpara").click();
                            return;
                        }

                        if ($("#carregadas").html() === $("#Testadas").html()){
                            $("#btnpara").click();
                            return;
                        }

                    }
                });

                $("#btnpara").click(function(){

                    clearTimeout(setTime)
                    ajax.abort();
                    $("#textarea").removeAttr("disabled");
                    $("#btnlimpa").removeAttr("disabled");
                    $("#btninicia").removeAttr("disabled");
                    $("#btninicia").html("Inicia&nbsp;<i class='fas fa-rocket'></i>");
                    $("#parar").html('Para&nbsp;<i class="fas fa-ban"></i>');
                    $("#btnpara").attr("disabled",true);
                    iniciar = false;
                });

            } , 100 * index );
        });

    }

    $("#btnpara").click(function(){
        setTimeout(function(){
            window.scrollTo( 0, 0 );
            msgs("processo parado !" , "info" , "red");
        } , 1000);
    });

    $("#btninicia").click(function (){
        iniciar = true;
        check();
    });


</script>
</html>
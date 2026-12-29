

<!DOCTYPE html>
<html>
<head>
    <title>Painel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<style type="text/css">
    .content{
        /*margin: 10%;*/
        /*margin-top: 5%;*/
        margin-left: 25%;
        width: 50%;
    }

    @media screen and (max-width: 992px) {
        .content{

            margin-left: 15%;
            width: 70%;
            padding: 10px;
            font-size: 29px;
        }
    }

    /* On screens that are 600px wide or less, the background color is olive */
    @media screen and (max-width: 600px) {
        .content{

            margin-left: 0px;
            width: 100%;
        }
        #formauth{
            font-size: 30px;
        }

    }


</style>

<style type="text/css">

    .onloadclass{
        position:absolute;
        z-index: 999;
        background-color: black;
        width: 100vw;
        height: 100vh;
        display: flex;
        flex-direction: row;
        justify-content: center;
        align-items: center;
    }

    .lds-dual-ring {
        /*display: inline-block;*/
        display: flex;
        flex-direction: row;
        justify-content: center;
        align-items: center;
    }
    .lds-dual-ring:after {
        content: " ";
        display: block;
        width: 64px;
        height: 64px;
        margin: 8px;
        border-radius: 50%;
        border: 6px solid #fff;
        border-color: #d3fbff transparent #d3fbff transparent;
        animation: lds-dual-ring 1.2s linear infinite;
    }
    @keyframes lds-dual-ring {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }

</style>
<body >

<div class="onloadclass">
    <center>
        <div class="lds-dual-ring">
    </center>
</div>

</div>
<div id="msgs" style=" position: absolute; padding: 10px; z-index: 99999; right: 10px;"></div>
<br><br><br>
<div class="content">
    <div class="card">
        <h3 class="card-header">Log-in</h3>
        <hr>
        <div class="card-body">
            <form id="formauth">
                <br>
                <input type="hidden" name="type" id="type" value="login">

                <div class="input-group flex-nowrap">
                    <span class="input-group-text" id="addon-wrapping"><i class="fas fa-user"></i></i></span>
                    <input type="text" class="form-control" name="user" placeholder="user" aria-label="user" aria-describedby="addon-wrapping" required="">
                </div>
                <br>
                <div class="input-group flex-nowrap">
                    <span class="input-group-text" id="addon-wrapping"><i class="fas fa-key"></i></span>
                    <input type="text" class="form-control" name="senha" placeholder="senha" aria-label="senha" aria-describedby="addon-wrapping" required="">
                </div><br>
                <h6><strong>Para criar|alterar a senha mande /senha no bot!</strong></h6><br>
                <button type="submint" id="btnEnv" class="btn btn-primary" onclick="">Login&nbsp;<i class="fas fa-sign-in-alt"></i></button>&nbsp;
            </form>
        </div>
    </div>
</div>


</body>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0-beta3/dist/js/bootstrap.min.js"></script>
<script src="https://kit.fontawesome.com/4b324138d1.js" ></script>
<script src="https://code.jquery.com/jquery-3.6.0.js"></script>
<script type="text/javascript" src="./js/script.js"></script>

<script type="text/javascript">
    setTimeout(function(){
        $(".onloadclass").fadeOut("slow");
    } , 1500);
</script>
</html>
<?php

error_reporting(0);

include dirname( __DIR__).'/fun.php';

$db = getConnection();

//@unlink('../system/buttons.json');

$mensagem = json_decode(file_get_contents("./mensagem.json") , true);
$messageUser = json_decode(file_get_contents("../system/messages.json") , true);

if (!file_exists("../system/buttons.json")){
    $buttons = json_decode(file_get_contents("./buttons.json") , true);
    file_put_contents("../system/buttons.json" , json_encode($buttons , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}
$buttonsDefault = json_decode(file_get_contents("./buttons.json") , true);
$buttons = json_decode(file_get_contents("../system/buttons.json") , true);

//header('content-type: application/json');

foreach ($buttonsDefault as $k => $btn){
    if (empty($buttons[$k])){
        $btn['new'] = true;
        $buttons[$k] = $btn;
    }else{
        $buttons[$k] = $btn;
    }
}

file_put_contents("../system/buttons.json" , json_encode($buttons , JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));

$role = $_GET['role'];

if (empty($role)){
    header('location: ./index.php');
}

$content = !empty($messageUser[$role]) ? $messageUser[$role] : $mensagem[$role];

if (!empty($messageUser[$role])){
    $html = !empty($messageUser[$role]['msg']) ? $messageUser[$role]['msg']: $messageUser[$role];
    $btns_saves = !empty($messageUser[$role]['btns']) ? $messageUser[$role]['btns'] : $mensagem[$role]['btns'];

}else{
    $html = $content['msg'];
    $btns_saves = !empty($content['btns']) ? $content['btns'] : [];

}

$content2 = $mensagem[$role];

$flags =  explode("\n" , $html);
$html = '';
foreach ($flags as $flag){
    $html .= '{
        "type": "paragraph",
        "data":{
            "text": "'.str_replace(['"'] , ["'"] , $flag).'",
        }
    },';
}

?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $role ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=0" />

    <link href="./css/bootstrap.min.css" rel="stylesheet">
    <link href="./css/toastr.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

    <style>
        .elementDrag{
            background-color: #3a4155;
            border-radius: 5px;
            text-align: center;
            padding: 5px;
        }

        .codex-editor__redactor{
            width: 100%;
            overflow: auto;
            height: 200px;
            padding-bottom: 10px !important;
        }
        .ce-inline-toolbar__buttons{
            color: black !important;
        }

        .ce-popover{
            color: black !important;
        }

        .conf{
            margin-top: -33.5px;
            float: right;
            position: relative;
            background-color: green;
            padding: 0.7em 0.7em 9px;
            border-radius: 0 5px 5px 0;
        }

    </style>
</head>
<body>
<div class="container">
    <div id="msgs" style=" position: fixed; padding: 10px; z-index: 999; right: 10px;"></div>
    <div class="row ">
        <h5 class="card-title"><?php echo $content2['title']?></h5>
        <hr>
    </div>
    <div class="row">
        <div class="mb-2 col-md-3 col-lg-3">
            <div class="card">
                <div class="card-header">
                    <h5>Botões</h5>
                </div>
                <div class="card-body" id="buttns" ondrop="drop_remove(event)" ondragover="allowDrop(event)" style="height: 308px;overflow: auto;">
                    <div class="row" >
                        <div class="col-12" id="contentbuttonsMove">
                            <?php
                            foreach ($buttons as $btns){
                                if (!empty($btns['hiddenbtn'])){
                                    continue;
                                }else{
                                    echo '<div class="btnsmove col-12 mb-2" id="'.$btns['role'].'" draggable="true" ondragstart="drag(event)" title="'.$btns['title'].'" data-name="'.$btns['text'].'" data-type="'.$btns['type'].'" data-callback="'.$btns['data'].'"><div class="moved elementDrag">'.$btns['text'].'</div><span title="configure o botão" class="btn btn-sm text-white conf" data-bs-toggle="modal" data-bs-target="#staticBackdrop" data-role="'.$btns['role'].'" style="display: none"><i class="fa-solid fa-gear"></i></span></div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8 col-lg-8">
            <div class="row">
                <div class="col-12" style="margin-bottom: 10px;">
                    <div class="card">
                        <div class="card-header">
                            <h5>Message</h5>
                        </div>
                        <div class="card-body">
                            <div class="editor pickerContainer" id="editor">
                            </div>
                        </div>
                        <div class="card-footer">
                            <button id="save-button" class="btn btn-success">
                                <i class="fa-regular fa-floppy-disk"></i>
                            </button>
                            <button data-bs-toggle="modal" data-bs-target="#staticBackdrop" id="dicas" title="dicas de preenchimento" class="btn btn-info">
                                <i class="fa-solid fa-lightbulb text-white"></i>
                            </button>
                            <button class="btn btn-danger" onclick="(function (){ window.location.href = './message.php'})();">
                                <i title="Volta" class="fa-solid fa-arrow-left"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 mb-1" style="margin-top: 10px;">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12" id="content-btnsdrop"></div>
                                    <div class="col-12">
                                        <div class="col-12 d-flex justify-content-center" ondrop="cratenewdrop(event)" ondragover="allowDrop(event)">
                                            <i class="fas fa-plus-circle"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div id = 'control' class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Dicas de preenchimento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modal-body">
                ...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal" style="width:120px;"><i class="far fa-times-circle"></i>&nbsp;Fechar</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<script src="./js/bundle.min.js"></script>
<script src="./js/edjsHTML.js"></script>
<script src="./js/underline@latest.js"></script>
<script src="./js/popper.min.js"></script>
<script src="./js/bootstrap.min.js"></script>
<script src="./js/fontawesome.js"></script>
<script src="./js/jquery-3.6.0.js"></script>
<script src="./js/editorjs-break-line.js"></script>
<script src="./js/toastr.min.js"></script>
<script src="./js/script.js"></script>
<script src="./js/editorjs.js"></script>
<script src="./js/strikethrough.js"></script>
<script src="./js/bootstrap.bundle.min.js" ></script>
<script src="./js/sweetalert.min.js"></script>
<script src="./js/editorjs-inline-code.js"></script>
<script src="./js/jquery-ui.js"></script>

<script>

    var mouse = $('.btnsmove');
    mouse.on('mouseover' , function (){
        $($(this).children()[1]).css('display' , 'block')
    });

    mouse.on('mouseout' , function (){
        $($(this).children()[1]).css('display' , 'none')
    });

    $('.conf').on('click' , function (){
        $.ajax({
            url: 'api.php',
            type: 'POST',
            data: {
                type: 'getMsgInfoBtn',
                role: $(this).attr('data-role')
            },success:function (data){
                var json = JSON.parse(data);
                console.log(json);
                $('#control').removeClass('modal-lg').addClass('modal-md');
                $('#staticBackdropLabel').html('Alterar informações do botão');

                var a = '';
                if (json['callbacks'] !== undefined){
                    a += `<div class="col"> <div class="form-group"><label for="acao">Acão do botão</label><select class="form-select" id="acao_btn">`;
                    a += '<option>Selecione</option>';
                    for (const index in json['callbacks']) {
                        obj = json['callbacks'][index];
                        a += `<option value="${obj['callback']}">${obj['text']}</option>`;
                    }
                    a += `</select></div></div>`;
                }

                if (json.type == 'url'){
                    a += `<div class="col">
                        <div class="form-group">
                            <label for="btn_url">Url</label>
                            <input type="text" class="form-control" id="btn_url" value="${json.data}">
                        </div>
                    </div>`;
                }

                $('#modal-body').html(`
                   <div class="row">
                       <h6>${json['title']}</h6>
                       <div class="col mb-2">
                             <div class="form-group">
                                <input type="hidden" value="${json.role}" id="role_update">
                                <label for="textobtn">Texto</label>
                                <input type="text" class="form-control" id="textobtn" value="${json['text']}">
                            </div>
                        </div>
                        ${a}
                    </div>
                `);

                $('.modal-footer').html(`
               <button type="button" class="btn btn-sm btn-danger" data-bs-dismiss="modal">
                   <i class="far fa-times-circle"></i>&nbsp;Fechar
                </button>
                <button type="button" class="btn btn-sm btn-success" data-bs-dismiss="modal" onclick="saveBtnConf()">
                   <i class="fa-solid fa-floppy-disk"></i>&nbsp;Salvar
                </button>
               `)
            }
        })
    });

    function saveBtnConf(){
        var btn_acao = $('#acao_btn');
        var text     = $('#textobtn').val();
        var role_update = $('#role_update');
        var btn_update = $(`#${role_update.val()}`);

        if (btn_acao.val() !== ''){
            btn_update.attr('data-callback' , btn_acao.val());
        }
        $.ajax({
            url: 'api.php',
            type:'POST',
            data:{
                type: 'btn_update',
                role: role_update.val(),
                text: text
            }
        });

        $(btn_update.children()[0]).html(text);
        btn_update.attr('data-name' , text);

    }
</script>
<script type="text/javascript">
    toastr.options = {
        "closeButton": true, "debug": false, "newestOnTop": false, "progressBar": true, "positionClass": "toast-top-right", "preventDuplicates": false, "onclick": null, "showDuration": "300", "hideDuration": "1000", "timeOut": "5000", "extendedTimeOut": "1000", "showEasing": "swing", "hideEasing": "linear","showMethod": "fadeIn", "hideMethod": "fadeOut"
    }
    const editor = new EditorJS({
        /**
         * Id of Element that should contain Editor instance
         */
        holder: 'editor',
        tools: {
            raw: RawTool,
            strikethrough: {
                class: Strikethrough,
                shortcut: 'CMD+SHIFT+X',
            },
            underline: {
                class: Underline,
                shortcut: 'CMD+SHIFT+U',
            },
            breakLine: {
                class: BreakLine,
                inlineToolbar: true,
                shortcut: 'CMD+SHIFT+ENTER',
            },
            inlineCode: {
                class: InlineCode,
                shortcut: 'CMD+SHIFT+M',
            }
        },
        placeholder: '',
        data:{
            blocks:[
                <?php echo $html?>
            ]
        }
    });

    const edjsParser  = edjsHTML();
    $('#save-button').on('click' , function (){

        let btns = [];
        var container  = $('#content-btnsdrop');

        for (const child of container.children()) {
            var childs = $(child).children();
            var data = [];
            for (const childElement of childs) {

                var config  = $(childElement);

                data.id = config.id;

                var obj = {
                    'id': config.attr('id'),
                    'role': config.attr('id'),
                    'text': config.attr('data-name')
                };


                if (config.attr('data-type') === 'callback'){
                    if (config.attr('data-callback') == null || config.attr('data-callback') === "" || config.attr('data-callback') === "Selecione"){
                        return toastr["error"](`Você precisa configura o botão ${config.attr('data-name')}`, "Opss")

                    }
                    obj['callback_data'] = config.attr('data-callback');
                }

                if (config.attr('data-type') === 'url'){
                    if (config.attr('data-callback') == null || config.attr('data-callback') === ""){
                        return toastr["error"](`Você precisa configura o botão ${config.attr('data-name')}`, "Opss")

                    }
                    obj['url'] = config.attr('data-callback');
                }
                data.push(obj)
            }
            btns.push(data)
        }

        editor.save().then((outputData) => {
            const html = edjsParser.parse(outputData);
            $.ajax({
                url: 'api.php',
                type: 'POST',
                data: {
                    type: 'gravamsg2',
                    role: '<?php echo $role?>',
                    message: html,
                    btns: btns
                },
                // dataType: 'json',
                success:function (data){
                    // window.location.reload();
                    var result = JSON.parse(data);
                    if (result['code'] === 200){
                        toastr["success"]("Mensagem editada", "Sucesso")
                    }else{
                        // toastr.options['positionClass'] = 'toast-top-full-width';
                        toastr["error"](result['message'], "Erro")
                    }
                }
            });
        })
    });

</script>
<script>
    function allowDrop(ev) {
        ev.preventDefault();
    }

    function checker(ev){
        ev.preventDefault();
    }

    function drag(ev) {
        ev.dataTransfer.setData("id", ev.target.id);
        ev.dataTransfer.effectAllowed = "move";
        console.log(ev)
    }

    function cratenewdrop(ev){
        var drops = $('.areofdrops');
        var lastdrop = $(drops[drops.length -1]);
        var lastid = (lastdrop.attr('data-div-btns-id')) ? lastdrop.attr('data-div-btns-id') :0;
        var newid = parseInt(lastid) + 1;
        var cloned = `<div class="row areofdrops" data-div-btns-id="${newid}" ondrop="drop(event)" ondragover="allowDrop(event)"></div>`;
        var content = $('#content-btnsdrop');
        content.append(cloned);
        $(`div[data-div-btns-id=${newid}]`).append($(`#${ev.dataTransfer.getData('id')}`))
    }

    function drop(ev) {
        ev.preventDefault();
        var id = ev.dataTransfer.getData('id')
        var drop = $(ev.target).parent().parent();
        var src = $(`#${id}`);

        if ($(drop[0].childNodes[0]).hasClass('col-12')){
            drop.append(src)
            src.removeClass('col-12').addClass('col-6')
            for (item of drop[0].childNodes){
                $(item).removeClass('col-12').addClass('col-6')
            }
            return;
        }

        if ($(drop[0].childNodes[0]).hasClass('col-6')){
            drop.append(src)
            src.removeClass('col-12').addClass('col-6')
            for (item of drop[0].childNodes){
                $(item).removeClass('col-6').addClass('col-4')
            }
            return;
        }

        if ($(drop[0].childNodes[0]).hasClass('col-4')){
            drop.append(src)
            src.removeClass('col-12').addClass('col-4')
            for (item of drop[0].childNodes){
                $(item).removeClass('col-4').addClass('col-3')
            }
            return;
        }
        cratenewdrop(ev)

    }

    function drop_remove(ev){
        var id = ev.dataTransfer.getData('id')
        var src = $(`#${id}`);
        src.removeClass('col-12');
        src.removeClass('col-6');
        src.removeClass('col-4');
        src.removeClass('col-3');
        src.addClass('col-12');
        $('#buttns').append(src);
        $( ".sortable" ).sortable();
        verifyColl()
    }

    function verifyColl(){
        var drops = $('.areofdrops');
        for(const drop of drops){
            childs  = $(drop).children();

            if (childs.length === 1){
                col = '12';
            }

            if (childs.length === 2){
                col = '6';
            }

            if (childs.length === 3){
                col = '4';
            }

            if (childs.length === 4){
                col = '3';
            }

            for ( const child of childs){
                var src = $(child)
                src.removeClass('col-12');
                src.removeClass('col-6');
                src.removeClass('col-4');
                src.removeClass('col-3');
                src.addClass(`col-${col}`);
            }

        }
    }

    setTimeout(()=>{
        var btns = JSON.parse(JSON.stringify(<?php echo json_encode($btns_saves)?>));
        for (const btns_user of btns) {

            var drops = $('.areofdrops');
            var lastdrop = $(drops[drops.length -1]);
            var lastid = (lastdrop.attr('data-div-btns-id')) ? lastdrop.attr('data-div-btns-id') : 0;
            var newid = parseInt(lastid) + 1;
            var cloned = `<div class="row areofdrops" data-div-btns-id="${newid}" ondrop="drop(event)" ondragover="allowDrop(event)"></div>`;
            var content = $('#content-btnsdrop');
            content.append(cloned);
            for (const vluw of btns_user) {
                var element = $(`#${vluw.role}`);
                $(`div[data-div-btns-id=${newid}]`).append(element);
                if (vluw.url !== ''){
                    element.attr('data-callback' , vluw.url)
                }
                if (vluw.callback_data !== ''){
                    element.attr('data-callback' , vluw.callback_data)
                }
            }
        }

        verifyColl();
    },500);

    var info_mensagem = JSON.parse(JSON.stringify(<?php echo json_encode($content2)?>));

    $(window).ready(function (){
        setTimeout(()=>{
            if (info_mensagem.useBtns === false){
                $('#buttns').html('<b>mensagem não suporta bottuns</b>');
            }
        } , 200);
    });
    function escape(s) {
        let lookup = {
            '&': "&amp;",
            '"': "&quot;",
            '\'': "&apos;",
            '<': "&lt;",
            '>': "&gt;"
        };
        return s.replace( /[&"'<>]/g, c => lookup[c] );
    }

    $('#dicas').click(function (){
        const opts = info_mensagem.opts;
        const format = info_mensagem.format;
        var opttext = '';
        var formattext = '';

        for (var x in opts) {
            opttext += '<p class="card-text">' + opts[x] +'</p>'
        }

        for (var i in format) {
            formattext += '<p class="card-text">' + escape(format[i].split('-')[0]).replace(/[_]/ig, '-') +' - '+ format[i].split('-')[1] +'</p>'
        }

        $('#modal-body').html(`
        <div class="row d-flex">
            <div class="col-6">
                <b>Opções:</b>
                ${opttext}
            </div>
            <div class="col-6">
                <b>formatação:</b>
                ${formattext}
                <span class="card-text"><a href="https://core.telegram.org/bots/api#html-style" target="_blank">Mais informações</a></span>
            </div>
    </div>
        `);
    });

    function showbtns(){
        var row = 0;
        var show = false;

        for (const btntsHidden of $('#contentbuttonsMove')[0].childNodes) {
            if (row === 9){
                $(btntsHidden).hide();
                $(btntsHidden).attr('data-show', false);
                show = true;
            }else{
                row++;
            }
        }

        if (show === true){
            $('#contentbuttonsMove').append(`<div class="col-12 mb-2" id="showbtns" onclick="hiddenBtns()"><div class="d-flex justify-content-center" style="background-color: #3a4155;border-radius: 5px;text-align: center;padding: 10px;"><i class="fa-solid fa-arrow-down"></i></div></div>`);
        }
    }

    // showbtns();

    function hiddenBtns(){
        $('#showbtns').remove();
        $('#contentbuttonsMove').append(`<div class="col-12 mb-2" id="hiddenbtns" onclick="showbtns()" ><div class="d-flex justify-content-center" style="background-color: #3a4155;border-radius: 5px;text-align: center;padding: 10px;"><i class="fa-solid fa-arrow-up"></i></div></div>`);
        for (const btntsHidden of $('.btnsmove[data-show="false"]')) {
            $(btntsHidden).css('display' , 'block');
        }
    }

</script>
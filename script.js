
function success(msg,title,cor){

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



//login

$("#formauth").submit(function(e){
	e.preventDefault()

	$.ajax({
		url: "./api.php",
		type: "POST",
		data: $(this).serialize(),
		success:function(r){
			setTimeout(()=>{
				window.location.reload();
			} , 2000);
			msgs("Autenticacao realizada" , "success" , "green");
		},error:function(er){
			msgs(er['responseJSON']['message'] , "Erro:");
		}
	});
});


function msgs(msg,title,cor){

	var id = Math.floor(Math.random() * 100);
	var idbr = Math.floor(Math.random() * 100);
	if (title === '' || title === undefined || title === null) {
		title = "Erro";
	}

	if (cor === '' || cor === undefined || cor === null) {
		cor = "red";
	}

	$("#msgs").fadeIn(0);

	var html = `<div  id = '${id}'style="display: inline; padding: 10px;margin-top: 10px;border-radius: 5px;padding: 10px;background: ${cor};color: white; float: right;">
				<b>${title}</b></br>
				<span id="stats">${msg}</span>
			</div><br id="${idbr}">`;

	$('#msgs').prepend(html);
	$(`#${id}`).fadeOut(5500,function(){
		document.getElementById(`${id}`).remove()
		document.getElementById(`${idbr}`).remove()
	})

}

function newfunctionMsg(msg,title,cor , icon , corfundor = '#8b000085'){

	var id = Math.floor(Math.random() * 100);
	var idbr = Math.floor(Math.random() * 100);

	if (!title || title == '' || title == undefined || title == null || title == NaN) {
		title = "Erro";
	}else{
		title = title;
	}
	if (!cor || cor == '' || cor == undefined || cor == null || cor == NaN) {
		cor = "#e40505";
	}else{
		cor =cor;
	}

	if (icon == null){
		icon = '<i class="fa-solid fa-circle-xmark"></i>';
	}

	$(".msgs").fadeIn(0);

	var html = `<div class="row not-${id}" style="width:450px;background-image: linear-gradient(to right,${corfundor} 1%, #191c24 50%); box-shadow: 0 0 1em ${corfundor};background-color: #191c24;border-radius: 6px;">
		<div class="col-1 align-self-center m-2">
			<div class="row justify-content-center">
				<div class="col-2">
					<span style="font-size: 2em; margin: 0; color: ${cor}" onclick="(function (){ $('.not-${id}').remove(); $('${idbr}').remove() })();">${icon}</span>
				</div>
			</div>
		</div>
		<div class="col-10">
			<div style="padding: 10px; margin-top: 5px;">
				<h5 style="color: ${cor}">${title}</h5>
				<b style="color: #eeeeee">${msg}</b>
			</div>
		</div>
	</div><br id="${idbr}">`;
	$('.msgs').prepend(html);
	// $(`.not-${id}`).fadeOut(10000,function(){
	// 	$(`${idbr}`).remove()
	// })
}

/*
* msg error
* newfunctionMsg('teste' , 'title);
* success
* newfunctionMsg('Success' , 'teste de mensagem' , 'lime','<i class="fa-solid fa-circle-check"></i>' , '#00ff002b');
* warning
* newfunctionMsg('Success' , 'teste de mensagem' , 'yellow','<i class="fa-solid fa-triangle-exclamation"></i>' , '#ffff0038');
* */

function errorMsg(msg,title){
	var id = Math.floor(Math.random() * 100);
	var idbr = Math.floor(Math.random() * 100);

	$(".msgs").fadeIn(0);

	var html = `<div class="row not-${id}" style="width: 400px;
    background-image: linear-gradient(to right,transparent 1%, #191c24 50%);
    box-shadow: 0 0 1em #e40505b5;
    background-color: #191c24;
    border-radius: 6px;">
		<div class="col-1 align-self-center m-2">
			<div class="row justify-content-center">
				<div class="col-2">
					<span style="font-size: 2em; margin: 0; color: red" onclick="(function (){ $('.not-${id}').remove(); $('${idbr}').remove() })();"><i class="fa-solid fa-circle-xmark"></i></span>
				</div>
			</div>
		</div>
		<div class="col-10">
			<div style="padding: 10px; margin-top: 5px;">
				<h5 style="color: red"><b>${title}</b></h5>
				<b style="color: #eeeeee">${msg}</b>
			</div>
		</div>
	</div><br id="${idbr}">`;
	$('.msgs').prepend(html);
	$(`.not-${id}`).fadeOut(10000,function(){
		$(`${idbr}`).remove()
	})
}

function alertMsg(msg,title){
	var id = Math.floor(Math.random() * 100);
	var idbr = Math.floor(Math.random() * 100);
	$(".msgs").fadeIn(0);
	var html = `<div class="row not-${id}" style="width: 400px;
    background-image: linear-gradient(to right,transparent 1%, #191c24 50%);
    box-shadow: 0 0 1em #ffc107bd;
    background-color: #191c24;
    border-radius: 6px;">
		<div class="col-1 align-self-center m-2">
			<div class="row justify-content-center">
				<div class="col-2">
					<span style="font-size: 2em; margin: 0; color: #ffc107" onclick="(function (){ $('.not-${id}').remove(); $('${idbr}').remove() })();"><i class="fa-solid fa-triangle-exclamation"></i></span>
				</div>
			</div>
		</div>
		<div class="col-10">
			<div style="padding: 10px; margin-top: 5px;">
				<h5 style="color: #ffc107"><b>${title}</b></h5>
				<b style="color: #eeeeee">${msg}</b>
			</div>
		</div>
	</div><br id="${idbr}">`;
	$('.msgs').prepend(html);
	$(`.not-${id}`).fadeOut(10000,function(){
		$(`${idbr}`).remove()
	})
}

function successMsg(msg,title){
	var id = Math.floor(Math.random() * 100);
	var idbr = Math.floor(Math.random() * 100);
	$(".msgs").fadeIn(0);
	var html = `<div class="row not-${id}" style="width: 400px;
    background-image: linear-gradient(to right,transparent 1%, #191c24 50%);
    box-shadow: 0 0 1em #00ff00d6;
    background-color: #191c24;
    border-radius: 6px;">
		<div class="col-1 align-self-center m-2">
			<div class="row justify-content-center">
				<div class="col-2">
					<span style="font-size: 2em; margin: 0; color: lime" onclick="(function (){ $('.not-${id}').remove(); $('${idbr}').remove() })();"><i class="fa-solid fa-circle-check"></i></span>
				</div>
			</div>
		</div>
		<div class="col-10">
			<div style="padding: 10px; margin-top: 5px;">
				<h5 style="color: lime"><b>${title}</b></h5>
				<b style="color: lime">${msg}</b>
			</div>
		</div>
	</div><br id="${idbr}">`;
	$('.msgs').prepend(html);
	$(`.not-${id}`).fadeOut(10000,function(){
		$(`${idbr}`).remove()
	})
}


$("input[type='file']").on("change" , function (e){
	let files = $(e.currentTarget)[0].files;
	let filesText = '';
	for (var i =0; i<files.length;i++){
		filesText += files[i].name + ',';
	}
	let id = e.currentTarget.id;
	$(`label[for=${id}]`).html("File: " + filesText.substring(-1 , filesText.length -1))
});
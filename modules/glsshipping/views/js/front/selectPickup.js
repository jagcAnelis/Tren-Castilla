function abrirIframe() {
	let codigoIso = prestashop.language.language_code || 'es-ES';
	let lng = codigoIso.substring(0, 2).toUpperCase();

	if (parseInt(jQuery('#seldelop').val()) == parseInt(jQuery('#parcelshopid').val())){
		var s = 'https://extranet.gls-spain.es/Extranet/public/asmpshop/seleccionador.aspx?css=asm&cp=' + document.getElementById("codigoPostal").value + '&pais=' + document.getElementById("paisDestino").value + '&p=-1&tipo=graba&lng='+lng;
	} else {
		var s = 'https://extranet.gls-spain.es/Extranet/public/asmpshop/seleccionador.aspx?pais=' + document.getElementById("paisDestino").value + '&cp=' + document.getElementById("codigoPostal").value + '&paisDestino=ES&p=-1&lng='+lng;
	}
	document.getElementById('iframe1').src = s;
	var iframe = document.getElementById("iframe1");
	iframe.style.display = "block";
}
function esconderIframe() {
	var iframe = document.getElementById("iframe1");
	iframe.style.display = "none";
}
window.addEventListener("message", function(event) {
	if (typeof event.data == 'string' && event.data.length != 0 && event.origin == "https://extranet.gls-spain.es"){
		var nombre = '';
		var data = event.data+'';
		var res = data.split("|");
		var codigo = res[0];
		var nombre =res[1];
		var direccion = res[2];
		var cp = res[3];
		var localidad =res[4];
		if(nombre != '' && typeof nombre !== "undefined") {
		//console.log('nombre:' + nombre);
			var codigoForm = document.getElementById("parcel_codigo");
			codigoForm.value = codigo;
			var direccionForm = document.getElementById("parcel_direccion");
			direccionForm.value = direccion;
			var cpForm = document.getElementById("parcel_cp");
			cpForm.value = cp;
			var nombreForm = document.getElementById("parcel_nombre");
			nombreForm.value = nombre;
			var localidadForm = document.getElementById("parcel_localidad");
			localidadForm.value = localidad;
			
			
			var msg = '<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">'+glstranslations.pointselected+'</h3></div>'
					+ '<div class="panel-body">'+nombre+'</div></div>';

			document.getElementById("parcelinfo").innerHTML  = msg;
		
			ajaxurl = document.getElementById("glscurl").value;
			
			$.ajax({
				type: 'POST',
				headers: { "cache-control": "no-cache" },
				url: ajaxurl + '?rand=' + new Date().getTime(),
				data: 'method=saveParcel&codigo='+codigo+'&nombre='+nombre+'&direccion='+direccion+'&cp='+cp+'&localidad='+localidad,
				dataType: 'json',
				success: function () {
				}
			});
		}
		esconderIframe();
	}
});
jQuery(document).ready(function()
{
	jQuery('.carrier-extra-content').toggleClass('carrier-extra-content carrier-extra-content-gls');
	prestashop.on('updatedDeliveryForm', (params) => {
		if (typeof params.deliveryOption === 'undefined' || 0 === params.deliveryOption.length)
		{ return; }
		$(".carrier-extra-content-gls").hide();
		params.deliveryOption.next(".carrier-extra-content-gls").slideDown();
	});
	jQuery('#js-delivery').submit(function( event ) {
		if (parseInt(jQuery('#seldelop').val()) == parseInt(jQuery('#parcelshopid').val()) && jQuery('#parcel_codigo').val() == ''){
			var msg = '<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">Debe seleccionar un punto de recogida</h3></div>'
			document.getElementById("parcelinfo").innerHTML  = msg;
			event.preventDefault();
			return false;
		}
	});

	if (typeof AppOPC !== typeof undefined) {
		const intervalo = setInterval(function() {
			if (typeof OPC_External_Validation.validations['review:placeOrder'] !== typeof undefined) {
				OPC_External_Validation.validations['review:placeOrder'].push(function () {
					var parcelshopid = jQuery("#parcelshopid").val();
					if (jQuery("#delivery_option_"+parcelshopid).is(":checked") && jQuery('#parcel_codigo').val() == ''){
						var msg = '<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">Debe seleccionar un punto de recogida</h3></div>'
						document.getElementById("parcelinfo").innerHTML  = msg;
						if (typeof Fronted !== typeof undefined) {
							Fronted.showModal({ type: 'error', message: 'Debe seleccionar un punto de recogida' });
						} else {
							alert('Debe seleccionar un punto de recogida');
						}
						return false;
					}
				});
				clearInterval(intervalo);
			}
		}, 300);
	}
	
})
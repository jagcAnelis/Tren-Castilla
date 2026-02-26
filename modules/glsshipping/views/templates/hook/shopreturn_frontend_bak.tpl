<link rel="stylesheet" href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/lity.min.css" type="text/css" media="all">
<script type="text/javascript">
		var lityInstance = null;
		var processing = false;

        function abrirIframeGLS() {
			
			var shipping_postcode = '{$address->postcode}';
			var shipping_country = '{$codigo_iso}';
		
            var s = 'https://extranet.gls-spain.es/Extranet/public/asmpshop/seleccionador.aspx?css=asm&cp=' + shipping_postcode + '&pais=' + shipping_country + '&q=i&p={$redes}';
			lityInstance = lity(s);
        }
        function esconderIframe() {
			lityInstance.close();
        }
        window.addEventListener("message", function(event) {
			if (!processing && event.origin == "https://extranet.gls-spain.es"){
				
				processing = true;

				var nombre_parcel = '';
				var data = event.data;
				var res = data.split("|");
				var codigo = res[0];
				var nombre_parcel =res[1];
				var direccion_parcel = res[2];
				var cp_parcel = res[3];
				var localidad_parcel =res[4];
				
				var nombre = document.getElementById("devolucion_nombre").value;
				var direccion = document.getElementById("devolucion_direccion").value;
				var cp = document.getElementById("devolucion_cp").value;
				var localidad = document.getElementById("devolucion_poblacion").value;
				var pais = document.getElementById("devolucion_pais").value;
				var email = document.getElementById("devolucion_email").value;
				var phone = document.getElementById("devolucion_telefono").value;
				
				jQuery.post(
					'{$ajax_url}', 
					{
						'action': 'gls_save_parcel_devolucion',
						'data': { 
								order_id: '{$order->id}',
								codigo: codigo, 
								nombre_parcel: nombre_parcel, 
								nombre: nombre, 
								direccion: direccion, 
								cp: cp, 
								localidad: localidad,
								pais: pais,
								email: email,
								phone: phone
								},
					}
				);
				
				
				var msg = '<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">Devolución generada</h3><h5 class="panel-title">Punto de recogida seleccionado</h5></div>'
						+ '<div class="panel-body">'
						+ nombre_parcel + '<br>'
						+ direccion_parcel + '<br>'
						+ cp_parcel + ' ' + localidad_parcel + '<br>'
						+ '</div></div>';
				if(nombre_parcel != ''){	
					document.getElementById("parcelinfo").innerHTML  = msg;
					document.getElementById("selectParcelBtn").style.display  = 'none';
					document.getElementById("parcelinfo-container-first").style.display  = 'none';
				}
				esconderIframe();
			}
        });
		
		function solicitarDevolucionGLS(){
			var nombre = document.getElementById("devolucion_nombre").value;
			var direccion = document.getElementById("devolucion_direccion").value;
			var cp = document.getElementById("devolucion_cp").value;
			var localidad = document.getElementById("devolucion_poblacion").value;
			var pais = document.getElementById("devolucion_pais").value;
			var email = document.getElementById("devolucion_email").value;
			var phone = document.getElementById("devolucion_telefono").value;
			
			jQuery.post(
				'{$ajax_url}', 
				{
					'action': 'gls_save_parcel_devolucion',
					'data': { 
							order_id: '{$order->id}',
							codigo: '', 
							nombre_parcel: '', 
							nombre: nombre, 
							direccion: direccion, 
							cp: cp, 
							localidad: localidad,
							pais: pais,
							email: email,
							phone: phone
							},
				}
			);
			
			var msg = '<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">Devolución generada</h3><h5 class="panel-title">'+"Datos de recogida"+'</h5></div>'
					+ '<div class="panel-body">'
					+ nombre+'<br>'
					+ direccion+'<br>'
					+ cp+' '+localidad+'<br>'
					+ '</div></div>';
			if(nombre != ''){	
				document.getElementById("parcelinfo").innerHTML  = msg;
				document.getElementById("selectParcelBtn").style.display  = 'none';
				document.getElementById("parcelinfo-container-first").style.display  = 'none';
			}
		}
</script>
<div class="box">
	<h3>ShopReturn</h3>
	<div id="parcelinfo-container">
		<div id="parcelinfo-container-first">
			<form>
			<input type="hidden" name="devolucion_nombre" id="devolucion_nombre" value="{$address->firstname} {$address->lastname}"/>
			<input type="hidden" name="devolucion_direccion" id="devolucion_direccion" value="{$address->address1}"/>
			<input type="hidden" name="devolucion_poblacion" id="devolucion_poblacion" value="{$address->city}"/>
			<input type="hidden" name="devolucion_cp" id="devolucion_cp" value="{$address->postcode}"/>
			<input type="hidden" name="devolucion_pais" id="devolucion_pais" value="{$codigo_iso}"/>
			<input type="hidden" name="devolucion_telefono" id="devolucion_telefono" value="{$address->phone}"/>
			<input type="hidden" name="devolucion_email" id="devolucion_email" value="{$customer_email}"/>
			<input id="glsDevolucionBtn" class="btn btn-primary form-control-submit" type="button" value="Solicitar servicio ShopReturn" onclick="solicitarDevolucionGLS()" />
			&nbsp;<a href="{$urlParcels|unescape:'html'}{$address->postcode}" target="_blank">Ver Parcel Shops</a>
			</form>
			<h6 style="display: inline-block;width:100%">O selecciona un punto Parcel</h6>
		</div>
			
		<div id="parcelinfo-container-second">
			<input id="selectParcelBtn" class="btn btn-primary form-control-submit" type="button" value="Elegir un punto de recogida" onclick="abrirIframeGLS()" />
			<input id="Red" type="hidden" name="Red" value="-1" />
			<br>
			<div id="parcelinfo">
			</div>
			<iframe id="iframe1" src="" style="display: none;width:100%; min-height: 600px;"></iframe>
		</div>
	</div>
</div>


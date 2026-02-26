<link rel="stylesheet" href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/lity.min.css" type="text/css" media="all">

<!-- Leaflet (para modal de selección de puntos) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script type="text/javascript">
		var processing = false;
		var parcelsData = null; // puede poblarse por AJAX o por variable servidor
		var map, markers = [];

		// Abre un modal con mapa y carga puntos (intenta pedirlos por AJAX al backend)
		// parcelsData debe venir únicamente desde Smarty (como en selectPickup.tpl)
        var parcelsData = {if isset($parcels)}{$parcels|json_encode nofilter}{else}[]{/if};

		// Normaliza parcelsData: si viene como cadena JSON la parsea y mapea campos
		function normalizeParcelsData(){
			try{
				if(typeof parcelsData === 'string'){
					parcelsData = JSON.parse(parcelsData);
				}
			}catch(e){
				parcelsData = [];
			}
			if(!Array.isArray(parcelsData)) parcelsData = [];
			for(var i=0;i<parcelsData.length;i++){
				var p = parcelsData[i] || {};
				if(!p.codigo && p.code) p.codigo = p.code;
				if(!p.nombre && p.name) p.nombre = p.name;
				if(!p.direccion && p.address) p.direccion = p.address;
				if(!p.localidad && p.city) p.localidad = p.city;
				if(!p.cp && p.zip) p.cp = p.zip;
				if(!p.lat && (p.lat || p.latitude || p.latitud)) p.lat = p.lat || p.latitude || p.latitud;
				if(!p.lng && (p.lng || p.lon || p.longitude || p.longitud)) p.lng = p.lng || p.lon || p.longitude || p.longitud;
				parcelsData[i] = p;
			}
		}

		function abrirIframeGLS(){
			if(!parcelsData) parcelsData = [];
			showMapModalDevolucion();
		}

		function esconderIframe(){
			// Cerrar modal del mapa
			var container = document.getElementById('gls-map-modal');
			if(container) container.style.display = 'none';
			if(map){
				try{ map.remove(); }catch(e){}
				map = null; markers = [];
			}
		}

		function showMapModalDevolucion(){
			var container = document.getElementById('gls-map-modal');
			container.style.display = 'block';
			if(!map){
				map = L.map('gls-pickup-map').setView([40.4168, -3.7038], 10);
				L.tileLayer('https://{ldelim}s{rdelim}.tile.openstreetmap.org/{ldelim}z{rdelim}/{ldelim}x{rdelim}/{ldelim}y{rdelim}.png', {ldelim}
					attribution: '© OpenStreetMap contributors',
					maxZoom: 19
				{rdelim}).addTo(map);
				
				normalizeParcelsData();
				addPickupPointsDevolucion();
			} else {
				// Si el mapa ya existía y estaba oculto, forzamos invalidación para que se renderice correctamente
				setTimeout(function(){
					try{
						map.invalidateSize(true);
					}catch(e){}
				}, 200);
				// Aún así reañadimos marcadores por si cambió parcelsData
				normalizeParcelsData();
				addPickupPointsDevolucion();
			}
			}

			function addPickupPointsDevolucion(){
			markers.forEach(function(m){ map.removeLayer(m); });
			markers = [];
			var bounds = [];
			if(parcelsData && parcelsData.length){
				parcelsData.forEach(function(parcel){
					var lat = parcel.lat || parcel.latitude || parcel.latitud || parcel.y;
					var lng = parcel.lng || parcel.lon || parcel.longitude || parcel.longitud || parcel.x;
					if(lat) lat = String(lat).replace(',', '.');
					if(lng) lng = String(lng).replace(',', '.');
					var latF = parseFloat(lat);
					var lngF = parseFloat(lng);
					if(!isNaN(latF) && !isNaN(lngF) && latF!==0 && lngF!==0){
						var marker = L.marker([latF, lngF]).addTo(map)
							.bindPopup(createPopupContentDevolucion(parcel));
						markers.push(marker);
						bounds.push([latF, lngF]);
					}
				});
				if(bounds.length) map.fitBounds(bounds, {ldelim}padding:[20,20]{rdelim});
			}
		}

		function createPopupContentDevolucion(parcel){
			var nombre = parcel.nombre || parcel.name || '';
			var direccion = parcel.direccion || parcel.address || '';
			var cp = parcel.cp || parcel.zip || parcel.postal_code || '';
			var localidad = parcel.localidad || parcel.city || '';
			var content = '<div style="min-width:200px">';
			content += '<h4>'+ nombre +'</h4>';
			if(direccion) content += '<p><strong>Dirección:</strong> '+direccion+'</p>';
			if(localidad) content += '<p>'+ cp + ' ' + localidad +'</p>';
			content += '<br><button type="button" class="btn btn-primary btn-sm" onclick="selectPickupPointDevolucion('+ JSON.stringify(parcel).replace(/"/g,'&quot;') +'); return false;">Seleccionar</button>';
			content += '</div>';
			return content;
		}

		function selectPickupPointDevolucion(parcel){
			var codigo = parcel.codigo || parcel.code || parcel.id || '';
			var nombre_parcel = parcel.nombre || parcel.name || '';
			var direccion_parcel = parcel.direccion || parcel.address || '';
			var cp_parcel = parcel.cp || parcel.zip || parcel.postal_code || '';
			var localidad_parcel = parcel.localidad || parcel.city || '';

			var nombre = document.getElementById("devolucion_nombre").value;
			var direccion = document.getElementById("devolucion_direccion").value;
			var cp = document.getElementById("devolucion_cp").value;
			var localidad = document.getElementById("devolucion_poblacion").value;
			var pais = document.getElementById("devolucion_pais").value;
			var email = document.getElementById("devolucion_email").value;
			var phone = document.getElementById("devolucion_telefono").value;

			jQuery.post('{$ajax_url}', {
				action: 'gls_save_parcel_devolucion',
				data: {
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
				}
			});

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
<!-- Modal mapa (necesario para showMapModalDevolucion) -->
<div id="gls-map-modal" style="display:none; position:fixed; left:50%; top:50%; transform:translate(-50%,-50%); z-index:2000; background:#fff; border:1px solid #ccc; padding:12px; width:80vw;height:80vh; box-shadow:0 6px 24px rgba(0,0,0,0.2);">
	<div style="display:flex; justify-content:space-between; align-items:center;">
		<h4 style="margin:0">Seleccionar punto de recogida</h4>
		<button type="button" class="btn btn-secondary" onclick="esconderIframe();">Cerrar</button>
	</div>
	<div id="gls-pickup-map" style="width:100%; height:calc(100% - 48px); margin-top:10px; border:1px solid #eee; border-radius:6px;"></div>
</div>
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


	<input id="glscurl" type="hidden" name="glscurl" value="{url entity='module' name='glsshipping' controller='ajax'}" />
	<input id="codigoPostal" type="hidden" name="codigoPostal" value="{$postalcode}" />
	<input id="paisDestino" type="hidden" name="paisDestino" value="{$paisdestino}" />
	{if isset($delivery_address)}
	<input id="customer_address" type="hidden" name="customer_address" value="{$delivery_address->address1}" />
	<input id="customer_postcode" type="hidden" name="customer_postcode" value="{$delivery_address->postcode}" />
	<input id="customer_city" type="hidden" name="customer_city" value="{$delivery_address->city}" />
	{/if}
	<input id="parcelshopid" type="hidden" name="parcelshopid" value="{$parcelshopid}" />
	<input id="shopdelintid" type="hidden" name="shopdelintid" value="{$shopdelintid}" />
	<input id="seldelop" type="hidden" name="seldelop" value="" />
	<br><br>
    <input class="button btn btn-default" type="button" value="{l s='Mostrar puntos de recogida' mod='glsshipping'}" onclick="showMap()" />
    <input id="Red" type="hidden" name="Red" value="-1" />
	<input id="parcel_codigo" type="hidden" name="parcel[codigo]" value="{$parcelcodigo}" />
	<input id="parcel_nombre" type="hidden" name="parcel[nombre]" value="{$parcelnombre}" />
	<input id="parcel_direccion" type="hidden" name="parcel[direccion]" value="{$parceldireccion}" />
	<input id="parcel_cp" type="hidden" name="parcel[cp]" value="{$parcelcp}" />
	<input id="parcel_localidad" type="hidden" name="parcel[localidad]" value="{$parcellocalidad}" />
	<input id="parcel_pais" type="hidden" name="parcel[pais]" value="{$parcelpais}" />
	
	<input id="codigoAsmParcelShop" type="hidden" value="" />
	<input id="nombre" type="hidden" value="" />
	<input id="direccion" type="hidden" value="" />
	<input id="cp" type="hidden" value="" />
	<input id="localidad" type="hidden" value="" />
	<input id="pais" type="hidden" value="" />
	
	<br><br>
    <div id="parcelinfo">
	{if $parcelcodigo!=''}
		<div class="panel panel-info"><div class="panel-heading"><h3 class="panel-title">{l s='Punto de recogida seleccionado' mod='glsshipping'}</h3></div>
		<div class="panel-body">{$parcelnombre}</div></div>
	{/if}
	</div>
    
    <!-- Mapa de Leaflet -->

	<div id="map-container" style="display:none; position:fixed; left:50%; top:50%; transform:translate(-50%,-50%); z-index:2000; background:#fff; border:1px solid #ccc; padding:12px; width:80vw;height:80vh; box-shadow:0 6px 24px rgba(0,0,0,0.2);">
		<div style="display:flex; justify-content:space-between; align-items:center;">
			<h4 style="margin:0">Seleccionar punto de recogida</h4>
			<button type="button" class="btn btn-secondary" onclick="document.getElementById('map-container').style.display='none'; try{ okMap && okMap.remove(); }catch(e){}; okMap=null; okMarkers=[];">Cerrar</button>
		</div>
		<div id="pickup-map" style="width:100%; height:calc(100% - 48px); margin-top:10px; border:1px solid #eee; border-radius:6px;"></div>
	</div>
 
	<!-- Leaflet CSS y JS -->
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
	
	<!-- Estilos personalizados para el mapa -->
	<style>
	#pickup-map {
		border-radius: 8px;
		box-shadow: 0 2px 10px rgba(0,0,0,0.1);
	}
	
	/* Personalizar controles del mapa */
	.leaflet-control-zoom a {
		background-color: #fff;
		border: 2px solid #0619ab;
		color: #0619ab;
		border-radius: 4px;
	}
	
	.leaflet-control-zoom a:hover {
		background-color: #0619ab;
		color: white;
	}
	
	/* Personalizar popup */
	.leaflet-popup-content-wrapper {
		border-radius: 8px;
		box-shadow: 0 4px 12px rgba(0,0,0,0.15);
	}
	
	.leaflet-popup-content {
		margin: 15px;
		font-family: Arial, sans-serif;
	}
	
	.leaflet-popup-content h4 {
		margin: 0 0 10px 0;
		color: #333;
		font-size: 16px;
	}
	
	.leaflet-popup-content p {
		margin: 5px 0;
		font-size: 14px;
		color: #666;
	}
	
	/* Personalizar botón seleccionar */
	.leaflet-popup-content .btn-primary {
		background-color: #0619ab;
		border-color: #0619ab;
		border-radius: 4px;
		padding: 8px 16px;
		font-size: 14px;
		font-weight: bold;
	}
	
	.leaflet-popup-content .btn-primary:hover {
		background-color: #041470;
		border-color: #041470;
	}
	</style>

	<script>
	  var glstranslations = {
		pointselected: '{l s='Punto de recogida seleccionado' mod='glsshipping'}',
	  };
	  
	  var map;
	  var markers = [];
	  var parcelsData = {if isset($parcels)}{$parcels|json_encode nofilter}{else}[]{/if};
	  
	  // Icono personalizado para los marcadores
	  var customIcon;
	</script>
	
	<script>
	{literal}
	  
	  function showMap() {
		  document.getElementById('map-container').style.display = 'block';
		  
		  if (!map) {
			  // Crear icono SVG azul genérico como fallback (forma de marcador clásico)
			  var blueSvgIcon = 'data:image/svg+xml;base64,' + btoa(`
				  <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
					  <path d="M16 2C11.6 2 8 5.6 8 10c0 6 8 18 8 18s8-12 8-18c0-4.4-3.6-8-8-8z" 
							fill="#0619ab" 
							stroke="#041470" 
							stroke-width="1.5"/>
					  <circle cx="16" cy="10" r="4" fill="#ffffff"/>
				  </svg>
			  `);
			  
			  // Intentar usar icono personalizado, con fallback a icono azul genérico
			  var customIconUrl = '{/literal}{$smarty.const._MODULE_DIR_}glsshipping/views/img/pickup-marker.png{literal}';
			  
			  // Función para crear icono con fallback
			  function createCustomIcon(useGeneric) {
				  return L.icon({
					  iconUrl: useGeneric ? blueSvgIcon : customIconUrl,
					  shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
					  iconSize: [32, 32],
					  iconAnchor: [16, 30], // Ajustado para forma de gota (punto inferior)
					  popupAnchor: [0, -30], // Ajustado para que el popup aparezca arriba del marcador
					  shadowSize: [41, 41],
					  shadowAnchor: [12, 41]
				  });
			  }
			  
			  // Verificar si existe el icono personalizado
			  var img = new Image();
			  img.onload = function() {
				  customIcon = createCustomIcon(false);
			  };
			  img.onerror = function() {
				  customIcon = createCustomIcon(true);
			  };
			  img.src = customIconUrl;
			  
			  // Usar icono genérico por defecto mientras se verifica
			  customIcon = createCustomIcon(true);
			  
			  // Inicializar el mapa
			  map = L.map('pickup-map', {
				  zoomControl: true,
				  scrollWheelZoom: true,
				  doubleClickZoom: true,
				  boxZoom: false,
				  keyboard: false
			  }).setView([40.4168, -3.7038], 10); // Coordenadas por defecto (Madrid)
			  
			  // Opciones de mapas (descomenta el que prefieras):
			  

			  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				  attribution: '© OpenStreetMap contributors',
				  maxZoom: 19
			  }).addTo(map);

			  // Añadir marcadores de los puntos de recogida
			  addPickupPoints();
		  }
	  }
	  
	  function hideMap() {
		  document.getElementById('map-container').style.display = 'none';
		  return false; // Prevenir cualquier comportamiento por defecto
	  }
	  
	  function addPickupPoints() {
		  
		  
		  // Limpiar marcadores existentes
		  markers.forEach(function(marker) {
			  map.removeLayer(marker);
		  });
		  markers = [];
		  
		  if (parcelsData && parcelsData.length > 0) {
			  var bounds = [];
			  var validPoints = 0;
			  var invalidPoints = 0;
			  
			
			  
			  parcelsData.forEach(function(parcel, index) {
				 
				  
				  // Verificar diferentes nombres posibles para latitud y longitud
				  var lat = parcel.lat || parcel.latitude || parcel.latitud || parcel.y;
				  var lng = parcel.lng || parcel.lon || parcel.longitude || parcel.longitud || parcel.x;
				  
				 
				  
				  // Convertir comas a puntos para coordenadas decimales
				  var latStr = String(lat).replace(',', '.');
				  var lngStr = String(lng).replace(',', '.');
				  
				
				  var latFloat = parseFloat(latStr);
				  var lngFloat = parseFloat(lngStr);
				  
				  if (lat && lng && !isNaN(latFloat) && !isNaN(lngFloat) && latFloat !== 0 && lngFloat !== 0) {
					  validPoints++;
					 
					  // Verificar si las coordenadas están en un rango válido
					  if (latFloat >= -90 && latFloat <= 90 && lngFloat >= -180 && lngFloat <= 180) {
						  var marker = L.marker([latFloat, lngFloat], {
							  icon: customIcon
						  })
							  .addTo(map)
							  .bindPopup(createPopupContent(parcel));
						  
						  markers.push(marker);
						  bounds.push([latFloat, lngFloat]);
					  } else {
						  invalidPoints++;
						  validPoints--;
					  }
				  } else {
					  invalidPoints++;
					 
				  }
			  });
			  
			
			  
			  // Ajustar la vista del mapa para mostrar todos los marcadores
			  if (bounds.length > 0) {
				  map.fitBounds(bounds, { padding: [20, 20] });
			  } else {
				  console.error('❌ No hay coordenadas válidas para ajustar el mapa');
			  }
		  } else {
			  console.log('⚠️ No hay datos de puntos de recogida disponibles o la variable parcelsData está vacía');
		  }
	  }
	  
	  function createPopupContent(parcel) {
		  var content = '<div style="min-width: 200px;">';
		  content += '<h4>' + (parcel.nombre || parcel.name || 'Punto de recogida') + '</h4>';
		  if (parcel.direccion || parcel.address) {
			  content += '<p><strong>Dirección:</strong> ' + (parcel.direccion || parcel.address) + '</p>';
		  }
		  if (parcel.localidad || parcel.city) {
			  content += '<p><strong>Localidad:</strong> ' + (parcel.localidad || parcel.city) + '</p>';
		  }
		  if (parcel.cp || parcel.zip || parcel.postal_code) {
			  content += '<p><strong>CP:</strong> ' + (parcel.cp || parcel.zip || parcel.postal_code) + '</p>';
		  }
		  if (parcel.horario || parcel.schedule) {
			  content += '<p><strong>Horario:</strong> ' + (parcel.horario || parcel.schedule) + '</p>';
		  }
		  content += '<br><button type="button" class="btn btn-primary btn-sm" onclick="selectPickupPoint(' + JSON.stringify(parcel).replace(/"/g, '&quot;') + '); return false;">Seleccionar</button>';
		  content += '</div>';
		  return content;
	  }
	  
	  function selectPickupPoint(parcel) {
		  // Actualizar los campos ocultos con la información del punto seleccionado
		  document.getElementById('parcelshopid').value = parcel.codigo || parcel.code || parcel.id || '';
		  document.getElementById('parcel_codigo').value = parcel.codigo || parcel.code || parcel.id || '';
		  document.getElementById('parcel_nombre').value = parcel.nombre || parcel.name || '';
		  document.getElementById('parcel_direccion').value = parcel.direccion || parcel.address || '';
		  document.getElementById('parcel_cp').value = parcel.cp || parcel.zip || parcel.postal_code || '';
		  document.getElementById('parcel_localidad').value = parcel.localidad || parcel.city || '';
		  document.getElementById('parcel_pais').value = parcel.country || '';
		  
		  // Actualizar la información mostrada
		  var parcelInfo = document.getElementById('parcelinfo');
		  parcelInfo.innerHTML = '<div class="panel panel-info">' +
			  '<div class="panel-heading"><h3 class="panel-title">' + glstranslations.pointselected + '</h3></div>' +
			  '<div class="panel-body">' + (parcel.nombre || parcel.name || 'Punto seleccionado') + '</div>' +
			  '</div>';
		  
		  // Ocultar el mapa después de seleccionar
		  hideMap();
		  
		  // Llamada AJAX para notificar al backend la selección
		  sendPickupSelectionToBackend(parcel);
		  
		  console.log('Punto de recogida seleccionado:', parcel);
		  
		  return false; // Prevenir recarga de página
	  }
	  
	  function sendPickupSelectionToBackend(parcel) {
		var glsUrl = document.getElementById('glscurl').value;

		var codigo = parcel.codigo || parcel.code || parcel.id || '';
		var nombre = parcel.nombre || parcel.name || '';
		var direccion = parcel.direccion || parcel.address || '';
		var cp = parcel.cp || parcel.zip || parcel.postal_code || '';
		var localidad = parcel.localidad || parcel.city || '';
		var pais = parcel.country || '';
		
		var lat = parcel.lat || parcel.latitude || parcel.latitud || parcel.y || '';
		var lng = parcel.lng || parcel.lon || parcel.longitude || parcel.longitud || parcel.x || '';
		
		var data = {
			method: 'saveParcel',
			codigo: codigo,
			nombre: nombre,
			direccion: direccion,
			cp: cp,
			localidad: localidad,
			pais: pais,
			lat: lat,
			lng: lng,
			postal_code: cp, 
			country: pais
		};

		console.log('Preparando datos AJAX (formato plano):', data);

		var formData = Object.keys(data).map(function(key) {
			return encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
		}).join('&');

		// 4. Construir la URL final, adjuntando los datos como parámetros
		// Incluimos el 'rand' (para evitar caché) y la data
		var finalUrl = glsUrl 
			+ '?rand=' + new Date().getTime() 
			+ '&' + formData; // ¡La data se adjunta a la URL!

		// 5. Realizar la llamada AJAX con XMLHttpRequest usando el método GET
		var xhr = new XMLHttpRequest();
		// CAMBIO: Se usa 'GET' y la URL ahora contiene todos los datos.
		xhr.open('GET', finalUrl, true); 
		
		// NOTA: Para GET, no es necesario enviar un 'Content-Type' ni usar xhr.send(formData);
		// pero mantenemos la lógica de respuesta.
		xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

		xhr.onreadystatechange = function() {
			if (xhr.readyState === 4) {
				if (xhr.status === 200) {
					try {
						var response = JSON.parse(xhr.responseText);
						handleAjaxResponse(response, parcel); 
					} catch (e) {
						console.log('Respuesta del servidor (no JSON):', xhr.responseText);
						handleAjaxResponse({success: true}, parcel);
					}
				} else {
					console.error('Error en la llamada AJAX:', xhr.status, xhr.statusText);
					handleAjaxResponse({success: false, error: 'Error de conexión'}, parcel);
				}
			}
		};

		// Para el método GET, la función send() no recibe datos, ya que están en la URL.
		xhr.send();

		console.log('Enviando URL final con datos (GET):', finalUrl);
	}
	  
	  function handleAjaxResponse(response, parcel) {
		  if (response.success) {
			  console.log('Punto de recogida seleccionado correctamente en el backend');
			  
			  // Actualizar campos adicionales si el backend devuelve información extra
			  if (response.shopdelintid) {
				  document.getElementById('shopdelintid').value = response.shopdelintid;
			  }
			  if (response.seldelop) {
				  document.getElementById('seldelop').value = response.seldelop;
			  }
			  
			  // Mostrar mensaje de éxito (opcional)
			  showSuccessMessage('Punto de recogida seleccionado correctamente');
			  
		  } else {
			  console.error('Error al seleccionar punto de recogida:', response.error || 'Error desconocido');
			  showErrorMessage('Error al seleccionar el punto de recogida: ' + (response.error || 'Error desconocido'));
		  }
	  }
	  
	  function showSuccessMessage(message) {
		  // Crear o actualizar mensaje de éxito
		  var existingMsg = document.getElementById('pickup-success-msg');
		  if (existingMsg) {
			  existingMsg.remove();
		  }
		  
		  var successDiv = document.createElement('div');
		  successDiv.id = 'pickup-success-msg';
		  successDiv.className = 'alert alert-success';
		  successDiv.innerHTML = '<strong>¡Éxito!</strong> ' + message;
		  
		  var parcelInfo = document.getElementById('parcelinfo');
		  parcelInfo.appendChild(successDiv);
		  
		  // Ocultar el mensaje después de 3 segundos
		  setTimeout(function() {
			  if (document.getElementById('pickup-success-msg')) {
				  document.getElementById('pickup-success-msg').remove();
			  }
		  }, 3000);
	  }
	  
	  function showErrorMessage(message) {
		  // Crear o actualizar mensaje de error
		  var existingMsg = document.getElementById('pickup-error-msg');
		  if (existingMsg) {
			  existingMsg.remove();
		  }
		  
		  var errorDiv = document.createElement('div');
		  errorDiv.id = 'pickup-error-msg';
		  errorDiv.className = 'alert alert-danger';
		  errorDiv.innerHTML = '<strong>Error:</strong> ' + message;
		  
		  var parcelInfo = document.getElementById('parcelinfo');
		  parcelInfo.appendChild(errorDiv);
		  
		  // Ocultar el mensaje después de 5 segundos
		  setTimeout(function() {
			  if (document.getElementById('pickup-error-msg')) {
				  document.getElementById('pickup-error-msg').remove();
			  }
		  }, 5000);
	  }
	{/literal}
	</script>
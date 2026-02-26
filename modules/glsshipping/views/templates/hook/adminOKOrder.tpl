{if $version gte 1.6}
<!-- Versión >= 1.6-->
<style type="text/css">
    <!--
    #gls tr td {
        line-height:35px!important;
    }
    #gls tr td i {
        font-size: 16px;
    }
    span.ba {
        color: #00aff0;
        cursor: pointer;
    }
    -->
</style>
<div class="row">
    <div class="col-lg-12">
        <div class="card mt-2 panel">
            <div class="card-header panel-heading">
                <h3 class="card-header-title">
					<i class="icon-truck"></i>
					{$gls_lopeta}
				</h3>
            </div>
			
			<div class="card-body">
				{if $gls_state gte 4}
				<div class="alert alert-success">
					<p>{$gls_success_msg}</p>
				</div>
				{/if}
				<table class="table text-center" id="gls">
					<thead>
						<tr>
							<th class="text-center">{l s='Pedido' mod='glsshipping'}</th>
							<th class="text-center">{l s='Nº Envío' mod='glsshipping'}</th>
							<th class="text-center">{l s='Código de envío' mod='glsshipping'}</th>
							{if $gls_referencia_n}
							<th class="text-center">{l s='Referencia N' mod='glsshipping'}</th>
							{/if}
							<th class="text-center">PDF</th>
							<th class="text-center">{l s='Seguimiento' mod='glsshipping'}</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td>{$referencia}</td>
							<td>{$gls_n_envio}</td>
							<td>{$gls_codigo_envio}</td>
							{if $gls_referencia_n}
							<td>{$gls_referencia_n}</td>
							{/if}
							<td><span class="ba" onclick="window.open('{$gls_pdf_down}');" title="{$gls_pdf_txt}">
							{if $version gte 1.7}	
								<span class="material-icons">
								get_app
								</span>
							{else}
								<i class="icon-download"></i>
							{/if}
							</span></td>
							<td><span class="ba" onclick="window.open('{$gls_seguimiento_envio_url}');" title="{$gls_seguimiento_envio}">
							{if $version gte 1.7}	
								<span class="material-icons">
								track_changes
								</span>
							{else}
								<i class="icon-screenshot"></i>
							{/if}
							</span></td>
						</tr>
					</tbody>
				</table>
				<p>&nbsp;</p>
				<small>{$gls_version}</small>
			</div>
		</div>
    </div>
</div>
{else}
<!-- Versión < 1.6-->
<fieldset class="space" style="clear:both">
    <legend><img src="../modules/glsshipping/logo_gls.JPG" title="{$gls_lopeta}" alt="{$gls_lopeta}" width="80" class="middle" /> {$gls_lopeta}</legend>
    {if $gls_state gte 4}
        <div class="alert alert-success">
            <p>{$gls_success_msg}</p>
        </div>
    {/if}
    <table id="gls" class="table" cellspacing="0" cellpadding="0">
        <thead>
        <tr>
            <th class="text-center">{l s='Pedido' mod='glsshipping'}</th>
            <th class="text-center">{l s='Nº Envío' mod='glsshipping'}</th>
            <th class="text-center">{l s='Código de envío' mod='glsshipping'}</th>
			{if $gls_referencia_n}
            <th class="text-center">{l s='Referencia N' mod='glsshipping'}</th>
			{/if}
            <th class="text-center">PDF</th>
            <th class="text-center">{l s='Seguimiento' mod='glsshipping'}</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>{$gls_pedido}</td>
            <td>{$gls_n_envio}</td>
            <td>{$gls_codigo_envio}</td>
			{if $gls_referencia_n}
            <td>{$gls_referencia_n}</td>
			{/if}
            <td><a href="{$gls_pdf_down}" title="{$gls_pdf_txt}" target="_blank">{$gls_pdf_txt}</a></td>
            <td><a href="{$gls_seguimiento_envio_url}" title="{$gls_seguimiento_envio}" target="_blank">{$gls_seguimiento_envio}</a></td>
        </tr>
        </tbody>
    </table>
    <p>&nbsp;</p>
    <small>{$gls_version}</small>
</fieldset>
{/if}
{if $validShopReturn}
<link rel="stylesheet" href="{$module_dir|escape:'htmlall':'UTF-8'}views/css/lity.min.css" type="text/css" media="all">
<div class="card mt-2 row">
    <div class="col-lg-12">
        <div class="card mt-2 panel">
            <div class="card-header panel-heading">
                <h3 class="card-header-title">
					<i class="icon-truck"></i>
					ShopReturn
				</h3>
            </div>
			
			<div class="card-body">
				{if $shopreturn}
					<h4>ShopReturn generado</h4>
				{else}
				<input id="glsDevolucionBtn" class="btn btn-primary form-control-submit" type="button" value="Solicitar ShopReturn" onclick="solicitarDevolucionGLS()" />
				<br>   
				<br>   
				<div id="parcelinfo-container-second">
					<input id="selectParcelBtn" class="btn btn-primary form-control-submit" type="button" value="Elegir un punto de recogida" onclick="abrirIframeGLS()" />
					<input id="Red" type="hidden" name="Red" value="-1" />
					<br>
					<div id="parcelinfo">
					</div>
				</div>
				{/if}
			</div>
		</div>
	</div>
</div>
<script type="text/javascript">
		function solicitarDevolucionGLS(){
			jQuery('#glsDevolucionBtn').attr('disabled','disabled');
			jQuery('#selectParcelBtn').attr('disabled','disabled');
			jQuery.post(
				'{$ajax_url}', 
				{
					'action': 'gls_save_parcel_devolucion',
					'data': { 
							order_id: '{$order->id}',
							codigo: '', 
							nombre: '{$address->firstname} {$address->lastname}', 
							nombre_parcel: '', 
							direccion: '{$address->address1}', 
							cp: '{$address->postcode}', 
							localidad: '{$address->city}',
							email: '{$customer_email}',
							phone: '{$address->phone}',
							pais: '{$codigo_iso}'
							},
				}
			).done(function() {
				document.location.href = document.location.href;
			});
			
			
		}
</script>

<script type="text/javascript">

	</script>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Modal mapa para adminOKOrder -->
<div id="gls-map-modal-ok" style="display:none; position:fixed; left:50%; top:50%; transform:translate(-50%,-50%); z-index:2000; background:#fff; border:1px solid #ccc; padding:12px; width:90%; max-width:900px; box-shadow:0 6px 24px rgba(0,0,0,0.2);">
	<div style="display:flex; justify-content:space-between; align-items:center;">
		<h4 style="margin:0">Seleccionar punto de recogida</h4>
		<button type="button" class="btn btn-secondary" onclick="document.getElementById('gls-map-modal-ok').style.display='none'; try{ okMap && okMap.remove(); }catch(e){}; okMap=null; okMarkers=[];">Cerrar</button>
	</div>
	<div id="gls-pickup-map-ok" style="width:100%; height:600px; margin-top:10px; border:1px solid #eee; border-radius:6px;"></div>
</div>

<script type="text/javascript">
		var okMap = null;
		var okMarkers = [];
		var okParcelsData = {if isset($parcels)}{$parcels|json_encode nofilter}{else}null{/if};
		var processing_ok = false;

		// Normaliza okParcelsData: si viene como cadena JSON la parsea, y mapea campos a los nombres esperados
		function normalizeOkParcelsData(){
			try{
				if(typeof okParcelsData === 'string'){
					// intentar parsear
					okParcelsData = JSON.parse(okParcelsData);
				}
			}catch(e){
				okParcelsData = [];
			}
			if(!Array.isArray(okParcelsData)){
				okParcelsData = [];
			}
			for(var i=0;i<okParcelsData.length;i++){
				var p = okParcelsData[i] || {};
				// Mapear posibles claves a las que espera el código
				if(!p.codigo && p.code) p.codigo = p.code;
				if(!p.nombre && p.name) p.nombre = p.name;
				if(!p.direccion && p.address) p.direccion = p.address;
				if(!p.localidad && p.city) p.localidad = p.city;
				if(!p.cp && p.zip) p.cp = p.zip;
				if(!p.lat && (p.lat || p.latitude || p.latitud)) p.lat = p.lat || p.latitude || p.latitud;
				if(!p.lng && (p.lng || p.lon || p.longitude || p.longitud)) p.lng = p.lng || p.lon || p.longitude || p.longitud;
				okParcelsData[i] = p;
			}
		}

		function abrirIframeGLS(){
			// Usamos exclusivamente la variable Smarty `{$parcels}` inyectada en okParcelsData.
			if (!okParcelsData) okParcelsData = [];
			showOkMapModal();
		}

		function showOkMapModal(){
			document.getElementById('gls-map-modal-ok').style.display = 'block';
			if(!okMap){
				okMap = L.map('gls-pickup-map-ok').setView([40.4168, -3.7038], 10);
				//L.tileLayer('https://{ldelim}s{rdelim}.basemaps.cartocdn.com/rastertiles/voyager/{ldelim}z{rdelim}/{ldelim}x{rdelim}/{ldelim}y{rdelim}{ldelim}r{rdelim}.png', {ldelim} attribution: '© OpenStreetMap contributors, © CARTO', maxZoom:19 {rdelim}).addTo(okMap);
				
				L.tileLayer('https://{ldelim}s{rdelim}.tile.openstreetmap.org/{ldelim}z{rdelim}/{ldelim}x{rdelim}/{ldelim}y{rdelim}.png', {ldelim}
					attribution: '',
					maxZoom: 19
				{rdelim}).addTo(okMap);
				
				normalizeOkParcelsData();
				addOkPickupPoints();
			} else {
				// Forzar re-render si el mapa ya existe
				setTimeout(function(){ try{ okMap.invalidateSize(true); }catch(e){} }, 200);
				normalizeOkParcelsData();
				addOkPickupPoints();
			}
		}

		function addOkPickupPoints(){
			okMarkers.forEach(function(m){ okMap.removeLayer(m); }); okMarkers = [];
			var bounds = [];
			if(okParcelsData && okParcelsData.length){
				okParcelsData.forEach(function(parcel){
					var lat = parcel.lat || parcel.latitude || parcel.latitud || parcel.y;
					var lng = parcel.lng || parcel.lon || parcel.longitude || parcel.longitud || parcel.x;
					if(lat) lat = String(lat).replace(',','.');
					if(lng) lng = String(lng).replace(',','.');
					var latF = parseFloat(lat), lngF = parseFloat(lng);
					if(!isNaN(latF) && !isNaN(lngF) && latF!==0 && lngF!==0){
						var marker = L.marker([latF, lngF]).addTo(okMap).bindPopup(okCreatePopup(parcel));
						okMarkers.push(marker);
						bounds.push([latF, lngF]);
					}
				});
				if(bounds.length) okMap.fitBounds(bounds, {ldelim}padding:[20,20]{rdelim});
			}
		}

		function okCreatePopup(parcel){
			var nombre_parcel = parcel.nombre || parcel.name || '';
			var direccion = parcel.direccion || parcel.address || '';
			var cp = parcel.cp || parcel.zip || parcel.postal_code || '';
			var localidad = parcel.localidad || parcel.city || '';
			var content = '<div style="min-width:200px">';
			content += '<h4>'+nombre_parcel+'</h4>';
			if(direccion) content += '<p>'+direccion+'</p>';
			content += '<p>'+cp+' '+localidad+'</p>';
			content += '<br><button type="button" class="btn btn-primary btn-sm" onclick="okSelectPickup('+ JSON.stringify(parcel).replace(/"/g,'&quot;') +'); return false;">Seleccionar</button>';
			content += '</div>';
			return content;
		}

		function okSelectPickup(parcel){
			if(processing_ok) return;
			processing_ok = true;
			var codigo = parcel.codigo || parcel.code || parcel.id || '';
			var nombre_parcel = parcel.nombre || parcel.name || '';

			jQuery('#glsDevolucionBtn').attr('disabled','disabled');
			jQuery('#selectParcelBtn').attr('disabled','disabled');

			jQuery.post('{$ajax_url}', {
				'action': 'gls_save_parcel_devolucion',
				'data': {
					order_id: '{$order->id}',
					codigo: codigo,
					nombre: '{$address->firstname} {$address->lastname}',
					nombre_parcel: nombre_parcel,
					direccion: '{$address->address1}',
					cp: '{$address->postcode}',
					localidad: '{$address->city}',
					email: '{$customer_email}',
					phone: '{$address->phone}',
					pais: '{$codigo_iso}'
				}
			}).done(function(){
				document.location.href = document.location.href;
			}).fail(function(){
				// en fallo, reactivar y mostrar mensaje
				jQuery('#glsDevolucionBtn').removeAttr('disabled');
				jQuery('#selectParcelBtn').removeAttr('disabled');
				processing_ok = false;
				alert('Error al seleccionar punto de recogida');
			});
			// cerrar modal
			document.getElementById('gls-map-modal-ok').style.display = 'none';
			try{ okMap.remove(); }catch(e){}
			okMap = null; okMarkers = []; okParcelsData = null;
	}
</script>
{else}
	{if !empty($parcel)}
<div class="card mt-2 row">
    <div class="col-lg-12">
        <div class="card mt-2 panel">
            <div class="card-header panel-heading">
                <h3 class="card-header-title">
					<i class="icon-truck"></i>
					ParcelShop
				</h3>
            </div>
			
			<div class="card-body">
				<div id="parcelinfo-container-second">
					<div id="parcelinfo">
					{$parcel}
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
	{/if}
{/if}
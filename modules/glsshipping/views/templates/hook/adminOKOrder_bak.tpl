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

				var nombre = '';
				var data = event.data;
				var res = data.split("|");
				var codigo = res[0];
				var nombre_parcel =res[1];
				var direccion = res[2];
				var cp = res[3];
				var localidad =res[4];
				
				esconderIframe();
				jQuery('#glsDevolucionBtn').attr('disabled','disabled');
				jQuery('#selectParcelBtn').attr('disabled','disabled');
				
				jQuery.post(
					'{$ajax_url}', 
					{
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
								},
					}
				).done(function() {
					document.location.href = document.location.href;
				});
				
				
				var msg = '<div class="panel panel-info"><div class="panel-heading"><h5 class="panel-title">'+"Punto de recogida seleccionado"+'</h5></div>'
						+ '<div class="panel-body">'
						+ nombre_parcel+'<br>'
						+ direccion+'<br>'
						+ cp+' '+localidad+'<br>'
						+ '</div></div>';
				if(nombre_parcel != ''){	
					document.getElementById("parcelinfo").innerHTML  = msg;
					document.getElementById("selectParcelBtn").style.display  = 'none';
					document.getElementById("parcelinfo-container-first").style.display  = 'none';
				}
				
			}
        });
</script>
{/if}
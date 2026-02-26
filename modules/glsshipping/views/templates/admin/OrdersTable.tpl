<style type="text/css">
    <!--
    #glsEnvios tr th,
    #glsEnvios2 tr th {
        text-align: center;
    }
    -->
</style>
<style type="text/css" media="print">
    <!--
	#glsEnvios2, .glsEnvios2 {
		width:100%;
	}
	.glsEnvios2 tr th{ 
		width:100%;
		padding: 10px; 
		text-align: center 
	}
    #glsEnvios2 tr.head td{
		width:33%;
        padding: 5px; 
		border: 1px solid #000;
		font-size: 11px;
    }
	#glsEnvios2 tr td {
		width:100%;
        padding: 5px; 
		font-size: 11px;
    }
	#bulksend, #mergetags {
		margin-right: 10px;
	}
	
	
	#glsEnvios .tooltip,
    #glsEnvios2 .tooltip {
		white-space: pre-line!important;
	}
    -->
</style>
<div class="content bootstrap">



{*literal*}
<script type="text/javascript">
	// Variables
	
	
	$(document).ready(function() {
		// Print
		
		
		if ($(".datepicker").length > 0) {
				$(".datepicker").datepicker({
					prevText: '',
					nextText: '',
					altFormat: 'yy-mm-dd'
				});
			}
	});
	function sendBulkGLS(){
		if (jQuery('.glscheck:checked').length == 0){
			alert('{l s='Debe seleccionar algún pedido.' mod='glsshipping'}');
			return false;
		}
		var ids='';
		jQuery('.glscheck:checked').each(function(){
			ids += jQuery(this).val()+':';
		});
		jQuery('#bulksend #ids_order_envio').val(ids);
		return true;
	}
	function mergeTags(){
		if (jQuery('.glscheck:checked').length == 0){
			alert('{l s='Debe seleccionar algún pedido.' mod='glsshipping'}');
			return false;
		}
		var ids='';
		jQuery('.glscheck:checked').each(function(){
			ids += jQuery(this).val()+':';
		});
		jQuery('#mergetags #ids_order_envio').val(ids);
		return true;
	}
	function limpiarURL() {
		const url = new URL(window.location);
		url.searchParams.delete('option');
		url.searchParams.delete('tab');
		url.searchParams.delete('ids_order_envio');
		url.searchParams.delete('enviar');
		window.history.replaceState({}, document.title, url);
	}
	limpiarURL(); 	
	
	{if $downloadtagsurl}
	window.open('{$downloadtagsurl}');
	{/if}
	
</script>
{*/literal*}
<div class="row">
    <div class="col-lg-12">
        <div class="panel">
           
<ul class="nav nav-tabs" role="tablist">
    <li role="presentation" {if $activetab == '' || $activetab == 'Pedidos'}class="active"{/if}><a href="#Pedidos" aria-controls="Pedidos" role="tab" data-toggle="tab">{l s='Pedidos' mod='glsshipping'}</a></li>
    <li role="presentation" {if $activetab == 'Manifest'}class="active"{/if}><a href="#Manifiest" aria-controls="Manifiesto" role="tab" data-toggle="tab">{l s='Manifiesto de Carga' mod='glsshipping'}</a></li>
    <li role="presentation" {if $activetab == 'ShopReturn'}class="active"{/if}><a href="#ShopReturn" aria-controls="ShopReturn" role="tab" data-toggle="tab">{l s='ShopReturn' mod='glsshipping'}</a></li>
    <li role="presentation" {if $activetab == 'addShopReturn'}class="active"{/if}><a href="#addShopReturn" aria-controls="addShopReturn" role="tab" data-toggle="tab">{l s='Crear ShopReturn' mod='glsshipping'}</a></li>
    <li role="presentation" {if $activetab == 'Collect'}class="active"{/if}><a href="#Collect" aria-controls="Recogida" role="tab" data-toggle="tab">{l s='Solicitar recogida' mod='glsshipping'}</a></li>
</ul>
 <div class="tab-content">
    <div role="tabpanel" class="tab-pane{if $activetab == '' || $activetab == 'Pedidos'} active{/if}" id="Pedidos">
	<div class="row">
			<div class="col-lg-12">
			<div class="alert alert-info">
                <p>{l s='Puede cambiar los bultos por expedición, el departamento origen, el valor asegurado y los parámetros Retorno y RCS en el mismo momento de generar la etiqueta; Indique los valores para este pedido en los campos correspondientes.' mod='glsshipping'}</p>
                <p>{l s='Si desea emplear la configuración que ha predefinido en el módulo de GLS no modifique los campos.' mod='glsshipping'}</p>
				<p>{l s='Eurobusiness Parcel sólo permite envíos monobulto, sin retorno, sin reembolso y sin RCS.' mod='glsshipping'}</p>
            </div>
            {if $erroresgls}
            <div class="alert alert-danger">
                {foreach from=$erroresgls key=s item=e}
				<p>{$e}</p>
				{/foreach}
            </div>
            {/if}
			</div>
			<div class="col-lg-8">
			<form action="#" method="post">
				<div class="date_range row">
					<div class="input-group fixed-width-md pull-left">
						<input type="text" class="filter datepicker date-input form-control" id="local_from" name="local[from]"  placeholder="{l s='From'}" />
						<input type="hidden" id="date_from" name="date[from]" value="{$date_from}">
						<span class="input-group-addon">
							<i class="icon-calendar"></i>
						</span>
					</div>
					<div class="input-group fixed-width-md pull-left">
						<input type="text" class="filter datepicker date-input form-control" id="local_to" name="local[to]"  placeholder="{l s='To'}" />
						<input type="hidden" id="date_to" name="date[to]" value="{$date_to}">
						<span class="input-group-addon">
							<i class="icon-calendar"></i>
						</span>
					</div>
					
					<span class="pull-left">
					<button type="submit" id="submittoday" name="submitFilter" class="btn btn-default">
						{l s='Hoy'}
					</button>
					<button type="submit" id="submitweek" name="submitFilter" class="btn btn-default">
						{l s='Semana'}
					</button>
					<button type="submit" id="submitmonth" name="submitFilter" class="btn btn-default">
						{l s='Mes'}
					</button>
				</span>
				
				<span class="pull-right">
					<button type="submit" id="submitFilterButton" name="submitFilter" class="btn btn-default">
						<i class="icon-search"></i> {l s='Search'}
					</button>
				</span>
				<div class="input-group fixed-width-md pull-right">
					<select name="nselestado" id="iselestado">
						<option value="0">{l s='Estado'}</option>
					 {foreach from=$estados key=s item=estado}
						<option value="{$estado.id_order_state}" {if $selestado == $estado.id_order_state}selected="selected"{/if}>{$estado.name}</option>
					 {/foreach}
					</select>
				</div>
					<script>
						$(function() {
							$('#submitFilterButton').click(function(){
								var selestado = $('#iselestado option:selected').val();
								document.location.href='index.php?controller=AdminGlsshipping&tab=Pedidos&token={$token}&date_from='+$('#date_from').val()+'&date_to='+$('#date_to').val()+'&selestado='+selestado;
							});
														
							var today =new Date();
							var todaySrc = today.getFullYear()+ '-' + (parseInt(today.getMonth() + 1)<10?'0'+(today.getMonth() + 1):(today.getMonth() + 1)) + '-' + today.getDate();
							var lastweek = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 7);
							var lastweekSrc = lastweek.getFullYear()+ '-' + (parseInt(lastweek.getMonth() + 1)<10?'0':'') + (lastweek.getMonth() + 1) + '-' + (parseInt(lastweek.getDate())<10?'0':'') + lastweek.getDate();
							$('#submitweek').click(function(){
								var selestado = $('#iselestado option:selected').val();
								document.location.href='index.php?controller=AdminGlsshipping&tab=Pedidos&token={$token}&date_from='+lastweekSrc+'&date_to='+todaySrc+'&selestado='+selestado;
							});
							var lastmonth = new Date(today.getFullYear(), today.getMonth()-1, today.getDate());
							var lastmonthSrc = lastmonth.getFullYear()+ '-' + (parseInt(lastmonth.getMonth() + 1)<10?'0':'') + (lastmonth.getMonth() + 1) + '-' + (parseInt(lastmonth.getDate())<10?'0':'') + lastmonth.getDate();
							$('#submitmonth').click(function(){
								var selestado = $('#iselestado option:selected').val();
								document.location.href='index.php?controller=AdminGlsshipping&tab=Pedidos&token={$token}&date_from='+lastmonthSrc+'&date_to='+todaySrc+'&selestado='+selestado;
							});
							$('#submittoday').click(function(){
								var selestado = $('#iselestado option:selected').val();
								document.location.href='index.php?controller=AdminGlsshipping&tab=Pedidos&token={$token}&date_from='+todaySrc+'&date_to='+todaySrc+'&selestado='+selestado;
							});
							var dateFrom = $.datepicker.parseDate('yy-mm-dd',$("#date_from").val());
							var dateTo = $.datepicker.parseDate('yy-mm-dd',$("#date_to").val());
							$("#local_from").datepicker("option", "altField", "#date_from");
							$("#local_to").datepicker("option", "altField", "#date_to");
							if (dateFrom !== null){
								$("#local_from").datepicker("setDate", dateFrom);
							}
							if (dateTo !== null){
								$("#local_to").datepicker("setDate", dateTo);
							}
						});
					</script>
				
				</div>
			</form>
			</div>
			<div class="col-lg-4">
			{include file="$pagerTemplate" var=$paginacion}
			</div>
		</div>
    <div class="row">
        <div class="col-lg-12">

{if $pedidos}
        
            <table class="grid-table js-grid-table table" id="glsEnvios">
              <thead>
                <tr>
                  <th><input type="checkbox" onchange="$('#glsEnvios .row-selector input').prop('checked',$(this).prop('checked'));" ></th>
                  <th>{l s='ID' mod='glsshipping'}</th>
                  <th>{l s='Pedido' mod='glsshipping'}</th>
                  <th>{l s='Estado' mod='glsshipping'}</th>
                  <th>{l s='Cliente' mod='glsshipping'}</th>
				  <th>{l s='Parcelshop' mod='glsshipping'}</th>
                  <th>{l s='Total' mod='glsshipping'}</th>
                  <th>{l s='Fecha Pedido' mod='glsshipping'}</th>
                  <th>{l s='Fecha Envío' mod='glsshipping'}</th>
                  <th>{l s='Código Envío' mod='glsshipping'}</th>
                  <th>{l s='Seguimiento' mod='glsshipping'}</th>
                  <th>{l s='Etiquetas' mod='glsshipping'}</th>
                  <th>{l s='Acciones' mod='glsshipping'}</th>
                </tr>
              </thead>
			  <tfoot>
				<tr>
				<td>
					<div class="pull-left">
					<form class="form-inline pull-left" role="form" name="bulksend" id="bulksend" method="get" action="#" onsubmit="return sendBulkGLS();">
							<input type="submit" id="enviar" name="enviar" value="Enviar a GLS" title="Enviar a GLS" alt="Enviar a GLS" class="btn btn-primary btn-sm" />
							<input type="hidden" id="ids_order_envio" name="ids_order_envio" value="" />
							<input type="hidden" id="option" name="option" value="etiquetabulk" />
							<input type="hidden" id="token" name="token" value="{$token}" />
							<input type="hidden" id="tab" name="tab" value="Pedidos" />
                            <input type="hidden" id="controller" name="controller" value="AdminGlsshipping" />
						</div>
				   </form>
					</div>
					<div class="pull-left">
				   <form class="form-inline pull-left" role="form" name="mergetags" id="mergetags" method="get" action="#" onsubmit="return mergeTags();" >
							<input type="submit" id="enviar" name="enviar" value="Generar etiquetas" title="Generar etiqueta" alt="Generar etiquetas" class="btn btn-primary btn-sm" />
							<input type="hidden" id="ids_order_envio" name="ids_order_envio" value="" />
							<input type="hidden" id="option" name="option" value="mergetags" />
							<input type="hidden" id="token" name="token" value="{$token}" />
							<input type="hidden" id="tab" name="tab" value="Pedidos" />
                            <input type="hidden" id="controller" name="controller" value="AdminGlsshipping" /> 
				   </form>
					</div>
					</td>
				</tr>
			  </tfoot>
              <tbody>
               {foreach from=$pedidos key=o item=pedido}
                   <tr>
                       <td class="row-selector text-center">
                          <input type="checkbox" name="orderBox[]" value="{$pedido.id_envio_order}" class="glscheck noborder">
                       </td>
                       <td>{$pedido.id_order}</td>
                       <td>{$pedido.referencia}</td>
                       <td><span class="label-tooltip" data-toggle="tooltip" title="{$pedido.state_history}">{$pedido.estado|default:''} ({$pedido.current_state|default:''})</span></td>
                       <td>{$pedido.firstname} {$pedido.lastname}</td>
					   <td>{if !empty($pedido.parcel)}<br><small>{$pedido.parcel}</small>{/if}</td>
                       <td>{$pedido.total_paid_real}</td>
                       <td>{$pedido.date_add}</td>
                       <td>{$pedido.fecha}</td>
                       <td>{$pedido.codigo_envio}</td>
                       <td>
                            {if $pedido.url_track}
                                <a href="{$pedido.url_track}" title="Seguimiento de envío" target="_blank">
                                    <i class="icon-screenshot"></i>
                                </a>
                            {/if}
                       </td>
                       <td>
                           {if $pedido.link_etiqueta && $pedido.codigo_envio}
                               <a href="{$pedido.link_etiqueta}" id="barras" title="Ver códigos de barras">
                                    <i class="icon-barcode"></i>
                               </a>
                           {else}
                               &nbsp;
                           {/if}
                       </td>
                       <td>
                           {if !$pedido.codigo_envio && $pedido.valid}
							<a class="btn btn-default btn-sm" href="#" onclick="jQuery('#trform{$pedido.id_order}').slideToggle('slow');return false;">
								{l s='Enviar' mod='glsshipping'}
                               </a>
						   </td>
						 </tr>
						 <tr >
							<td colspan="12" class="text-center" style="padding:0;">
							<div id="trform{$pedido.id_order}" style="display:none;padding:20px;" >
                               <form class="form" role="form" name="Bultos" method="get" action="#">
                                    <div class="form-group">
										
									<div class="container">
									<div class="row">
									
									
									
									
									
									{if $pedido.isgep|default:false}
									<div id="gepForm" class="col-md-12 gepForm{$pedido.id_order}">
											<br><label for="gls_DescripcionMercancia" class="control-label">
												Descripcion de la mercancía:
											</label>
												<br><textarea id="gls_DescripcionMercancia" name="gls_DescripcionMercancia" class="form-control" ></textarea>
											<br><label for="gls_TipoMoneda" class="control-label">
												Tipo de moneda:
											</label>
												<br><select id="gls_TipoMoneda" name="gls_TipoMoneda" class="form-control ">
													<option value="EUR">Euro</option>
													<option value="USD">Dolar Estadounidense</option>
													</select>
											<br><label for="gls_TipoContenido" class="control-label">
												Tipo de contenido:
											</label>
												<br><select id="gls_TipoContenido" name="gls_TipoContenido" class="form-control ">
													<option value="NON_DOCUMENTS">Productos/mercancías</option>
													<option value="DOCUMENTS_ONLY">Documentos</option>
												</select>
											<br><label for="gls_ValorMercancia" class="control-label">
												Valor de la mercancia:
											</label>
												<br><input type="number" id="gls_ValorMercancia" name="gls_ValorMercancia" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
											<br><label for="gls_ValorAduana" class="control-label">
												Valor declarado en aduana:
											</label>
												<br><input type="number" id="gls_ValorAduana" name="gls_ValorAduana" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
											<br><label for="gls_Estado" class="control-label">
												Estado de USA o Canadá si el destino es uno de estos países:
											</label>
												<br><input type="text" id="gls_Estado" name="gls_Estado" class="form-control" />
											<br><label for="gls_gepschedule" class="control-label">
												Tipo de servicio:
											</label>
												<br><select id="gls_gepschedule" name="gls_gepschedule" class="form-control">
													<option value="17">Priority</option>
													<option value="16">Economy</option>
												</select>
											<br><label for="gls_Packaging" class="control-label">
												Tipo de paquete:
											</label>
												<br><select id="gls_Packaging" name="gls_Packaging" class="form-control">
													<option value="0">Sobre</option>
													<option value="1">Paquete</option>
													<option value="2">FEDEX Pak. Sobre Fedex, de 0.5 a 2.5 Kg , + info consulte a su comercial</option>
												</select>
											<script>
											jQuery('.gepForm{$pedido.id_order} #gls_gepschedule').on('change', function() {
												if (jQuery(this).val() === '16') {
													jQuery('.gepForm{$pedido.id_order} #gls_Packaging').val('1').prop('disabled', true);
												} else {
													jQuery('.gepForm{$pedido.id_order} #gls_Packaging').prop('disabled', false);
												}
											});
											</script>
											<br><label for="gls_NotEntregas" class="control-label">
												Email para la notificación de las entregas:
											</label>
												<br><input type="email" id="gls_NotEntregas" name="gls_NotEntregas" class="form-control"  />
											<br><label for="gls_SeguroVoluntario" class="control-label">
												Seguro voluntario:
											</label>
												<br><select id="gls_SeguroVoluntario" name="gls_SeguroVoluntario" class="form-control">
													<option value="true">Se aplica seguro</option>
													<option value="false">No se aplica seguro</option>
												</select>
											<br><label for="gls_NotIncidencias" class="control-label">
												Email para la notificación de las incidencias:
											</label>
												<br><input type="email" id="gls_NotIncidencias" name="gls_NotIncidencias" class="form-control"  />


											<label class="" for="gls_peso_user">{l s='Peso' mod='glsshipping'}</label>
											<input type="text" id="gls_peso_user" name="gls_peso_user" title="Peso" alt="Peso" placeholder="Peso" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.peso}" />
											
										</div>
									{else}
										{if $openCarrier}
										<div class="col-md-12">  
											<label class="" for="gls_service">{l s='Servicio' mod='glsshipping'}</label>
											<select id="gls_service" name="gls_service" title="Servicio" alt="Servicio" class="form-control" data-toggle="tooltip" data-placement="top">
												<option value="0" selected="selected">-</option>
												<option value="gls10">Express10:30 (24 Horas)</option>
												<option value="gls14">Express14:00 (24 Horas)</option>
												<option value="gls24">Express19:00 (24 Horas)</option>
												<option value="buspar">BusinessParcel (24/48 Horas)</option>
												<option value="economy">EconomyParcel (48/72 Horas)</option>
												<option value="ebp">Eurobusiness Parcel</option>
												<option value="tracked24">Tracked24</option>
												<option value="maritimo">Carga Marítima</option>
												<option value="saturday">SaturdayService</option>
											</select>
										</div>
										{/if}
										<div class="col-md-6">
										{if $pedido.iseuro|default:false}
											<input type="hidden" id="gls_rcs_user" name="gls_rcs_user" value="" />
											<input type="hidden" id="gls_retorno" name="gls_retorno" value="0" />
											<input type="hidden" id="gls_vsec_user" name="gls_vsec_user" value="0" />
											
											<label class="" for="gls_peso_user">{l s='Peso' mod='glsshipping'}</label>
											<input type="text" id="gls_peso_user" name="gls_peso_user" title="Peso" alt="Peso" placeholder="Peso" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.peso}" />
											
											<label class="" for="gls_incoterm_user">{l s='Incoterm' mod='glsshipping'} </label>
											<select id="gls_incoterm_user" name="gls_incoterm_user" title="Incoterm" alt="Incoterm" class="form-control" data-toggle="tooltip" data-placement="top">
												<option value="0" {if $gls_incoterm==0} selected="selected"{/if}>-</option>
												<option value="10" {if $gls_incoterm==10} selected="selected"{/if}>Incoterm 10 DDP. COSTES REMITENTE: transporte,despacho,aranceles, impuestos. COSTES DESTINATARIO: no tiene costes</option>
												<option value="20" {if $gls_incoterm==20} selected="selected"{/if}>Incoterm 20 DAP. COSTES REMITENTE: transporte. COSTES DESTINATARIO: despacho, aranceles e impuestos</option>
												<option value="25" {if $gls_incoterm==25} selected="selected"{/if}>Incoterm 25 Secure DDU/DAP. COSTES REMITENTE: transporte. COSTES DESTINATARIO: despachos, aranceles e impuestos</option>
												<option value="30" {if $gls_incoterm==30} selected="selected"{/if}>Incoterm 30 DDP, I.V.A. no pagado . COSTES REMITENTE: transporte,despacho, aranceles. COSTES DESTINATARIO: impuestos</option>
												<option value="40" {if $gls_incoterm==40} selected="selected"{/if}>Incoterm 40 DAP, despachado. COSTES REMITENTE: transporte, despacho. COSTES DESTINATARIO: aranceles, impuestos</option>
												<option value="50" {if $gls_incoterm==50} selected="selected"{/if}>Incoterm 50c DDP, bajo valor . COSTES REMITENTE: transporte, despacho. COSTES DESTINATARIO: no tiene costes</option>
												<option value="18" {if $gls_incoterm==18} selected="selected"{/if}>Incoterm 18 (DDP, VAT pre-registration). Delivered free, duty paid, VAT paid - the shipper does pay all costs, for importers no cost ocurr.</option>
											</select>
											
										</div>
										<div class="col-md-6">
											{if $gls_mulebp}
											<label class="" for="gls_bultos_user">{l s='Bultos' mod='glsshipping'}</label>
											<input type="number" id="gls_bultos_user" name="gls_bultos_user" title="Bultos" alt="Bultos" placeholder="Bultos" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.bultos}" />
											{else}
											<input type="hidden" id="gls_bultos_user" name="gls_bultos_user" value="1" />
											{/if}
										{else}
										
											<label class="" for="gls_retorno">{l s='Retorno' mod='glsshipping'} </label>
											<select id="gls_retorno" name="gls_retorno" title="Retorno" alt="Retorno" class="form-control" data-toggle="tooltip" data-placement="top">
												<option value="0"{if $gls_retorno==0} selected="selected"{/if}>{l s='Sin retorno' mod='glsshipping'}</option>
												<option value="1"{if $gls_retorno==1} selected="selected"{/if}>{l s='Retorno obligatorio' mod='glsshipping'}</option>
												<option value="2"{if $gls_retorno==2} selected="selected"{/if}>{l s='Retorno opcional' mod='glsshipping'}</option>
											</select>
											
											<label class="" for="gls_peso_user">{l s='Peso' mod='glsshipping'}</label>
											<input type="text" id="gls_peso_user" name="gls_peso_user" title="Peso" alt="Peso" placeholder="Peso" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.peso}" />
											
											<label class="" for="gls_bultos_user">{l s='Bultos' mod='glsshipping'}</label>
											<input type="number" id="gls_bultos_user" name="gls_bultos_user" title="Bultos" alt="Bultos" placeholder="Bultos" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.bultos}" />
											
										</div>
										<div class="col-md-6">
											<label class="" for="gls_rcs_user">{l s='RCS' mod='glsshipping'}</label>
											<select id="gls_rcs_user" name="gls_rcs_user" title="RCS" alt="RCS"  class="form-control" data-toggle="tooltip" data-placement="top" placeholder="RCS">
												<option value="">RCS</option>
												<option value="0"{if $gls_rcs=='0'} selected="selected"{/if}>{l s='No' mod='glsshipping'}</option>
												<option value="1"{if $gls_rcs=='1'} selected="selected"{/if}>{l s='Si' mod='glsshipping'}</option>
											</select>
											
											<label class="" for="gls_vsec_user">{l s='Valor asegurado' mod='glsshipping'}</label>
											<input type="text" id="gls_vsec_user" name="gls_vsec_user" class="form-control " placeholder="Valor asegurado"  value="{$gls_vsec}" />
										{/if}
									{/if}
										
										<label class="" for="gls_dorig_user">{l s='Dpto. origen' mod='glsshipping'}</label>
										<input type="text" id="gls_dorig_user" name="gls_dorig_user" class="form-control " placeholder="Dpto. origen"  value="{$gls_dorig}" />
                                    </div>
									<div class="col-md-12">
										<label class="" for="gls_observaciones_user">{l s='Observaciones' mod='glsshipping'}</label>
										<textarea id="gls_observaciones_user" name="gls_observaciones_user" class="form-control " placeholder="Observaciones"></textarea>
                                    </div>
                                    </div>
                                    </div>
									<div class="container">
									<div class="row">
									<div class="col-md-12">
										<p>&nbsp;</p>
										<input type="submit" id="enviar" name="enviar" value="{l s='Enviar' mod='glsshipping'}" title="Generar etiqueta" alt="Generar etiqueta" class="btn btn-primary" />
                                        <input type="hidden" id="id_order_envio" name="id_order_envio" value="{$pedido.id_envio_order}" />
                                        <input type="hidden" id="option" name="option" value="etiqueta" />
                                        <input type="hidden" id="token" name="token" value="{$token}" />
                                        <input type="hidden" id="tab" name="tab" value="Pedidos" />
                                        <input type="hidden" id="controller" name="controller" value="AdminGlsshipping" />

                                    </div>
                                    </div>
                                    </div>
                                    </div>
                               </form>
                           {elseif $pedido.valid && $pedido.current_state <= 0 && $pedido.retorno != 1}
                              <a class="btn btn-default btn-sm" href="#" onclick="jQuery('#trform{$pedido.id_order}').slideToggle('slow');return false;">
                                {l s='Modificar envío' mod='glsshipping'}
                               </a>
                               </td>
						 </tr>
						 <tr >
							<td colspan="12" class="text-center" style="padding:0;">
							<div id="trform{$pedido.id_order}" style="display:none;padding:20px;" >
							
								<div class="alert alert-info">
									<p>{l s='Va a anular la expedicion y crear una nueva, por lo que debe reetiquetar los todos bultos de la expedicion.' mod='glsshipping'}</p>
								</div>
                               <form class="form" role="form" name="Bultos" method="get" action="#">
                                    <div class="form-group">
										
									<div class="container">
									<div class="row">
									{if $pedido.isgep|default:false}
									<div id="gepForm" class="col-md-12 gepForm{$pedido.id_order}">
											<br><label for="gls_DescripcionMercancia" class="control-label">
												Descripcion de la mercancía:
											</label>
												<br><textarea id="gls_DescripcionMercancia" name="gls_DescripcionMercancia" class="form-control" ></textarea>
											<br><label for="gls_TipoMoneda" class="control-label">
												Tipo de moneda:
											</label>
												<br><select id="gls_TipoMoneda" name="gls_TipoMoneda" class="form-control ">
													<option value="EUR">Euro</option>
													<option value="USD">Dolar Estadounidense</option>
													</select>
											<br><label for="gls_TipoContenido" class="control-label">
												Tipo de contenido:
											</label>
												<br><select id="gls_TipoContenido" name="gls_TipoContenido" class="form-control ">
													<option value="NON_DOCUMENTS">Productos/mercancías</option>
													<option value="DOCUMENTS_ONLY">Documentos</option>
												</select>
											<br><label for="gls_ValorMercancia" class="control-label">
												Valor de la mercancia:
											</label>
												<br><input type="number" id="gls_ValorMercancia" name="gls_ValorMercancia" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
											<br><label for="gls_ValorAduana" class="control-label">
												Valor declarado en aduana:
											</label>
												<br><input type="number" id="gls_ValorAduana" name="gls_ValorAduana" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
											<br><label for="gls_Estado" class="control-label">
												Estado de USA o Canadá si el destino es uno de estos países:
											</label>
												<br><input type="text" id="gls_Estado" name="gls_Estado" class="form-control" />
											<br><label for="gls_gepschedule" class="control-label">
												Tipo de servicio:
											</label>
												<br><select id="gls_gepschedule" name="gls_gepschedule" class="form-control">
													<option value="17">Priority</option>
													<option value="16">Economy</option>
												</select>
											<br><label for="gls_Packaging" class="control-label">
												Tipo de paquete:
											</label>
												<br><select id="gls_Packaging" name="gls_Packaging" class="form-control">
													<option value="0">Sobre</option>
													<option value="1">Paquete</option>
													<option value="2">FEDEX Pak. Sobre Fedex, de 0.5 a 2.5 Kg , + info consulte a su comercial</option>
												</select>
											<script>
											jQuery('.gepForm{$pedido.id_order} #gls_gepschedule').on('change', function() {
												if (jQuery(this).val() === '16') {
													jQuery('.gepForm{$pedido.id_order} #gls_Packaging').val('1').prop('disabled', true);
												} else {
													jQuery('.gepForm{$pedido.id_order} #gls_Packaging').prop('disabled', false);
												}
											});
											</script>
											<br><label for="gls_NotEntregas" class="control-label">
												Email para la notificación de las entregas:
											</label>
												<br><input type="email" id="gls_NotEntregas" name="gls_NotEntregas" class="form-control"  />
											<br><label for="gls_SeguroVoluntario" class="control-label">
												Seguro voluntario:
											</label>
												<br><select id="gls_SeguroVoluntario" name="gls_SeguroVoluntario" class="form-control">
													<option value="true">Se aplica seguro</option>
													<option value="false">No se aplica seguro</option>
												</select>
											<br><label for="gls_NotIncidencias" class="control-label">
												Email para la notificación de las incidencias:
											</label>
												<br><input type="email" id="gls_NotIncidencias" name="gls_NotIncidencias" class="form-control"  />


											<label class="" for="gls_peso_user">{l s='Peso' mod='glsshipping'}</label>
											<input type="text" id="gls_peso_user" name="gls_peso_user" title="Peso" alt="Peso" placeholder="Peso" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.peso}" />
											
									{else}
									
									<div class="col-md-6">
									{if $pedido.iseuro|default:false}
										<input type="hidden" id="gls_peso" name="gls_bultos_user" value="1" />
										<input type="hidden" id="gls_rcs_user" name="gls_rcs_user" value="" />
										<input type="hidden" id="gls_retorno" name="gls_retorno" value="0" />
										<input type="hidden" id="gls_vsec_user" name="gls_vsec_user" value="0" />
										<label class="" for="gls_incoterm_user">{l s='Incoterm' mod='glsshipping'} </label>
                                        <select id="gls_incoterm_user" name="gls_incoterm_user" title="Incoterm" alt="Incoterm" class="form-control" data-toggle="tooltip" data-placement="top">
											<option value="0" {if $gls_incoterm==0} selected="selected"{/if}>-</option>
											<option value="10" {if $gls_incoterm==10} selected="selected"{/if}>Incoterm 10 DDP. COSTES REMITENTE: transporte,despacho,aranceles, impuestos. COSTES DESTINATARIO: no tiene costes</option>
											<option value="20" {if $gls_incoterm==20} selected="selected"{/if}>Incoterm 20 DAP. COSTES REMITENTE: transporte. COSTES DESTINATARIO: despacho, aranceles e impuestos</option>
											<option value="25" {if $gls_incoterm==25} selected="selected"{/if}>Incoterm 25 Secure DDU/DAP. COSTES REMITENTE: transporte. COSTES DESTINATARIO: despachos, aranceles e impuestos</option>
											<option value="30" {if $gls_incoterm==30} selected="selected"{/if}>Incoterm 30 DDP, I.V.A. no pagado . COSTES REMITENTE: transporte,despacho, aranceles. COSTES DESTINATARIO: impuestos</option>
											<option value="40" {if $gls_incoterm==40} selected="selected"{/if}>Incoterm 40 DAP, despachado. COSTES REMITENTE: transporte, despacho. COSTES DESTINATARIO: aranceles, impuestos</option>
											<option value="50" {if $gls_incoterm==50} selected="selected"{/if}>Incoterm 50c DDP, bajo valor . COSTES REMITENTE: transporte, despacho. COSTES DESTINATARIO: no tiene costes</option>
											<option value="18" {if $gls_incoterm==18} selected="selected"{/if}>Incoterm 18 (DDP, VAT pre-registration). Delivered free, duty paid, VAT paid - the shipper does pay all costs, for importers no cost ocurr.</option>
										</select>
									</div>
									<div class="col-md-6">
										{if $gls_mulebp}
										<label class="" for="gls_bultos_user">{l s='Bultos' mod='glsshipping'}</label>
                                        <input type="number" id="gls_bultos_user" name="gls_bultos_user" title="Bultos" alt="Bultos" placeholder="Bultos" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.bultos}" />
										{else}
										<input type="hidden" id="gls_bultos_user" name="gls_bultos_user" value="1" />
										{/if}
									{else}
									
										<label class="" for="gls_retorno">{l s='Retorno' mod='glsshipping'} </label>
                                        <select id="gls_retorno" name="gls_retorno" title="Retorno" alt="Retorno" class="form-control" data-toggle="tooltip" data-placement="top">
											<option value="0"{if $pedido.retorno==0} selected="selected"{/if}>{l s='Sin retorno' mod='glsshipping'}</option>
											<option value="1"{if $pedido.retorno==1} selected="selected"{/if}>{l s='Retorno obligatorio' mod='glsshipping'}</option>
											<option value="2"{if $pedido.retorno==2} selected="selected"{/if}>{l s='Retorno opcional' mod='glsshipping'}</option>
										</select>
										
										<label class="" for="gls_peso_user">{l s='Peso' mod='glsshipping'}</label>
                                        <input type="text" id="gls_peso_user" name="gls_peso_user" title="Peso" alt="Peso" placeholder="Peso" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.peso}" />
										
										<label class="" for="gls_bultos_user">{l s='Bultos' mod='glsshipping'}</label>
                                        <input type="number" id="gls_bultos_user" name="gls_bultos_user" title="Bultos" alt="Bultos" placeholder="Bultos" class="form-control" data-toggle="tooltip" data-placement="top" value="{$pedido.bultos}" />
										
									</div>
									<div class="col-md-6">
										<label class="" for="gls_rcs_user">{l s='RCS' mod='glsshipping'}</label>
                                        <select id="gls_rcs_user" name="gls_rcs_user" title="RCS" alt="RCS"  class="form-control" data-toggle="tooltip" data-placement="top" placeholder="RCS">
											<option value="">RCS</option>
											<option value="0"{if $pedido.rcs=='0'} selected="selected"{/if}>{l s='No' mod='glsshipping'}</option>
											<option value="1"{if $pedido.rcs=='1'} selected="selected"{/if}>{l s='Si' mod='glsshipping'}</option>
										</select>
										
										<label class="" for="gls_vsec_user">{l s='Valor asegurado' mod='glsshipping'}</label>
										<input type="text" id="gls_vsec_user" name="gls_vsec_user" class="form-control " placeholder="Valor asegurado"  value="{$pedido.vsec}" />
									{/if}
								{/if}
										
										<label class="" for="gls_dorig_user">{l s='Dpto. origen' mod='glsshipping'}</label>
										<input type="text" id="gls_dorig_user" name="gls_dorig_user" class="form-control " placeholder="Dpto. origen"  value="{$pedido.dorig}" />
                                    </div>
                                    </div>
									
									<div class="row">
									<div class="col-md-12">
										<label class="" for="gls_observaciones_user">{l s='Observaciones' mod='glsshipping'}</label>
										<textarea id="gls_observaciones_user" name="gls_observaciones_user" class="form-control " placeholder="Observaciones">{$pedido.observaciones}</textarea>
                                    </div>
                                    </div>
									
                                    </div>
									<div class="container">
									<div class="row">
									<div class="col-md-12">
										<p>&nbsp;</p>
										<input type="submit" id="enviar" name="enviar" value="{l s='Enviar' mod='glsshipping'}" title="Generar etiqueta" alt="Generar etiqueta" class="btn btn-primary" />
                                        <input type="hidden" id="id_order_envio" name="id_order_envio" value="{$pedido.id_envio_order}" />
                                        <input type="hidden" id="option" name="option" value="reetiqueta" />
                                        <input type="hidden" id="token" name="token" value="{$token}" />
                                        <input type="hidden" id="tab" name="tab" value="Pedidos" />
                                        <input type="hidden" id="controller" name="controller" value="AdminGlsshipping" />

                                    </div>
                                    </div>
                                    </div>
									
									
                                    </div>
                               </form>
                           {/if}
                       </td>
                   </tr>
               {/foreach}

              </tbody>
            </table>
            
{else}
    <div class="alert alert-warning">
        <h3>No hay ordenes de pedido para GLS</h3>
    </div>
{/if}            
            
            
        </div>
    </div>
    </div>
	<div role="tabpanel" class="tab-pane{if $activetab == 'Manifest'} active{/if}" id="Manifiest">
		<div class="row">
			<div class="col-lg-12">&nbsp;</div>
		</div>
		<div class="row">
			<form action="#" method="post">
			<div class="col-lg-6">
				<div class="date_range row">
				
					<div class="input-group fixed-width-md pull-left">
						<input type="text" class="filter datepicker date-input form-control" id="local_0" name="local[0]"  placeholder="{l s='From' mod='glsshipping'}" />
						<input type="hidden" id="date_0" name="date[0]" value="{$date_0}">
						<span class="input-group-addon">
							<i class="icon-calendar"></i>
						</span>
					</div>
					<div class="input-group fixed-width-md pull-left">
						<input type="text" class="filter datepicker date-input form-control" id="local_1" name="local[1]"  placeholder="{l s='To' mod='glsshipping'}" />
						<input type="hidden" id="date_1" name="date[1]" value="{$date_1}">
						<span class="input-group-addon">
							<i class="icon-calendar"></i>
						</span>
					</div>
					<span class="pull-left">
					<button type="button"  class="btn btn-default" onclick="document.location.href='index.php?controller=AdminGlsshipping&tab=Manifest&token={$token}&date_0='+$('#date_0').val()+'&date_1='+$('#date_1').val();"
					>
						<i class="icon-search"></i> {l s='Search' mod='glsshipping'}
					</button>
					<button type="submit" id="submitFilterButton" name="submitFilter" class="btn btn-default"
					onclick="document.location.href='index.php?controller=AdminGlsshipping&tab=Manifest&token={$token}&date_0='+$('#date_0').val()+'&date_1='+$('#date_1').val()+'&grouped=1';"
					>
						<i class="icon-search"></i> {l s='Agrupado' mod='glsshipping'}
					</button>

				</span>
					<script>
						$(function() {
							var dateStart = $.datepicker.parseDate('yy-mm-dd',$("#date_0").val());
							var dateEnd = $.datepicker.parseDate('yy-mm-dd',$("#date_1").val());
							$("#local_0").datepicker("option", "altField", "#date_0");
							$("#local_1").datepicker("option", "altField", "#date_1");
							if (dateStart !== null){
								$("#local_0").datepicker("setDate", dateStart);
							}
							if (dateEnd !== null){
								$("#local_1").datepicker("setDate", dateEnd);
							}
						});
					</script>
				
				</div>
			</div>
			<div class="col-lg-6">
			{if $mpedidos}
			{if $grouped}
			{literal}
				<span class="pull-right">
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2g').tableExport({type:'pdf',escape:'false',pdfFontSize:10});"
					>PDF</button>
				
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2g').tableExport({type:'csv',escape:'false',htmlContent:'true'});"
					>Excel</button>
				
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2g').print({addGlobalStyles : true,prepend:'<p><img src=\'{/literal}{$module_base}{literal}logo.png\'/></p><table class=\'glsEnvios2\'><thead><tr><th>Manifiesto de carga</th></tr><tr><th>{/literal}{$today}{literal}</th></tr></thead></table>'});"
					>{/literal}{l s='Imprimir' mod='glsshipping'}{literal}</button>
				</span>
			{/literal}
			{else}
			{literal}
				<span class="pull-right">
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2').tableExport({type:'pdf',escape:'false',pdfFontSize:10});"
					>PDF</button>
				
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2').tableExport({type:'csv',escape:'false',htmlContent:'true'});"
					>Excel</button>
				
					<button type="button" class="btn btn-lg btn-primary"
					onclick="$('#glsEnvios2').print({addGlobalStyles : true,prepend:'<p><img src=\'{/literal}{$module_base}{literal}logo.png\'/></p><table class=\'glsEnvios2\'><thead><tr><th>Manifiesto de carga</th></tr><tr><th>{/literal}{$today}{literal}</th></tr></thead></table>'});"
					>{/literal}{l s='Imprimir' mod='glsshipping'}{literal}</button>
				</span>
			{/literal}
			{/if}
			{/if}
			</div>
			</form>
		</div>
		<div class="row">
			{if $grouped}
            <table class="table text-center grid-table js-grid-table" id="glsEnvios2g">
			<tbody>
				<tr class="head">
					<td>{l s='Cod. barras' mod='glsshipping'}</td>
					<td>{l s='Pedido' mod='glsshipping'}</td>
					<td>{l s='Referencia' mod='glsshipping'}</td>
					<td>{l s='Referencia N' mod='glsshipping'}</td>
					<td>{l s='Bultos' mod='glsshipping'}</td>
					<td>{l s='Destinatario' mod='glsshipping'}</td>
					<td>{l s='Dirección' mod='glsshipping'}</td>
					<td>{l s='CP' mod='glsshipping'}</td>
					<td>{l s='Población' mod='glsshipping'}</td>
				</tr>
				{foreach from=$mpedidos key=m item=mpedido}
				<tr>
					<td>{$mpedido.codigo_envio}</td>
					<td>{$mpedido.id_order}</td>
					<td>{$mpedido.reference}</td>
					<td>{$mpedido.num_albaran}</td>
					<td>{$mpedido.bultos}</td>
					<td>{$mpedido.firstname} {$mpedido.lastname}</td>
					<td>{$mpedido.address1} {$mpedido.address2}</td>
					<td>{$mpedido.postcode} </td>
					<td>{$mpedido.city}</td>
				</tr>
				<tr class="separator">
					<td colspan="9">
					</td>
				</tr>
				{/foreach}
				<tr class="separator">
					<td colspan="4">{l s='TOTAL BULTOS' mod='glsshipping'}</td>
					<td>{$totalbultos}</td>
					<td colspan="4"></td>
				</tr>
			{else}
			<table class="grid-table js-grid-table table" id="glsEnvios2">
			<thead>
			<tr>
			<th></th>
			<th></th>
			<th></th>
			</tr>
			</thead>
			<tbody>
			{foreach from=$mpedidos key=m item=mpedido}
				<tr class="head">
					<td>{l s='Codigo GLS:' mod='glsshipping'} {$mpedido.codigo_envio}</td>
					<td>{l s='Referencia:' mod='glsshipping'} {$mpedido.reference}</td>
					<td>{if $mpedido.num_albaran != ''}{l s='Referencia N:' mod='glsshipping'} {$mpedido.num_albaran}{/if}</td>
					<td>{l s='Total:' mod='glsshipping'} {$mpedido.total_paid_real}</td>
				</tr>
				<tr>
				<td></td>
					<td>
						{l s='Información de la entrega:' mod='glsshipping'} 
					</td>
				<td></td>
				<td></td>
				</tr>
				<tr>
				<td></td>
					<td>
						{$mpedido.firstname} {$mpedido.lastname}
					</td>
					<td></td>
					<td></td>
				</tr>
				<tr>
				<td></td>
					<td>
						{$mpedido.address1} {$mpedido.address2}
					</td>
					<td></td>
					<td></td>
				</tr>
				<tr>
				<td></td>
					<td>
						{$mpedido.postcode} - {$mpedido.city}
					</td>
					<td></td>
					<td></td>
				</tr>
				<tr>
				<td></td>
					<td>
						{if $mpedido.phone_mobile}{$mpedido.phone_mobile}{else}{$mpedido.phone}{/if}
					</td>
					<td></td>
					<td></td>
				</tr>
				<tr class="separator">
					<td>
					</td>
					<td></td>
					<td></td>
					<td></td>
				</tr>
				{/foreach}
				{/if}
			</tbody>
			</table>
		</div>
    </div>
	
	
	<div role="tabpanel" class="tab-pane{if $activetab == 'ShopReturn'} active{/if}" id="ShopReturn">
	<div class="row">
			<div class="col-lg-12">
            {if $erroresgls}
				<div class="alert alert-danger">
					{foreach from=$erroresgls key=s item=e}
					<p>{$e}</p>
					{/foreach}
				</div>
            {/if}
			</div>
		</div>
    <div class="row">
        <div class="col-lg-12">

{if $devoluciones}
        
            <table class="grid-table js-grid-table table" id="glsShopReturn">
              <thead>
                <tr>
                  <th>{l s='ID' mod='glsshipping'}</th>
                  <th>{l s='Pedido/Referencia' mod='glsshipping'}</th>
                  <th>{l s='Estado' mod='glsshipping'}</th>
                  <th>{l s='Cliente' mod='glsshipping'}</th>
                  <th>{l s='Fecha' mod='glsshipping'}</th>
                  <th>{l s='Código Envío' mod='glsshipping'}</th>
                  <th>{l s='Seguimiento' mod='glsshipping'}</th>
                </tr>
              </thead>
              <tbody>
               {foreach from=$devoluciones key=o item=devolucion}
                   <tr>
                       <td>{$devolucion.id_shopreturn}</td>
                       <td>{if $devolucion.id_order > 0}{$devolucion.id_order}{else}{$devolucion.referencia}{/if}</td>
                       <td>
						<span class="label-tooltip" data-toggle="tooltip" title="{$devolucion.state_history}">
							{$devolucion.estado|default:''} ({$devolucion.current_state|default:''})
						</span>
					   </td>
                       <td>{$devolucion.parcel_nombre}</td>
                       <td>{$devolucion.fecha}</td>
                       <td>{$devolucion.codigo_envio}</td>
                       <td>
						{if $devolucion.url_track}
							<a href="{$devolucion.url_track}" title="Seguimiento de envío" target="_blank">
								<i class="icon-screenshot"></i>
							</a>
						{/if}
                       </td>						 
                   </tr>
               {/foreach}

              </tbody>
            </table>
            
{else}
    <div class="alert alert-warning">
        <h3>No hay Shopreturn</h3>
    </div>
{/if}            
            
            
        </div>
    </div>
    </div>
	
		<div role="tabpanel" class="tab-pane{if $activetab == 'Collect'} active{/if}" id="Collect">
		<div class="row">
			<div class="col-lg-12">
			<p>&nbsp;</p>
			</div>
		</div>
		<div class="row">
			<div class="col-lg-12">
				{if $validCollect && $dateCollect > 0}
					<p>{l s='Última solicitud de recogida:' mod='glsshipping'} {$dateCollect|date_format:"%d/%m/%y"}</p>			
					<p><a class="btn btn-default" href="index.php?controller=AdminGlsshipping&tab=Collect&option=callcollect&token={$smarty.get.token}">{l s='Solicitar recogida' mod='glsshipping'}</a></p>
				{elseif $validCollect}
					<p><a class="btn btn-default" href="index.php?controller=AdminGlsshipping&tab=Collect&option=callcollect&token={$smarty.get.token}">{l s='Solicitar recogida' mod='glsshipping'}</a></p>
				{else}
					<p>{l s='Última solicitud de recogida:' mod='glsshipping'} {$dateCollect|date_format:"%d/%m/%y"}</p>
					<p>{l s='Debe esperar hasta próximo día hábil para solicitar de nuevo la recogida.' mod='glsshipping'}</p>			
					
				{/if}
			</div>
		</div>
    </div>
	
	<div role="tabpanel" class="tab-pane{if $activetab == 'addShopReturn'} active{/if}" id="addShopReturn">
		<div class="row">
			<div class="col-lg-12">
			<p>&nbsp;</p>
			</div>
		</div>
		<div class="row">
			<div class="col-lg-12">
				
				<div class="wrap gls-shopreturn">
					<form id="formulario-shopreturn" method="post">
					<fieldset>
						<legend>Datos de remitente</legend>
						<label for="nombre">Nombre:</label>
						<input type="text" id="gls_sp_nombre" name="nombre" required><br><br>


						<label for="calle">Calle:</label>
						<input type="text" id="gls_sp_calle" name="calle" required><br><br>

						<label for="ciudad">Ciudad:</label>
						<input type="text" id="gls_sp_ciudad" name="ciudad" required><br><br>

						<label for="cp">Código Postal:</label>
						<input type="text" id="gls_sp_cp" name="cp" required><br><br>

						<label for="pais">País:</label>
						<select id="gls_sp_pais" name="pais" required>
							<option value="ES">España</option>
							<option value="PT">Portugal</option>
						</select>
						<br><br>

						<label for="telefono">Teléfono:</label>
						<input type="tel" id="gls_sp_telefono" name="telefono" required><br><br>

						<label for="email">Email:</label>
						<input type="email" id="gls_sp_email" name="email" required><br><br>
					
						<label for="peso">Peso:</label>
						<input type="number" step="0.01" id="gls_sp_peso" name="peso" required><br><br>
						
						<label for="calle">Referencia:</label>
						<input type="text" id="gls_sp_referencia" name="referencia" placeholder="Opcional"><br><br>
						
						<label for="observaciones">Observaciones:</label>
						<textarea name="observaciones" id="gls_sp_observaciones" placeholder="Opcional"></textarea><br><br>
					</form>
					<input type="hidden" id="gls_sp_codigo" name="codigo" required>
					<input type="hidden" id="gls_sp_nombre_parcel" name="nombre_parcel" required>
					<div id="parcelinfo-container-second">
						<input id="selectParcelBtn" class="button wp-element-button btn btn-default" type="button" value="Elegir un punto de recogida (opcional)" onclick="abrirIframeGLS()" />
						<input id="Red" type="hidden" name="Red" value="-1" />
						<br>
						<div id="parcelinfo">
						</div>
					</div>
					<br><br>
					<input id="saveBtn" class="button wp-element-button btn btn-default" type="button" value="Guardar" onclick="saveReturn()" />

				</div>  
				 
				<script type="text/javascript">
				var datosShopreturn = {}; 

				jQuery(document).ready(function($) {
				
					datosShopreturn.codigo = $('#gls_sp_codigo').val();
					datosShopreturn.nombre = $('#gls_sp_nombre').val();
					datosShopreturn.nombre_parcel = $('#gls_sp_nombre_parcel').val();
					datosShopreturn.calle = $('#gls_sp_calle').val();
					datosShopreturn.ciudad = $('#gls_sp_ciudad').val();
					datosShopreturn.cp = $('#gls_sp_cp').val();
					datosShopreturn.pais = $('#gls_sp_pais').val();
					datosShopreturn.telefono = $('#gls_sp_telefono').val();
					datosShopreturn.email = $('#gls_sp_email').val();
					datosShopreturn.peso = $('#gls_sp_peso').val();
					datosShopreturn.referencia = $('#gls_sp_referencia').val();
					datosShopreturn.observaciones = $('#gls_sp_observaciones').val();
					
					if(datosShopreturn.pais == 'ES'){
						datosShopreturn.redes = '{$redesES}';
					} else {
						datosShopreturn.redes = '{$redesPT}';
					}
					
					function updateSelectParcelBtnState(){
						var nombre = $.trim($('#gls_sp_nombre').val() || '');
						var calle = $.trim($('#gls_sp_calle').val() || '');
						var ciudad = $.trim($('#gls_sp_ciudad').val() || '');
						var cp = $.trim($('#gls_sp_cp').val() || '');
						var btn = $('#selectParcelBtn');
						if(nombre !== '' && calle !== '' && ciudad !== '' && cp !== ''){
							btn.prop('disabled', false).removeClass('disabled').css('cursor','pointer');
						} else {
							btn.prop('disabled', true).addClass('disabled').css('cursor','not-allowed');
						}
					}

					$('#formulario-shopreturn').on('input', function() {
						
						jQuery('#formulario-shopreturn input').each(function(){
							if (jQuery(this).val() != ''){
								var elId = jQuery(this).attr('id');
								jQuery('#'+elId).css('border-color','#ccc');
							}
						});
						
						datosShopreturn.codigo = $('#gls_sp_codigo').val();
						datosShopreturn.nombre = $('#gls_sp_nombre').val();
						datosShopreturn.nombre_parcel = $('#gls_sp_nombre_parcel').val();
						datosShopreturn.calle = $('#gls_sp_calle').val();
						datosShopreturn.ciudad = $('#gls_sp_ciudad').val();
						datosShopreturn.cp = $('#gls_sp_cp').val();
						datosShopreturn.pais = $('#gls_sp_pais').val();
						datosShopreturn.telefono = $('#gls_sp_telefono').val();
						datosShopreturn.email = $('#gls_sp_email').val();
						datosShopreturn.peso = $('#gls_sp_peso').val();
						datosShopreturn.referencia = $('#gls_sp_referencia').val();
						datosShopreturn.observaciones = $('#gls_sp_observaciones').val();
						
						if (datosShopreturn.pais == 'ES'){
							datosShopreturn.redes = '{$redesES}';
						} else {
							datosShopreturn.redes = '{$redesPT}';
						}
				
						updateSelectParcelBtnState();
					});

					// initial state
					updateSelectParcelBtnState();

				});
				</script>
					<script type="text/javascript">
						// URLs injected by Smarty (keep outside literal)
						var orders_ajax_url = '{$ajax_url}';
						var gls_save_ajax_url = '{$ajax_url}';
					</script>
					{literal}
					<script type="text/javascript">
						// Modal-based OpenStreetMap selector (replaces iframe/lity)
						function abrirIframeGLS(){
							// ensure datosShopreturn exists
							if (!window.datosShopreturn) window.datosShopreturn = {};

							var ordersParcelsData = [];
							var ordersMap = null;
							var ordersMarkers = [];

							// create modal markup if missing
							if(!document.getElementById('gls-map-modal-orders')){
								var div = document.createElement('div');
								div.id = 'gls-map-modal-orders';
								div.style.display = 'none';
								div.style.position = 'fixed';
								div.style.left = '50%';
								div.style.top = '50%';
								div.style.transform = 'translate(-50%,-50%)';
								div.style.zIndex = 2000;
								div.style.background = '#fff';
								div.style.border = '1px solid #ccc';
								div.style.padding = '12px';
								div.style.width = '80vw';
								div.style.height = '600px';
								div.style.boxShadow = '0 6px 24px rgba(0,0,0,0.2)';
								div.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center;"><h4 style="margin:0">Seleccionar punto de recogida</h4><button type="button" class="btn btn-secondary" style="background-color: #007bff;color: white;padding: 10px 15px;border: none;" id="gls-map-close-orders">Cerrar</button></div><div id="gls-orders-pickup-map" style="width:100%; height:calc(100% - 48px); margin-top:10px; border:1px solid #eee; border-radius:6px;"></div>';
								document.body.appendChild(div);
								document.getElementById('gls-map-close-orders').addEventListener('click', function(){
									document.getElementById('gls-map-modal-orders').style.display = 'none';
									try{ ordersMap && ordersMap.remove(); }catch(e){}
									ordersMap = null; ordersMarkers = []; ordersParcelsData = [];
								});
							}

							function ensureLeaflet(cb){
								if(window.L) return cb();
								if(!document.querySelector('link[href*="leaflet"]')){
									var lcss = document.createElement('link');
									lcss.rel = 'stylesheet';
									lcss.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
									document.head.appendChild(lcss);
								}
								if(!document.querySelector('script[data-leaflet]')){
									var s = document.createElement('script');
									s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
									s.setAttribute('data-leaflet','1');
									s.onload = function(){ cb(); };
									document.body.appendChild(s);
								} else {
									var t = setInterval(function(){ if(window.L){ clearInterval(t); cb(); } }, 50);
								}
							}

							function normalizeOrdersParcels(){
								try{ if(typeof ordersParcelsData === 'string') ordersParcelsData = JSON.parse(ordersParcelsData); }catch(e){ ordersParcelsData = []; }
								if(!Array.isArray(ordersParcelsData)) ordersParcelsData = [];
								for(var i=0;i<ordersParcelsData.length;i++){
									var p = ordersParcelsData[i] || {};
									if(!p.codigo && p.code) p.codigo = p.code;
									if(!p.nombre && p.name) p.nombre = p.name;
									if(!p.direccion && p.address) p.direccion = p.address;
									if(!p.localidad && p.city) p.localidad = p.city;
									if(!p.cp && p.zip) p.cp = p.zip;
									if(!p.lat && (p.lat || p.latitude || p.latitud)) p.lat = p.lat || p.latitude || p.latitud;
									if(!p.lng && (p.lng || p.lon || p.longitude || p.longitud)) p.lng = p.lng || p.lon || p.longitude || p.longitud;
									ordersParcelsData[i] = p;
								}
							}

							function addOrdersPickupPoints(){
								ordersMarkers.forEach(function(m){ try{ ordersMap.removeLayer(m); }catch(e){} }); ordersMarkers = [];
								var bounds = [];
								if(ordersParcelsData && ordersParcelsData.length){
									ordersParcelsData.forEach(function(p, i){
										var lat = p.lat || p.latitude || p.latitud || p.y || p[0] || (p.location && p.location.lat);
										var lng = p.lng || p.lon || p.longitude || p.longitud || p.x || p[1] || (p.location && p.location.lng);
										if(lat !== undefined && lat !== null) lat = String(lat).replace(',', '.').trim();
										if(lng !== undefined && lng !== null) lng = String(lng).replace(',', '.').trim();
										if(typeof lat === 'string') lat = lat.replace(/[^0-9\.\-]/g, '');
										if(typeof lng === 'string') lng = lng.replace(/[^0-9\.\-]/g, '');
										var latF = parseFloat(lat), lngF = parseFloat(lng);
										if(isNaN(latF) || isNaN(lngF)){
											var latTry = parseFloat(lng), lngTry = parseFloat(lat);
											if(!isNaN(latTry) && !isNaN(lngTry)){
												latF = latTry; lngF = lngTry;
											}
										}
										if(isNaN(latF) || isNaN(lngF)){
											try{ console.warn('[gls] parcel missing/invalid coords at index', i, p); }catch(e){}
										} else {
											try{
												var marker = L.marker([latF, lngF]).addTo(ordersMap).bindPopup(ordersCreatePopupWithIndex(p, i));
												ordersMarkers.push(marker);
												bounds.push([latF, lngF]);
											}catch(e){ console.error('[gls] error adding marker', e, p); }
										}
									});
									if(bounds.length) ordersMap.fitBounds(bounds, {padding:[20,20]});
								}
							}

							function ordersCreatePopupWithIndex(p, idx){
								var nombre = p.nombre || p.name || '';
								var direccion = p.direccion || p.address || '';
								var localidad = p.localidad || p.city || '';
								var cp = p.cp || p.zip || '';
								var content = '<div style="min-width:220px">';
								content += '<h4>'+nombre+'</h4>';
								if(direccion) content += '<p>'+direccion+'</p>';
								content += '<p>'+ cp + ' ' + localidad +'</p>';
								content += '<br><button class="button btn-select-parcel" style="background-color: #007bff;color: white;padding: 10px 15px;border: none;" data-idx="'+idx+'">Seleccionar</button>';
								content += '</div>';
								return content;
							}

							function ordersSelectPickup(p){
								try{
									var codigo = p.codigo || p.code || p.id || '';
									var nombre = p.nombre || p.name || '';
									var direccion = p.direccion || p.address || '';
									var cp = p.cp || p.zip || '';
									var localidad = p.localidad || p.city || '';
									datosShopreturn.codigo = codigo;
									datosShopreturn.nombre_parcel = nombre;
									datosShopreturn.calle = datosShopreturn.calle || '';
									datosShopreturn.cp = datosShopreturn.cp || '';
									jQuery('#gls_sp_codigo').val(codigo);
									jQuery('#gls_sp_nombre_parcel').val(nombre);
									var msg = '<div class="panel-info" style="margin-top: 15px;border:1px solid #dddddd"><div class="panel-heading" style="padding: 1.5rem"><h5 class="panel-title">Punto de recogida seleccionado</h5></div>'
										+ '<div class="parcel-body" style="padding: 1.5rem">' 
										+ nombre + '<br>'
										+ direccion + '<br>'
										+ cp + ' ' + localidad + '<br>'
										+ '</div></div>';
									if(datosShopreturn.nombre != ''){
										document.getElementById('parcelinfo').innerHTML = msg;
									}
								}catch(e){}
								// close modal
								document.getElementById('gls-map-modal-orders').style.display = 'none';
								try{ ordersMap && ordersMap.remove(); }catch(e){}
								ordersMap = null; ordersParcelsData = []; ordersMarkers = [];
							}

							// delegation for select buttons
							document.body.addEventListener('click', function(e){
								if(e.target && e.target.matches('#gls-map-modal-orders .btn-select-parcel')){
									var idx = e.target.getAttribute('data-idx');
									var p = ordersParcelsData[parseInt(idx,10)];
									if(p) ordersSelectPickup(p);
								}
							});

							// fetch parcels and open modal
							// include form data from the shopreturn form so server can filter/return relevant parcels
							var _formData = '';
							if (jQuery('#formulario-shopreturn').length) {
								_formData = jQuery('#formulario-shopreturn').serialize();
							}
							jQuery.post(orders_ajax_url, _formData + (_formData ? '&' : '') + 'action=gls_get_parcels_admin', function(resp){
								try{ ordersParcelsData = resp.parcels || resp || []; }catch(e){ ordersParcelsData = []; }
								try{ console.log('[gls] parcels response count:', (ordersParcelsData && ordersParcelsData.length) || 0); }catch(e){}
								ensureLeaflet(function(){
									document.getElementById('gls-map-modal-orders').style.display = 'block';
									if(!ordersMap){
										ordersMap = L.map('gls-orders-pickup-map').setView([40.4168, -3.7038], 6);
										//L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors, © CARTO' }).addTo(ordersMap);
										L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
											attribution: '',
											maxZoom: 19
										}).addTo(ordersMap);
									} else {
										setTimeout(function(){ try{ ordersMap.invalidateSize(true); }catch(e){} }, 200);
									}
									normalizeOrdersParcels();
									addOrdersPickupPoints();
								});
							}, 'json').fail(function(){
								// on fail show modal empty map
								ensureLeaflet(function(){
									document.getElementById('gls-map-modal-orders').style.display = 'block';
									if(!ordersMap){
										ordersMap = L.map('gls-orders-pickup-map').setView([40.4168, -3.7038], 6);
										//L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors, © CARTO' }).addTo(ordersMap);
										L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
											attribution: '',
											maxZoom: 19
										}).addTo(ordersMap);
									} else {
										setTimeout(function(){ try{ ordersMap.invalidateSize(true); }catch(e){} }, 200);
									}
								});
							});
						}

						function saveReturn(){
							var error = false;
							jQuery('#formulario-shopreturn input').each(function(){
								if (jQuery(this).attr('name') != 'codigo' && jQuery(this).attr('name') != 'nombre_parcel' && jQuery(this).attr('name') != 'referencia') {
									if (jQuery(this).val() == ''){
										console.log(jQuery(this).attr('name'));
										var elId = jQuery(this).attr('id');
										jQuery('#'+elId).css('border-color','red');
										error = true;
									}
								}
							});

							if (error) return;

							jQuery('#saveBtn').attr('disabled','disabled');

							jQuery.post(
								gls_save_ajax_url,
								{
									'action': 'gls_save_parcel_devolucion',
									'data': {
											order_id: null,
											codigo: datosShopreturn.codigo,
											nombre: datosShopreturn.nombre,
											nombre_parcel: datosShopreturn.nombre_parcel,
											direccion: datosShopreturn.calle,
											cp: datosShopreturn.cp,
											localidad: datosShopreturn.ciudad,
											pais: datosShopreturn.pais,
											phone: datosShopreturn.telefono,
											email: datosShopreturn.email,
											peso: datosShopreturn.peso,
											referencia: datosShopreturn.referencia,
											observaciones: datosShopreturn.observaciones
											},
									}
								).done(function() {
									document.location.href = document.location.href;
								});

						}
					</script>
					{/literal}
				<style>
				#formulario-shopreturn label {
					display: block;
					margin-bottom: 5px;
				}

				#formulario-shopreturn input[type="text"],
				#formulario-shopreturn select,
				#formulario-shopreturn input[type="tel"],
				#formulario-shopreturn input[type="number"],
				#formulario-shopreturn input[type="email"] {
					width: 50%;
					padding: 8px;
					margin-bottom: 5px;
					border: 1px solid #ccc;
				}

				#saveBtn,
				#selectParcelBtn {
					background-color: #007bff;
					color: white;
					padding: 10px 15px;
					border: none;
					cursor: pointer;
				}
				</style>				
				
				
				
				
				
				
			</div>
		</div>
    </div>
	
	
	
	
	
    </div>

</div>
		</div>
    </div>
    </div>

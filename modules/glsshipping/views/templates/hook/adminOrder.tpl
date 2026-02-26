<div class="card mt-2 row">
    <div class="col-lg-12">
        <div class="card mt-2 panel">
            <div class="card-header panel-heading">
                <h3 class="card-header-title">
					<i class="icon-truck"></i>
					{$gls_lopeta}
				</h3>
            </div>
			
			<div class="card-body">
            <div class="alert alert-warning">
                <p>{$mensaje}</p>
            </div>
			{if $isGEP}
            <div class="alert alert-info">
                 <p><strong>GlobalExpressParcel </strong> sólo permite envíos <strong>monobulto, sin retorno, sin reembolso y sin RCS.</strong></p>
            </div>
            <form id="gls_bultos" name="gls_bultos" title="" action="{$smarty.server.REQUEST_URI}" method="get" class="form-horizontal well hidden-print">
			<div class="row">
			
<div id="gepForm" class="col-lg-12">
	<br><label for="gls_DescripcionMercancia" class="control-label col-lg-3">
		Descripcion de la mercancía:
	</label>
		<br><textarea id="gls_DescripcionMercancia" name="gls_DescripcionMercancia" class="form-control" ></textarea>
	<br><label for="gls_TipoMoneda" class="control-label col-lg-3">
		Tipo de moneda:
	</label>
		<br><select id="gls_TipoMoneda" name="gls_TipoMoneda" class="form-control ">
			<option value="EUR">Euro</option>
			<option value="USD">Dolar Estadounidense</option>
			</select>
	<br><label for="gls_TipoContenido" class="control-label col-lg-3">
		Tipo de contenido:
	</label>
		<br><select id="gls_TipoContenido" name="gls_TipoContenido" class="form-control ">
			<option value="NON_DOCUMENTS">Productos/mercancías</option>
			<option value="DOCUMENTS_ONLY">Documentos</option>
		</select>
	<br><label for="gls_ValorMercancia" class="control-label col-lg-3">
		Valor de la mercancia:
	</label>
		<br><input type="number" id="gls_ValorMercancia" name="gls_ValorMercancia" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
	<br><label for="gls_ValorAduana" class="control-label col-lg-3">
		Valor declarado en aduana:
	</label>
		<br><input type="number" id="gls_ValorAduana" name="gls_ValorAduana" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value=""  />
	<br><label for="gls_Estado" class="control-label col-lg-3">
		Estado de USA o Canadá si el destino es uno de estos países:
	</label>
		<br><input type="text" id="gls_Estado" name="gls_Estado" class="form-control" />
	<br><label for="gls_gepschedule" class="control-label col-lg-3">
		Tipo de servicio:
	</label>
		<br><select id="gls_gepschedule" name="gls_gepschedule" class="form-control">
			<option value="17">Priority</option>
			<option value="16">Economy</option>
		</select>
	<br><label for="gls_Packaging" class="control-label col-lg-3">
		Tipo de paquete:
	</label>
		<br><select id="gls_Packaging" name="gls_Packaging" class="form-control">
			<option value="0">Sobre</option>
			<option value="1">Paquete</option>
			<option value="2">FEDEX Pak. Sobre Fedex, de 0.5 a 2.5 Kg , + info consulte a su comercial</option>
		</select>
	<script>
	jQuery('#gls_gepschedule').on('change', function() {
		if (jQuery(this).val() === '16') {
			jQuery('#gls_Packaging').val('1').prop('disabled', true);
		} else {
			jQuery('#gls_Packaging').prop('disabled', false);
		}
	});
	</script>
	<br><label for="gls_NotEntregas" class="control-label col-lg-3">
		Email para la notificación de las entregas:
	</label>
		<br><input type="email" id="gls_NotEntregas" name="gls_NotEntregas" class="form-control"  />
	<br><label for="gls_SeguroVoluntario" class="control-label col-lg-3">
		Seguro voluntario:
	</label>
		<br><select id="gls_SeguroVoluntario" name="gls_SeguroVoluntario" class="form-control">
			<option value="true">Se aplica seguro</option>
			<option value="false">No se aplica seguro</option>
		</select>
	<br><label for="gls_NotIncidencias" class="control-label col-lg-3">
		Email para la notificación de las incidencias:
	</label>
		<br><input type="email" id="gls_NotIncidencias" name="gls_NotIncidencias" class="form-control"  />


<div class="form-group">
	<label class="control-label col-lg-3" for="gls_retorno">{l s='Dep. origen' mod='glsshipping'}</label>
	<div class="col-lg-9">
			<input type="text" id="gls_dorig_user" name="gls_dorig_user" class="form-control " value="{$gls_dorig}" />
	</div>
</div>
<div class="form-group">
	<label for="gls_peso_user" class="control-label col-lg-3">
		{l s='Peso:' mod='glsshipping'}
	</label>
	<div class="col-lg-9">
			<input type="number" title="{l s='Peso:' mod='glsshipping'}" alt="{l s='Peso:' mod='glsshipping'}" id="gls_peso_user" name="gls_peso_user" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value="{$gls_def_peso}" />
	</div>
</div>
</div>
			{else}
			<div class="alert alert-info">
                <p>{$bultos_info}</p>
                <p>{$bultos_info_b}</p>
            </div>
            <form id="gls_bultos" name="gls_bultos" title="" action="{$smarty.server.REQUEST_URI}" method="get" class="form-horizontal well hidden-print">
			<div class="row">
				{if $openCarrier}
				<div class="col-lg-12">
					<div class="form-group">
						<label for="gls_service" class="control-label col-lg-3">
							{l s='Servicio:' mod='glsshipping'}
						</label>
						<div class="col-lg-9">  
							<select id="gls_service" name="gls_service" class="form-control ">
								<option value="0" selected="selected">-</option>
								<option value="gls10">Express10:30 (24 Horas)</option>
								<option value="gls14">Express14:00 (24 Horas)</option>
								<option value="gls24">Express19:00 (24 Horas)</option>
								<option value="buspar">BusinessParcel (24/48 Horas)</option>
								<option value="economy">EconomyParcel (48/72 Horas)</option>
								<option value="ebp">Eurobusiness Parcel</option>
								<option value="gbp">GlobalBusinessParcel</option>
								<option value="tracked24">Tracked24</option>
								<option value="maritimo">Carga Marítima</option>
								<option value="saturday">SaturdayService</option>
							</select>
						</div>
					</div>
				
				</div>
				{/if}
				{if $isEurobusinessparcel}
				 <input type="hidden" name="gls_retorno" value="0" />
				 <input type="hidden" name="gls_rcs_user" value="" />
				 <input type="hidden" name="gls_vsec_user" value="" />
				<div class="col-lg-6">
					<div class="form-group">
						<label class="control-label col-lg-3" for="gls_retorno">{l s='Dep. origen' mod='glsshipping'}</label>
						<div class="col-lg-9">
								<input type="text" id="gls_dorig_user" name="gls_dorig_user" class="form-control " value="{$gls_dorig}" />
						</div>
					</div>
					<div class="form-group">
						<label for="gls_peso_user" class="control-label col-lg-3">
							{l s='Peso:' mod='glsshipping'}
						</label>
						<div class="col-lg-9">
								<input type="number" title="{l s='Peso:' mod='glsshipping'}" alt="{l s='Peso:' mod='glsshipping'}" id="gls_peso_user" name="gls_peso_user" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value="{$gls_def_peso}" />
						</div>
					</div>
					{if $gls_mulebp}
					<div class="form-group">
						<label for="gls_bultos_user" class="control-label col-lg-3">
							{$bultos_message}:
						</label>
						<div class="col-lg-9">
								<input type="number" title="{$bultos_input_txt}" alt="{$bultos_input_txt}" id="gls_bultos_user" name="gls_bultos_user" pattern="[0-9]" class="form-control " value="{$gls_bultos}" />
						</div>
					</div>
					{else}
				 <input type="hidden" name="gls_bultos_user" value="1" />
					{/if}

				</div>
				<div class="col-lg-6">
					<div class="form-group">
						<label for="gls_incoterm_user" class="control-label col-lg-3">
							{l s='Incoterm:' mod='glsshipping'}
						</label>
						<div class="col-lg-9">
								<select id="gls_incoterm_user" name="gls_incoterm_user" class="form-control ">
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
					</div>
				{else}
				<div class="col-lg-6">
					<div class="form-group">
						<label class="control-label col-lg-3" for="gls_retorno">{l s='Retorno' mod='glsshipping'}</label>
						<div class="col-lg-9">
								<select id="gls_retorno" name="gls_retorno" title="Retorno" alt="Retorno" class="form-control" data-toggle="tooltip" data-placement="top">
									<option value="0"{if $gls_retorno==0} selected="selected"{/if}>{l s='Sin retorno' mod='glsshipping'}</option>
									<option value="1"{if $gls_retorno==1} selected="selected"{/if}>{l s='Retorno obligatorio' mod='glsshipping'}</option>
									<option value="2"{if $gls_retorno==2} selected="selected"{/if}>{l s='Retorno opcional' mod='glsshipping'}</option>
								</select>
						</div>
					</div>
					 <div class="form-group">
						<label class="control-label col-lg-3" for="gls_rcs_user">RCS</label>
						<div class="col-lg-9">
								<select name="gls_rcs_user" class="form-control" id="gls_rcs_user">
								<option></option>
								<option value="0" {if $gls_rcs=='0'} selected="selected"{/if}>{l s='No' mod='glsshipping'}</option>
								<option value="1" {if $gls_rcs=='1'} selected="selected"{/if}>{l s='Si' mod='glsshipping'}</option>
								</select>
						</div>
					</div>
					<div class="form-group">
						<label class="control-label col-lg-3" for="gls_vsec_user">{l s='Valor asegurado' mod='glsshipping'}</label>
						<div class="col-lg-9">
								<input type="text" id="gls_vsec_user" name="gls_vsec_user" class="form-control " value="{$gls_vsec}" />
						</div>
					</div>
					</div>
					<div class="col-lg-6">
					<div class="form-group">
						<label class="control-label col-lg-3" for="gls_retorno">{l s='Dep. origen' mod='glsshipping'}</label>
						<div class="col-lg-9">
								<input type="text" id="gls_dorig_user" name="gls_dorig_user" class="form-control " value="{$gls_dorig}" />
						</div>
					</div>
					<div class="form-group">
						<label for="gls_bultos_user" class="control-label col-lg-3">
							{$bultos_message}:
						</label>
						<div class="col-lg-9">
								<input type="number" title="{$bultos_input_txt}" alt="{$bultos_input_txt}" id="gls_bultos_user" name="gls_bultos_user" pattern="[0-9]" class="form-control " value="{$gls_bultos}" />
						</div>
					</div>
					<div class="form-group">
						<label for="gls_peso_user" class="control-label col-lg-3">
							{l s='Peso:' mod='glsshipping'}
						</label>
						<div class="col-lg-9">
								<input type="number" title="{l s='Peso:' mod='glsshipping'}" alt="{l s='Peso:' mod='glsshipping'}" id="gls_peso_user" name="gls_peso_user" pattern="[0-9]+([\.,][0-9]+)?" step="0.01" class="form-control " value="{$gls_def_peso}" />
						</div>
					</div>
					{/if}
				{/if}
                <div class="form-group">
					<div class="col-lg-12">
                            {if $psbasename == 'index.php'}
							<input type="hidden" name="controller" value="AdminOrders" />
							{/if}
							<input type="hidden" name="id_order" value="{$bultos_id_order}" />
                            <input type="hidden" name="regenerar" value="{$bultos_regenerar}" />
                            <input type="hidden" name="vieworder" value="" />
                            <input type="hidden" name="token" value="{$bultos_token}" />
                            <input type="hidden" name="_token" value="{$bultos_token}" />
                            <input type="submit" title="{$bultos_btn}" alt="{$bultos_btn}" value="{$bultos_btn}" class="btn btn-primary" />
                        </div>
				</div>
                </div>
                </div>
				<small>{$gls_version}</small>
            </form>
        </div>
    </div>
    </div>
</div>

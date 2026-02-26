<form action="{$sp_action|escape:'html':'UTF-8'}" method="post" class="form-horizontal solicitudpresupuesto-form">
    {if isset($sp_token)}
        <input type="hidden" name="sp_token" value="{$sp_token|escape:'html':'UTF-8'}">
    {/if}
    {if isset($sp_cms_id)}
        <input type="hidden" name="cms_id" value="{$sp_cms_id|intval}">
    {/if}

    {* Honeypot anti‑bot field (no debe ser visible para usuarios reales) *}
    <div style="position:absolute; left:-9999px; top:-9999px; height:0; overflow:hidden;" aria-hidden="true">
        <label for="sp_url">URL</label>
        <input type="text" name="sp_url" id="sp_url" value="">
    </div>

    <div class="form-group">
        <label for="sp_name" class="control-label required">{l s='Nombre' mod='solicitudpresupuesto'}</label>
        <input type="text" name="sp_name" id="sp_name" class="form-control" value="{$sp_name|escape:'html':'UTF-8'}" required="required">
    </div>

    <div class="form-group">
        <label for="sp_email" class="control-label required">{l s='Correo electrónico' mod='solicitudpresupuesto'}</label>
        <input type="email" name="sp_email" id="sp_email" class="form-control" value="{$sp_email|escape:'html':'UTF-8'}" required="required">
    </div>

    <div class="form-group">
        <label for="sp_phone" class="control-label">{l s='Teléfono' mod='solicitudpresupuesto'}</label>
        <input type="text" name="sp_phone" id="sp_phone" class="form-control" value="{$sp_phone|escape:'html':'UTF-8'}">
    </div>

    <div class="form-group">
        <label for="sp_reference" class="control-label">{l s='Referencia' mod='solicitudpresupuesto'}</label>
        <input type="text" name="sp_reference" id="sp_reference" class="form-control" value="{$sp_reference|escape:'html':'UTF-8'}">
    </div>

    <div class="form-group">
        <label for="sp_manufacturer" class="control-label">{l s='Fabricante' mod='solicitudpresupuesto'}</label>
        <input type="text" name="sp_manufacturer" id="sp_manufacturer" class="form-control" value="{$sp_manufacturer|escape:'html':'UTF-8'}">
    </div>

    <div class="form-group">
        <label for="sp_scale" class="control-label">{l s='Escala' mod='solicitudpresupuesto'}</label>
        <input type="text" name="sp_scale" id="sp_scale" class="form-control" value="{$sp_scale|escape:'html':'UTF-8'}">
    </div>

    <div class="form-group">
        <label for="sp_description" class="control-label">{l s='Descripción del problema' mod='solicitudpresupuesto'}</label>
        <textarea name="sp_description" id="sp_description" class="form-control" rows="5">{$sp_description|escape:'html':'UTF-8'}</textarea>
    </div>

    <div class="form-group">
        <button type="submit" name="sp_submit" class="btn btn-primary">
            {l s='Enviar solicitud' mod='solicitudpresupuesto'}
        </button>
    </div>
</form>


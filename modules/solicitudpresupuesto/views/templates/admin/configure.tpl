{if isset($sp_errors) && $sp_errors}
  <div class="alert alert-danger">
    {foreach from=$sp_errors item=error}
      <p>{$error}</p>
    {/foreach}
  </div>
{/if}

{if isset($sp_confirmations) && $sp_confirmations}
  <div class="alert alert-success">
    {foreach from=$sp_confirmations item=conf}
      <p>{$conf}</p>
    {/foreach}
  </div>
{/if}

<form action="{$form_action|escape:'html':'UTF-8'}" method="post" class="defaultForm form-horizontal">
  <div class="panel">
    <div class="panel-heading">
      {l s='Configuración de solicitud de presupuesto' mod='solicitudpresupuesto'}
    </div>
    <div class="form-wrapper">
      <div class="form-group">
        <label class="control-label col-lg-3">
          {l s='Email de recepción' mod='solicitudpresupuesto'}
        </label>
        <div class="col-lg-9">
          <input type="text" name="SP_EMAIL_RECEIVER" value="{$sp_email_receiver|escape:'html':'UTF-8'}" class="form-control">
          <p class="help-block">
            {l s='Dirección de correo donde se recibirán las solicitudes de presupuesto.' mod='solicitudpresupuesto'}
          </p>
        </div>
      </div>
    </div>
    <div class="panel-footer">
      <button type="submit" name="submitSolicitudPresupuestoConfig" class="btn btn-default pull-right">
        <i class="process-icon-save"></i>
        {l s='Guardar' mod='solicitudpresupuesto'}
      </button>
    </div>
  </div>
</form>


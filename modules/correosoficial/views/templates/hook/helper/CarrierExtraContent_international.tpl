{if $aviso_aduanas_interiores eq 'on' && $require_customs_doc eq true}
    <div class="container extra-container">
        <div class="customs-advice-doc">
            <h3>{l s='Customs Notice' mod='correosoficial'}</h3>
            {$string_translated}
        </div>
    </div>
{/if}

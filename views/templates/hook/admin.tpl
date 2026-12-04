<div class="card" style="margin-bottom:16px;">
  <div class="card-header"><strong>{l s='Dokument sprzedaży' mod='psdocchoice'}</strong></div>
  <div class="card-body" style="padding:16px;">
    {if $pdc_admin_notice}<div class="alert alert-info">{$pdc_admin_notice|escape:'html':'UTF-8'}</div>{/if}
    {if $pdc_admin_type == 'invoice'}<p><strong>{l s='NIP:' mod='psdocchoice'}</strong> {$pdc_admin_vat|escape:'html':'UTF-8'}</p>{/if}
    <form method="post">
      <input type="hidden" name="pdc_order_id" value="{$pdc_admin_order|intval}">
      <input type="hidden" name="pdc_csrf" value="{$pdc_admin_csrf|escape:'html':'UTF-8'}">
      <label style="display:block;margin-bottom:8px;"><input type="radio" name="pdc_document_type" value="receipt" {if $pdc_admin_type == 'receipt'}checked{/if}> {l s='Paragon' mod='psdocchoice'}</label>
      <label style="display:block;margin-bottom:12px;"><input type="radio" name="pdc_document_type" value="invoice" {if $pdc_admin_type == 'invoice'}checked{/if}> {l s='Faktura' mod='psdocchoice'}</label>
      <button class="btn btn-primary" type="submit" name="pdc_save_document" value="1">{l s='Zapisz' mod='psdocchoice'}</button>
    </form>
  </div>
</div>

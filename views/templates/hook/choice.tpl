<div class="pdc-choice card" data-pdc-url="{$pdc_url|escape:'html':'UTF-8'}" data-pdc-token="{$pdc_token|escape:'html':'UTF-8'}" style="padding:16px;margin:16px 0;border:1px solid #dedede;border-radius:6px;">
  <strong style="display:block;margin-bottom:10px;">{l s='Dokument do zamówienia' mod='psdocchoice'}</strong>
  <label style="display:inline-flex;align-items:center;gap:6px;margin-right:24px;cursor:pointer;"><input type="radio" name="pdc_document_type" value="receipt" {if $pdc_type == 'receipt'}checked{/if}> {l s='Paragon' mod='psdocchoice'}</label>
  <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;"><input type="radio" name="pdc_document_type" value="invoice" {if $pdc_type == 'invoice'}checked{/if}> {l s='Faktura' mod='psdocchoice'}</label>
  <div class="pdc-vat-wrap" {if $pdc_type != 'invoice'}hidden{/if} style="margin-top:12px;">
    <label for="pdc-vat-number">{l s='NIP (wymagany do faktury)' mod='psdocchoice'}</label>
    <input class="form-control pdc-vat-number" id="pdc-vat-number" name="pdc_vat_number" type="text" maxlength="32" autocomplete="off" value="{$pdc_vat|escape:'html':'UTF-8'}" {if $pdc_type == 'invoice'}required{/if} style="max-width:340px;" />
    <small style="display:block;margin-top:5px;">{l s='NIP zostanie zapisany w standardowym polu NIP adresu fakturowego PrestaShop.' mod='psdocchoice'}</small>
  </div>
  <small class="pdc-status" role="status" aria-live="polite" style="display:block;margin-top:8px;"></small>
</div>

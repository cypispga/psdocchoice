(function () {
  'use strict';
  var pending = new WeakMap();
  function getBox() { return document.querySelector('.pdc-choice'); }
  function type(box) { return box.querySelector('input[name="pdc_document_type"]:checked').value; }
  function update(box) {
    var invoice = type(box) === 'invoice';
    box.querySelector('.pdc-vat-wrap').hidden = !invoice;
    box.querySelector('.pdc-vat-number').required = invoice;
  }
  function save(box) {
    if (!box) return Promise.resolve(true);
    update(box);
    var invoice = type(box) === 'invoice';
    var vatInput = box.querySelector('.pdc-vat-number');
    var vat = vatInput.value.trim();
    var status = box.querySelector('.pdc-status');
    if (invoice && (!vat || vat.length < 2 || vat.length > 32)) {
      status.textContent = 'Podaj NIP (od 2 do 32 znaków).';
      vatInput.setCustomValidity('Podaj NIP (od 2 do 32 znaków).');
      vatInput.reportValidity();
      return Promise.resolve(false);
    }
    vatInput.setCustomValidity('');
    status.textContent = 'Zapisywanie…';
    var payload = new URLSearchParams();
    payload.set('token', box.getAttribute('data-pdc-token'));
    payload.set('document_type', type(box));
    payload.set('vat_number', invoice ? vat : '');
    var request = fetch(box.getAttribute('data-pdc-url'), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: payload.toString()
    }).then(function (res) { return res.json().then(function (data) { if (!res.ok || !data.ok) throw Error(data.message || 'Błąd zapisu'); return true; }); })
      .then(function () { status.textContent = 'Zapisano'; return true; })
      .catch(function (error) { status.textContent = error.message || 'Nie udało się zapisać.'; return false; });
    pending.set(box, request);
    return request;
  }
  document.addEventListener('change', function (event) {
    var box = event.target.closest && event.target.closest('.pdc-choice');
    if (!box) return;
    if (event.target.matches('input[name="pdc_document_type"]')) {
      update(box);
      if (type(box) === 'invoice' && !box.querySelector('.pdc-vat-number').value.trim()) {
        box.querySelector('.pdc-vat-number').focus();
      } else { save(box); }
    } else if (event.target.matches('.pdc-vat-number')) { save(box); }
  });
  document.addEventListener('input', function (event) {
    if (event.target.matches && event.target.matches('.pdc-vat-number')) event.target.setCustomValidity('');
  });
  // Capture standard checkout confirmation; persist NIP before any payment submit/click.
  var releasing = false;
  document.addEventListener('click', function (event) {
    if (releasing || !event.isTrusted) return;
    var btn = event.target.closest && event.target.closest('#payment-confirmation button[type="submit"], #payment-confirmation button:not([type]), .payment-options button[type="submit"]');
    if (!btn || btn.disabled) return;
    var box = getBox(); if (!box) return;
    event.preventDefault(); event.stopImmediatePropagation();
    save(box).then(function (ok) {
      if (!ok) { box.scrollIntoView({behavior:'smooth', block:'center'}); return; }
      releasing = true;
      try { btn.click(); } finally { releasing = false; }
    });
  }, true);
  document.addEventListener('submit', function (event) {
    if (releasing || !event.isTrusted) return;
    var box = getBox();
    if (!box || !event.target.closest('#checkout-payment-step')) return;
    event.preventDefault(); event.stopImmediatePropagation();
    var form = event.target;
    save(box).then(function (ok) {
      if (!ok) { box.scrollIntoView({behavior:'smooth',block:'center'}); return; }
      releasing = true;
      try { if (form.requestSubmit) form.requestSubmit(event.submitter || undefined); else form.submit(); }
      finally { releasing = false; }
    });
  }, true);
}());

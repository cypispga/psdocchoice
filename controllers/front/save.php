<?php
class PsdocchoiceSaveModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $cart = $this->context->cart;
        $cartId = $cart ? (int) $cart->id : 0;
        $token = (string) Tools::getValue('token');
        $type = (string) Tools::getValue('document_type');
        $vat = trim((string) Tools::getValue('vat_number'));
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->module->isDocumentChoiceEnabled() || !$cartId ||
            !hash_equals(hash_hmac('sha256', (string) $cartId, _COOKIE_KEY_), $token) ||
            !in_array($type, ['receipt', 'invoice'], true)) {
            http_response_code(400);
            die(json_encode(['ok' => false, 'message' => 'Nieprawidłowe żądanie.']));
        }
        if ($type === 'invoice' && !$this->module->isValidVat($vat)) {
            http_response_code(422);
            die(json_encode(['ok' => false, 'message' => 'Podaj NIP (od 2 do 32 znaków).']));
        }
        if ($type === 'receipt') { $vat = ''; }
        // Set the native address vat_number before saving the selection; never overwrite shared address records.
        if ($type === 'invoice' && !$this->module->storeInvoiceVat($cart, $vat)) {
            http_response_code(422);
            die(json_encode(['ok' => false, 'message' => 'Nie udało się zapisać NIP w adresie fakturowym. Sprawdź adres fakturowy.']));
        }
        $ok = $this->module->setCartChoice($cartId, $type, $vat);
        if (!$ok) { http_response_code(500); }
        die(json_encode(['ok' => (bool) $ok, 'message' => $ok ? 'Zapisano.' : 'Błąd zapisu.']));
    }
}

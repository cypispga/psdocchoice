<?php
if (!defined('_PS_VERSION_')) { exit; }

use PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn;

class Psdocchoice extends Module
{
    public function __construct()
    {
        $this->name = 'psdocchoice';
        $this->tab = 'checkout';
        $this->version = '1.1.2';
        $this->author = 'Custom';
        $this->need_instance = 0;
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = $this->l('Paragon/Faktura');
        $this->description = $this->l('Wybór dokumentu i NIP podczas płatności oraz oznaczenie zamówienia.');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];
    }

    public function install()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'psdocchoice` (
            `id_order` INT UNSIGNED NOT NULL,
            `id_cart` INT UNSIGNED NOT NULL,
            `document_type` VARCHAR(16) NOT NULL DEFAULT \'receipt\',
            `vat_number` VARCHAR(32) NOT NULL DEFAULT \'\',
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_order`), KEY `idx_cart` (`id_cart`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';
        $cartSql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'psdocchoice_cart` (
            `id_cart` INT UNSIGNED NOT NULL,
            `document_type` VARCHAR(16) NOT NULL DEFAULT \'receipt\',
            `vat_number` VARCHAR(32) NOT NULL DEFAULT \'\',
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_cart`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';
        return parent::install() && Db::getInstance()->execute($sql) && Db::getInstance()->execute($cartSql)
            && Configuration::updateValue('PDC_ENABLED', 1)
            && $this->registerHook('displayPaymentTop')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('actionValidateOrderBefore')
            && $this->registerHook('actionValidateOrder')
            && $this->registerHook('actionOrderGridDefinitionModifier')
            && $this->registerHook('actionOrderGridQueryBuilderModifier')
            && $this->registerHook('displayAdminOrderSide');
    }

    public function uninstall()
    {
        // Zachowujemy oznaczenia dokumentów również po odinstalowaniu modułu.
        return parent::uninstall();
    }

    public function isDocumentChoiceEnabled()
    {
        return (bool) Configuration::get('PDC_ENABLED');
    }

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitPsdocchoice')) {
            $rawEnabled = (string) Tools::getValue('PDC_ENABLED');
            $enabled = (int) $rawEnabled;
            if (!in_array($rawEnabled, ['0', '1'], true)) {
                $output .= $this->displayError($this->l('Nieprawidłowe ustawienie.'));
            } else {
                Configuration::updateValue('PDC_ENABLED', $enabled);
                $output .= $this->displayConfirmation($this->l('Zapisano konfigurację.'));
            }
        }
        $form = [
            'form' => [
                'legend' => ['title' => $this->l('Ustawienia modułu')],
                'input' => [[
                    'type' => 'switch', 'label' => $this->l('Włącz wybór Paragon / Faktura'),
                    'name' => 'PDC_ENABLED', 'is_bool' => true,
                    'values' => [
                        ['id' => 'pdc_on', 'value' => 1, 'label' => $this->l('Tak')],
                        ['id' => 'pdc_off', 'value' => 0, 'label' => $this->l('Nie')],
                    ],
                    'desc' => $this->l('Wyłączenie ukrywa wybór w płatności. Wcześniejsze oznaczenia zamówień zostają zachowane.'),
                ]],
                'submit' => ['title' => $this->l('Zapisz')],
            ],
        ];
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitPsdocchoice';
        $helper->fields_value = ['PDC_ENABLED' => (int) $this->isDocumentChoiceEnabled()];
        return $output . $helper->generateForm([$form]);
    }

    private function normalize($value)
    {
        return $value === 'invoice' ? 'invoice' : 'receipt';
    }

    public function getCartChoice($idCart)
    {
        if ($idCart < 1) { return 'receipt'; }
        $value = Db::getInstance()->getValue('SELECT `document_type` FROM `' . _DB_PREFIX_ . 'psdocchoice_cart` WHERE `id_cart` = ' . (int) $idCart);
        return $this->normalize($value);
    }

    public function getCartVat($idCart)
    {
        if ($idCart < 1) { return ''; }
        $vat = Db::getInstance()->getValue('SELECT `vat_number` FROM `' . _DB_PREFIX_ . 'psdocchoice_cart` WHERE `id_cart` = ' . (int) $idCart);
        return is_string($vat) ? $vat : '';
    }

    public function isValidVat($vat)
    {
        return is_string($vat) && Tools::strlen($vat) >= 2 && Tools::strlen($vat) <= 32
            && (bool) preg_match('/^[\p{L}\p{N} \-.\/]+$/u', $vat);
    }

    public function setCartChoice($idCart, $type, $vat = '')
    {
        if ($idCart < 1) { return false; }
        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . 'psdocchoice_cart` (`id_cart`, `document_type`, `vat_number`, `date_upd`) VALUES (' .
            (int) $idCart . ', \'' . pSQL($this->normalize($type)) . '\', \'' . pSQL($vat) . '\', NOW()) ON DUPLICATE KEY UPDATE `document_type` = VALUES(`document_type`), `vat_number` = VALUES(`vat_number`), `date_upd` = NOW()');
    }

    public function getOrderChoice($idOrder)
    {
        $value = Db::getInstance()->getValue('SELECT `document_type` FROM `' . _DB_PREFIX_ . 'psdocchoice` WHERE `id_order` = ' . (int) $idOrder);
        return $this->normalize($value);
    }

    public function getOrderVat($idOrder)
    {
        if ($idOrder < 1) { return ''; }
        $vat = Db::getInstance()->getValue('SELECT `vat_number` FROM `' . _DB_PREFIX_ . 'psdocchoice` WHERE `id_order` = ' . (int) $idOrder);
        return is_string($vat) ? $vat : '';
    }

    public function saveOrderChoice($idOrder, $idCart, $type, $vat = '')
    {
        if ($idOrder < 1) { return false; }
        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . 'psdocchoice` (`id_order`, `id_cart`, `document_type`, `vat_number`, `date_upd`) VALUES (' .
            (int) $idOrder . ', ' . (int) $idCart . ', \'' . pSQL($this->normalize($type)) . '\', \'' . pSQL($vat) . '\', NOW()) ON DUPLICATE KEY UPDATE `document_type` = VALUES(`document_type`), `vat_number` = VALUES(`vat_number`), `date_upd` = NOW()');
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        if (!$this->isDocumentChoiceEnabled() || empty($this->context->controller) || empty($this->context->cart) || !(int) $this->context->cart->id) { return; }
        $controller = $this->context->controller->php_self;
        if ($controller !== 'order') { return; }
        $this->context->controller->registerJavascript('module-psdocchoice', 'modules/' . $this->name . '/views/js/choice.js', ['position' => 'bottom', 'priority' => 150]);
    }

    private function renderChoice()
    {
        $cartId = isset($this->context->cart->id) ? (int) $this->context->cart->id : 0;
        if (!$this->isDocumentChoiceEnabled() || !$cartId) { return ''; }
        $this->context->smarty->assign([
            'pdc_type' => $this->getCartChoice($cartId),
            'pdc_vat' => $this->getCartVat($cartId),
            'pdc_url' => $this->context->link->getModuleLink($this->name, 'save', [], true),
            'pdc_token' => hash_hmac('sha256', (string) $cartId, _COOKIE_KEY_),
        ]);
        return $this->fetch('module:' . $this->name . '/views/templates/hook/choice.tpl');
    }

    public function hookDisplayPaymentTop($params) { return $this->renderChoice(); }

    /** Create a dedicated invoice address: never overwrite an address shared by older orders. */
    public function storeInvoiceVat(Cart $cart, $vat)
    {
        $vat = trim((string) $vat);
        if (!$this->isValidVat($vat) || !(int) $cart->id_address_invoice) { return false; }
        $original = new Address((int) $cart->id_address_invoice);
        if (!Validate::isLoadedObject($original)) { return false; }
        if (trim((string) $original->vat_number) === $vat) { return true; }

        $invoice = new Address();
        foreach (Address::$definition['fields'] as $field => $options) {
            if (isset($original->{$field}) || property_exists($original, $field)) {
                $invoice->{$field} = $original->{$field};
            }
        }
        $invoice->vat_number = $vat;
        if (!$invoice->add()) { return false; }
        $cart->id_address_invoice = (int) $invoice->id;
        if (!$cart->update()) {
            $invoice->delete();
            return false;
        }
        return true;
    }

    public function hookActionValidateOrderBefore($params)
    {
        if (!$this->isDocumentChoiceEnabled() || empty($params['cart'])) { return; }
        $cart = $params['cart'];
        if ($this->getCartChoice((int) $cart->id) !== 'invoice') { return; }
        $vat = $this->getCartVat((int) $cart->id);
        if (!$this->isValidVat($vat) || !$this->storeInvoiceVat($cart, $vat)) {
            throw new PrestaShopException($this->l('Aby zamówić fakturę, podaj poprawny NIP w kroku płatności.'));
        }
    }

    public function hookActionValidateOrder($params)
    {
        if (empty($params['order']) || empty($params['cart'])) { return; }
        $cartId = (int) $params['cart']->id;
        $type = $this->isDocumentChoiceEnabled() ? $this->getCartChoice($cartId) : 'receipt';
        $this->saveOrderChoice((int) $params['order']->id, $cartId, $type, $type === 'invoice' ? $this->getCartVat($cartId) : '');
    }

    public function hookActionOrderGridDefinitionModifier($params)
    {
        $columns = $params['definition']->getColumns();
        $column = (new DataColumn('pdc_document'))->setName($this->l('Dokument'))->setOptions(['field' => 'pdc_document']);
        $columns->addAfter('reference', $column);
    }

    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        // Skorelowane podzapytanie nie zmienia JOIN-ów ani liczby wyników siatki.
        $queryBuilder = $params['search_query_builder'];
        $queryBuilder->addSelect("COALESCE((SELECT CASE WHEN dc.document_type = 'invoice' THEN 'Faktura' ELSE 'Paragon' END FROM `" . _DB_PREFIX_ . "psdocchoice` dc WHERE dc.id_order = o.id_order LIMIT 1), 'Paragon') AS pdc_document");
    }

    public function hookDisplayAdminOrderSide($params)
    {
        $idOrder = isset($params['id_order']) ? (int) $params['id_order'] : 0;
        if (!$idOrder) { return ''; }
        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order)) { return ''; }
        $employeeId = isset($this->context->employee->id) ? (int) $this->context->employee->id : 0;
        $csrf = hash_hmac('sha256', $idOrder . ':' . $employeeId, _COOKIE_KEY_);
        $notice = '';
        if (Tools::isSubmit('pdc_save_document') && (int) Tools::getValue('pdc_order_id') === $idOrder) {
            $sentToken = (string) Tools::getValue('pdc_csrf');
            $rawType = (string) Tools::getValue('pdc_document_type');
            if ($employeeId && hash_equals($csrf, $sentToken) && in_array($rawType, ['receipt', 'invoice'], true)) {
                $notice = $this->saveOrderChoice($idOrder, (int) $order->id_cart, $rawType, $rawType === 'invoice' ? $this->getOrderVat($idOrder) : '')
                    ? $this->l('Zapisano rodzaj dokumentu.') : $this->l('Nie udało się zapisać.');
            } else {
                $notice = $this->l('Nieprawidłowe żądanie.');
            }
        }
        $this->context->smarty->assign([
            'pdc_admin_type' => $this->getOrderChoice($idOrder),
            'pdc_admin_vat' => $this->getOrderVat($idOrder),
            'pdc_admin_order' => $idOrder,
            'pdc_admin_csrf' => $csrf,
            'pdc_admin_notice' => $notice,
        ]);
        return $this->fetch('module:' . $this->name . '/views/templates/hook/admin.tpl');
    }
}

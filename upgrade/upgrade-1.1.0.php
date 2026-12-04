<?php
if (!defined('_PS_VERSION_')) { exit; }
function upgrade_module_1_1_0($module)
{
    foreach (['psdocchoice', 'psdocchoice_cart'] as $table) {
        $columns = Db::getInstance()->executeS('SHOW COLUMNS FROM `' . _DB_PREFIX_ . bqSQL($table) . '` LIKE "vat_number"');
        if (empty($columns) && !Db::getInstance()->execute('ALTER TABLE `' . _DB_PREFIX_ . bqSQL($table) . '` ADD `vat_number` VARCHAR(32) NOT NULL DEFAULT "" AFTER `document_type`')) {
            return false;
        }
    }
    if (Configuration::get('PDC_ENABLED') === false) { Configuration::updateValue('PDC_ENABLED', 1); }
    return $module->registerHook('displayPaymentTop')
        && $module->registerHook('actionValidateOrderBefore')
        && $module->registerHook('actionFrontControllerSetMedia')
        && $module->registerHook('actionValidateOrder')
        && $module->registerHook('actionOrderGridDefinitionModifier')
        && $module->registerHook('actionOrderGridQueryBuilderModifier')
        && $module->registerHook('displayAdminOrderSide')
        && $module->unregisterHook('displayShoppingCartFooter');
}

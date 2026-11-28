<?php
/**
 * UltraDev_Blocklist – Setup Script v1.0.0
 *
 * Cria a tabela ultradev_blocklist. Os valores (CPF/CNPJ, e-mail, IP) NÃO são
 * gravados em claro: só o hash HMAC-SHA256 (value_hash) e uma versão mascarada
 * (value_mask) para o admin reconhecer o registro.
 */

/** @var Mage_Core_Model_Resource_Setup $installer */
$installer = $this;
$installer->startSetup();

$tableName = $installer->getTable('ultradev_blocklist/entry');

if (!$installer->getConnection()->isTableExists($tableName)) {
    $table = $installer->getConnection()
        ->newTable($tableName)
        ->addColumn('entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
            'identity' => true, 'unsigned' => true, 'nullable' => false, 'primary' => true,
        ], 'ID')
        ->addColumn('type', Varien_Db_Ddl_Table::TYPE_TEXT, 10, [
            'nullable' => false,
        ], 'Tipo: doc, email ou ip')
        ->addColumn('value_hash', Varien_Db_Ddl_Table::TYPE_TEXT, 64, [
            'nullable' => false,
        ], 'HMAC-SHA256 do valor normalizado')
        ->addColumn('value_mask', Varien_Db_Ddl_Table::TYPE_TEXT, 64, [
            'nullable' => false,
        ], 'Valor mascarado para exibição')
        ->addColumn('reason', Varien_Db_Ddl_Table::TYPE_TEXT, 255, [
            'nullable' => true,
        ], 'Motivo')
        ->addColumn('hits', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
            'unsigned' => true, 'nullable' => false, 'default' => 0,
        ], 'Tentativas barradas')
        ->addColumn('last_hit_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
            'nullable' => true,
        ], 'Última tentativa barrada')
        ->addColumn('created_by', Varien_Db_Ddl_Table::TYPE_TEXT, 64, [
            'nullable' => true,
        ], 'Usuário do admin')
        ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
            'nullable' => false, 'default' => Varien_Db_Ddl_Table::TIMESTAMP_INIT,
        ], 'Criado em')
        ->addIndex(
            $installer->getIdxName($tableName, ['type', 'value_hash'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
            ['type', 'value_hash'],
            ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE]
        )
        ->setComment('UltraDev Blocklist');

    $installer->getConnection()->createTable($table);
}

$installer->endSetup();

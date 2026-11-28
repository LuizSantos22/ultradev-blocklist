<?php
class UltraDev_Blocklist_Model_Resource_Entry extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct()
    {
        $this->_init('ultradev_blocklist/entry', 'entity_id');
    }

    /**
     * Procura, numa única consulta, qualquer um dos pares [tipo, valor normalizado].
     *
     * @param array<int,array{0:string,1:string}> $pairs
     * @return array|false
     */
    public function findMatch(array $pairs)
    {
        if (!$pairs) {
            return false;
        }

        $helper  = Mage::helper('ultradev_blocklist');
        $adapter = $this->_getReadAdapter();
        $conds   = [];
        foreach ($pairs as [$type, $normalized]) {
            $conds[] = '(' . $adapter->quoteInto('type = ?', $type)
                . ' AND ' . $adapter->quoteInto('value_hash = ?', $helper->hash($type, $normalized)) . ')';
        }

        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where(implode(' OR ', $conds))
            ->limit(1);

        return $adapter->fetchRow($select);
    }

    public function registerHit(int $entityId): void
    {
        $this->_getWriteAdapter()->update(
            $this->getMainTable(),
            [
                'hits'        => new Zend_Db_Expr('hits + 1'),
                'last_hit_at' => Varien_Date::now(),
            ],
            ['entity_id = ?' => $entityId]
        );
    }
}

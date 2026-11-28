<?php
class UltraDev_Blocklist_Block_Adminhtml_Blocklist_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('ultradevBlocklistGrid');
        $this->setDefaultSort('created_at');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
    }

    protected function _prepareCollection()
    {
        $this->setCollection(Mage::getResourceModel('ultradev_blocklist/entry_collection'));
        return parent::_prepareCollection();
    }

    protected function _prepareColumns()
    {
        $helper = Mage::helper('ultradev_blocklist');

        $this->addColumn('entity_id', [
            'header' => $helper->__('ID'),
            'index'  => 'entity_id',
            'width'  => '60px',
            'type'   => 'number',
        ]);
        $this->addColumn('type', [
            'header'  => $helper->__('Tipo'),
            'index'   => 'type',
            'type'    => 'options',
            'options' => $helper->getTypeOptions(),
            'width'   => '120px',
        ]);
        $this->addColumn('value_mask', [
            'header' => $helper->__('Valor'),
            'index'  => 'value_mask',
        ]);
        $this->addColumn('reason', [
            'header' => $helper->__('Motivo'),
            'index'  => 'reason',
        ]);
        $this->addColumn('hits', [
            'header' => $helper->__('Tentativas barradas'),
            'index'  => 'hits',
            'type'   => 'number',
            'width'  => '90px',
        ]);
        $this->addColumn('last_hit_at', [
            'header' => $helper->__('Última tentativa'),
            'index'  => 'last_hit_at',
            'type'   => 'datetime',
            'width'  => '150px',
        ]);
        $this->addColumn('created_by', [
            'header' => $helper->__('Criado por'),
            'index'  => 'created_by',
            'width'  => '110px',
        ]);
        $this->addColumn('created_at', [
            'header' => $helper->__('Criado em'),
            'index'  => 'created_at',
            'type'   => 'datetime',
            'width'  => '150px',
        ]);
        $this->addColumn('action', [
            'header'    => $helper->__('Ação'),
            'type'      => 'action',
            'getter'    => 'getId',
            'width'     => '80px',
            'filter'    => false,
            'sortable'  => false,
            'is_system' => true,
            'actions'   => [[
                'caption' => $helper->__('Remover'),
                'url'     => ['base' => '*/*/delete'],
                'field'   => 'id',
                'confirm' => $helper->__('Remover este bloqueio?'),
            ]],
        ]);

        return parent::_prepareColumns();
    }

    public function getRowUrl($row)
    {
        return false;
    }
}

<?php
class UltraDev_Blocklist_Block_Adminhtml_Blocklist extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup     = 'ultradev_blocklist';
        $this->_controller     = 'adminhtml_blocklist';
        $this->_headerText     = Mage::helper('ultradev_blocklist')->__('Bloqueio de Clientes');
        $this->_addButtonLabel = Mage::helper('ultradev_blocklist')->__('Bloquear');
        parent::__construct();
    }
}

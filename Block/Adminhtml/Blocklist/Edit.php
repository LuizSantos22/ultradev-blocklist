<?php
class UltraDev_Blocklist_Block_Adminhtml_Blocklist_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId   = 'id';
        $this->_blockGroup = 'ultradev_blocklist';
        $this->_controller = 'adminhtml_blocklist';

        parent::__construct();

        $this->_removeButton('reset');
        $this->_removeButton('delete');
        $this->_updateButton('save', 'label', Mage::helper('ultradev_blocklist')->__('Bloquear'));
    }

    public function getHeaderText()
    {
        return Mage::helper('ultradev_blocklist')->__('Novo bloqueio');
    }
}

<?php
class UltraDev_Blocklist_Block_Adminhtml_Blocklist_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    protected function _prepareForm()
    {
        $helper = Mage::helper('ultradev_blocklist');

        $form = new Varien_Data_Form([
            'id'     => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]);
        $form->setUseContainer(true);

        $fieldset = $form->addFieldset('main', ['legend' => $helper->__('Dados do bloqueio')]);

        $fieldset->addField('type', 'select', [
            'name'     => 'type',
            'label'    => $helper->__('Tipo'),
            'required' => true,
            'values'   => $helper->getTypeOptions(),
        ]);
        $fieldset->addField('value', 'textarea', [
            'name'     => 'value',
            'label'    => $helper->__('Valores'),
            'required' => true,
            'style'    => 'height:140px;',
            'note'     => $helper->__('Um por linha. CPF/CNPJ com ou sem pontuação. O valor é gravado só como hash.'),
        ]);
        $fieldset->addField('reason', 'text', [
            'name'  => 'reason',
            'label' => $helper->__('Motivo'),
            'note'  => $helper->__('Opcional, só para você lembrar depois.'),
        ]);

        $this->setForm($form);
        return parent::_prepareForm();
    }
}

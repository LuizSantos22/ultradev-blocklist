<?php
class UltraDev_Blocklist_Adminhtml_Ultradev_BlocklistController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('customer/ultradev_blocklist');
    }

    protected function _initAction()
    {
        $this->loadLayout()->_setActiveMenu('customer/ultradev_blocklist');
        return $this;
    }

    public function indexAction()
    {
        $this->_initAction()
            ->_addContent($this->getLayout()->createBlock('ultradev_blocklist/adminhtml_blocklist'))
            ->renderLayout();
    }

    public function newAction()
    {
        $this->_initAction()
            ->_addContent($this->getLayout()->createBlock('ultradev_blocklist/adminhtml_blocklist_edit'))
            ->renderLayout();
    }

    public function saveAction()
    {
        $session = Mage::getSingleton('adminhtml/session');
        $helper  = Mage::helper('ultradev_blocklist');

        if (!$this->getRequest()->isPost()) {
            return $this->_redirect('*/*/');
        }

        $type = (string) $this->getRequest()->getPost('type');
        if (!isset($helper->getTypeOptions()[$type])) {
            $session->addError($helper->__('Tipo inválido.'));
            return $this->_redirect('*/*/new');
        }

        $reason   = mb_substr(trim((string) $this->getRequest()->getPost('reason')), 0, 255);
        $user     = Mage::getSingleton('admin/session')->getUser();
        $lines    = preg_split('/\R+/', (string) $this->getRequest()->getPost('value'));
        $resource = Mage::getResourceModel('ultradev_blocklist/entry');

        $added   = 0;
        $skipped = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $normalized = $helper->normalize($type, $line);
            if (!$helper->isValid($type, $normalized)) {
                $skipped[] = trim($line) . ' (inválido)';
                continue;
            }
            if ($resource->findMatch([[$type, $normalized]])) {
                $skipped[] = trim($line) . ' (já estava na lista)';
                continue;
            }
            try {
                Mage::getModel('ultradev_blocklist/entry')->setData([
                    'type'       => $type,
                    'value_hash' => $helper->hash($type, $normalized),
                    'value_mask' => $helper->mask($type, $normalized),
                    'reason'     => $reason,
                    'created_by' => $user ? $user->getUsername() : null,
                ])->save();
                $added++;
            } catch (Throwable $e) {
                $helper->log('Erro ao salvar bloqueio: ' . $e->getMessage(), Zend_Log::ERR);
                $skipped[] = trim($line) . ' (erro ao salvar)';
            }
        }

        if ($added) {
            $session->addSuccess($helper->__('%d bloqueio(s) adicionado(s).', $added));
        }
        if ($skipped) {
            $session->addWarning($helper->__('Ignorados: %s', implode('; ', array_map('htmlspecialchars', $skipped))));
        }
        if (!$added && !$skipped) {
            $session->addError($helper->__('Nenhum valor informado.'));
            return $this->_redirect('*/*/new');
        }

        return $this->_redirect('*/*/');
    }

    public function deleteAction()
    {
        $session = Mage::getSingleton('adminhtml/session');
        $id      = (int) $this->getRequest()->getParam('id');

        if ($id) {
            try {
                Mage::getModel('ultradev_blocklist/entry')->setId($id)->delete();
                $session->addSuccess($this->__('Bloqueio removido.'));
            } catch (Throwable $e) {
                $session->addError($e->getMessage());
            }
        }
        return $this->_redirect('*/*/');
    }
}

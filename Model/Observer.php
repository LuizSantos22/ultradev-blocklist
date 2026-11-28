<?php
class UltraDev_Blocklist_Model_Observer
{
    /**
     * Evento controller_action_predispatch: barra as etapas do checkout (dados do cliente,
     * pagamento, finalizar) assim que o CPF/e-mail/IP aparece, antes de qualquer meio de
     * pagamento ser processado.
     *
     * Falha aberta: se algo der erro aqui, a requisição segue normal.
     */
    public function checkRequest(Varien_Event_Observer $observer): void
    {
        /** @var UltraDev_Blocklist_Helper_Data $helper */
        $helper = Mage::helper('ultradev_blocklist');
        if (!$helper->isEnabled()) {
            return;
        }

        $action = $observer->getEvent()->getControllerAction();
        if (!$action || !in_array(strtolower($action->getFullActionName()), $helper->getGuardedActions(), true)) {
            return;
        }

        $match = false;
        try {
            $quote = Mage::getSingleton('checkout/session')->getQuote();
            $pairs = $helper->collectPairsFromRequest($quote, $action->getRequest());
            $match = Mage::getResourceModel('ultradev_blocklist/entry')->findMatch($pairs);
            if ($match) {
                $this->_registerBlock($match, (string) $quote->getCustomerEmail(), $action->getFullActionName());
            }
        } catch (Throwable $e) {
            $helper->log('Erro ao consultar a lista (requisição liberada): ' . $e->getMessage(), Zend_Log::ERR);
            return;
        }

        if ($match) {
            $this->_denyRequest($action, $helper->getBlockMessage());
        }
    }

    /**
     * Evento sales_order_place_before: rede de segurança. O OpenMage dispara antes de chamar
     * o pagamento (Mage_Sales_Model_Order::place), seja qual for o meio de pagamento.
     */
    public function blockOrder(Varien_Event_Observer $observer): void
    {
        /** @var UltraDev_Blocklist_Helper_Data $helper */
        $helper = Mage::helper('ultradev_blocklist');
        if (!$helper->isEnabled()) {
            return;
        }

        $match = false;
        try {
            $order = $observer->getEvent()->getOrder();
            $pairs = $helper->collectPairsFromOrder($order);
            $match = Mage::getResourceModel('ultradev_blocklist/entry')->findMatch($pairs);
            if ($match) {
                $this->_registerBlock($match, (string) $order->getCustomerEmail(), 'sales_order_place_before');
            }
        } catch (Throwable $e) {
            $helper->log('Erro ao consultar a lista (pedido liberado): ' . $e->getMessage(), Zend_Log::ERR);
            return;
        }

        if ($match) {
            Mage::throwException($helper->getBlockMessage());
        }
    }

    protected function _registerBlock(array $match, string $email, string $where): void
    {
        /** @var UltraDev_Blocklist_Helper_Data $helper */
        $helper = Mage::helper('ultradev_blocklist');

        Mage::getResourceModel('ultradev_blocklist/entry')->registerHit((int) $match['entity_id']);

        if ($helper->isLogEnabled()) {
            $type  = UltraDev_Blocklist_Helper_Data::TYPE_EMAIL;
            $email = $helper->mask($type, $helper->normalize($type, $email));
            $helper->log(sprintf(
                'Bloqueado em %s: tipo=%s item=%s ip=%s email=%s',
                $where,
                $match['type'],
                $match['value_mask'],
                $helper->getRemoteIp(),
                $email
            ));
        }
    }

    protected function _denyRequest(Mage_Core_Controller_Varien_Action $action, string $message): void
    {
        $action->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
        $response = $action->getResponse();

        if ($action->getRequest()->isXmlHttpRequest()) {
            // Mesmo formato de erro que o checkout padrão devolve ao JavaScript
            $response->setHeader('Content-Type', 'application/json', true)
                ->setBody(Mage::helper('core')->jsonEncode([
                    'success'        => false,
                    'error'          => true,
                    'message'        => $message,
                    'error_messages' => $message,
                ]));
        } else {
            Mage::getSingleton('checkout/session')->addError($message);
            $response->setRedirect(Mage::getUrl('checkout/cart'));
        }
    }
}

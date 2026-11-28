<?php
class UltraDev_Blocklist_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const TYPE_DOC   = 'doc';
    public const TYPE_EMAIL = 'email';
    public const TYPE_IP    = 'ip';

    public const XML_PATH_ENABLED       = 'ultradev_blocklist/general/enabled';
    public const XML_PATH_LOG           = 'ultradev_blocklist/general/log';
    public const XML_PATH_MESSAGE       = 'ultradev_blocklist/general/message';
    public const XML_PATH_EXTRA_ACTIONS = 'ultradev_blocklist/general/extra_actions';

    public const LOG_FILE = 'ultradev_blocklist.log';

    /** Nomes de campo (em POST, quote, additional_information) que carregam CPF/CNPJ. */
    public const DOC_KEYS = [
        'taxvat', 'customer_taxvat', 'vat_id', 'cpf', 'cnpj', 'cpf_cnpj',
        'document', 'doc_number', 'mp_doc_number',
    ];

    /** Nomes de campo que carregam e-mail. */
    public const EMAIL_KEYS = ['email', 'customer_email'];

    /** Etapas do checkout padrão barradas antes do pagamento (rota_controller_ação, minúsculas). */
    public const DEFAULT_ACTIONS = [
        'checkout_onepage_savebilling',
        'checkout_onepage_savepayment',
        'checkout_onepage_saveorder',
    ];

    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }

    public function isLogEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_LOG);
    }

    public function getBlockMessage(): string
    {
        $msg = trim((string) Mage::getStoreConfig(self::XML_PATH_MESSAGE));
        return $msg !== '' ? $msg : $this->__('Não foi possível finalizar o pedido com os dados informados.');
    }

    /**
     * Etapas barradas: as padrão mais as extras da configuração (checkouts customizados).
     *
     * @return string[]
     */
    public function getGuardedActions(): array
    {
        $actions = self::DEFAULT_ACTIONS;
        $extra   = (string) Mage::getStoreConfig(self::XML_PATH_EXTRA_ACTIONS);
        foreach (preg_split('/\R+/', $extra) as $line) {
            $line = strtolower(trim($line));
            if ($line !== '') {
                $actions[] = $line;
            }
        }
        return array_values(array_unique($actions));
    }

    /**
     * @return array<string,string>
     */
    public function getTypeOptions(): array
    {
        return [
            self::TYPE_DOC   => 'CPF / CNPJ',
            self::TYPE_EMAIL => 'E-mail',
            self::TYPE_IP    => 'IP',
        ];
    }

    public function normalize(string $type, $value): string
    {
        $value = trim((string) $value);
        switch ($type) {
            case self::TYPE_DOC:
                return preg_replace('/\D/', '', $value);
            case self::TYPE_EMAIL:
                return strtolower($value);
            default:
                return $value;
        }
    }

    public function isValid(string $type, string $normalized): bool
    {
        switch ($type) {
            case self::TYPE_DOC:
                return in_array(strlen($normalized), [11, 14], true);
            case self::TYPE_EMAIL:
                return (bool) filter_var($normalized, FILTER_VALIDATE_EMAIL);
            case self::TYPE_IP:
                return (bool) filter_var($normalized, FILTER_VALIDATE_IP);
        }
        return false;
    }

    /**
     * HMAC com a chave de criptografia da loja (app/etc/local.xml). Se essa chave
     * for trocada, os hashes já gravados deixam de bater e a lista precisa ser refeita.
     */
    public function hash(string $type, string $normalized): string
    {
        $key = (string) Mage::getConfig()->getNode('global/crypt/key');
        return hash_hmac('sha256', $type . '|' . $normalized, $key !== '' ? $key : 'ultradev-blocklist');
    }

    public function mask(string $type, string $normalized): string
    {
        switch ($type) {
            case self::TYPE_DOC:
                $len = strlen($normalized);
                return $len > 5
                    ? substr($normalized, 0, 3) . str_repeat('*', $len - 5) . substr($normalized, -2)
                    : str_repeat('*', $len);
            case self::TYPE_EMAIL:
                $parts = explode('@', $normalized, 2);
                return isset($parts[1])
                    ? substr($parts[0], 0, 2) . '***@' . $parts[1]
                    : '***';
            default:
                return (string) preg_replace('/[^.:]+$/', '*', $normalized);
        }
    }

    public function getRemoteIp(): string
    {
        return (string) Mage::helper('core/http')->getRemoteAddr();
    }

    /**
     * Varre um array (POST, additional_information...) em qualquer profundidade e devolve
     * [tipo, valor bruto] para todo campo cujo NOME indique CPF/CNPJ ou e-mail.
     * Só lê esses campos; nada mais (dados de cartão, por exemplo) é tocado.
     *
     * @return array<int,array{0:string,1:mixed}>
     */
    public function extractFromArray(array $data): array
    {
        $raw = [];
        array_walk_recursive($data, function ($value, $key) use (&$raw) {
            if (!is_scalar($value)) {
                return;
            }
            $key = strtolower((string) $key);
            if (in_array($key, self::DOC_KEYS, true)) {
                $raw[] = [self::TYPE_DOC, $value];
            } elseif (in_array($key, self::EMAIL_KEYS, true)) {
                $raw[] = [self::TYPE_EMAIL, $value];
            }
        });
        return $raw;
    }

    /**
     * Normaliza, valida e remove repetidos. O IP de quem está fazendo a requisição entra sempre.
     *
     * @param array<int,array{0:string,1:mixed}> $raw
     * @return array<int,array{0:string,1:string}> lista de [tipo, valor normalizado]
     */
    public function buildPairs(array $raw): array
    {
        $raw[] = [self::TYPE_IP, $this->getRemoteIp()];

        $pairs = [];
        foreach ($raw as [$type, $value]) {
            $normalized = $this->normalize($type, $value);
            if ($normalized !== '' && $this->isValid($type, $normalized)) {
                $pairs[$type . '|' . $normalized] = [$type, $normalized];
            }
        }
        return array_values($pairs);
    }

    /**
     * Etapas do checkout (antes do pedido existir): quote, cliente logado e dados enviados no POST.
     */
    public function collectPairsFromRequest(Mage_Sales_Model_Quote $quote, Zend_Controller_Request_Abstract $request): array
    {
        $raw = [
            [self::TYPE_DOC, $quote->getCustomerTaxvat()],
            [self::TYPE_EMAIL, $quote->getCustomerEmail()],
        ];

        $billing = $quote->getBillingAddress();
        if ($billing) {
            $raw[] = [self::TYPE_DOC, $billing->getVatId()];
            $raw[] = [self::TYPE_EMAIL, $billing->getEmail()];
        }

        $customerSession = Mage::getSingleton('customer/session');
        if ($customerSession->isLoggedIn()) {
            $customer = $customerSession->getCustomer();
            $raw[] = [self::TYPE_DOC, $customer->getTaxvat()];
            $raw[] = [self::TYPE_EMAIL, $customer->getEmail()];
        }

        $post = $request->getPost();
        if (is_array($post)) {
            $raw = array_merge($raw, $this->extractFromArray($post));
        }

        return $this->buildPairs($raw);
    }

    /**
     * Pedido pronto para ser colocado (rede de segurança, vale para qualquer meio de pagamento).
     */
    public function collectPairsFromOrder(Mage_Sales_Model_Order $order): array
    {
        $raw = [
            [self::TYPE_DOC, $order->getCustomerTaxvat()],
            [self::TYPE_EMAIL, $order->getCustomerEmail()],
        ];

        $billing = $order->getBillingAddress();
        if ($billing) {
            $raw[] = [self::TYPE_DOC, $billing->getVatId()];
        }

        $payment = $order->getPayment();
        if ($payment) {
            $info = $payment->getAdditionalInformation();
            if (is_array($info)) {
                $raw = array_merge($raw, $this->extractFromArray($info));
            }
        }

        return $this->buildPairs($raw);
    }

    public function log(string $message, int $level = Zend_Log::INFO): void
    {
        Mage::log($message, $level, self::LOG_FILE, true);
    }
}

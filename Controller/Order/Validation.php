<?php
/**
 * @author Improntus Dev Team
 * @copyright Copyright (c) 2026 Improntus (https://www.improntus.com/)
 */

namespace Improntus\MachPay\Controller\Order;

use Improntus\MachPay\Model\Config\Data;
use Improntus\MachPay\Model\MachPay;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class Validation implements ActionInterface
{
    /**
     * @var RequestInterface
     */
    private $request;
    /**
     * @var Data
     */
    private $helper;

    /**
     * @var \Improntus\MachPay\Model\MachPay
     */
    private $machPay;

    /**
     * @var ResultFactory
     */
    private $resultFactory;

    /**
     * @var Session
     */
    private $session;

    /**
     * @param MachPay $machPay
     * @param ResultFactory $resultFactory
     * @param Data $helper
     * @param RequestInterface $request
     * @param Session $session
     */
    public function __construct(
        MachPay $machPay,
        ResultFactory $resultFactory,
        Data $helper,
        RequestInterface $request,
        Session $session
    ) {
        $this->request = $request;
        $this->helper = $helper;
        $this->machPay = $machPay;
        $this->resultFactory = $resultFactory;
        $this->session = $session;
    }

    /**
     * Execute action based on request and return result
     *
     * @return ResultInterface
     * @throws NotFoundException
     * @throws LocalizedException
     */
    public function execute()
    {
        $params = $this->request->getParams();
        $token = isset($params['token']) ? (string)$params['token'] : '';
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        /**
         * IDOR - bind the polled token to the caller's checkout-session order. Without this,
         * any (enumerable) transaction token could be used to probe or advance someone else's
         * order state. Fail closed on mismatch by returning the neutral pending payload.
         */
        $order = $this->session->getLastRealOrder();
        $expected = ($order && $order->getId()) ? (string)$this->machPay->getMachPayToken($order->getId()) : '';
        if ($token === '' || $expected === '' || !hash_equals($expected, $token)) {
            $resultJson->setData(['status' => MachPay::PENDING, 'success' => false]);
            return $resultJson;
        }

        $resultJson->setData($this->machPay->getMachPayOrder($token));
        return $resultJson;
    }
}

<?php

namespace Improntus\MachPay\Controller\Order;

use Improntus\MachPay\Model\Config\Data;
use Improntus\MachPay\Model\MachPay;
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
     * @param MachPay $machPay
     * @param ResultFactory $resultFactory
     * @param Data $helper
     * @param RequestInterface $request
     */
    public function __construct(
        MachPay $machPay,
        ResultFactory $resultFactory,
        Data $helper,
        RequestInterface $request
    ) {
        $this->request = $request;
        $this->helper = $helper;
        $this->machPay = $machPay;
        $this->resultFactory = $resultFactory;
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
        $token = isset($params['token']) ? $params['token'] : '';
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);
        $resultJson->setData($this->machPay->getMachPayOrder($token));
        return $resultJson;
    }
}

<?php

namespace Improntus\MachPay\Block\Order;

use Magento\Framework\View\Element\Template;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class Pay extends Template
{
    /**
     * @return string
     */
    public function getSuccessPage()
    {
        return $this->_urlBuilder->getUrl('checkout/onepage/success');
    }

    /**
     * @return string
     */
    public function getFailurePage()
    {
        return $this->_urlBuilder->getUrl('checkout/onepage/failure');
    }
}

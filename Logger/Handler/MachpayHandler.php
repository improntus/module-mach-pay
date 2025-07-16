<?php

namespace Improntus\MachPay\Logger\Handler;

use Magento\Framework\Logger\Handler\Base;
use Monolog\Level;

/**
 * Class MachpayHandler - Handler Class
 *
 * @package Improntus\MachPay\Logger\Handler
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class MachpayHandler extends Base
{
    /**
     * @var int
     */
    protected $loggerType = Level::Debug;

    /**
     * @var string
     */
    protected $fileName = 'var/log/machpay/debug.log';
}

<?php

namespace Improntus\MachPay\Model\Api;

use Improntus\MachPay\Api\CallbackInterface;
use Improntus\MachPay\Model\Config\Data;
use Improntus\MachPay\Model\MachPay;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Webapi\Exception;
use Magento\Sales\Model\Order;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class Callback implements CallbackInterface
{
    public const COMPLETED = 'business-payment-completed';
    public const CONFIRMED = 'business-payment-confirmed';
    public const EXPIRED = 'business-payment-expired';
    public const FAILED = 'business-payment-failed';
    public const REVERT = 'business-payment-reversed';
    public const REFUND = 'business-refund-completed';

    /**
     * @var MachPay
     */
    private $machPay;
    /**
     * @var Data
     */
    private $helper;

    /**
     * @param Data $helper
     * @param Machpay $machPay
     */
    public function __construct(
        Data    $helper,
        MachPay $machPay
    )
    {
        $this->machPay = $machPay;
        $this->helper = $helper;
    }

    /**
     * Update status orders
     *
     * @param string $eventName
     * @param string $eventResourceId
     * @param string $eventUpstreamId
     * @return array|bool
     * @throws Exception
     * @throws LocalizedException
     */
    public function updateStatus(string $eventName, string $eventResourceId, ?string $eventUpstreamId = null)
    {
        if ($eventName && $eventResourceId) {
            $this->helper->log("eventName: " . $eventName);
            $this->helper->log("eventResourceId: " . $eventResourceId);
            if($eventUpstreamId){
                $this->helper->log("eventUpstreamId: " . $eventUpstreamId);
            }
            if ($transaction = $this->machPay->checkIfExists($eventResourceId)) {
                /** @var Order $order */
                $order = $this->machPay->getOrderByTransactionId($eventResourceId);
                $transactionId = $transaction->getMachPayTransactionId();
                $this->helper->log("transaction: " . $transactionId);

                switch ($eventName) {
                    case self::COMPLETED:
                        $this->machPay->processOrder($order, $transactionId);
                        return true;
                    case self::EXPIRED:
                    case self::FAILED:
                    case self::REVERT:
                        $this->machPay->cancel($order, __('Order canceled by MachPay.'), $transactionId);
                        return true;
                    case self::REFUND:
                        if ($this->machPay->refund($order, $transactionId)) {
                            return true;
                        } else {
                            $response = new Exception(__('Order could not be refunded.'));
                        }
                        break;
                    default:
                        $message = "Failed AUTH Webhook Request: \n";
                        $message .= $eventName . " " . $eventResourceId;
                        if($eventUpstreamId){
                            $message .= " " . $eventUpstreamId;
                        }
                        $message .= "<== End webhook request ==> \n";
                        $this->helper->log($message);

                        $response = new Exception(__('Authentication failed'));
                }
            } else {
                $response = new Exception(__('There was no transaction with requested Id.'));
            }
        } else {
            $response = new Exception(__('Invalid request data.'));
        }
        throw $response;
    }
}

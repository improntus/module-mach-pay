<?php
/**
 * @author Improntus Dev Team
 * @copyright Copyright (c) 2026 Improntus (https://www.improntus.com/)
 */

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
        if (!$eventName || !$eventResourceId) {
            throw new Exception(__('Invalid request data.'));
        }

        $this->helper->log("eventName: " . $eventName);
        $this->helper->log("eventResourceId: " . $eventResourceId);
        if ($eventUpstreamId) {
            $this->helper->log("eventUpstreamId: " . $eventUpstreamId);
        }

        /**
         * The webhook is anonymous and its body is attacker-controllable, so the event name is
         * only used to LOCATE the order (a local read, no state change). The resource id is
         * mapped to a known transaction/order first; unknown ids are rejected before any
         * outbound call so the endpoint cannot be abused as a probe.
         */
        $transaction = $this->machPay->checkIfExists($eventResourceId);
        if (!$transaction) {
            throw new Exception(__('There was no transaction with requested Id.'));
        }
        /** @var Order|false $order */
        $order = $this->machPay->getOrderByTransactionId($eventResourceId);
        if (!$order) {
            throw new Exception(__('There was no transaction with requested Id.'));
        }
        $this->helper->log("transaction: " . $transaction->getMachPayTransactionId());

        /**
         * C1 - Never trust the event name to decide the outcome. Authenticate the event by
         * re-querying MACH (GET payments/{id}) with the bearer token and act ONLY on the
         * status MACH itself reports. A forged "failed"/"completed" therefore cannot cancel
         * or process an order: the authenticated re-query overrides the body. Fail closed.
         */
        if ($eventName === self::REFUND) {
            // Refunds are money-moving and are always initiated locally first; honor the
            // completion only for a locally-initiated pending refund (fail closed otherwise).
            if ($this->machPay->refundByCallback($order, $eventResourceId)) {
                return true;
            }
            throw new Exception(__('Order could not be refunded.'));
        }

        // Payment lifecycle events: drive order state from the authenticated re-query.
        $result = $this->machPay->getMachPayOrder($eventResourceId);
        if (!is_array($result)) {
            throw new Exception(__('Authentication failed'));
        }

        return true;
    }
}

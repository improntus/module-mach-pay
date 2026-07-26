<?php

namespace Improntus\MachPay\Plugin\Sales\Block\Adminhtml\Order;

use Improntus\MachPay\Model\Config\Data;
use Improntus\MachPay\Model\MachPay;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Sales\Block\Adminhtml\Order\View as OrderView;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class View
{
    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     * @var Data
     */
    private Data $helper;
    private MachPay $machPay;

    /**
     * @param UrlInterface $urlBuilder
     * @param Data $helper
     * @param MachPay $machPay
     */
    public function __construct(
        UrlInterface $urlBuilder,
        Data $helper,
        MachPay $machPay
    ) {
        $this->urlBuilder = $urlBuilder;
        $this->helper = $helper;
        $this->machPay = $machPay;
    }

    /**
     * Add button create refund to machpay
     *
     * @param OrderView $subject
     * @return void
     * @throws LocalizedException
     */
    public function beforeSetLayout(OrderView $subject)
    {
        $message = __('¿Are you sure you want to refund the invoice in MachPay?');

        $order = $subject->getOrder();
        $methodCode = $order->getPayment()->getMethod();
        if($methodCode != 'machpay'){
            return;
        }
        $refundAvailable = $this->helper->isRefundAvailable();
        $url = $this->urlBuilder->getUrl(
            'machpay/order/refund',
            [
                'order_id' => $order->getId(),
            ]
        );
        if ($refundAvailable && $order->canCreditmemo() && $this->machPay->validateTransactionCreation($order->getPayment()->getLastTransId())) {
            /**
             * The refund is a state-changing, money-moving action, so it must be issued via
             * POST with the admin form key (never a GET that an <img>/CSRF could trigger).
             * Build and submit a form carrying window.FORM_KEY on confirmation.
             */
            $confirmMessage = addslashes((string)$message);
            $onClick = "if(window.confirm('{$confirmMessage}')){"
                . "var f=document.createElement('form');f.method='post';f.action='{$url}';"
                . "var k=document.createElement('input');k.type='hidden';k.name='form_key';"
                . "k.value=window.FORM_KEY;f.appendChild(k);document.body.appendChild(f);f.submit();}";
            $subject->addButton(
                'machpay_refund',
                [
                    'label' => __('Create Refund Machpay'),
                    'class' => __('refund-machpay'),
                    'id' => 'create-refund-machpay',
                    'onclick' => $onClick,
                ]
            );
        }
    }
}

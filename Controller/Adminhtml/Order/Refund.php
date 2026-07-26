<?php
/**
 * @author Improntus Dev Team
 * @copyright Copyright (c) 2026 Improntus (https://www.improntus.com/)
 */

namespace Improntus\MachPay\Controller\Adminhtml\Order;

use Improntus\MachPay\Model\Config\Data;
use Improntus\MachPay\Model\MachPay;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class Refund extends Action implements HttpPostActionInterface
{
    /**
     * ACL resource that guards the MachPay refund action.
     *
     * Refunds move money, so this action is gated by a dedicated credit-memo/refund
     * resource instead of the read-only Magento_Sales::actions_view. Admin POST
     * requests are also automatically validated against the session form key by
     * Magento\Backend\App\AbstractAction, which protects this action against CSRF.
     */
    public const ADMIN_RESOURCE = 'Improntus_MachPay::refund';

    /**
     * @var Data
     */
    private Data $helper;

    /**
     * @var OrderRepositoryInterface
     */
    private OrderRepositoryInterface $orderRepository;

    /**
     * @var MachPay
     */
    private MachPay $machPay;

    /**
     * @param Context $context
     * @param Data $helper
     * @param OrderRepositoryInterface $orderRepository
     * @param MachPay $machPay
     */
    public function __construct(
        Context $context,
        Data $helper,
        OrderRepositoryInterface $orderRepository,
        MachPay $machPay
    ) {
        parent::__construct($context);
        $this->helper = $helper;
        $this->orderRepository = $orderRepository;
        $this->machPay = $machPay;
    }

    /**
     * Execute action based on request and return result
     *
     * @return ResultInterface|ResponseInterface
     * @throws NotFoundException
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        /** @var \Magento\Sales\Model\Order $order */
        $order = $this->orderRepository->get($this->getRequest()->getParam('order_id'));
        try {
            $totalInvoice = 0;
            $invoices =  $order->getInvoiceCollection();
            /** @var Order\Invoice $invoice */
            foreach ($invoices->getItems() as $invoice) {
                $totalInvoice += $invoice->getGrandTotal();
            }
            if ($totalInvoice > 0) {
                $request = $this->machPay->createRefundMachPay($order, $totalInvoice);
                if ($request['success']) {
                    $order->setStatus('refund_initial');
                    $message = ($request['msg']);
                    $order->addCommentToStatusHistory($message, 'refund_initial');
                    $this->orderRepository->save($order);
                    $this->messageManager->addSuccessMessage(__('Order has been Refunded Successfully'));
                } else {
                    $order->setStatus('refund_failed');
                    $message = ($request['msg']);
                    $order->addCommentToStatusHistory($message, 'refund_failed');
                    $this->orderRepository->save($order);
                    $this->messageManager->addWarningMessage(__('Refund to Machpay failed'));
                }
            }
        } catch (\Exception $e) {
            $this->helper->log($e->getMessage());
            $this->messageManager->addErrorMessage(__('Refund to Machpay failed'));
        }
        return $resultRedirect->setPath('sales/order/view', [ 'order_id' => $order->getId() ]);
    }

    /**
     * @return bool
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed(self::ADMIN_RESOURCE);
    }
}

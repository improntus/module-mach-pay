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
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 */
class Response implements ActionInterface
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
     * @var RedirectFactory
     */
    private $redirectFactory;

    /**
     * @var Session
     */
    private $session;

    /**
     * @var \Improntus\MachPay\Model\MachPay
     */
    private $machPay;

    /**
     * @param Session $session
     * @param MachPay $machPay
     * @param RedirectFactory $redirectFactory
     * @param Data $helper
     * @param RequestInterface $request
     */
    public function __construct(
        Session $session,
        MachPay $machPay,
        RedirectFactory $redirectFactory,
        Data $helper,
        RequestInterface $request
    ) {
        $this->request = $request;
        $this->helper = $helper;
        $this->redirectFactory = $redirectFactory;
        $this->machPay = $machPay;
        $this->session = $session;
    }

    /**
     * Process transaction of MachPay
     *
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->redirectFactory->create();
        $path = 'checkout/onepage/failure';
        $result = $this->request->getParams();

        // Informational redirects set by our own Create controller (no state change here).
        if (isset($result['error'])) {
            if ($result['error'] == 'true') {
                $this->session->setErrorMessage($this->session->getMachPayError());
            } elseif ($result['error'] == 'noresponse') {
                $this->session->setErrorMessage(
                    __('There was a problem retrieving data from MachPay. Wait for status confirmation from MachPay.')
                );
            }
            $resultRedirect->setPath($path);
            return $resultRedirect;
        }

        /**
         * SECURITY - The return URL and its query params (status/token) are attacker-visible and
         * were previously authenticated by comparing the request token against the API bearer
         * secret, which forced that secret into the URL (logs/history/Referer leak). Instead,
         * bind to the checkout session's order and re-query MACH with the order's own transaction
         * token, driving the outcome only from the authenticated response.
         */
        $order = $this->session->getLastRealOrder();
        if (!$order || !$order->getId()) {
            $this->session->setErrorMessage(__('Unable to determine the order for this payment.'));
            $resultRedirect->setPath($path);
            return $resultRedirect;
        }

        $token = $this->machPay->getMachPayToken($order->getId());
        if (!$token) {
            $this->session->setErrorMessage(__('Invalid Token.'));
            $resultRedirect->setPath($path);
            return $resultRedirect;
        }

        $machResult = $this->machPay->getMachPayOrder($token);
        $status = is_array($machResult) ? strtoupper((string)($machResult['status'] ?? '')) : '';

        switch ($status) {
            case MachPay::COMPLETED:
            case MachPay::CONFIRMED:
                $path = 'checkout/onepage/success';
                break;
            case MachPay::PENDING:
                // Payment accepted, awaiting asynchronous confirmation from MACH.
                $this->machPay->addSuccessToStatusHistory($order);
                $path = 'checkout/onepage/success';
                break;
            case MachPay::CANCELED:
                $this->session->setErrorMessage(__('The payment was cancelled by MachPay.'));
                break;
            case MachPay::EXPIRED:
                $this->session->setErrorMessage(__('The payment date has expired.'));
                break;
            default:
                // FAILED/REVERSED/unknown - getMachPayOrder already cancelled where applicable.
                $this->session->setErrorMessage(__('The payment could not be completed.'));
        }

        $resultRedirect->setPath($path);
        return $resultRedirect;
    }
}

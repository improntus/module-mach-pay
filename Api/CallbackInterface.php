<?php

namespace Improntus\MachPay\Api;

/**
 * Interface CallbackInterface - Webhook interface
 *
 * @author Improntus <http://www.improntus.com> - Adobe Gold Partner - Elevating digital experience
 * @copyright Copyright (c) 2025 Improntus
 * @package Improntus\MachPay\Api
 */
interface CallbackInterface
{
    /**
     * Update status of orders
     *
     * @param string $eventName
     * @param string $eventResourceId
     * @param string|null $eventUpstreamId
     * @return mixed
     * @throws \Exception
     */
    public function updateStatus(string $eventName, string $eventResourceId, ?string $eventUpstreamId = null);
}

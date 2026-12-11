<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class PrepareCheckoutAssets extends AbstractEvent
{
    public function __construct(string $context, array $shippingMethods)
    {
        parent::__construct('pcs', 'onPCSprepareCheckoutAssets', [
            'context' => $context,
            'shippingMethods' => $shippingMethods,
        ]);
    }
}

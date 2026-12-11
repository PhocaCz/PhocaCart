<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Invoice;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class RenderElectronicInvoice extends AbstractEvent
{
    public function __construct(array $orderData, array $eventData = [])
    {
        parent::__construct('pci', 'onPCIrenderElectronicInvoice', [
            'orderData' => $orderData,
            'eventData' => $eventData,
        ]);
    }

    public function getOrderData(): array
    {
        return $this->getArgument('orderData');
    }
}

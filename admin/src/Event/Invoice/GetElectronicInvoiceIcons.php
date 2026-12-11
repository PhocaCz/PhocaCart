<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Invoice;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class GetElectronicInvoiceIcons extends AbstractEvent
{
    public function __construct(int $orderId, array $eventData = [])
    {
        parent::__construct('pci', 'onPCIgetElectronicInvoiceIcons', [
            'orderId' => $orderId,
            'eventData' => $eventData,
        ]);
    }

    public function getOrderId(): int
    {
        return $this->getArgument('orderId');
    }
}

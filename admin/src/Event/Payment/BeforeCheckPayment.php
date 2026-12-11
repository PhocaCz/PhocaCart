<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeCheckPayment extends AbstractEvent
{
  public function __construct(int $paymentId, array $eventData = []) {
    parent::__construct('pcp', 'onPCPbeforeCheckPayment', [
      'paymentId' => $paymentId,
      'eventData' => $eventData,
    ]);
  }
}

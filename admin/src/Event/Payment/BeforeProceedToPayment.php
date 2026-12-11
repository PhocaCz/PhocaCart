<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeProceedToPayment extends AbstractEvent
{
  public function __construct(int &$proceed, array &$message, array $eventData = []) {
    parent::__construct('pcp', 'onPCPbeforeProceedToPayment', [
      'proceed' => &$proceed,
      'message' => &$message,
      'eventData' => $eventData,
    ]);
  }
}

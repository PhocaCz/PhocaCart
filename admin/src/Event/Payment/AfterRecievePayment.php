<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class AfterRecievePayment extends AbstractEvent
{
  public function __construct(int $messageId, array &$message, array $eventData = []) {
    parent::__construct('pcp', 'onPCPafterRecievePayment', [
      'messageId' => $messageId,
      'message' => &$message,
      'eventData' => $eventData,
    ]);
  }
}

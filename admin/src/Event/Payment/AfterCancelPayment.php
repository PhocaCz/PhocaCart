<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class AfterCancelPayment extends AbstractEvent
{
  public function __construct(int $messageId, array &$message, array $eventData = []) {
    parent::__construct('pcp', 'onPCPafterCancelPayment', [
      'messageId' => $messageId,
      'message' => &$message,
      'eventData' => $eventData,
    ]);
  }
}

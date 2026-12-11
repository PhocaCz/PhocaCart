<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeSaveOrder extends AbstractEvent
{
  public function __construct(string &$statusId, int $paymentId, array $eventData = []) {
    parent::__construct('pcp', 'onPCPbeforeSaveOrder', [
      'statusId' => &$statusId,
      'paymentId' => $paymentId,
      'eventData' => $eventData,
    ]);
  }
}

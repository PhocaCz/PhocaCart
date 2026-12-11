<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeShowPossiblePaymentMethod extends AbstractEvent
{
  public function __construct(&$active, object $paymentMethod, array $eventData = []) {
    parent::__construct('pcp', 'onPCPbeforeShowPossiblePaymentMethod', [
      'active' => &$active,
      'paymentMethod' => $paymentMethod,
      'eventData' => $eventData,
    ]);
  }
}

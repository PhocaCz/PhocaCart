<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeShowPossibleShippingMethod extends AbstractEvent
{
  public function __construct(bool &$active, object $shipping, array $eventData = []) {
    parent::__construct('pcs', 'onPCSbeforeShowPossibleShippingMethod', [
      'active' => &$active,
      'shipping' => $shipping,
      'eventData' => $eventData,
    ]);
  }
}

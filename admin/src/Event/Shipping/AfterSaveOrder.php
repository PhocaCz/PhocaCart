<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class AfterSaveOrder extends AbstractEvent
{
  public function __construct(string $context, array $eventData = []) {
    parent::__construct('pcs', 'onPCSafterSaveOrder', [
      'context' => $context,
      'eventData' => $eventData,
    ]);
  }
}

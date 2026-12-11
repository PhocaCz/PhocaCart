<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class UserAddressBeforeSaveOrder extends AbstractEvent
{
  public function __construct(string $context, object &$address, array $eventData = []) {
    parent::__construct('pct', 'onPCTonUserAddressBeforeSaveOrder', [
      'context' => $context,
      'address' => &$address,
      'eventData' => $eventData,
    ]);
  }
}

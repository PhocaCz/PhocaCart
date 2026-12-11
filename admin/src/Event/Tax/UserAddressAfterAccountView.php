<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class UserAddressAfterAccountView extends AbstractEvent
{
  public function __construct(string $context, array $address, array $eventData = []) {
    parent::__construct('pct', 'onPCTonAfterUserAddressAccountView', [
      'context' => $context,
      'address' => $address,
      'eventData' => $eventData,
    ]);
  }
}

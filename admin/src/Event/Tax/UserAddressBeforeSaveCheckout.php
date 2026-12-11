<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Joomla\CMS\Table\Table;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class UserAddressBeforeSaveCheckout extends AbstractEvent
{
  public function __construct(string $context, Table &$row, array $eventData = []) {
    parent::__construct('pct', 'onPCTonUserAddressBeforeSaveCheckout', [
      'context' => $context,
      'row' => &$row,
      'eventData' => $eventData,
    ]);
  }
}

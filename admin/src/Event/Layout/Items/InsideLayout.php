<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Layout\Items;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class InsideLayout extends AbstractEvent
{
  public function __construct(string $context, array &$items, array $layoutAttributes, array $eventData = []) {
    parent::__construct('pcl', 'onPCLonItemsInsideLayout', [
      'context' => $context,
      'items' => &$items,
      'layoutAttributes' => $layoutAttributes,
      'eventData' => $eventData,
    ]);
  }
}

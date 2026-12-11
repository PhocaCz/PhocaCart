<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Layout\Items;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class GetOptions extends AbstractEvent
{
  public function __construct(string $context, array &$pluginOptions, array $eventData = []) {
    parent::__construct('pcl', 'onPCLonItemsGetOptions', [
      'context' => $context,
      'pluginOptions' => &$pluginOptions,
      'eventData' => $eventData,
    ]);
  }
}

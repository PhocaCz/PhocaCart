<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Layout\Category;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class GetOptions extends AbstractEvent
{
  public function __construct(string $context, array &$pluginOptions, array $eventData = []) {
    parent::__construct('pcl', 'onPCLonCategoryGetOptions', [
      'context' => $context,
      'pluginOptions' => &$pluginOptions,
      'eventData' => $eventData,
    ]);
  }
}

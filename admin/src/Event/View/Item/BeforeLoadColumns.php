<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Item;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeLoadColumns extends AbstractEvent
{
  public function __construct(string $context, array &$pluginOptions, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonItemBeforeLoadColumns', [
      'context' => $context,
      'pluginOptions' => &$pluginOptions,
      'eventData' => $eventData,
    ]);
  }
}

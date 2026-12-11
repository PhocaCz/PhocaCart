<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Categories;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeLoadColumns extends AbstractEvent
{
  public function __construct(string $context, array &$options, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonCategoriesBeforeLoadColumns', [
      'context' => $context,
      'options' => &$options,
      'data' => &$eventData,
    ]);
  }
}

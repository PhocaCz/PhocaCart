<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Item;

use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class Image extends AbstractEvent
{
  public function __construct(string $context, object &$item, array &$templateData, Registry &$appParams) {
    parent::__construct('pcv', 'onPCVonItemImage', [
      'context' => $context,
      'item' => &$item,
      'templateData' => &$templateData,
      'appParams' => &$appParams,
    ]);
  }
}

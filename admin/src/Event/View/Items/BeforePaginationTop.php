<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Items;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforePaginationTop extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, array &$items, Registry &$appParams) {
    parent::__construct('pcv', 'onPCVonItemsBeforePaginationTop', [
      'context' => $context,
      'items' => &$items,
      'appParams' => &$appParams,
    ]);
  }
}

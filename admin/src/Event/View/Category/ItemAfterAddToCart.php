<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Category;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class ItemAfterAddToCart extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, object &$item, Registry &$appParams) {
    parent::__construct('pcv', 'onPCVonCategoryItemAfterAddToCart', [
      'context' => $context,
      'item' => &$item,
      'appParams' => &$appParams,
    ]);
  }
}

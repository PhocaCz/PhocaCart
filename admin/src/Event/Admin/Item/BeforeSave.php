<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Admin\Item;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeBooleanAware;
use Joomla\CMS\Table\Table;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeSave extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeBooleanAware;

  public function __construct(string $context, Table &$product, bool $isNew, array $eventData = []) {
    parent::__construct('pca', 'onPCAonItemBeforeSave', [
      'context' => $context,
      'product' => &$product,
      'isNew' => $isNew,
      'eventData' => $eventData,
    ]);
  }
}

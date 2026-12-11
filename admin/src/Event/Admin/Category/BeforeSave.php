<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Admin\Category;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeBooleanAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeSave extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeBooleanAware;

  public function __construct(string $context, object &$category, bool $isNew, array $eventData = []) {
    parent::__construct('pca', 'onPCAonCategoryBeforeSave', [
      'context' => $context,
      'category' => &$category,
      'isNew' => $isNew,
      'eventData' => $eventData,
    ]);
  }
}

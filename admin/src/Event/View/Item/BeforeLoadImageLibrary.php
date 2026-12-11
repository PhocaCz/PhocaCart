<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Item;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeBooleanAware;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeLoadImageLibrary extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeBooleanAware;

  public function __construct(array &$pluginData, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonItemImageBeforeLoadingImageLibrary', [
      'pluginData' => &$pluginData,
      'eventData' => $eventData,
    ]);
  }
}

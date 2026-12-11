<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Info;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class DisplayContent extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(string $context, array &$infoData, int &$infoAction, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonInfoViewDisplayContent', [
      'context' => $context,
      'infoData' => &$infoData,
      'infoAction' => &$infoAction,
      'eventData' => $eventData,
    ]);
  }
}

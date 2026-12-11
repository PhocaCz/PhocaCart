<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class InfoViewDisplayContent extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(array $infoData, array $eventData = []) {
    parent::__construct('pcs', 'onPCSonInfoViewDisplayContent', [
      'infoData' => $infoData,
      'eventData' => $eventData,
    ]);
  }
}

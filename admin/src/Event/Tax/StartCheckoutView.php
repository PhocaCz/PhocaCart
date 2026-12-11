<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class StartCheckoutView extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(string $context, &$address, array $eventData = []) {
    parent::__construct('pct', 'onPCTonStartCheckoutView', [
      'context' => $context,
      'address' => &$address,
      'eventData' => $eventData,
    ]);
  }
}

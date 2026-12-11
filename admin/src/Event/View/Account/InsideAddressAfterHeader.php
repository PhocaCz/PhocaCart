<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Account;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class InsideAddressAfterHeader extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, object $data, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonAccountInsideAddressAfterHeader', [
      'context' => $context,
      'data' => $data,
      'eventData' => $eventData,
    ]);
  }
}

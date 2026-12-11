<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Checkout;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class InsideAddressAfterHeader extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, $address, array $eventData = []) {
    parent::__construct('pcv', 'onPCVonCheckoutInsideAddressAfterHeader', [
      'context' => $context,
      'address' => $address,
      'eventData' => $eventData,
    ]);
  }
}

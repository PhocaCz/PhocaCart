<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;

class GetShippingBranches extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(string $context, object $shippingMethod, array $eventData = []) {
    parent::__construct('pcs', 'onPCSgetShippingBranches', [
      'context' => $context,
      'shippingMethod' => $shippingMethod,
      'eventData' => $eventData,
    ]);
  }
}

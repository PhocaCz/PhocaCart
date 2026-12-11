<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class GetUserBillingInfoAdminEdit extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(string $context, object $order, array $eventData = []) {
    parent::__construct('pct', 'onPCTgetUserBillingInfoAdminEdit', [
      'context' => $context,
      'order' => $order,
      'eventData' => $eventData,
    ]);
  }
}

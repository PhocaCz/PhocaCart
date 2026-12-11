<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeArrayAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class GetPaymentBranchInfoAdminList extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeArrayAware;

  public function __construct(string $context, object $order, object $paymentMethod, array $eventData = []) {
    parent::__construct('pcp', 'onPCPgetPaymentBranchInfoAdminList', [
      'context' => $context,
      'order' => $order,
      'paymentMethod' => $paymentMethod,
      'eventData' => $eventData,
    ]);
  }
}

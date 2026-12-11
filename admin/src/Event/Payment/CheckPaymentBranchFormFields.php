<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class CheckPaymentBranchFormFields extends AbstractEvent
{
  public function __construct(string $context, array &$paymentParams, object $validPayment, array $eventData = []) {
    parent::__construct('pcp', 'onPCScheckPaymentBranchFormFields', [
      'context' => $context,
      'paymentParams' => &$paymentParams,
      'validPayment' => $validPayment,
      'eventData' => $eventData,
    ]);
  }
}

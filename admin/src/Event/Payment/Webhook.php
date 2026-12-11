<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class Webhook extends AbstractEvent
{
  public function __construct(int $paymentId, array $eventData) {
    parent::__construct('pcp', 'onPCPonPaymentWebhook', [
      'paymentId' => $paymentId,
      'eventData' => $eventData,
    ]);
  }
}

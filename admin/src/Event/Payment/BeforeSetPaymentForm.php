<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeSetPaymentForm extends AbstractEvent
{
  public function __construct(string &$form, Registry $appParams, Registry $paymentParams, array $orderData, array $eventData = []) {
    parent::__construct('pcp', 'onPCPbeforeSetPaymentForm', [
      'form' => &$form,
      'appParams' => $appParams,
      'paymentParams' => $paymentParams,
      'orderData' => $orderData,
      'eventData' => $eventData,
    ]);
  }
}

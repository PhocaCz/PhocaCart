<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Shipping;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class CheckShippingBranchFormFields extends AbstractEvent
{
  public function __construct(string $context, array &$shippingParams, object $validShipping, array $eventData = []) {
    parent::__construct('pcs', 'onPCScheckShippingBranchFormFields', [
      'context' => $context,
      'shippingParams' => &$shippingParams,
      'validShipping' => $validShipping,
      'eventData' => $eventData,
    ]);
  }
}

<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Checkout;


use Phoca\Component\Phocacart\Administrator\Access\Access as PhocaAccess;
use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class AfterShipping extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, PhocaAccess $access, Registry &$appParams, array $total) {
    parent::__construct('pcv', 'onPCVonCheckoutAfterShipping', [
      'context' => $context,
      'access' => $access,
      'appParams' => &$appParams,
      'total' => $total,
    ]);
  }
}

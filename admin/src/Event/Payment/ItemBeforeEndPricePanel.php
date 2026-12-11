<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class ItemBeforeEndPricePanel extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, ?array &$item, Registry $appParams) {
    parent::__construct('pcp', 'onPCPonItemBeforeEndPricePanel', [
      'context' => $context,
      'item' => &$item,
      'appParams' => $appParams,
    ]);
  }
}

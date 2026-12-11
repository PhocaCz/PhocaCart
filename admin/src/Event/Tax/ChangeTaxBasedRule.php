<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Tax;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeBooleanAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class ChangeTaxBasedRule extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeBooleanAware;

  public function __construct(string $context, array &$taxRule, array $eventData = []) {
    parent::__construct('pct', 'onPCTonChangeTaxBasedRule', [
      'context' => $context,
      'taxRule' => &$taxRule,
      'eventData' => $eventData,
    ]);
  }
}

<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Payment;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;
use Phoca\Component\Phocacart\Administrator\Table\OrderTable;
use Joomla\CMS\Table\Table;

class BeforeSaveOrderAdmin extends AbstractEvent
{
  public function __construct(string $context, OrderTable $table, bool $isNew, array &$data) {
    parent::__construct('pcp', 'onPCPbeforeSaveOrderAdmin', [
      'context' => $context,
      'table' => $table,
      'isNew' => $isNew,
      'data' => &$data
    ]);
  }
}

<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Feed\Category;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeBooleanAware;
use Joomla\CMS\Form\Form;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class BeforeRender extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeBooleanAware;

  public function __construct(string $context, string $feedName, Form &$subForm) {
    parent::__construct('pcf', 'onPCFonCategoryBeforeRender', [
      'context' => $context,
      'feedName' => $feedName,
      'subForm' => &$subForm,
    ]);
  }
}

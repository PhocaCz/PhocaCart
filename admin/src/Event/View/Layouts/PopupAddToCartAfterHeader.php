<?php
namespace Phoca\Component\Phocacart\Administrator\Event\View\Layouts;

use Joomla\CMS\Event\Result\ResultAware;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\CMS\Event\Result\ResultTypeStringAware;
use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class PopupAddToCartAfterHeader extends AbstractEvent implements ResultAwareInterface
{
  use ResultAware, ResultTypeStringAware;

  public function __construct(string $context, array $product, array $products, array $total) {
    parent::__construct('pcv', 'onPCVonPopupAddToCartAfterHeader', [
      'context' => $context,
      'product' => $product,
      'products' => $products,
      'total' => $total,
    ]);
  }
}

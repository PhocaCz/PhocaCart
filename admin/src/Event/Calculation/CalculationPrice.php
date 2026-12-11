<?php
namespace Phoca\Component\Phocacart\Administrator\Event\Calculation;

use Phoca\Component\Phocacart\Administrator\Event\AbstractEvent;

class CalculationPrice extends AbstractEvent
{
	public function __construct(string $name, &$product)
	{
		parent::__construct('system', 'onPhocaCartCalculationPrice', [
			'product' => &$product,
			'context' => $name
		]);
	}
}

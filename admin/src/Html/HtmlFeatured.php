<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

namespace Phoca\Component\Phocacart\Administrator\Html;

defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Utilities\ArrayHelper;


abstract class HtmlFeatured
{

	public static function featured($value = 0, $i = 0, $canChange = true, $type = 'product')
	{
		HTMLHelper::_('bootstrap.tooltip');

		// Array of image, task, title, action

        switch ($type){

            case 'manufacturer':
                $states	= array(
                    0	=> array('unfeatured',	'manufacturers.featured',	'COM_PHOCACART_UNFEATURED_MANUFACTURER',	'COM_PHOCACART_TOGGLE_TO_FEATURE_MANUFACTURER'),
                    1	=> array('featured',	'manufacturers.unfeatured',	'COM_PHOCACART_FEATURED_MANUFACTURER',	'COM_PHOCACART_TOGGLE_TO_UNFEATURE_MANUFACTURER'),
                );
            break;
            case 'category':
                $states	= array(
                    0	=> array('unfeatured',	'categories.featured',	'COM_PHOCACART_UNFEATURED_CATEGORY',	'COM_PHOCACART_TOGGLE_TO_FEATURE_CATEGORY'),
                    1	=> array('featured',	'categories.unfeatured',	'COM_PHOCACART_FEATURED_CATEGORY',	'COM_PHOCACART_TOGGLE_TO_UNFEATURE_CATEGORY'),
                );
            break;

            case 'product':
            default:
                $states	= array(
                    0	=> array('unfeatured',	'items.featured',	'COM_PHOCACART_UNFEATURED_PRODUCT',	'COM_PHOCACART_TOGGLE_TO_FEATURE'),
                    1	=> array('featured',	'items.unfeatured',	'COM_PHOCACART_FEATURED_PRODUCT',	'COM_PHOCACART_TOGGLE_TO_UNFEATURE'),
                );
            break;
        }


		$state	= ArrayHelper::getValue($states, (int) $value, $states[1]);
		//$icon	= $state[0];


		$icon = $state[0] === 'featured' ? 'star featured' : 'circle';
		$taskAttributes = 'data-list-item-checkbox="cb' . (int) $i . '" data-list-item-task="' . htmlspecialchars($state[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
		$tooltipText = Text::_($state[3]);

		if (!$canChange)
		{
			$taskAttributes .= ' disabled';
			$tooltipText = Text::_($state[2]);
		}

		$html = '<button type="submit" class="tbody-icon' . ($value == 1 ? ' active' : '') . '"'
			. ' aria-labelledby="cb' . $i . '-desc" ' . $taskAttributes . '>'
			. '<span class="icon-' . $icon . '" aria-hidden="true"></span>'
			. '</button>'
			. '<div role="tooltip" id="cb' . $i . '-desc">' . $tooltipText . '</div>';

		return $html;





	}
}

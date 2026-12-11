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

namespace Phoca\Component\Phocacart\Administrator\Rule;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Joomla\String\StringHelper;

class MaxlengthRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        if (isset($element['maxlength'])) {
            $maxLength = (int) $element['maxlength'];
            $stringLength = (int) StringHelper::strlen((string) $value);

            if ($stringLength > $maxLength) {
                $app = Factory::getApplication();
                $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_VALUE_TOO_LONG'), 'warning');
                return false;
            }
        }

        return true;
    }
}

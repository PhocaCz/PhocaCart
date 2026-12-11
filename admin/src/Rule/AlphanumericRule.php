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

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

class AlphanumericRule extends FormRule
{
    protected $regex = '/[^a-zA-Z0-9]+/i';

    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        // If the field is empty and not required, the field is valid.
        $required = ((string) $element['required'] === 'true' || (string) $element['required'] === 'required');

        if (!$required && empty($value)) {
            return true;
        }

        if (empty($this->regex)) {
            throw new \UnexpectedValueException(sprintf('%s has invalid regex.', get_class($this)));
        }

        static $unicodePropertiesSupport = null;

        if ($unicodePropertiesSupport === null) {
            $unicodePropertiesSupport = (bool) @preg_match('/\pL/u', 'a');
        }

        if ($unicodePropertiesSupport) {
            $this->modifiers = str_contains($this->modifiers, 'u') ? $this->modifiers : $this->modifiers . 'u';
        }

        if (!preg_match($this->regex . $this->modifiers, (string) $value)) {
            return true;
        }

        return new \UnexpectedValueException(Text::_('COM_PHOCACART_ONLY_ALPHANUMERIC_CHARACTERS_ARE_ALLOWED'));
    }
}

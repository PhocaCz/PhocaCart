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
use Joomla\CMS\Form\Rule\EmailRule as JoomlaEmailRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Joomla\String\StringHelper;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;

class EmailRule extends JoomlaEmailRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $app = Factory::getApplication();
        $params = Utils::getComponentParameters();

        // EMAIL FORMAT
        if (!parent::test($element, $value, $group, $input, $form)) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_BAD_EMAIL'), 'warning');
            return false;
        }

        // BANNED EMAIL
        $banned = (string) $params->get('banned_email', '');
        foreach (explode(';', $banned) as $item) {
            $item = trim($item);
            if ($item !== '' && StringHelper::stristr($item, (string) $value) !== false) {
                $app->enqueueMessage(Text::_('COM_PHOCACART_BAD_EMAIL'), 'warning');
                return false;
            }
        }

        return true;
    }
}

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
use Phoca\Component\Phocacart\Administrator\Captcha\Captcha;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;

class CaptchaRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $app = Factory::getApplication();
        $params = Utils::getComponentParameters();
        $session = $app->getSession();
        $namespace = 'phccrt' . $params->get('session_suffix');

        // Possible parameters in Options for different captchas
        if (!Captcha::isValid()) {
            // What happens when the CAPTCHA was entered incorrectly
            $app->enqueueMessage(Text::_('COM_PHOCACART_WRONG_CAPTCHA'), 'warning');
            return false;
        }

        return true;
    }
}

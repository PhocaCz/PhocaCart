<?php
namespace Phoca\Component\Phocacart\Administrator\Rule;

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;
use Joomla\CMS\Form\Form;

class MedianospaceRule extends FormRule
{
    protected $regex = '^[^\s]*$';

    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        if (!$value) {
            $value = '';
        }

        return parent::test($element, $value, $group, $input, $form);
    }
}

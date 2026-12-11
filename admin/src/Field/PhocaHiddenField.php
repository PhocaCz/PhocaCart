<?php
/*
 * @package		Joomla.Framework
 * @copyright	Copyright (C) 2005 - 2010 Open Source Matters, Inc. All rights reserved.
 * @license		GNU General Public License version 2 or later; see LICENSE.txt
 *
 * @component Phoca Component
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */
namespace Phoca\Component\Phocacart\Administrator\Field;

defined('_JEXEC') or die();

use Joomla\CMS\Form\Field\HiddenField;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

class PhocaHiddenField extends HiddenField
{
	protected $type 		= 'PhocaText';
	protected $layout       = 'phocacart.form.field.phocahidden';

    protected bool $i18n = false;

    protected function getRenderer($layoutId = 'default')
    {
        $renderer = parent::getRenderer($layoutId);
        $renderer->addIncludePath(JPATH_ADMINISTRATOR . '/components/com_phocacart/layouts');
        return $renderer;
    }

    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        $result = parent::setup($element, $value, $group);

        if ($result) {
            if (I18nHelper::isI18n()) {
                $this->i18n = isset($this->element['i18n']) ? strtolower($this->element['i18n']) === 'true' : false;
                $this->multiple = $this->i18n;
            } else {
                $this->i18n = false;
            }
        }

        return $result;
    }

    protected function getLayoutData()
    {
        $data = parent::getLayoutData();

        if ($this->i18n) {
            $data['value'] = I18nHelper::checkI18nValue($data['value'] ?? null);
        }

        $extraData = [
            'i18n' => $this->i18n,
            'languages' => I18nHelper::getEditLanguages($this->i18n),
            'defLanguage' => I18nHelper::getDefLanguage(),
        ];

        return array_merge($data, $extraData);
    }
}

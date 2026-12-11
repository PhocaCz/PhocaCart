<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

//namespace Joomla\CMS\Form\Field;

namespace Phoca\Component\Phocacart\Administrator\Field;



defined('_JEXEC') or die();


use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Joomla\CMS\Factory;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Phoca\Component\Phocacart\Administrator\ContentType\ContentTypeHelper;
Factory::getApplication()->getLanguage()->load('com_phocacart');

class PhocacartCategoryField extends ListField
{
    protected $type = 'PhocacartCategory';
    protected $layout = 'phocacart.form.field.category';

    protected function getRenderer($layoutId = 'default')
    {
        // Make field usable outside of Phoca Cart component
        $renderer = parent::getRenderer($layoutId);
        $renderer->addIncludePath(JPATH_ADMINISTRATOR . '/components/com_phocacart/layouts');

        return $renderer;
    }

    private function buildCategoryTree(array &$options, array $categories, string $treeTitle, array $typeFilter, array $langFilter, array $omitIds, ?int $categoryType = null): void
    {
        foreach ($categories as $category) {
            if ($typeFilter && !in_array($category->type, $typeFilter)) continue;
            if ($langFilter && !in_array($category->language, $langFilter)) continue;
            if ($omitIds && in_array($category->id, $omitIds)) continue;
            if ($categoryType && $category->category_type != $categoryType) continue;

            $title     = ($treeTitle ? $treeTitle . ' - ' : '') . $category->title;
            $options[] = (object) [
                'text'  => $title . ($category->language === '*' ? '' : ' (' . $category->language . ')'),
                'value' => $category->id,
            ];
            if ($category->children)
                $this->buildCategoryTree($options, $category->children, $title, $typeFilter, $langFilter, $omitIds, $categoryType);
        }
    }

    protected function getOptions()
    {

        $multiple   = (string)$this->element['multiple'] === 'true';
        $splitCategoryTypes = (string)$this->element['splitCategoryTypes'] === 'true';
        $typeMethod = $this->element['typemethod'];

        switch ($this->element['categorytype']) {
            case 1:
                $typeFilter = [0, 1];
                break;
            case 2:
                $typeFilter = [0, 2];
                break;
            case 0:
            default:
                $typeFilter = [];
                break;
        }

        if ($this->element['language']) {
            $langFilter = explode(',', $this->element['language']);
        } elseif ($this->form->getValue('language', 'filter')) {
            $langFilter = [$this->form->getValue('language', 'filter')];
        } else {
            $langFilter = [];
        }

        // TO DO - check for other views than category edit
        $omitIds = [];

        switch (Factory::getApplication()->getInput()->get('view')) {
            case 'Category':
                if ($this->form->getValue('id') > 0)
                    $omitIds[] = $this->form->getValue('id');
                break;
        }

        $options = [];
        if ($splitCategoryTypes) {
            $categoryTypes = ContentTypeHelper::getContentTypes(ContentTypeHelper::Category);
            foreach ($categoryTypes as $categoryType) {
                $rootCategories = array_filter(PhocaCategory::getCategories(), function ($category) use ($categoryType) {
                    return !$category->parent_id && $category->category_type == $categoryType->id;
                });
                $categoryTypeOptions = [];
                $this->buildCategoryTree($categoryTypeOptions, $rootCategories, '', $typeFilter, $langFilter, $omitIds);
                $options[$categoryType->id] = $categoryTypeOptions;
            }
        } else {
            if ($multiple) {
                if ($typeMethod == 'allnone') {
                    $options[] = HTMLHelper::_('select.option', '0', Text::_('COM_PHOCACART_NONE'), 'value', 'text');
                    $options[] = HTMLHelper::_('select.option', '-1', Text::_('COM_PHOCACART_ALL'), 'value', 'text');
                }
            } else {
                // in filter we need zero value for canceling the filter
                if ($typeMethod == 'filter') {
                    $options[] = HTMLHelper::_('select.option', '', '- ' . Text::_('COM_PHOCACART_SELECT_CATEGORY') . ' -', 'value', 'text');
                } else {
                    $options[] = HTMLHelper::_('select.option', '0', '- ' . Text::_('COM_PHOCACART_SELECT_CATEGORY') . ' -', 'value', 'text');
                }
            }

            $rootCategories = array_filter(PhocaCategory::getCategories(), function ($category) {
                return !$category->parent_id;
            });
            $this->buildCategoryTree($options, $rootCategories, '', $typeFilter, $langFilter, $omitIds);

            $options = array_merge(parent::getOptions(), $options);
        }

        return $options;
    }

    protected function getLayoutData()
    {
        $data = parent::getLayoutData();

        if (!empty($activeCats)) {
            $data['value'] = $activeCats;
        } else {
            $data['value'] = $this->value;
        }

        $data['refreshPage']     = (bool)$this->element['refresh-enabled'];
        $data['refreshCatId']    = (string)$this->element['refresh-cat-id'];
        $data['refreshSection']  = (string)$this->element['refresh-section'];
        $data['hasCustomFields'] = !empty(FieldsHelper::getFields('com_phocacart.item'));
        $data['splitCategoryTypes'] = (string)$this->element['splitCategoryTypes'] === 'true';
        if ($data['splitCategoryTypes']) {
            $data['categoryTypes'] = ContentTypeHelper::getContentTypes(ContentTypeHelper::Category);
        } else {
            $data['categoryTypes'] = [];
        }

        return $data;
    }
}


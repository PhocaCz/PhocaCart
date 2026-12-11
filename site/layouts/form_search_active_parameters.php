<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
$d 				    = $displayData;
$filterItems        = 0;
$clearFilterLink    = Route::_(PhocaRoute::getItemsRoute());

$price  = new Price();
$price->setPrefix('');
$price->setSuffix('');

if (!empty($d['f'])) {
    foreach ($d['f'] as $k => $v) {

        if ($k == 'price') {

            if ((isset($v['from']) && $v['from'] !== '') || (isset($v['to']) && $v['to'] !== '')) {


                $priceFrom  = $v['from'] !== '' ? $price->getPriceFormat($v['from']) : '';
                $priceTo    = $v['to'] !== '' ? $price->getPriceFormat($v['to']) : '';

                $title = Text::_('COM_PHOCACART_PRICE') . ': ' . $priceFrom . ' - ' . $priceTo;
                $title = trim($title);

                $priceRemovalData = ' data-param="price_from" data-param2="price_to" data-clear-target="phPriceFromTopricefrom" data-clear-target2="phPriceFromTopriceto"';

                echo '<span class="' . $d['s']['c']['label.label-info'] . ' ph-label-close">';

                echo '<a class="btn ph-label-close-title ph-js-filter-remove-price" href="#"' . $priceRemovalData . '>' . $title .'</a>';
                echo '<a class="btn ph-label-close-icon ph-js-filter-remove-price" href="#"' . $priceRemovalData . '>' . RenderIcon::icon($d['s']['i']['remove-circle'] . ' ph-label-close-remove', '', '', '') .'</a>';

                echo '</span>';

                $filterItems = 1;
            }

        } else {

            if (!empty($v)) {

                foreach ($v as $k2 => $v2) {

                    if (isset($v2['parameteralias']) && isset($v2['alias']) && isset($v2['title']) && $v2['parameteralias'] != '' && $v2['alias'] != '' && $v2['title'] != '') {
                        $title = $v2['title'];
                        if (isset($v2['parametertitle']) && $v2['parametertitle'] != '') {
                            switch ($v2['parametertitle']) {
                                case 'category':
                                    $titlePrefix = Text::_('COM_PHOCACART_CATEGORY');
                                break;
                                case 'tag':
                                    $titlePrefix = Text::_('COM_PHOCACART_TAG');
                                break;
                                case 'label':
                                    $titlePrefix = Text::_('COM_PHOCACART_LABEL');
                                break;
                                case 'manufacturer':
                                    $titlePrefix = Text::_('COM_PHOCACART_MANUFACTURER');

                                break;
                                default:
                                    $titlePrefix = $v2['parametertitle'];

                                break;

                            }
                            $title = $titlePrefix . ': ' . $title;
                            $title = trim($title);

                        }

                        // Specifications e.g.
                        $alias = $v2['alias'];
                        if (isset($v2['alias_value']) && $v2['alias_value'] != '') {
                            $alias = $v2['alias_value'];
                        }

                        $filterParam = htmlspecialchars((string)$v2['parameteralias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $filterValue = htmlspecialchars((string)$alias, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $filterRemovalData = ' data-param="' . $filterParam . '" data-value="' . $filterValue . '"';

                        echo '<span class="' . $d['s']['c']['label.label-info'] . ' ph-label-close">';
                        echo '<a class="btn ph-label-close-title ph-js-filter-remove-param" href="#"' . $filterRemovalData . '>' . $title .'</a>';
                        echo '<a class="btn ph-label-close-icon ph-js-filter-remove-param" href="#"' . $filterRemovalData . '>' . RenderIcon::icon($d['s']['i']['remove-circle'] . ' ph-label-close-remove', '', '', '') .'</a>';
                        echo '</span>';

                        $filterItems = 1;
                    }
                }
            }
        }
    }
}

if ($filterItems == 1) {

    echo '<span class="' . $d['s']['c']['label.label-danger'] . ' ph-label-close">';
    echo '<a class="btn ph-label-close-title ph-js-filter-clear-all" href="' . Route::_($clearFilterLink) . '">' . Text::_('COM_PHOCACART_CLEAR_ALL').'</a>';
    echo '<a class="btn ph-label-close-icon ph-js-filter-clear-all" href="' . Route::_($clearFilterLink) . '">' . RenderIcon::icon($d['s']['i']['remove-circle'] . ' ph-label-close-remove', '', '', '').'</a>';
    echo '</span>';

}

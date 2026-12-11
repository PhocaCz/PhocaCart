<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Joomla\CMS\Language\Text;
$d = $displayData;
$d['paramname'] = str_replace('_', '', $d['param']);
$searchContainerId = htmlspecialchars((string)$d['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$searchInputId = htmlspecialchars((string)$d['id'] . $d['paramname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$searchSubmitButtonId = htmlspecialchars((string)$d['id'] . $d['paramname'] . 'Btn', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$searchParam = htmlspecialchars((string)$d['param'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$searchParamName = htmlspecialchars((string)$d['paramname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$displayData = null;
$checkedAll = '';
$checkedFilter = '';

if (isset($d['activefilter']) && $d['activefilter']) {
    $checkedFilter = 'checked';
} else {
    $checkedAll = 'checked';
}

?>
<div class="input-group" id="<?php echo $searchContainerId; ?>">

<?php if ($d['display_inner_icon'] == 1) { ?>

    <div class="inner-addon right-addon"><?php echo RenderIcon::icon($d['s']['i']['search']) ?><input type="text" class="<?php echo $d['s']['c']['form-control'] ?> ph-js-search-input" name="<?php echo $d['paramname']; ?>" placeholder="<?php echo Text::_($d['placeholder_text']); ?>" value="<?php echo $d['getparams']; ?>" id="<?php echo $searchInputId; ?>" data-submit-btn-id="<?php echo $searchSubmitButtonId; ?>" aria-label="<?php echo Text::_('COM_PHOCACART_SEARCH'); ?>" /></div>

<?php } else { ?>
    <input type="text" class="<?php echo $d['s']['c']['form-control'] ?> phSearchBoxSearchInput ph-js-search-input" name="<?php echo $d['paramname']; ?>" placeholder="<?php echo Text::_($d['placeholder_text']); ?>" value="<?php echo $d['getparams']; ?>" id="<?php echo $searchInputId; ?>" data-submit-btn-id="<?php echo $searchSubmitButtonId; ?>" aria-label="<?php echo Text::_('COM_PHOCACART_SEARCH'); ?>" />

<?php } ?>

<?php if ($d['hide_buttons'] == 1) { ?>
    <div style="display:none">
<?php } ?>

        <?php /*<span class="input-group-btn"> */ ?>
        <button class="<?php echo $d['s']['c']['btn.btn-success'] ?> tip <?php echo $d['s']['c']['hastooltip'] ?> ph-js-search-submit" type="button" data-container-id="<?php echo $searchContainerId; ?>" data-param="<?php echo $searchParam; ?>" data-param-name="<?php echo $searchParamName; ?>" data-input-id="<?php echo $searchInputId; ?>" title="<?php echo Text::_('COM_PHOCACART_SEARCH'); ?>" aria-label="<?php echo Text::_('COM_PHOCACART_SEARCH'); ?>" id="<?php echo $searchSubmitButtonId; ?>"><?php echo RenderIcon::icon($d['s']['i']['search']) ?></button><button class="<?php echo $d['s']['c']['btn.btn-danger'] ?> tip <?php echo $d['s']['c']['hastooltip'] ?> ph-js-search-clear" type="button" data-container-id="<?php echo $searchContainerId; ?>" data-param="<?php echo $searchParam; ?>" data-param-name="<?php echo $searchParamName; ?>" data-input-id="<?php echo $searchInputId; ?>" title="<?php echo Text::_('COM_PHOCACART_CLEAR'); ?>" aria-label="<?php echo Text::_('COM_PHOCACART_CLEAR'); ?>"><?php echo RenderIcon::icon($d['s']['i']['clear']) ?></button><?php /* </span> */ ?>

<?php if ($d['hide_buttons'] == 1) { ?>
    </div>
<?php } ?>

</div>


<?php if ($d['search_options'] == 1) { ?>
    <div class="radio ph-search-radio ph-radio-container"><label><input type="radio" name="phOptionSearchProducts" id="<?php echo $d['id']; ?>SearchAllProducts" class="phSearchBoxSearchAllProducts" value="phOptionSearchAllProducts" <?php echo $checkedAll; ?>><?php echo Text::_('COM_PHOCACART_SEARCH_ALL_PRODUCTS'); ?><span class="ph-radio-checkmark"></span></label>
    </div>

    <div class="radio ph-search-radio ph-radio-container"><label><input type="radio" name="phOptionSearchProducts" id="<?php echo $d['id']; ?>SearchFilteredProducts" class="phSearchBoxSearchFilteredProducts" value="phOptionSearchFilteredProducts" <?php echo $checkedFilter; ?>><?php echo Text::_('COM_PHOCACART_SEARCH_FILTERED_PRODUCTS'); ?><span class="ph-radio-checkmark"></span></label>
    </div>
<?php } ?>





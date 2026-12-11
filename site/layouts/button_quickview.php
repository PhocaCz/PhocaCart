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
use Joomla\CMS\HTML\HTMLHelper;
$d = $displayData;

$isBookingProduct = (isset($d['type']) && (int)$d['type'] === 7);
if ($isBookingProduct) {
	// ICON ATTRIBUTE REQUIRED AND ATTRIBUTES NOT DISPLAYED - so we should redirect to detail view

	echo '<div class="ph-category-item-addtocart">';
	echo '<a href="'.$d['linkqvb'].'" title="'. Text::_('COM_PHOCACART_CHOOSE_VARIANT') /* Text::_('COM_PHOCACART_SELECT_OPTIONS') */.'" data-bs-toggle="tooltip" data-placement="top">';
	//echo '<span class="'.$d['s']['i']['shopping-cart'].'"></span>';
    echo RenderIcon::icon($d['s']['i']['quick-view']);
	echo '</a>';
	echo '</div>';

} else {
    ?>
    <div class="<?php echo $d['s']['c']['pull-right'] ?> ph-category-item-quickview-box">
        <?php echo isset($d['button']) && $d['button'] == 1 ? '' : '<div class="ph-category-item-quickview">'; ?>
            <form action="<?php echo $d['linkqvb']; ?>" method="post" id="phQuickView<?php echo (int)$d['id']; ?>" class="phItemQuickViewBoxForm">
                <input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>" />
                <input type="hidden" name="catid" value="<?php echo (int)$d['catid']; ?>" />
                <input type="hidden" name="tmpl" value="component" />
                <input type="hidden" name="option" value="com_phocacart" />
                <input type="hidden" name="return" value="<?php echo $d['return']; ?>" />

                <?php if (isset($d['button']) && $d['button'] == 1) { ?>
                    <a href="<?php echo $d['linkqvb']; ?>" class="<?php echo $d['s']['c']['btn.btn-primary.btn-sm']; ?> ph-btn ph-js-request-submit" role="button" data-request-type="quickview" data-request-task="add" data-method="1" data-form-id="phQuickView<?php echo (int)$d['id']; ?>"><?php echo RenderIcon::icon($d['s']['i']['quick-view'], '', ' ') ?><?php echo Text::_('COM_PHOCACART_QUICK_VIEW'); ?></a>

                <?php } else { ?>
                    <a href="<?php echo $d['linkqvb']; ?>" class="ph-js-request-submit" role="button" data-request-type="quickview" data-request-task="add" data-method="1" data-form-id="phQuickView<?php echo (int)$d['id']; ?>" title="<?php echo Text::_('COM_PHOCACART_QUICK_VIEW'); ?>"  data-bs-toggle="tooltip" data-placement="top"><?php echo RenderIcon::icon($d['s']['i']['quick-view']) ?></a>
                <?php } ?>
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php echo isset($d['button']) && $d['button'] == 1 ? '' : '</div>'; ?>
    </div><?php
}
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
?>
<div class="<?php echo $d['s']['c']['pull-right'] ?> ph-category-item-wishlist-box">
    <div class="ph-category-item-wishlist">
        <form action="<?php echo $d['linkw']; ?>" method="post" id="phWishList<?php echo (int)$d['id']; ?>" class="phItemWishListBoxForm">
            <input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>" />
            <input type="hidden" name="catid" value="<?php echo (int)$d['catid']; ?>" />
            <input type="hidden" name="task" value="wishlist.add" />
            <input type="hidden" name="tmpl" value="component" />
            <input type="hidden" name="option" value="com_phocacart" />
            <input type="hidden" name="return" value="<?php echo $d['return']; ?>" />

            <button type="submit" class="ph-js-request-submit ph-js-icon-submit" data-request-type="wishlist" data-request-task="add" data-method="<?php echo isset($d['method']) ? (int)$d['method'] : 0; ?>" data-form-id="phWishList<?php echo (int)$d['id']; ?>" title="<?php echo Text::_('COM_PHOCACART_ADD_TO_WISH_LIST'); ?>"><?php echo RenderIcon::icon($d['s']['i']['wish-list']) ?></button>

            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </div>
</div>

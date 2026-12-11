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
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
$d = $displayData;

if (!empty($d['wishlist'])) {
	foreach ($d['wishlist'] as $k => $v) {
		// Try to find the best menu link
		if (isset($v->catid2) && (int)$v->catid2 > 0 && isset($v->catalias2) && $v->catalias2 != '') {
			$linkProduct 	= Route::_(PhocaRoute::getItemRoute($v->id, $v->catid2, $v->alias, $v->catalias2));
		} else {
			$linkProduct 	= Route::_(PhocaRoute::getItemRoute($v->id, $v->catid, $v->alias, $v->catalias));
		}

?>
<div class="<?php echo $d['s']['c']['row'] ?>">
	<div class="<?php echo $d['s']['c']['col.xs12.sm8.md8'] ?>"><a href="<?php echo $linkProduct; ?>"><?php echo $v->title; ?></a></div>
	<div class="<?php echo $d['s']['c']['col.xs12.sm4.md4'] ?>">
		<form action="<?php echo $d['linkwishlist']; ?>" method="post" id="phWishListRemove<?php echo (int)$v->id; ?>">
			<input type="hidden" name="id" value="<?php echo (int)$v->id; ?>">
			<input type="hidden" name="task" value="wishlist.remove">
			<input type="hidden" name="tmpl" value="component" />
			<input type="hidden" name="option" value="com_phocacart" />
			<input type="hidden" name="return" value="<?php echo $d['actionbase64']; ?>" />
			<div class="ph-pull-right">
				<div class="ph-category-item-wishlist"><button type="submit" class="ph-js-request-submit ph-js-icon-submit" data-request-type="wishlist" data-request-task="remove" data-method="<?php echo isset($d['method']) ? (int)$d['method'] : 0; ?>" data-form-id="phWishListRemove<?php echo (int)$v->id; ?>" title="<?php echo Text::_('COM_PHOCACART_REMOVE_FROM_WISH_LIST'); ?>"><?php echo RenderIcon::icon($d['s']['i']['remove']) ?></button></div>
			</div>
		<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	</div>
</div>
<?php
	}
} else {
	echo '<div>'.Text::_('COM_PHOCACART_WISH_LIST_IS_EMPTY').'</div>';
}
?>
<div class="ph-small ph-right ph-u ph-cart-link-wishlist"><a href="<?php echo $d['linkwishlist']; ?>"><?php echo Text::_('COM_PHOCACART_VIEW_WISH_LIST'); ?></a></div>

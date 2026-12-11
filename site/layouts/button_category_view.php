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

echo '<div class="'.$d['s']['c']['pull-right'].'  ph-button-display-category-box">';

if ($d['display_view_category_button'] == 1) {

    echo '<a href="'.$d['link'].'" class="'.$d['s']['c']['btn.btn-primary'].'" role="button">';
    //echo '<span class="'.$d['s']['i']['view-category'].'"></span>';
    echo RenderIcon::icon($d['s']['i']['view-category'], '', ' ');
    echo Text::_('COM_PHOCACART_VIEW_CATEGORY').'</a>';

} else if ($d['display_view_category_button'] == 2) {

    echo '<a href="'.$d['link'].'" class="'.$d['s']['c']['btn.btn-primary'].'" role="button" title="'.Text::_('COM_PHOCACART_VIEW_CATEGORY').'">';
    //echo '<span class="'.$d['s']['i']['view-category'].'"></span>';
    echo RenderIcon::icon($d['s']['i']['view-category']);
    echo '</a>';

}

echo '</div>';
echo '<div class="ph-cb"></div>';
?>

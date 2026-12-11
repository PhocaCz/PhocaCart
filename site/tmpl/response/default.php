<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
echo '<div id="ph-pc-response-box" class="pc-view pc-response-view'.$this->p->get( 'pageclass_sfx' ).'">';

echo RenderFront::renderHeader();


echo '</div>';// end ph-pc-response-box
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
?>

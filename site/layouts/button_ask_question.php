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

if ($d['popup'] == 2) { ?>

<div class="<?php echo $d['s']['c']['pull-right'];?> ph-button-ask-question-box">
        <a href="<?php echo $d['link'] ?>" data-bs-target="#phAskAQuestionPopup" data-bs-toggle="modal" data-id="phAskAQuestionPopup" data-src="<?php echo $d['link'] ?>" class="<?php echo $d['s']['c']['btn.btn-default.btn-sm'];?> ph-btn phModalContainerButton" role="button" title="<?php echo Text::_('COM_PHOCACART_ASK_A_QUESTION'); ?>"  data-bs-toggle="tooltip" data-placement="top"><?php echo RenderIcon::icon($d['s']['i']['question-sign'], '', ' ') . Text::_('COM_PHOCACART_ASK_A_QUESTION'); ?></a>
</div>

<?php } else if ($d['popup'] == 1) { ?>

<div class="<?php echo $d['s']['c']['pull-right'];?> ph-button-ask-question-box">
	<a href="<?php echo $d['link']; ?>" class="<?php echo $d['s']['c']['btn.btn-default.btn-sm'];?> ph-btn ph-js-window-popup" role="button" data-popup-name="phWindowPopup" data-popup-rw="2.5" data-popup-rh="1.2"><?php echo RenderIcon::icon($d['s']['i']['question-sign'], '', ' ') . Text::_('COM_PHOCACART_ASK_A_QUESTION'); ?></a>
</div>

<?php } else { ?>

<div class="<?php echo $d['s']['c']['pull-right'];?> ph-button-ask-question-box">
	<a href="<?php echo $d['link']; ?>" class="<?php echo $d['s']['c']['btn.btn-default.btn-sm'];?> ph-btn" role="button"><?php echo RenderIcon::icon($d['s']['i']['question-sign'], '', ' ') . Text::_('COM_PHOCACART_ASK_A_QUESTION'); ?></a>
</div>
<?php }





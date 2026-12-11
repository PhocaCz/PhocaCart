<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

defined('_JEXEC') or die;
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;

HTMLHelper::_('bootstrap.tooltip', '.hasTooltip', array('placement' => 'bottom'));

// The callback updates the parent field after a valid modal save/apply.
$function  = Factory::getApplication()->getInput()->getCmd('function', 'jEditPhocacartcategory_' . (int) $this->item->id);
?>
<button id="applyBtn" type="button" class="hidden ph-js-modal-submit" data-modal-submit-task="PhocaCategory.apply" data-modal-submit-callback="<?php echo $this->escape($function); ?>"></button>
<button id="saveBtn" type="button" class="hidden ph-js-modal-submit" data-modal-submit-task="PhocaCategory.save" data-modal-submit-callback="<?php echo $this->escape($function); ?>"></button>
<button id="closeBtn" type="button" class="hidden ph-js-modal-submit" data-modal-submit-task="PhocaCategory.cancel"></button>

<div class="container-popup">
	<?php $this->setLayout('edit'); ?>
	<?php echo $this->loadTemplate(); ?>
</div>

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
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
$d = $displayData;
$pC = Utils::getComponentParameters();
$p['paddle_vendor_id'] = $pC->get('paddle_vendor_id', '');
$p['paddle_sandbox'] = $pC->get('paddle_sandbox', 1);

if ($p['paddle_vendor_id'] != '') {
    $document = Factory::getDocument();
    $wa = $document->getWebAssetManager();
    $wa->useScript('core');

    $wa->registerAndUseScript('com_phocacart.paddle', 'https://cdn.paddle.com/paddle/paddle.js');
    $wa->registerAndUseScript(
        'com_phocacart.phocapaddle',
        'media/com_phocacart/js/phoca/phocapaddle.js',
        ['version' => 'auto'],
        ['defer' => true],
        ['com_phocacart.paddle']
    );
    $document->addScriptOptions('phParamsPC', [
        'paddleVendorId' => (int)$p['paddle_vendor_id'],
        'paddleSandbox' => (int)$p['paddle_sandbox'],
    ], true);
}

?>
<div class="<?php echo $d['s']['c']['pull-right'];?> ph-item-buy-now-box">
	<button type="submit" class="<?php echo $d['s']['c']['btn.btn-primary'];?> ph-btn paddle_button" data-theme="none" data-product="<?php echo $d['external_id']; ?>" data-theme="green"><?php echo RenderIcon::icon($d['s']['i']['shopping-cart'], '', ' ') . Text::_('COM_PHOCACART_BUY_NOW'); ?></button>
</div>
<div class="ph-cb"></div>

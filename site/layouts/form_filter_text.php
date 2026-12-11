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
$d 				= $displayData;

$d['paramname']	= str_replace('_', '', $d['param']);
$param2 = isset($d['param2']) ? (string)$d['param2'] : '';
if (isset($d['param2']) && $d['param2'] != '') {
	$d['param2name']	= str_replace('_', '', $d['param2']);
}

$forceCategory = isset($d['forcecategory']['idalias']) ? (string)$d['forcecategory']['idalias'] : '';
$filterDataAttributes = 'data-container-id="' . htmlspecialchars((string)$d['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-param="' . htmlspecialchars((string)$d['param'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-param-name="' . htmlspecialchars((string)$d['paramname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-param2="' . htmlspecialchars($param2, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-param2-name="' . htmlspecialchars((string)($d['param2name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-force-category="' . htmlspecialchars($forceCategory, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-clear-target="' . htmlspecialchars((string)$d['id'] . $d['paramname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
	. ' data-clear-target2="' . htmlspecialchars($param2 !== '' ? (string)$d['id'] . $d['param2name'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';


// Display Price input text or Price input range or both
$styleFormGroup = '';
if (isset($d['filterprice']) && $d['filterprice'] == 2) {
	// Hide form input text of price from and price to in case
	// only range (graphic output) should be displayed
	// 1 ... display only input text
	// 3 ... display input text and input range
	// 2 ... display only input range (the input text will be hidden because they values we need to manage the form)
	$styleFormGroup = 'style="display:none"';
}

$title = isset($d['titleheader']) && $d['titleheader'] != '' ? $d['titleheader'] : $d['title'];
$displayData 	= null;
?>
<div class="<?php echo $d['s']['c']['panel.panel-default'] ?> panel-<?php echo $d['param']; ?>" <?php echo $d['s']['a']['accordion'] ?> role="tab">

    <?php if ($d['s']['c']['class-type'] != 'uikit') { ?>
        <div class="<?php echo $d['s']['c']['panel-heading'] ?>"  id="heading<?php echo $d['param']; ?>">
            <h4 class="<?php echo $d['s']['c']['panel-title'] ?>">
                <a data-bs-toggle="collapse" href="#collapse<?php echo $d['param']; ?>" aria-expanded="true" aria-controls="collapse<?php echo $d['param']; ?>" class="panel-collapse" aria-label="<?php echo Text::_('COM_PHOCACART_COLLAPSE') . ' ' . $title ?>"><?php echo RenderIcon::icon($d['triangle_class']) ?></a>
                <a data-bs-toggle="collapse" href="#collapse<?php echo $d['param']; ?>" aria-expanded="true" aria-controls="collapse<?php echo $d['param']; ?>" class="panel-collapse" aria-label="<?php echo $title ?>"><?php echo $title ?></a>
            </h4>
        </div>
    <?php } ?>

	<div id="collapse<?php echo $d['param']; ?>" class="<?php echo $d['collapse_class'] ?>" role="tabpanel" aria-labelledby="heading<?php echo $d['param']; ?>">

        <?php if ($d['s']['c']['class-type'] == 'uikit') { ?>
            <a href="#" class="<?php echo $d['s']['c']['panel-title'] ?>"><?php echo $title ?></a>
        <?php } ?>


        <div class="<?php echo $d['s']['c']['panel-body'] ?> <?php echo $d['s']['c']['form-horizontal'] ?>" id="<?php echo $d['id']; ?>">

			<div class="<?php echo $d['s']['c']['form-group'] ?> <?php echo $d['s']['c']['row'] ?>" <?php echo $styleFormGroup ?>>
				<label class="<?php echo $d['s']['c']['col.xs12.sm5.md5'] ?>" for="<?php echo $d['id'].$d['paramname']; ?>"><?php echo $d['title1']; ?></label>
				<div class="<?php echo $d['s']['c']['col.xs12.sm7.md7'] ?>"><input type="text" class="<?php echo $d['s']['c']['form-control'] ?>" name="<?php echo $d['paramname']; ?>" value="<?php echo htmlspecialchars($d['getparams'][0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" id="<?php echo $d['id'].$d['paramname']; ?>" /></div>
			</div>
			<?php
			if (isset($d['param2']) && $d['param2'] != '') { ?>
				<div class="<?php echo $d['s']['c']['form-group'] ?> <?php echo $d['s']['c']['row'] ?>" <?php echo $styleFormGroup ?>>
					<label class="<?php echo $d['s']['c']['col.xs12.sm5.md5'] ?>" for="<?php echo $d['id'].$d['param2name']; ?>"><?php echo $d['title2']; ?></label>
					<div class="<?php echo $d['s']['c']['col.xs12.sm7.md7'] ?>"><input type="text" class="<?php echo $d['s']['c']['form-control'] ?>" name="<?php echo $d['param2name']; ?>" value="<?php echo htmlspecialchars($d['getparams2'][0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" id="<?php echo $d['id'].$d['param2name']; ?>" /></div>
				</div>
			<?php } ?>


			<?php
			// Display filter price range (graphic range)
			if (isset($d['filterprice']) && ($d['filterprice'] == 2 || $d['filterprice'] == 3)) { ?>
            <div class="<?php echo $d['s']['c']['row'] ?>">
			<div class="<?php echo $d['s']['c']['col.xs12.sm12.md12'] ?> ph-price-filter-box">
				<div id="phPriceFilterRange"></div>
				<div id="phPriceFilterPrice"></div>
			</div>
            </div>
			<?php } ?>

            <div class="<?php echo $d['s']['c']['row'] ?>">
			<div class="<?php echo $d['s']['c']['col.xs12.sm5.md5'] ?>"></div>
			<div class="<?php echo $d['s']['c']['col.xs12.sm7.md7'] ?>">
				<div class="<?php echo $d['s']['c']['pull-right'] ?> <?php echo $d['s']['c']['btn-group'] ?> ph-zero ph-right-zero">
					<button class="<?php echo $d['s']['c']['btn.btn-success'] ?> tip <?php echo $d['s']['c']['hastooltip'] ?> ph-js-filter-text-set" type="button" <?php echo $filterDataAttributes; ?> title="<?php echo $d['titleset']; ?>" aria-label="<?php echo $d['titleset']; ?>"><?php echo RenderIcon::icon($d['s']['i']['ok']) ?></button>
					<button class="<?php echo $d['s']['c']['btn.btn-danger'] ?> tip <?php echo $d['s']['c']['hastooltip'] ?> <?php echo $d['s']['c']['pull-right'] ?> ph-button-clear-box ph-js-filter-text-clear" type="button" <?php echo $filterDataAttributes; ?> title="<?php echo $d['titleclear']; ?>" aria-label="<?php echo $d['titleclear']; ?>"><?php echo RenderIcon::icon($d['s']['i']['clear']) ?></button>
				</div>
			</div>
            </div>
			<?php
		?>
            <div class="ph-cb"></div>
		</div>
	</div>
</div>

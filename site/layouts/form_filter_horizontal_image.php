<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Joomla\CMS\Uri\Uri;

$d 				= $displayData;
$dParamAttr		= str_replace(array('[',']'), '', $d['param']);
$forceCategory = isset($d['forcecategory']['idalias']) ? htmlspecialchars((string)$d['forcecategory']['idalias'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
$filterParam = htmlspecialchars((string)$d['param'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$filterFormType = htmlspecialchars((string)$d['formtype'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$filterUniqueValue = htmlspecialchars((string)$d['uniquevalue'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// This output is outside html to get the useful information from foreach about if the panel is active (this is needed to open or clode the panel)
$output = '';
foreach ($d['items'] as $k => $v) {

    $checked 	= '';
    $value		= htmlspecialchars($v->alias);
    if (isset($d['nrinalias']) && $d['nrinalias'] == 1) {
        $value 		= (int)$v->id .'-'. htmlspecialchars($v->alias);
    }

    if (in_array($value, $d['getparams'])) {
        $checked 	= 'checked';
    }

    $class = '';
    if ($checked) {
        $class = 'on';
        $d['collapse_class'] = $d['s']['c']['panel-collapse.collapse.in'];
    }

    if (isset($v->image_small) && $v->image_small != '') {

        $linkI 		= Uri::base(true).'/'.$d['pathitem']['orig_rel'].'/'.$v->image_small;

        $output .= '<a href="#" class="phSelectBoxImage '.$class.' ph-js-filter-swatch" data-param="'.$filterParam.'" data-value="'.$value.'" data-form-type="'.$filterFormType.'" data-unique-value="'.$filterUniqueValue.'" data-force-category="'.$forceCategory.'" title="'.htmlspecialchars($v->title).'">'
        .'<img style="'.$d['style'].'" src="'.$linkI.'" alt="'.$v->title.'" />'
        .'</a>';
    }
}

$title = isset($d['titleheader']) && $d['titleheader'] != '' ? $d['titleheader'] : $d['title'];
?><span class="<?php echo $d['s']['c']['dropdown'] ?> filter-<?php echo $dParamAttr; ?>">
  <button class="<?php echo $d['s']['c']['btn.btn-outline-secondary'] ?> <?php echo $d['s']['c']['dropdown-toggle'] ?>" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"><?php echo $title ?></button>
  <div <?php echo $d['s']['a']['dropdown'] ?>  class="<?php echo $d['s']['c']['dropdown-menu'] ?> <?php echo $d['s']['c']['px-3'] ?> <?php echo $d['s']['c']['py-3'] ?> ph-mod-color-box">
		<?php echo $output ?>
	</div>
</span>

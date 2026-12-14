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
namespace Phoca\Component\Phocacart\Administrator\Render;

defined( '_JEXEC' ) or die( 'Restricted access' );

use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Version;
use Joomla\CMS\Layout\FileLayout;
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;

class Adminview
{
	public $view 			= '';
	public $viewtype		= 2;
	public $option			= '';
	public $optionLang  	= '';
	public $compatible		= true;
	public $sidebar 		= true;
	protected $document		= false;

	public function __construct(){

		$app				= Factory::getApplication();
		$version 			= new Version();
		$this->view			= $app->getInput()->get('view');
		$this->option		= $app->getInput()->get('option');
		$this->optionLang = strtoupper($this->option);
		$this->sidebar 		= Factory::getApplication()->getTemplate(true)->params->get('menu', 1) ? true : false;
		$this->document	  	= Factory::getApplication()->getDocument();
		$wa 				= $app->getDocument()->getWebAssetManager();

		HTMLHelper::_('behavior.formvalidator');
		HTMLHelper::_('behavior.keepalive');
		$wa->registerAndUseStyle($this->option . '.font', 'media/' . $this->option . '/duotone/joomla-fonts.css', array('version' => 'auto'));
		$wa->registerAndUseStyle($this->option . '.main', 'media/' .$this->option . '/css/administrator/'.str_replace('com_', '', $this->option).'.css', array('version' => 'auto'));
		//$wa->registerAndUseStyle($this->option . '.version', 'media/' .$this->option . '/css/administrator/4.css', array('version' => 'auto'));
		$wa->registerAndUseStyle($this->option . '.theme', 'media/' .$this->option . '/css/administrator/theme-dark.css', array('version' => 'auto'), [], ['template.active']);
		Utils::loadAdministrationPresetAssets($wa);
	}

	public function startHeader() {

		$layoutSVG 	= new FileLayout('svg_definitions', null, array('component' => $this->option));
		return $layoutSVG->render(array());

	}

	public function startCp() {

		// CSS based on user groups
		$user = Factory::getApplication()->getIdentity();
		$groupClass = '';
		if (!empty($user->groups)) {
			foreach ($user->groups as $k => $v) {
				$groupClass .= ' group-'. $v;
			}
		}
		$preset = Utils::getAdministrationPreset();
		$groupClass .= ' ph-preset-' . $preset;


		$o = [];

		if ($this->sidebar) {
			$o[] = '<div class="PhocaCartUserGroup ph-group-class '.$groupClass.'">';
		} else {
			$o[] = '<div class="row ' . $groupClass . '">';
			$o[] = '<div id="j-main-container" class="col-md-2">' . Sidebar::render() . '</div>';
			$o[] = '<div id="j-main-container" class="col-md-10">';
		}

		return implode("\n", $o);
	}

	public function endCp() {

		$o = [];
		if ($this->sidebar) {
			$o[] = '</div>';// end groupClass
		} else {
			$o[] = '</div></div>';
		}

		return implode("\n", $o);
	}

	public function startForm($option, $view, $itemId, $id = 'adminForm', $name = 'adminForm', $class = '', $layout = 'edit',  $tmpl = '', $dataAttributes = []) {


		if ($layout != '') {
			$layout = '&layout='.$layout;
		}
		if ($view != '') {
			$viewP = '&view='.$view;
		}
		if ($tmpl != '') {
			$tmpl = '&tmpl='.$tmpl;
		}

		// CSS based on user groups
		$user = Factory::getApplication()->getIdentity();
		$groupClass = '';
		if (!empty($user->groups)) {
			foreach ($user->groups as $k => $v) {
				$groupClass .= ' group-'. $v;
			}
		}
		$preset = Utils::getAdministrationPreset();
		$groupClass .= ' ph-preset-' . $preset;

		$formAttributes = '';
		if ($id === 'adminForm' && is_numeric($itemId)) {
			$formAttributes .= ' data-task-prefix="' . htmlspecialchars((string) $view, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
		}
		foreach ($dataAttributes as $attribute => $value) {
			$formAttributes .= ' ' . htmlspecialchars((string) $attribute, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
				. '="' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
		}

		return '<div id="'.$view.'" class="PhocaUserCartGroup ph-group-class'.$groupClass.'"><form action="'.Route::_('index.php?option='.$option . $viewP . $layout . '&id='.(int) $itemId . $tmpl).'" method="post" name="'.$name.'" id="'.$id.'" class="form-validate '.$class.'" role="form"'.$formAttributes.'>'."\n"
		.'<div id="phAdminEdit"><div class="row">'."\n";
	}

	public function endForm() {
		return '</div></div>'."\n".'</form>'."\n".'</div>'. "\n" . $this->ajaxTopHtml();
	}

	public function startFormRoute($view, $route, $id = 'adminForm', $name = 'adminForm') {

		// CSS based on user groups
		$user = Factory::getApplication()->getIdentity();
		$groupClass = '';
		if (!empty($user->groups)) {
			foreach ($user->groups as $k => $v) {
				$groupClass .= ' group-'. $v;
			}
		}
		$preset = Utils::getAdministrationPreset();
		$groupClass .= ' ph-preset-' . $preset;

		return '<div id="'.$view.'" class="PhocaUserCartGroup ph-group-class'.$groupClass.'"><form action="'.Route::_($route).'" method="post" name="'.$name.'" id="'.$id.'" class="form-validate">'."\n"
		.'<div id="phAdminEdit" class="row">'."\n";
	}

	public function ajaxTopHtml($text = '') {
		$o = '<div id="ph-ajaxtop">';
		if ($text != '') {
			$o .= '<div id="ph-ajaxtop-message"><div class="ph-loader-top"></div> '. strip_tags(addslashes($text)) . '</div>';
		}
		$o .= '</div>';
		return $o;
	}

	public function formInputs($task = '') {

		$o = '';
		$o .= '<input type="hidden" name="task" value="" />'. "\n";
		if ($task != '') {
			$o .= '<input type="hidden" name="taskgroup" value="'.strip_tags($task).'" />'. "\n";
		}
		$o .= HTMLHelper::_('form.token'). "\n";
		return $o;
	}

	public function groupHeader($form, $formArray , $image = '', $formArraySuffix = array(), $realSuffix = 0) {

		$md 	= 6;
		$columns = 12;
		$count = count($formArray);

		if ($image != '') {
			$mdImage = 2;
			$columns    = 10;
		}

		$md = round(($columns/(int)$count), 0);
		$md = $md == 0 ? 1 : $md;


		$o = '';

		$o .= '<div class="row title-alias form-vertical mb-3">';

		if (!empty($formArray)) {

			foreach ($formArray as $k => $v) {


				// Suffix below input
				if (isset($formArraySuffix[$k]) &&  $formArraySuffix[$k] != '' && $formArraySuffix[$k] != '<small>()</small>') {
					if ($realSuffix) {
						$value = $form->getInput($v) .' '. $formArraySuffix[$k];
					} else {
						$value = $formArraySuffix[$k];
					}
				} else {

					$value = $form->getInput($v);
				}


				$o .= '<div class="col-12 col-md-'.(int)$md.'">';

				$o .= '<div class="control-group ph-par-'.$v.'">'."\n"
				. '<div class="control-label">'. $form->getLabel($v) . '</div>'."\n"
				. '<div class="clearfix"></div>'. "\n"
				. '<div>' . $value. '</div>'."\n"
				. '<div class="clearfix"></div>' . "\n"
				. '</div>'. "\n";

				$o .= '</div>';
			}
		}

		if ($image != '') {

			$o .= '<div class="col-12 col-md-'.(int)$mdImage.'">';
			$o .= '<div class="ph-admin-additional-box-img-box">'.$image.'</div>';
			$o .= '</div>';

		}


		$o .= '</div>';



		return $o;


	}

	public function group($form, $formArray, $clear = 0) {

		$wa = Factory::getApplication()->getDocument()->getWebAssetManager();

		$o = '';
		if (!empty($formArray)) {
			if ($clear == 1) {
				foreach ($formArray as $value) {

					$description = Text::_($form->getFieldAttribute($value, 'description'));
					$descriptionOutput = '';
					if ($description != '') {
						$descriptionOutput = '<div role="tooltip">'.$description.'</div>';
					}

					$datashowon = '';
					$showon = $form->getFieldAttribute($value, 'showon');
					$group = $form->getFieldAttribute($value, 'group');
					$formControl = $form->getFormControl();
					if($showon) {
						$wa->useScript('showon');
						$datashowon = ' data-showon=\'' . json_encode(FormHelper::parseShowOnConditions($showon, $formControl,$group)) . '\'';
					}

					$inputs = $form->getInput($value);
					if (I18nHelper::isI18n() && is_array($inputs)) {
						$o .= '<div class="control-group-clear ph-par-' . $value . '"  ' . $datashowon . '>' . "\n"
							. '<div class="control-label">' . $form->getLabel($value) . $descriptionOutput . '</div><div>' . "\n";
						$field = $form->getField($value);
						$o .= HTMLHelper::_('uitab.startTabSet', $field->id . '_i18nTabs', ['recall' => true, 'breakpoint' => 768]);
						$languages = I18nHelper::getI18nLanguages();
						$fieldValue = I18nHelper::checkI18nValue($field->value);

						foreach ($inputs as $lang => $input) {
							$language = $languages[$lang];

							$tabTitle = HTMLHelper::_('image', 'mod_languages/' . $language->image . '.gif', '', ['class' => 'me-1'], true)
								. $language->title
								. ' ' . I18nHelper::getEditorIcon($language->lang_code, $fieldValue);
							$tabTitle = '<span title="' . I18nHelper::getEditorIconTitle($language->lang_code, $fieldValue) . '">' . $tabTitle . '</span>';

							$o .= HTMLHelper::_('uitab.addTab', $field->id . '_i18nTabs', $language->lang_code, $tabTitle);
							$o .= $input . "\n";
							$o .= HTMLHelper::_('uitab.endTab');
						}
						$o .= HTMLHelper::_('uitab.endTabSet');
						$o .= '</div><div class="clearfix"></div>' . "\n"
							. '</div>' . "\n";
					} else {
						$o .= '<div class="control-group-clear ph-par-' . $value . '"  ' . $datashowon . '>' . "\n"
							. '<div class="control-label">' . $form->getLabel($value) . $descriptionOutput . '</div>' . "\n"
							. '<div>' . $inputs . '</div>' . "\n"
							. '<div class="clearfix"></div>' . "\n"
							. '</div>' . "\n";
					}
				}
			} else {
				foreach ($formArray as $value) {

					$description = Text::_($form->getFieldAttribute($value, 'description'));
					$descriptionOutput = '';
					if ($description != '') {
						$descriptionOutput = '<div role="tooltip">'.$description.'</div>';
					}

					$datashowon = '';
					$showon = $form->getFieldAttribute($value, 'showon');
					$group = $form->getFieldAttribute($value, 'group');
					$formControl = $form->getFormControl();
					if($showon) {
						$wa->useScript('showon');
						$datashowon = ' data-showon=\'' . json_encode(FormHelper::parseShowOnConditions($showon, $formControl,$group)) . '\'';
					}
					//$o .= $form->renderField($value) ;
					$o .= '<div class="control-group ph-par-'.$value.'" '.$datashowon.'>'."\n"
					. '<div class="control-label">'. $form->getLabel($value)  . $descriptionOutput . '</div>'
					. '<div class="controls">' . $form->getInput($value). '</div>'."\n"
					. '</div>' . "\n";
				}
			}
		}
		return $o;
	}

	public function item($form, $item, $suffix = '', $realSuffix = 0) {

		$wa = Factory::getApplication()->getDocument()->getWebAssetManager();

		$value = $o = '';
		if ($suffix != '' && $suffix != '<small>()</small>') {
			if ($realSuffix) {
				$value = $form->getInput($item) .' '. $suffix;
			} else {
				$value = $suffix;
			}
		} else {
			$value = $form->getInput($item);

		}


		$description = Text::_($form->getFieldAttribute($item, 'description'));
		$descriptionOutput = '';
		if ($description != '') {
			$descriptionOutput = '<div role="tooltip">'.$description.'</div>';
		}

		$datashowon = '';
		$showon = $form->getFieldAttribute($item, 'showon');
		$group = $form->getFieldAttribute($item, 'group');
		$formControl = $form->getFormControl();
		if($showon) {
			$wa->useScript('showon');
			$datashowon = ' data-showon=\'' . json_encode(FormHelper::parseShowOnConditions($showon, $formControl,$group)) . '\'';
		}


		$o .= '<div class="control-group ph-par-'.$item.'"  '.$datashowon.'>'."\n";
		$o .= '<div class="control-label">'. $form->getLabel($item) . $descriptionOutput . '</div>'."\n"
		. '<div class="controls">' . $value.'</div>'."\n"
		. '</div>' . "\n";
		return $o;
	}

	public function itemLabel($item, $label, $description = '', $name = '') {


		$description = Text::_($description);
		$descriptionOutput = '';
		if ($description != '') {
			$descriptionOutput = '<div role="tooltip">'.$description.'</div>';
		}

		$o = '';
		$o .= '<div class="control-group ph-par-'.$name.'">'."\n";
		$o .= '<div class="control-label"><label>'. $label .'</label>'. $descriptionOutput . '</div>'."\n"
		. '<div class="controls">' . $item.'</div>'."\n"
		. '</div>' . "\n";
		return $o;
	}

	public function itemText($item, $label, $class = '', $name = '') {


		$o = '';
		$o .= '<div class="control-group ph-par-ph-text-'.$name.' ph-control-group-text">'."\n";
		$o .= '<div class="control-label"><label>'. $label . '</label></div>'."\n"
		. '<div class="controls '.$class.'">' . htmlspecialchars($item, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</div>'."\n"
		. '</div>' . "\n";
		return $o;
	}






	public static function getCalendarDate($dateCustom) {

		/** @var CMSWebApplicationInterface $app */
		$app = Factory::getApplication();
		$config = $app->getConfig();
		$user 	= $app->getIdentity();
		$filter = 'USER_UTC';//'SERVER_UTC'

		switch (strtoupper($filter)){
			case 'SERVER_UTC':
				if ($dateCustom && $dateCustom != Factory::getDbo()->getNullDate()) {
					$date = Factory::getDate($dateCustom, 'UTC');
					$date->setTimezone(new \DateTimeZone($config->get('offset')));
					$dateCustom = $date->format('Y-m-d H:i:s', true, false);
				}
			break;

			case 'USER_UTC':
				if ($dateCustom && $dateCustom != Factory::getDbo()->getNullDate()) {
					$date = Factory::getDate($dateCustom, 'UTC');
					$date->setTimezone(new \DateTimeZone($user->getParam('timezone', $config->get('offset'))));
					$dateCustom = $date->format('Y-m-d H:i:s', true, false);
				}
			break;
		}
		return $dateCustom;
	}

	/* CP */
	public function quickIconButton( $link, $text = '', $icon = '', $color = '', $item = '') {

		$o = '<div class="ph-cp-item '.$item.'-item-box">';
		$o .= ' <div class="ph-cp-item-icon">';
		$o .= '  <a class="ph-cp-item-icon-link" href="'.$link.'"><span style="background-color: '.$color.'20;"><i style="color: '.$color.';" class="phi '.$icon.' ph-cp-item-icon-link-large"></i></span></a>';
		$o .= ' </div>';

		$o .= ' <div class="ph-cp-item-title"><a class="ph-cp-item-title-link" href="'.$link.'"><span>'.$text.'</span></a></div>';
		$o .= '</div>';

		return $o;
	}


	public function getLinks($internalLinksOnly = 0) {


		$links =  array();
		switch ($this->option) {

			case 'com_phocacart':
				$links[]	= array('Phoca Cart site', 'https://www.phoca.cz/phocacart');
				$links[]	= array('Phoca Cart documentation site', 'https://www.phoca.cz/documentation/category/116-phoca-cart-component');
				$links[]	= array('Phoca Cart download site', 'https://www.phoca.cz/download/category/100-phoca-cart-component');
				$links[]	= array('Phoca Cart extensions', 'https://www.phoca.cz/phocacart-extensions');
			break;

			case 'com_phocamenu':
				$links[]	= array('Phoca Restaurant Menu site', 'https://www.phoca.cz/phocamenu');
				$links[]	= array('Phoca Restaurant Menu documentation site', 'https://www.phoca.cz/documentation/category/52-phoca-restaurant-menu-component');
				$links[]	= array('Phoca Restaurant Menu download site', 'https://www.phoca.cz/download/category/36-phoca-restaurant-menu-component');
			break;

			case 'com_phocagallery':
				$links[]	= array('Phoca Gallery site', 'https://www.phoca.cz/phocagallery');
				$links[]	= array('Phoca Gallery documentation site', 'https://www.phoca.cz/documentation/category/2-phoca-gallery-component');
				$links[]	= array('Phoca Gallery download site', 'https://www.phoca.cz/download/category/66-phoca-gallery');
			break;

		}

		$links[]	= array('Phoca News', 'https://www.phoca.cz/news');
		$links[]	= array('Phoca Forum', 'https://www.phoca.cz/forum');

		if ($internalLinksOnly == 1) {
		    return $links;
        }

		$components 	= [];
		$components[]	= array('Phoca Gallery','phocagallery', 'pg');
		$components[]	= array('Phoca Guestbook','phocaguestbook', 'pgb');
		$components[]	= array('Phoca Download','phocadownload', 'pd');
		$components[]	= array('Phoca Documentation','phocadocumentation', 'pdc');
		$components[]	= array('Phoca Favicon','phocafavicon', 'pfv');
		$components[]	= array('Phoca SEF','phocasef', 'psef');
		$components[]	= array('Phoca PDF','phocapdf', 'ppdf');
		$components[]	= array('Phoca Restaurant Menu','phocamenu', 'prm');
		$components[]	= array('Phoca Maps','phocamaps', 'pm');
		$components[]	= array('Phoca Font','phocafont', 'pf');
		$components[]	= array('Phoca Email','phocaemail', 'pe');
		$components[]	= array('Phoca Install','phocainstall', 'pi');
		$components[]	= array('Phoca Template','phocatemplate', 'pt');
		$components[]	= array('Phoca Panorama','phocapanorama', 'pp');
		$components[]	= array('Phoca Commander','phocacommander', 'pcm');
		$components[]	= array('Phoca Photo','phocaphoto', 'ph');
		$components[]	= array('Phoca Cart','phocacart', 'pc');

		$banners	= [];
		$banners[]	= array('Phoca Restaurant Menu','phocamenu', 'prm');
		//$banners[]	= array('Phoca Cart','phocacart', 'pc');

		$o = '';
		$o .= '<p>&nbsp;</p>';
		$o .= '<h4 style="margin-bottom:5px;">'.Text::_($this->optionLang.'_USEFUL_LINKS'). '</h4>';
		$o .= '<ul>';
		foreach ($links as $k => $v) {
			$o .= '<li><a style="text-decoration:underline" href="'.$v[1].'" target="_blank">'.$v[0].'</a></li>';
		}
		$o .= '</ul>';

		$o .= '<div>';
		$o .= '<p>&nbsp;</p>';
		$o .= '<h4 style="margin-bottom:5px;">'.Text::_($this->optionLang.'_USEFUL_TIPS'). '</h4>';

		$m = mt_rand(0, 10);
		if ((int)$m > 0) {
			$o .= '<div>';
			$num = range(0,(count($components) - 1 ));
			shuffle($num);
			for ($i = 0; $i<3; $i++) {
				$numO = $num[$i];
				$o .= '<div style="float:left;width:33%;margin:0 auto;">';
				$o .= '<div><a style="text-decoration:underline;" href="https://www.phoca.cz/'.$components[$numO][1].'" target="_blank">'.HTMLHelper::_('image',  'media/'.$this->option.'/images/administrator/icon-box-'.$components[$numO][2].'.png', ''). '</a></div>';
				$o .= '<div style="margin-top:-10px;"><small><a style="text-decoration:underline;" href="https://www.phoca.cz/'.$components[$numO][1].'" target="_blank">'.$components[$numO][0].'</a></small></div>';
				$o .= '</div>';
			}
			$o .= '<div style="clear:both"></div>';
			$o .= '</div>';
		} else {
			$num = range(0,(count($banners) - 1 ));
			shuffle($num);
			$numO = $num[0];
			$o .= '<div><a href="https://www.phoca.cz/'.$banners[$numO][1].'" target="_blank">'.HTMLHelper::_('image',  'media/'.$this->option.'/images/administrator/b-'.$banners[$numO][2].'.png', ''). '</a></div>';

		}

		$o .= '<p>&nbsp;</p>';
		$o .= '<h4 style="margin-bottom:5px;">'.Text::_($this->optionLang.'_PLEASE_READ'). '</h4>';
		$o .= '<div><a style="text-decoration:underline" href="https://www.phoca.cz/phoca-needs-your-help/" target="_blank">'.Text::_($this->optionLang.'_PHOCA_NEEDS_YOUR_HELP'). '</a></div>';

		$o .= '</div>';
		return $o;
	}


	// TABS
	public function navigation($tabs, $activeTab = '') {
		return '';
	}


	public function startTabs($active = 'general') {
		return HTMLHelper::_('uitab.startTabSet', 'myTab', array('active' => $active));
	}

	public function endTabs() {
		return HTMLHelper::_('uitab.endTabSet');
	}

	public function startTab($id, $name, $active = '') {
		return HTMLHelper::_('uitab.addTab', 'myTab', $id, $name);
	}

	public function endTab() {
		return HTMLHelper::_('uitab.endTab');
	}

	public function itemCalc($id, $name, $value, $form = 'pform', $size = 1, $class = '') {

		switch ($size){
			case 3: $class = 'form-control form-control-sm input-xxlarge'. ' ' . $class;
			break;
			case 2: $class = 'form-control form-control-sm input-xlarge'. ' ' . $class;
			break;
			case 0: $class = 'form-control form-control-sm input-mini'. ' ' . $class;
			break;
			default: $class= 'form-control form-control-sm input-small'. ' ' . $class;
			break;
		}
		$o = '';
		$o .= '<input type="text" name="'.$form.'['.(int)$id.']['.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').']" id="'.$form.'_'.(int)$id.'_'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'" class="'.htmlspecialchars($class, ENT_QUOTES, 'UTF-8').'" />';

		return $o;
	}

	public function itemCalcCheckbox($id, $name, $value, $form = 'pform' ) {

		$checked = '';
		if ($value == 1) {
			$checked = 'checked="checked"';
		}
		$o = '';
		$o .= '<input type="checkbox" name="'.$form.'['.(int)$id.']['.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').']" id="'.$form.'_'.(int)$id.'_'.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'"  '.$checked.' />';

		return $o;
	}
}
?>

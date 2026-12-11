<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Categories;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsExtension;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Object\CMSObject;
// jimport( 'joomla.application.component.view' );
class HtmlView extends BaseHtmlView
{
	protected $items;
	protected $pagination;
	protected $state;
	protected $t;
	protected $r;
	public $filterForm;
	public $activeFilters;
    public $batchForm;

	function display($tpl = null) {
		$this->t = Utils::setVars('category');
		$this->r = new RenderAdminviews();
		$this->s = RenderStyle::getStyles();
		$this->items = $this->get('Items');
		$this->pagination = $this->get('Pagination');
		$this->state = $this->get('State');
		$this->filterForm = $this->get('FilterForm');
		$this->activeFilters = $this->get('ActiveFilters');
        $this->batchForm = $this->get('BatchForm');

		// Preprocess the list of items to find ordering divisions.
		foreach ($this->items as &$item) {
			$this->ordering[$item->parent_id][] = $item->id;
		}

		// if search, don't do a tree, only display the searched items
		$this->t['search'] = $this->state->get('filter.search');
		$this->t['level'] = $this->state->get('filter.level');

		$media = new RenderAdminmedia();

		// ASSOCIATION
		// We don't need toolbar in the modal window.
		if ($this->getLayout() !== 'modal') {
			$this->addToolbar();
		} else {
			if ($forcedLanguage = Factory::getApplication()->getInput()->getCmd('forcedLanguage')) {
				$languageXml = new \SimpleXMLElement('<field name="language" type="hidden" default="' . $forcedLanguage . '" />');
				$this->filterForm->setField($languageXml, 'filter', true);
				unset($this->activeFilters['language']);
				$this->filterForm->setFieldAttribute('category_id', 'language', '*,' . $forcedLanguage, 'filter');
			}
		}


		parent::display($tpl);
	}

	protected function addToolbar() {
		// require_once JPATH_COMPONENT.'/helpers/'.$this->t['tasks'].'.php';

		$pC = Utils::getComponentParameters();
		$printed_catalog_enable 	= $pC->get( 'printed_catalog_enable', 0);

		$state	= $this->get('State');
		$class = ucfirst($this->t['tasks']).'Helper';
		$canDo	= ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.category_id'));
		ToolbarHelper::title( Text::_( $this->t['l'].'_CATEGORIES' ), 'folder-open' );
		$user  = Factory::getApplication()->getIdentity();
		$bar = Toolbar::getInstance('toolbar');

		if ($canDo->get('core.create')) {
			ToolbarHelper::addNew($this->t['task'].'.add','JTOOLBAR_NEW');
		}
		if ($canDo->get('core.edit')) {
			ToolbarHelper::editList($this->t['task'].'.edit','JTOOLBAR_EDIT');
		}


		$dropdown = $bar->dropdownButton('status-group')->text('JTOOLBAR_CHANGE_STATUS')->toggleSplit(false)->icon('icon-ellipsis-h')->buttonClass('btn btn-action')->listCheck(true);
		$childBar = $dropdown->getChildToolbar();


		if ($canDo->get('core.edit.state')) {

			//ToolbarHelper::divider();
			$childBar->publish($this->t['tasks'].'.publish')->listCheck(true);
			$childBar->unpublish($this->t['tasks'].'.unpublish')->listCheck(true);
			$childBar->standardButton('featured')->text('JFEATURE')->task($this->t['tasks'].'.featured')->listCheck(true);
			$childBar->standardButton('unfeatured')->text('JUNFEATURE')->task($this->t['tasks'].'.unfeatured')->listCheck(true);

			//ToolbarHelper::custom($this->t['tasks'].'.publish', 'publish.png', 'publish_f2.png','JTOOLBAR_PUBLISH', true);
			//ToolbarHelper::custom($this->t['tasks'].'.unpublish', 'unpublish.png', 'unpublish_f2.png', 'JTOOLBAR_UNPUBLISH', true);
		}

		if ($canDo->get('core.delete')) {
			$childBar->delete($this->t['tasks'].'.delete')->text($this->t['l'].'_DELETE')->message( $this->t['l'].'_WARNING_DELETE_ITEMS')->icon('icon-trash')->listCheck(true);
			//ToolbarHelper::deleteList( Text::_( $this->t['l'].'_WARNING_DELETE_ITEMS' ), $this->t['tasks'].'.delete', $this->t['l'].'_DELETE');
		}

		// Add a batch button
		if ($user->authorise('core.edit'))
		{
			HTMLHelper::_('bootstrap.renderModal', 'collapseModal');
			/*$title = Text::_('JTOOLBAR_BATCH');
			$dhtml = "<joomla-toolbar-button><button data-bs-toggle=\"modal\" data-bs-target=\"#collapseModal\" class=\"btn btn-small\">
						<span class=\"icon-checkbox-partial\" title=\"$title\"></span>
						$title</button></joomla-toolbar-button>";
			$bar->appendButton('Custom', $dhtml, 'batch');*/
			$childBar->popupButton('batch')->text('JTOOLBAR_BATCH')->selector('collapseModal')->listCheck(true);
		}

		$childBar->standardButton('recreate')
			->text('COM_PHOCACART_RECREATE_THUMBS')
			->attributes([
				'data-toolbar-task' => 'category.recreate',
				'data-require-selection-msg' => Text::_('COM_PHOCACART_WARNING_RECREATE_MAKE_SELECTION'),
				'data-confirm-msg' => Text::_('COM_PHOCACART_WARNING_RECREATE_THUMBNAILS_CATEGORIES'),
			])
			->icon('icon-image');



		$childBar->standardButton('countproducts')
			->text($this->t['l'].'_COUNT_PRODUCTS')
			->attributes([
				'data-toolbar-task' => 'category.countproducts',
				'data-require-selection-msg' => Text::_('COM_PHOCACART_WARNING_COUNT_PRODUCTS_MAKE_SELECTION'),
			])
			->icon('icon-plus');




		if ($printed_catalog_enable == 1) {
			$linkTxt = Route::_('index.php?option=com_phocacart&view=catalogs&tmpl=component&format=raw&' . Session::getFormToken() . '=1');
			$childBar->standardButton('phocacartcatalogs')
				->text('COM_PHOCACART_CREATE_CATALOG_HTML')
				->attributes([
					'data-catalog-url' => $linkTxt,
					'data-require-selection-msg' => Text::_('COM_PHOCACART_WARNING_CATALOG_MAKE_SELECTION'),
				])
				->icon('icon-book');

			$this->t['plugin-pdf'] = UtilsExtension::getExtensionInfo('phocacart', 'plugin', 'phocapdf');
			$this->t['component-pdf'] = UtilsExtension::getExtensionInfo('com_phocapdf');
			if ($this->t['plugin-pdf'] == 1 && $this->t['component-pdf']) {
				$linkPdf = Route::_('index.php?option=com_phocacart&view=catalogs&tmpl=component&format=pdf&' . Session::getFormToken() . '=1');
				$childBar->standardButton('phocacartcatalogspdf')
					->text('COM_PHOCACART_CREATE_CATALOG_PDF')
					->attributes([
						'data-catalog-url' => $linkPdf,
						'data-require-selection-msg' => Text::_('COM_PHOCACART_WARNING_CATALOG_MAKE_SELECTION'),
					])
					->icon('icon-book');

			}
		}


		ToolbarHelper::divider();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );

		RenderAdminview::renderWizardButton('back');
	}
}


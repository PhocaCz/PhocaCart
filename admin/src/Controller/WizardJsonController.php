<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Controller;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Compare\Compare;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Router\Route;
class WizardJsonController extends CommonController

{
	
	public function skipwizard() {
		
		$app = Factory::getApplication();
		if (!Session::checkToken('request')) {
			$response = array(
				'status' => '0',
				'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
			echo json_encode($response);
			$app->close();
		}
		
		Utils::setOptionParameter('enable_wizard', 0);
		$response = array('status' => '1');
		echo json_encode($response);
		$app->close();
	}
	
	public function enablewizard() {
		
		$app = Factory::getApplication();
		if (!Session::checkToken('request')) {
			$response = array(
				'status' => '0',
				'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
			echo json_encode($response);
			$app->close();
		}
		
		Utils::setWizard(2);	
		$response = array('status' => '1');
		echo json_encode($response);
		$app->close();
	}
	
	public function updatestatus() {
		
		$app = Factory::getApplication();
		if (!Session::checkToken('request')) {
			$response = array(
				'status' => '0',
				'error' => '<span class="ph-result-txt ph-error-txt">' . Text::_('JINVALID_TOKEN') . '</span>');
			echo json_encode($response);
			$app->close();
		}
		
		$category 	= Utils::doesExist('category');
		$tax		= Utils::doesExist('tax');
		$product	= Utils::doesExist('product');
		$shipping	= Utils::doesExist('shipping');
		$payment	= Utils::doesExist('payment');
		$country	= Utils::doesExist('country');
		$region		= Utils::doesExist('region');
		$menu		= Utils::doesExist('menu');
		$module		= Utils::doesExist('module');
		$option		= Utils::doesExist('option');
		
		$response = array(
			'status'	=> '1',
			'category'	=> $category,
			'tax'		=> $tax,
			'product'	=> $product,
			'shipping'	=> $shipping,
			'payment'	=> $payment,
			'country'	=> $country,
			'region'	=> $region,
			'menu'		=> $menu,
			'module'	=> $module,
			'option'	=> $option
			
			
			);
		
		echo json_encode($response);
		$app->close();
		
		/*
		$app					= Factory::getApplication();
		$item					= [];
		$item['id']				= $this->input->get( 'id', 0, 'int' );
		$item['catid']			= $this->input->get( 'catid', 0, 'int' );
		$item['return']			= $this->input->get( 'return', '', 'string'  );
		$item['comparisonview']	= $this->input->get( 'comparisonview', 0, 'int'  );
		
		$compare	= new Compare();
		$added		= $compare->addItem((int)$item['id'], (int)$item['catid']);
		//$catid		= Product::getCategoryByProductId((int)$item['id']);
		
		$o = $o2 = '';
		// Content of the comparison list
		ob_start();
		echo $compare->renderList();
		$o = ob_get_contents();
		ob_end_clean();
		
		// Render the layout
		$d = [];
		$layoutC	= new FileLayout('popup_add_to_compare', null, array('component' => 'com_phocacart'));
		
		$d['link_comparison'] = Route::_(PhocaRoute::getComparisonRoute((int)$item['id']), (int)$item['catid']);
		$d['link_continue'] = '';
		// We need to know if module is displayed on comparison site
		// If yes and one item will be deleted per AJAX, we need to refresh comparison site
		// If now and one item will be deleted per AJAX, everything is OK, nothing needs to be refreshed
		$d['comparison_view'] 	= (int)$item['comparisonview'];
		
		if ($added) {
			$d['info_msg'] = Text::_('COM_PHOCACART_PRODUCT_ADDED_TO_COMPARISON_LIST');
		} else {
			$d['info_msg'] = Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_COMPARISON_LIST');
			
			$mO = RenderFront::renderMessageQueue();
			$d['info_msg_additional'] = $mO;
		}
		
		// Popup with info - Continue,Proceed to Comparison list
		//ob_start();
		$o2 = $layoutC->render($d);
		//$o2 = ob_get_contents();
		//ob_end_clean();
		
		$count = $compare->getComapareCountItems();
			*/
		
	}
	
	
	
}
?>
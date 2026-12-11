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
use Phoca\Component\Phocacart\Administrator\Category\Category as PhocaCategory;
use Phoca\Component\Phocacart\Administrator\Count\Count;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
class CategoryController extends CommonController
{
	public function batch($model = null) {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
		$model	= $this->getModel('Category', '', array());
		$this->setRedirect(Route::_('index.php?option=com_phocacart&view=categories'.$this->getRedirectToListAppend(), false));
		return parent::batch($model);
	}

	function recreate() {
		$app	= Factory::getApplication();
		$cid 	= Factory::getApplication()->getInput()->get( 'cid', array(), '', 'array' );
		ArrayHelper::toInteger($cid);

		$message = '';

		if (count( $cid ) < 1) {
			$message = Text::_( 'COM_PHOCACART_SELECT_ITEM_RECREATE' );
			$app->enqueueMessage($message, 'error');
			$app->redirect('index.php?option=com_phocacart&view=categories');
		}

		$model = $this->getModel( 'Category' );
		if(!$model->recreate($cid, $message)) {
			$message = Utils::setMessage($message, Text::_( 'COM_PHOCACART_ERROR_THUMBS_REGENERATING' ));
			$app->enqueueMessage($message, 'error');
		} else {
			$message = Utils::setMessage($message, Text::_( 'COM_PHOCACART_SUCCESS_THUMBS_REGENERATING' ));
			$app->enqueueMessage($message, 'message');
		}

		$app->redirect('index.php?option=com_phocacart&view=categories');
	}

	function countproducts() {
		$app	= Factory::getApplication();
		$cid 	= Factory::getApplication()->getInput()->get( 'cid', array(), '', 'array' );
		ArrayHelper::toInteger($cid);
		$redirect = 'index.php?option=com_phocacart&view=categories';

		if (count( $cid ) < 1) {
			$app->enqueueMessage(Text::_( 'COM_PHOCACART_SELECT_ITEM_COUNT_PRODUCTS' ), 'error');
			$app->redirect($redirect);
		}

		Count::setProductCount($cid, 'category');// Message set by Count Class
		$app->redirect($redirect);
	}
}

?>

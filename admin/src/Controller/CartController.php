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
use Phoca\Component\Phocacart\Administrator\Cart\Cart;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
class CartController extends CommonsController
{
	public function &getModel($name = 'Cart', $prefix = 'Administrator', $config = array()) {
		$model = parent::getModel($name, $prefix, array('ignore_request' => true));
		return $model;
	}

	function emptycart() {

		$app	= Factory::getApplication();
		if (!Session::checkToken('request')) {
			$app->enqueueMessage('Invalid Token', 'message');
			return false;
		}

		$userid				= $app->getInput()->get('userid', 0, 'int');
		$vendorid		= $app->getInput()->get('vendorid', 0, 'int');
		$ticketid		= $app->getInput()->get('ticketid', 0, 'int');
		$unitid			= $app->getInput()->get('unitid', 0, 'int');
		$sectionid		= $app->getInput()->get('sectionid', 0, 'int');

		if ((int)$userid > 0) {
			$model = $this->getModel( 'Cart' );

			if(!$model->emptycart($userid, $vendorid, $ticketid, $unitid, $sectionid)) {
				$message = Text::_( 'COM_PHOCACART_ERROR_EMPTY_CART' );
				$app->enqueueMessage($message, 'error');
			} else {
				$message = Text::_( 'COM_PHOCACART_SUCCESS_EMPTY_CART' );
				$app->enqueueMessage($message, 'message');
			}
			$app->redirect('index.php?option=com_phocacart&view=cart&tmpl=component&userid='.(int)$userid);
		} else {

			$app->enqueueMessage(Text::_('COM_PHOCACART_NO_ITEM_FOUND'), 'error');
			$app->redirect('index.php?option=com_phocacart&view=cart&tmpl=component');
		}
	}
}
?>

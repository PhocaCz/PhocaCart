<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\Controller;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Wishlist\Wishlist;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Phoca\Component\Phocacart\Administrator\Exception\WatchDogException;
use Phoca\Component\Phocacart\Administrator\Tools\WatchDog;

class WishlistController extends FormController
{

	public function add() {

		Session::checkToken() or jexit( 'Invalid Token' );
		$app				= Factory::getApplication();
		$item				= [];
		$item['id']			= $this->input->get( 'id', 0, 'int' );
		$item['catid']		= $this->input->get( 'catid', 0, 'int' );
		$item['return']		= $this->input->get( 'return', '', 'string'  );

		$wishlist	= new Wishlist();
		$added		= $wishlist->addItem((int)$item['id'], (int)$item['catid']);
		if ($added) {
			$app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_ADDED_TO_WISH_LIST'), 'message');
		} else {
			$app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_ADDED_TO_WISH_LIST'), 'error');
		}
		//$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
		$app->redirect(base64_decode($item['return']));
	}

		public function remove() {

		Session::checkToken() or jexit( 'Invalid Token' );
		$app				= Factory::getApplication();
		$item				= [];
		$item['id']			= $this->input->get( 'id', 0, 'int' );
		$item['return']		= $this->input->get( 'return', '', 'string'  );

		$wishlist	= new Wishlist();
		$added	= $wishlist->removeItem((int)$item['id']);
		if ($added) {
			$app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_REMOVED_FROM_WISH_LIST'), 'message');
		} else {
			$app->enqueueMessage(Text::_('COM_PHOCACART_PRODUCT_NOT_REMOVED_FROM_WISH_LIST'), 'error');
		}
		//$app->redirect(Route::_('index.php?option=com_phocacart&view=checkout'));
		$app->redirect(base64_decode($item['return']));
	}

	public function setwatchdog()
    {
        Session::checkToken('get') or jexit('Invalid Token');

        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $user = $app->getIdentity();
        $params = Utils::getComponentParameters();

        $id = $this->input->get('id', 0, 'int');
        $catid = $this->input->get( 'catid', 0, 'int' );
        $return = $this->input->get('return', '', 'string');

        // Allow only URLs inside this site (prevents open redirect)
        $return = (string) base64_decode($return, true);

        if (strpos($return, Uri::base()) !== 0) {
            $return = Route::_(PhocaRoute::getItemRoute($id, $catid), false);
        }

        if (!$params->get('watchdog_enable', 0)) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_WATCHDOG_NOT_ENABLED'), 'error');
            $this->setRedirect($return);
            $this->redirect();
            return;
        }

        if (!$user || $user->guest) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_WATCHDOG_LOGIN'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_users&view=login&return=' . base64_encode($return), false));
            $this->redirect();
            return;
        }

        $product = Product::getProductByProductId($id);
        if (!$product) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_WATCHDOG_PRODUCT'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_phocacart', false));
            $this->redirect();
            return;
        }

        if (WatchDog::has($product->id)) {
            $app->enqueueMessage(Text::sprintf('COM_PHOCACART_ERROR_WATCHDOG_ALREADY_SET', $product->title), 'warning');
            $this->setRedirect($return);
            $this->redirect();
            return;
        }

        if (WatchDog::count() >= $params->get('watchdog_limit', 20)) {
            $app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_WATCHDOG_LIMIT'), 'error');
            $this->setRedirect($return);
            $this->redirect();
            return;
        }

        try {
            WatchDog::set($product->id, $catid ?: $product->catid);
            $app->enqueueMessage(Text::sprintf('COM_PHOCACART_WATCHDOG_SET', $product->title), 'success');
        } catch (WatchDogException $e) {
            $app->enqueueMessage($e->getMessage(), 'error');
        }

        $this->setRedirect($return);
        $this->redirect();
    }
}


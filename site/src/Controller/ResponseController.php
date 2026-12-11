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
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
// jimport('joomla.log.log');
Log::addLogger( array('text_file' => 'com_phocacart_error_log.php'), Log::ALL, array('com_phocacart'));

class ResponseController extends FormController
{

	// User gets info
	public function paymentrecieve() {

		$app		= Factory::getApplication();
		$session 	= Factory::getSession();
		$session->set('proceedpayment', array(), 'phocaCart');

		//JSession::checkToken() or jexit( 'Invalid Token' );
		$return = PhocaRoute::getInfoRoute();
		//$app->enqueueMessage(Text::_('COM_PHOCACART_PAYMENT_RECEIVED'), 'message');
		//$session->set('infoaction', 3, 'phocaCart');
		//$session->set('infoaction', 4, 'phocaCart');
		// NO message here, we have set the message during order and it stays unchanged as it is in session
		// the message will be deleted after it will be displayed in view

		$type = $app->getInput()->getCmd('type');
		$mid = $app->getInput()->getInt('mid', 0); // message id - possible different message IDs

		$message = [];
		EventDispatcher::dispatch(new Event\Payment\AfterRecievePayment($mid, $message, [
			'pluginname' => $type,
		]));

		if (!empty($message)) {
			$session->set('infomessage', $message, 'phocaCart');
		}
		$app->redirect(Route::_($return));
	}

	// User gets info
	public function paymentcancel() {

		$app		= Factory::getApplication();
		$session 	= Factory::getSession();
		$session->set('proceedpayment', array(), 'phocaCart');
		//JSession::checkToken() or jexit( 'Invalid Token' );

		$type = $app->getInput()->getCmd('type');
		$mid = $app->getInput()->getInt('mid', 0); // message id - possible different message IDs

		$message	= [];
		EventDispatcher::dispatch(new Event\Payment\AfterCancelPayment($mid,$message, [
			'pluginname' => $type,
		]));

		$return = PhocaRoute::getInfoRoute();

		$session->set('infoaction', 5, 'phocaCart');
		$session->set('infomessage', $message, 'phocaCart');
		//$app->enqueueMessage(Text::_('COM_PHOCACART_PAYMENT_CANCELED'), 'info');
		$app->redirect(Route::_($return));
	}


	// Robot gets info
	public function paymentnotify()
	{
		$app 	= Factory::getApplication();
		$type = $app->getInput()->getCmd('type');
		$pid = $app->getInput()->getInt('pid', 0); // payment id

		$plugin = PluginHelper::importPlugin('pcp', $type);
		if ($plugin) {
			EventDispatcher::dispatch(new Event\Payment\BeforeCheckPayment($pid, [
				'pluginname' => $type,
			]));
		} else {
			$uri	= Uri::getInstance();
			Log::add('Payment method: '."Invalid HTTP request method. Type: " . $type . " Uri: " . $uri->toString(), 'com_phocacart');
			header('Allow: POST', true, 405);
            throw new \Exception("Invalid HTTP request method.");
		}

		exit;
	}


	public function paymentwebhook()
	{
		$app 	= Factory::getApplication();
		$type = $app->getInput()->getCmd('type');
		$pid 	= $app->getInput()->getInt('pid', 0); // payment id

		$plugin = PluginHelper::importPlugin('pcp', $type);
		if ($plugin) {
			EventDispatcher::dispatch(new Event\Payment\Webhook($pid, [
				'pluginname' => $type,
			]));
		} else {
			$uri	= Uri::getInstance();
			Log::add('Payment method: '."Invalid HTTP request method. Type: " . $type . " Uri: " . $uri->toString(), 'com_phocacart');
			header('Allow: POST', true, 405);
			throw new \Exception("Invalid HTTP request method.");
		}

		exit;
	}

}


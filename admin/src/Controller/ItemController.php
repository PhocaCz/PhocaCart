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
use Phoca\Component\Phocacart\Administrator\Category\CategoryMultiple;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
class ItemController extends CommonController
{


	//public function batch(?BaseDatabaseModel $model = null) {
	public function batch($model) {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
		$model	= $this->getModel('Item', '', array());
		$this->setRedirect(Route::_('index.php?option=com_phocacart&view=items'.$this->getRedirectToListAppend(), false));

		return parent::batch($model);
	}

	public function copyattributes($model = null) {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
		$model	= $this->getModel('Item', '', array());
		$app	= Factory::getApplication();
		$cid 		= Factory::getApplication()->getInput()->get( 'cid', array(),'array' );
		$idSource 	= Factory::getApplication()->getInput()->get( 'copy_attributes', 0, 'int' );
		ArrayHelper::toInteger($cid);


		if(!$model->copyattributes($cid, $idSource)) {
			$app->enqueueMessage(Text::_('COM_PHOCACART_ERROR_ATTRIBUTES_NOT_COPIED'), 'error');
		} else {
			$app->enqueueMessage(Text::_('COM_PHOCACART_SUCCESS_ATTRIBUTES_COPIED'), 'message');
		}
		$this->setRedirect(Route::_('index.php?option=com_phocacart&view=items'.$this->getRedirectToListAppend(), false));
	}


	function recreate() {
		$app	= Factory::getApplication();
		$cid 	= Factory::getApplication()->getInput()->get( 'cid', array(), '', 'array' );
		ArrayHelper::toInteger($cid);

		if (count( $cid ) < 1) {
			$message = Text::_( 'COM_PHOCACART_SELECT_ITEM_RECREATE' );
			$app->enqueueMessage($message, 'error');
			$app->redirect('index.php?option=com_phocacart&view=items');
		}
		$message = '';
		$model = $this->getModel( 'Item' );
		if(!$model->recreate($cid, $message)) {
			$message = Utils::setMessage($message, Text::_( 'COM_PHOCACART_ERROR_THUMBS_REGENERATING' ));
			$app->enqueueMessage($message, 'error');
		} else {
			//$message = Text::_( 'COM_PHOCACART_SUCCESS_THUMBS_REGENERATING' );
			$message = Utils::setMessage($message, Text::_( 'COM_PHOCACART_SUCCESS_THUMBS_REGENERATING' ));
			$app->enqueueMessage($message, 'message');
		}

		$app->redirect('index.php?option=com_phocacart&view=items');
	}

	public function ai(): void
	{
		$app = Factory::getApplication();
		$app->setHeader('Content-Type', 'application/json; charset=utf-8', true);

		if (!Session::checkToken('request')) {
			echo json_encode(['error' => ['message' => Text::_('JINVALID_TOKEN')]]);
			$app->close();
			return;
		}

		$user = $app->getIdentity();
		if (!$user || (!$user->authorise('core.edit', 'com_phocacart') && !$user->authorise('core.create', 'com_phocacart'))) {
			echo json_encode(['error' => ['message' => Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED')]]);
			$app->close();
			return;
		}

		$input  = $app->getInput();
		$typeId = $input->getCmd('typeId', '');
		$prompt = trim($input->getString('prompt', ''));

		if ($prompt === '') {
			echo json_encode(['error' => ['message' => Text::_('JGLOBAL_VALIDATION_FORM_FAILED')]]);
			$app->close();
			return;
		}

		$params = Utils::getComponentParameters();
		$apiKey = trim((string) $params->get('ai_apikey', ''));

		if ($apiKey === '') {
			echo json_encode(['error' => ['message' => Text::_('COM_PHOCACART_ERROR_YOU_DID_NOT_PROVIDE_API_KEY')]]);
			$app->close();
			return;
		}

		$model = trim((string) $params->get('ai_model', 'gpt-4o-mini'));
		if ($model === '') {
			$model = 'gpt-4o-mini';
		}

		$allowedTypes = ['description', 'description_long', 'features', 'metadesc'];
		$dataParams   = ['max_completion_tokens' => 100, 'temperature' => 0.5];

		if (in_array($typeId, $allowedTypes, true)) {
			$rawParams = (string) $params->get('ai_parameters_' . $typeId, '');
			if ($rawParams !== '') {
				$decoded = json_decode($rawParams, true);
				if (is_array($decoded)) {
					$dataParams = $decoded;
				}
			}
		}

		if (isset($dataParams['max_tokens']) && !isset($dataParams['max_completion_tokens'])) {
			$dataParams['max_completion_tokens'] = $dataParams['max_tokens'];
			unset($dataParams['max_tokens']);
		}

		$payload = array_merge($dataParams, [
			'model'    => $model,
			'messages' => [['role' => 'user', 'content' => $prompt]],
		]);

		try {
			$http     = HttpFactory::getHttp();
			$response = $http->post(
				'https://api.openai.com/v1/chat/completions',
				json_encode($payload),
				[
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $apiKey,
				],
				30
			);

			$body = json_decode((string) $response->body, true);
			if (is_array($body)) {
				echo json_encode($body);
			} else {
				echo json_encode(['error' => ['message' => 'Invalid response from OpenAI API (HTTP ' . (int) $response->code . ')']]);
			}
		} catch (\Throwable $e) {
			echo json_encode(['error' => ['message' => $e->getMessage()]]);
		}

		$app->close();
	}


	/*
	function removeduplicates() {

		$app	= Factory::getApplication();
		if (CategoryMultiple::removeDuplicates()) {
			$message = Text::_( 'COM_PHOCACART_SUCCESS_DUPLICATES_REMOVED' );
		} else {
			$message = Text::_( 'COM_PHOCACART_ERROR_DUPLICATES_NOT_REMOVED' );
		}
		$app->enqueueMessage($message, 'message');
		$app->redirect('index.php?option=com_phocacart&view=items');
	}

	public function ai(): void
	{
		$app = Factory::getApplication();
		$app->setHeader('Content-Type', 'application/json; charset=utf-8', true);

		if (!Session::checkToken('request')) {
			echo json_encode(['error' => ['message' => Text::_('JINVALID_TOKEN')]]);
			$app->close();
			return;
		}

		$user = $app->getIdentity();
		if (!$user || (!$user->authorise('core.edit', 'com_phocacart') && !$user->authorise('core.create', 'com_phocacart'))) {
			echo json_encode(['error' => ['message' => Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED')]]);
			$app->close();
			return;
		}

		$input  = $app->getInput();
		$typeId = $input->getCmd('typeId', '');
		$prompt = trim($input->getString('prompt', ''));

		if ($prompt === '') {
			echo json_encode(['error' => ['message' => Text::_('JGLOBAL_VALIDATION_FORM_FAILED')]]);
			$app->close();
			return;
		}

		$params = Utils::getComponentParameters();
		$apiKey = trim((string) $params->get('ai_apikey', ''));

		if ($apiKey === '') {
			echo json_encode(['error' => ['message' => Text::_('COM_PHOCACART_ERROR_YOU_DID_NOT_PROVIDE_API_KEY')]]);
			$app->close();
			return;
		}

		$model = trim((string) $params->get('ai_model', 'gpt-4o-mini'));
		if ($model === '') {
			$model = 'gpt-4o-mini';
		}

		$allowedTypes = ['description', 'description_long', 'features', 'metadesc'];
		$dataParams   = ['max_completion_tokens' => 100, 'temperature' => 0.5];

		if (in_array($typeId, $allowedTypes, true)) {
			$rawParams = (string) $params->get('ai_parameters_' . $typeId, '');
			if ($rawParams !== '') {
				$decoded = json_decode($rawParams, true);
				if (is_array($decoded)) {
					$dataParams = $decoded;
				}
			}
		}

		if (isset($dataParams['max_tokens']) && !isset($dataParams['max_completion_tokens'])) {
			$dataParams['max_completion_tokens'] = $dataParams['max_tokens'];
			unset($dataParams['max_tokens']);
		}

		$payload = array_merge($dataParams, [
			'model'    => $model,
			'messages' => [['role' => 'user', 'content' => $prompt]],
		]);

		try {
			$http     = HttpFactory::getHttp();
			$response = $http->post(
				'https://api.openai.com/v1/chat/completions',
				json_encode($payload),
				[
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $apiKey,
				],
				30
			);

			$body = json_decode((string) $response->body, true);
			if (is_array($body)) {
				echo json_encode($body);
			} else {
				echo json_encode(['error' => ['message' => 'Invalid response from OpenAI API (HTTP ' . (int) $response->code . ')']]);
			}
		} catch (\Throwable $e) {
			echo json_encode(['error' => ['message' => $e->getMessage()]]);
		}

		$app->close();
	}*/

}
?>

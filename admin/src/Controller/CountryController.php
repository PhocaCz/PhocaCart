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
use Phoca\Component\Phocacart\Administrator\Country\Country;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
class CountryController extends CommonController {


	function importcountries() {
		$app	= Factory::getApplication();
		$model = $this->getModel( 'Country' );
		if(!$model->importcountries()) {
			$message = Text::_( 'COM_PHOCACART_ERROR_COUNTRIES_IMPORT' );
			$app->enqueueMessage($message, 'error');
		} else {
			$message = Text::_( 'COM_PHOCACART_SUCCESS_COUNTRIES_IMPORT' );
			$app->enqueueMessage($message, 'message');
		}

		$app->redirect('index.php?option=com_phocacart&view=countries');
	}
}
?>
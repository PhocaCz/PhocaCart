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
use Phoca\Component\Phocacart\Administrator\Region\Region;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
class RegionController extends CommonController {


	function importregions() {
		$app	= Factory::getApplication();
		$model = $this->getModel( 'Region' );
		if(!$model->importregions()) {
			$message = Text::_( 'COM_PHOCACART_ERROR_REGIONS_IMPORT' );
			$app->enqueueMessage($message, 'error');
		} else {
			$message = Text::_( 'COM_PHOCACART_SUCCESS_REGIONS_IMPORT' );
			$app->enqueueMessage($message, 'message');
		}

		$app->redirect('index.php?option=com_phocacart&view=regions');
	}
}
?>
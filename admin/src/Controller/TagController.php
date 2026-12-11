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
use Phoca\Component\Phocacart\Administrator\Count\Count;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Language\Text;
class TagController extends CommonController {

    function countproducts() {
		$app	= Factory::getApplication();
		$cid 	= Factory::getApplication()->getInput()->get( 'cid', array(), '', 'array' );
		ArrayHelper::toInteger($cid);
		$redirect = 'index.php?option=com_phocacart&view=tags';

		if (count( $cid ) < 1) {
			$app->enqueueMessage(Text::_( 'COM_PHOCACART_SELECT_ITEM_COUNT_PRODUCTS' ), 'error');
			$app->redirect($redirect);
		}

		Count::setProductCount($cid, 'tag');// Message set by Count Class
		Count::setProductCount($cid, 'label');// Message set by Count Class
		$app->redirect($redirect);
	}


}
?>

<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Table;

defined('_JEXEC') or die;
use Joomla\CMS\Table\Table;
class ProductCategoriesTable extends Table
{
	function __construct( &$db ) {
		parent::__construct( '#__phocacart_product_categories', array('product_id', 'category_id'), $db );
	}
	
	function check(){
		return true;
	}
}
?>
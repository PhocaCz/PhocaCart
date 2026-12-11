<?php
namespace Phoca\Component\Phocacart\Administrator\Field;

/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('JPATH_BASE') or die;
use Joomla\CMS\Form\FormField;
// jimport('joomla.html.html');
// jimport('joomla.form.formfield');
class PhocaRawcontentField extends FormField
{
	protected $type = 'PhocaRawcontent';
	

	protected function getInput() {

		return $this->value;
	}
}
?>

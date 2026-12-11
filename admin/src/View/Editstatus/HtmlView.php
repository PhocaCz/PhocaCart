<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Editstatus;



defined( '_JEXEC' ) or die();

use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminviews;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;

class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $item;
	protected $itemhistory;
	protected $id;
    protected Form $form;

	function display($tpl = null) {

		$app				= Factory::getApplication();
		$this->id			= $app->getInput()->get('id', 0, 'int');

		$this->t			= Utils::setVars('cart');
		$this->r 			= new RenderAdminviews();
		$this->item			= $this->get('Data');
		$this->itemhistory	= $this->get('HistoryData');
        $this->form			= $this->get('Form');

		new RenderAdminmedia();

		parent::display($tpl);
	}
}

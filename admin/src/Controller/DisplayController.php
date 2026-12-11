<?php
namespace Phoca\Component\Phocacart\Administrator\Controller;

\defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Controller\BaseController;

class DisplayController extends BaseController
{
    protected $default_view = 'Cp';

    public function display($cachable = false, $urlparams = [])
    {
        parent::display($cachable, $urlparams);
    }
}

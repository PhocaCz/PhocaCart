<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Joomla\CMS\Layout\FileLayout;

$layout = new FileLayout('phocacart.checkout.rewardpoints', null, ['component' => 'com_phocacart']);
echo $layout->render([
    't'    => $this->t,
    's'    => $this->s,
    'a'    => $this->a,
    'u'    => $this->u,
    'data' => $this->data,
    'cart' => $this->cart,
]);

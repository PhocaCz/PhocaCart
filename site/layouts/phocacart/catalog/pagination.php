<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Joomla\CMS\Layout\FileLayout;

$t = $displayData['t'];
$s = $displayData['s'];

$layout = new FileLayout('category_pagination', null, ['component' => 'com_phocacart']);
echo $layout->render(['t' => $t, 's' => $s]);

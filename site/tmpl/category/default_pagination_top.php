<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Joomla\CMS\Layout\FileLayout;

$this->t['action'] = str_replace('&amp;', '&', $this->t['action']);
$this->t['action'] = htmlspecialchars($this->t['action']);

$layout = new FileLayout('phocacart.catalog.toolbar_top', null, ['component' => 'com_phocacart']);
echo $layout->render([
    't' => $this->t,
    's' => $this->s,
    'event' => $this->t['event']->onCategoryBeforePaginationTop,
]);
?>

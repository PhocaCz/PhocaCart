<?php
defined('_JEXEC') or die();

/** @var Joomla\CMS\Layout\FileLayout $this */
$displayData['s'] = $displayData['s'] ?? [];
echo $this->sublayout('header', $displayData);

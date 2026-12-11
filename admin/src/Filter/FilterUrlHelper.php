<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Filter;

defined('_JEXEC') or die();

use Joomla\Input\Input;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;

/**
 * Shared filter URL parameter and AJAX context helpers.
 */
class FilterUrlHelper
{
	/**
	 * Return the query parameter names used by Phoca Cart filters.
	 *
	 * @param   bool  $includeId  Include the single category route parameter.
	 *
	 * @return  array
	 */
	public static function getParameterInventory(bool $includeId = true): array
	{
		$parameters = UtilsSettings::getListFilterParams($includeId ? 1 : 0);
		$parameters[] = 'c';
		$parameters[] = 'search';

		return array_values(array_unique($parameters));
	}

	/**
	 * Restore the original component route context for a com_ajax module render.
	 *
	 * @param   Input  $input  The current request input.
	 *
	 * @return  void
	 */
	public static function applyAjaxContext(Input $input): void
	{
		$contextOption = $input->get('ph_option', '', 'cmd');
		$contextView = $input->get('ph_view', '', 'cmd');
		$contextId = $input->get('ph_id', null, 'raw');
		$contextCatid = $input->get('ph_catid', null, 'raw');

		if ($contextOption !== '') {
			$input->set('option', $contextOption);
		}

		if ($contextView !== '') {
			$input->set('view', $contextView);
		}

		if ($contextId !== null) {
			$input->set('id', (int)$contextId);
		}

		if ($contextCatid !== null) {
			$input->set('catid', (int)$contextCatid);
		}
	}
}

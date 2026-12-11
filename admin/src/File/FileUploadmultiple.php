<?php
/**
 * @package   Phoca Cart
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\File;

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Renders the administrator manager's multiple file uploader.
 */
class FileUploadmultiple
{
	public string $url = '';
	public string $reload = '';
	public string $maxFileSizeLabel = '';
	public int $maxFileSize = 0;

	public static function renderMultipleUploadLibraries(): void
	{
		$app = Factory::getApplication();
		$wa = $app->getDocument()->getWebAssetManager();

		$wa->registerAndUseScript('com_phocacart.phocaupload', 'media/com_phocacart/js/upload/phocaupload.js', ['version' => 'auto']);
		$wa->registerAndUseStyle('com_phocacart.phocaupload', 'media/com_phocacart/js/upload/phocaupload.css', ['version' => 'auto']);

		foreach ([
			'COM_PHOCACART_SELECT_FILES',
			'COM_PHOCACART_DRAG_FILES_HERE',
			'COM_PHOCACART_START_UPLOAD',
			'COM_PHOCACART_UPLOAD_COMPLETE',
			'COM_PHOCACART_UPLOAD_FAILED',
			'COM_PHOCACART_UPLOAD_QUEUED',
			'COM_PHOCACART_UPLOAD_IN_PROGRESS',
			'COM_PHOCACART_UPLOAD_FILES_SELECTED',
			'COM_PHOCACART_UPLOAD_SIZE_ERROR',
			'COM_PHOCACART_UPLOAD_SUMMARY',
			'COM_PHOCACART_UPLOAD_REFRESH',
			'COM_PHOCACART_UPLOAD_REFRESH_COUNTDOWN',
			'COM_PHOCACART_UPLOAD_STOP_REFRESH',
			'COM_PHOCACART_UPLOAD_REFRESH_STOPPED',
			'COM_PHOCACART_UPLOAD_SELECT_SHORT',
			'COM_PHOCACART_UPLOAD_START_SHORT',
			'COM_PHOCACART_UPLOAD_STOP_SHORT',
			'COM_PHOCACART_UPLOAD_REFRESH_SHORT',
			'COM_PHOCACART_UPLOAD_SELECT_HINT',
			'COM_PHOCACART_UPLOAD_START_HINT',
		] as $constant) {
			Text::script($constant);
		}
	}

	public function getMultipleUploadHTML(): string
	{
		$url = htmlspecialchars($this->url, ENT_QUOTES, 'UTF-8');
		$maxFileSize = max(0, $this->maxFileSize);
		$maxFileSizeLabel = htmlspecialchars($this->maxFileSizeLabel, ENT_QUOTES, 'UTF-8');

		return '<section class="phocaupload" data-upload-url="' . $url . '" data-max-file-size="' . $maxFileSize . '" aria-label="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_FILE'), ENT_QUOTES, 'UTF-8') . '">'
			. '<input class="phocaupload-input" type="file" multiple hidden>'
			. '<div class="phocaupload-toolbar" role="group" aria-label="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_FILE'), ENT_QUOTES, 'UTF-8') . '">'
			. '<button type="button" class="phocaupload-button phocaupload-select" title="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_SELECT_HINT'), ENT_QUOTES, 'UTF-8') . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8zM13 3v8h7M12 14v6m-3-3h6"/></svg><span>' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_SELECT_SHORT'), ENT_QUOTES, 'UTF-8') . '</span></button>'
			. '<button type="button" class="phocaupload-button phocaupload-start" title="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_START_HINT'), ENT_QUOTES, 'UTF-8') . '" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5"/></svg><span>' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_START_SHORT'), ENT_QUOTES, 'UTF-8') . '</span></button>'
			. '<button type="button" class="phocaupload-button phocaupload-action" data-mode="refresh" title="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_REFRESH'), ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_REFRESH'), ENT_QUOTES, 'UTF-8') . '" disabled><svg class="phocaupload-stop-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h10v10H7z"/></svg><svg class="phocaupload-refresh-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-4l3 3M4 13l3 3a7 7 0 0 0 12-4"/></svg><span>' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_REFRESH_SHORT'), ENT_QUOTES, 'UTF-8') . '</span></button>'
			. '</div>'
			. '<div class="phocaupload-feedback"><span class="phocaupload-summary" aria-live="polite"></span>'
			. '<div class="phocaupload-refresh-status" hidden><span class="phocaupload-refresh-countdown" aria-live="polite"></span><progress class="phocaupload-refresh-progress" max="3000" value="0" aria-label="' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_REFRESH'), ENT_QUOTES, 'UTF-8') . '"></progress></div></div>'
			. '<div class="phocaupload-dropzone" tabindex="0" role="button" aria-label="' . htmlspecialchars(Text::_('COM_PHOCACART_SELECT_FILES'), ENT_QUOTES, 'UTF-8') . '">'
			. '<span class="phocaupload-icon" aria-hidden="true">↑</span>'
			. '<strong>' . htmlspecialchars(Text::_('COM_PHOCACART_DRAG_FILES_HERE'), ENT_QUOTES, 'UTF-8') . '</strong>'
			. '<span class="phocaupload-hint">' . htmlspecialchars(Text::_('COM_PHOCACART_UPLOAD_SELECT_SHORT'), ENT_QUOTES, 'UTF-8') . '</span>'
			. '<span class="phocaupload-limit">' . $maxFileSizeLabel . '</span>'
			. '<button type="button" class="btn btn-primary phocaupload-drop-select">' . htmlspecialchars(Text::_('COM_PHOCACART_SELECT_FILES'), ENT_QUOTES, 'UTF-8') . '</button>'
			. '</div>'
			. '<ul class="phocaupload-list" aria-live="polite"></ul>'
			. '<div class="phocaupload-live visually-hidden" aria-live="assertive"></div>'
			. '</section>';
	}
}

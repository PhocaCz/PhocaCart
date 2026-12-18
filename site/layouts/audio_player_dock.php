<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;

$iconPlay  = '<svg class="pc-audio-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l11-6.5a1 1 0 0 0 0-1.72l-11-6.5A1 1 0 0 0 8 5.5z"/></svg>';
$iconPause = '<svg class="pc-audio-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4.5" height="14" rx="1.3"/><rect x="13.5" y="5" width="4.5" height="14" rx="1.3"/></svg>';
?>
<div class="pc-audio-dock" id="pcAudioDock" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCACART_AUDIO_PLAYER'), ENT_QUOTES, 'UTF-8'); ?>">
	<div class="pc-audio-dock-inner">
		<div class="pc-audio-dock-info">
			<span class="pc-audio-dock-label"><?php echo Text::_('COM_PHOCACART_AUDIO_NOW_PLAYING'); ?></span>
			<strong class="pc-audio-dock-title" id="pcAudioDockTitle"><?php echo Text::_('COM_PHOCACART_AUDIO_SELECT_TRACK'); ?></strong>
			<span class="pc-audio-dock-sub" id="pcAudioDockSub"><?php echo Text::_('COM_PHOCACART_AUDIO_COLLECTION'); ?></span>
		</div>
		<button class="pc-audio-dock-play" id="pcAudioDockPlay" type="button" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCACART_AUDIO_PLAY'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $iconPlay . $iconPause; ?></button>
		<div class="pc-audio-dock-wave">
			<canvas class="pc-audio-dock-wave-canvas" id="pcAudioDockWave"
			        role="slider" tabindex="0"
			        aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCACART_AUDIO_SEEK_CURRENT'), ENT_QUOTES, 'UTF-8'); ?>"
			        aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></canvas>
			<div class="pc-audio-times">
				<span id="pcAudioDockCur">0:00</span>
				<span id="pcAudioDockDur">0:00</span>
			</div>
		</div>
	</div>
</div>

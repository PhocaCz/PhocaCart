<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\File\File as PhocaFile;
use Phoca\Component\Phocacart\Administrator\Audio\Waveform;

$d    = $displayData;
$file = $d['publicplayfile'] ?? '';
$path = $d['pathpublicfile']['orig_rel_path_ds'] ?? '';
$id   = (int)($d['id'] ?? 0);
$title = htmlspecialchars($d['title'] ?? '', ENT_QUOTES, 'UTF-8');

if ($file === '' || $path === '') {
    return;
}

$ext  = strtolower(PhocaFile::getExtension($file));
$audioExts = ['mp3', 'm4a', 'wav', 'ogg', 'oga', 'aac', 'flac'];

if (!in_array($ext, $audioExts, true)) {
    // Not an audio file — fall back to plain player markup
    switch ($ext) {
        case 'mp4':
        case 'm4v':
            echo '<div class="ph-item-play-file">';
            if ($title !== '') {
                echo '<div class="ph-item-play-title">' . $title . '</div>';
            }
            echo '<video controls><source src="' . htmlspecialchars($path . $file, ENT_QUOTES, 'UTF-8') . '" type="video/mp4"></video>';
            echo '</div>';
            break;

        case 'ogv':
            echo '<div class="ph-item-play-file">';
            if ($title !== '') {
                echo '<div class="ph-item-play-title">' . $title . '</div>';
            }
            echo '<video controls><source src="' . htmlspecialchars($path . $file, ENT_QUOTES, 'UTF-8') . '" type="video/ogg"></video>';
            echo '</div>';
            break;
    }
    return;
}

// Determine MIME type
$mimeMap = [
    'mp3'  => 'audio/mpeg',
    'm4a'  => 'audio/mpeg',
    'wav'  => 'audio/wav',
    'ogg'  => 'audio/ogg',
    'oga'  => 'audio/ogg',
    'aac'  => 'audio/aac',
    'flac' => 'audio/flac',
];
$mime = $mimeMap[$ext] ?? 'audio/' . $ext;
$src  = htmlspecialchars($path . $file, ENT_QUOTES, 'UTF-8');
$peaks = Waveform::getPeaks($d['params'] ?? '', (string) $file);
$seed = round(abs(sin($id * 7.3 + 1.0) * 9.0), 2);
?>
<div class="pc-audio-wrap">
    <div class="pc-audio-track" data-title="<?php echo $title; ?>" data-format="<?php echo strtoupper(htmlspecialchars($ext, ENT_QUOTES, 'UTF-8')); ?>">
        <div class="pc-audio-track-top">
            <button class="pc-audio-play" type="button" aria-label="<?php echo htmlspecialchars(\Joomla\CMS\Language\Text::_('COM_PHOCACART_AUDIO_PLAY'), ENT_QUOTES, 'UTF-8') . ($title !== '' ? ' ' . $title : ''); ?>">
                <svg class="pc-audio-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg class="pc-audio-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
            </button>
            <div class="pc-audio-info">
                <?php if ($title !== '') : ?>
                    <p class="pc-audio-title"><?php echo $title; ?></p>
                <?php endif; ?>
                <span class="pc-audio-format"><?php echo strtoupper(htmlspecialchars($ext, ENT_QUOTES, 'UTF-8')); ?></span>
            </div>
        </div>
        <div class="pc-audio-wave-row">
            <canvas class="pc-audio-wave"
                    role="slider"
                    tabindex="0"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="0"
                    data-seed="<?php echo $seed; ?>"<?php if ($peaks) : ?> data-peaks="<?php echo implode(',', $peaks); ?>"<?php endif; ?>></canvas>
            <div class="pc-audio-times">
                <span class="pc-audio-cur">0:00</span>
                <span class="pc-audio-dur">0:00</span>
            </div>
        </div>
        <p class="pc-audio-msg"></p>
        <audio preload="metadata">
            <source src="<?php echo $src; ?>" type="<?php echo $mime; ?>">
        </audio>
    </div>
</div>

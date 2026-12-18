<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Filesystem\File;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Joomla\CMS\Layout\FileLayout;
$d = $displayData;

if (isset($d['publicplayfile']) && $d['publicplayfile'] != '') {

    $ext = strtolower(File::getExt($d['publicplayfile']));

    // Audio extensions — render interactive player when the setting is enabled
    $audioExts = ['mp3', 'm4a', 'wav', 'ogg', 'oga', 'aac', 'flac'];

    if (in_array($ext, $audioExts, true) && !empty($d['display_audio_player'])) {
        // Render interactive audio player track
        $layoutAP = new FileLayout('audio_player', null, ['component' => 'com_phocacart']);
        echo $layoutAP->render($d);
    } else {
        // Plain HTML5 player fallback
        echo '<div class="ph-item-play-file">';
        if (isset($d['title']) && $d['title'] != '') {
            echo '<div class="ph-item-play-title">' . htmlspecialchars($d['title'], ENT_QUOTES, 'UTF-8') . '</div>';
        }
        switch ($ext) {
            case 'mp3':
            case 'm4a':
                echo '<audio controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="audio/mpeg"></audio>';
                break;
            case 'wav':
                echo '<audio controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="audio/wav"></audio>';
                break;
            case 'ogg':
            case 'oga':
                echo '<audio controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="audio/ogg"></audio>';
                break;
            case 'aac':
                echo '<audio controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="audio/aac"></audio>';
                break;
            case 'flac':
                echo '<audio controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="audio/flac"></audio>';
                break;
            case 'mp4':
            case 'm4v':
                echo '<video controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="video/mp4"></video>';
                break;
            case 'ogv':
                echo '<video controls><source src="' . htmlspecialchars($d['pathpublicfile']['orig_rel_path_ds'] . $d['publicplayfile'], ENT_QUOTES, 'UTF-8') . '" type="video/ogg"></video>';
                break;
        }
        echo '</div>';
    }
}

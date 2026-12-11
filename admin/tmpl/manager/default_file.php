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
use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
// jimport( 'joomla.filesystem.file' );
$ext 	= PhocaFile::getExtension( $this->_tmp_file->path_without_name_relative );
$group 	= UtilsSettings::getManagerGroup($this->manager);

if ($this->manager == 'productimage' || $this->manager == 'categoryimage') {

	/* 	Own function - this function is used for e.g. additional images, etc. for input forms which
	   	are rendered by javascript - addtional images, attribute options (values), etc.
		Do request - create thumbnails = yes
		There are more form fields mostly made by javascript (e.g. add new attribute row)
	*/

	$path 		= PhocaPath::getPath($this->manager);
	$pathImage 	= Uri::root() . $path['orig_rel_ds'];
	$url 		= 'index.php?option=com_phocacart&view=thumba&format=json&tmpl=component&'. Session::getFormToken().'=1';
	$pickerType = 'image';
	$pickerParams = [
		'request' => 1,
		'manager' => $this->manager,
		'pathimage' => $pathImage,
		'requesturl' => $url,
		'requestmsg' => Text::_('COM_PHOCACART_CHECKING_IMAGE_THUMBNAIL_PLEASE_WAIT'),
	];

} else if ($this->manager == 'attributefile'){

	// Skip doing request - no thumbnails for downloadable files
	// There are more form fields mostly made by javascript (e.g. add new attribute row)

	/*$path 		= PhocaPath::getPath($this->manager);
	$pathImage 	= Uri::root() . $path['orig_rel_ds'];
	$url 		= 'index.php?option=com_phocacart&view=thumba&format=json&tmpl=component&'. Session::getFormToken().'=1';
	$jsParams = '{
		request: 1,
		manager: "'.$this->manager.'",
		pathimage: "'.strip_tags(addslashes($pathImage)).'",
		requesturl: "'.$url.'",
		requestmsg: "'.strip_tags(addslashes(Text::_('COM_PHOCACART_CHECKING_IMAGE_THUMBNAIL_PLEASE_WAIT'))).'"
	}';*/

	$pickerType = 'file';
	$pickerParams = [];

} else {
	// Form field is one and the function is set for this form field
    // productfile, publicfile
	$pickerType = 'file';
	$pickerParams = [];
}

$pickerAttributes = ' class="ph-js-picker-select"'
	. ' data-picker-type="' . $pickerType . '"'
	. ' data-field="' . htmlspecialchars(PhocaText::filterValue($this->field, 'alphanumeric2'), ENT_QUOTES, 'UTF-8') . '"'
	. ' data-value="' . htmlspecialchars(PhocaText::filterValue($this->_tmp_file->path_with_name_relative_no, 'folderpath'), ENT_QUOTES, 'UTF-8') . '"'
	. ' data-params="' . htmlspecialchars(json_encode((object) $pickerParams, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') . '"';

if ($this->manager == 'filemultiple') {
	$checked 	= HTMLHelper::_('grid.id', $this->filei + count($this->folders), $this->files[$this->filei]->path_with_name_relative_no );

	$icon		= PhocaFile::getMimeTypeIcon($this->_tmp_file->name);
	echo '<tr>'
	.' <td>'. $checked .'</td>'
	.' <td class="ph-img-table">'
	. $icon .'</a></td>'
	.' <td>' . $this->_tmp_file->name . '</td>'
	.'</tr>';


} else {
	if (($group['i'] == 1) && ($ext == 'png' || $ext == 'jpg' || $ext == 'gif' || $ext == 'jpeg' || $ext = 'webp' || $ext = 'avif') ) {

		echo '<tr>'
		.'<td></td>'
		.'<td>'
		.'<a href="#"'.$pickerAttributes.'>'
		. HTMLHelper::_( 'image', str_replace( '../', '', $this->_tmp_file->path_without_name_relative), Text::_('COM_PHOCACART_INSERT'), array('title' => Text::_('COM_PHOCACART_INSERT_IMAGE'), 'width' => '16', 'height' => '16'))
		.'</a>'
		.' <td>'
		.'<a href="#"'.$pickerAttributes.'>'
		. $this->_tmp_file->name
		.'</a>'
		.'</td>'
		.'</tr>';

	} else {

		echo '<tr>'
		.'<td></td>'
		.'<td>'
		.'<a href="#"'.$pickerAttributes.'>'
		. HTMLHelper::_( 'image', $this->t['i'].'icon-16-file-insert.png', '', Text::_('COM_PHOCACART_INSERT_FILENAME'))
		.'</a>'
		.' <td>'
		.'<a href="#"'.$pickerAttributes.'>'
		. $this->_tmp_file->name
		.'</a>'
		.'</td>'
		.'</tr>';
	}
}
?>

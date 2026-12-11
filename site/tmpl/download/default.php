<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Download\Download;
use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderIcon;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsInfo;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;

$layoutAl 	= new FileLayout('alert', null, array('component' => 'com_phocacart'));


echo '<div id="ph-pc-download-box" class="pc-view pc-download-view'.$this->p->get( 'pageclass_sfx' ).'">';


echo RenderFront::renderHeader(array(Text::_('COM_PHOCACART_DOWNLOAD')));

if ($this->u->id > 0 || ($this->t['token_download'] != '' && $this->t['token_order'] != '')) {
	if (!empty($this->t['files'])) {

		//echo '<div class="ph-download-files">';

		echo '<div class="'.$this->s['c']['row'].' ph-download-header-box-row ph-vertical-align">';
		echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.Text::_('COM_PHOCACART_TITLE').'</div>';
		echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.Text::_('COM_PHOCACART_FILENAME').'</div>';
		echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.Text::_('COM_PHOCACART_STATUS').'</div>';
		echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].' ph-center">'.Text::_('COM_PHOCACART_DOWNLOAD').'</div>';
		echo '<div class="ph-cb"></div>';
		echo '</div>';


		foreach ($this->t['files'] as $k => $v) {


			echo '<div class="'.$this->s['c']['row'].' ph-download-item-box-row ph-vertical-align">';

			echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.$v->title;

			echo '<br /><span class="'.$this->s['c']['label.label-info'].'">'.Order::getOrderNumber($v->order_id, $v->order_date, $v->order_number).'</span>';
			echo '</div>';

			$fileA = explode('/', $v->download_file);
			$fileACount = count($fileA);
			$fileACount--;
			$file = $fileA[$fileACount];
			echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.$file.'</div>';


			$downloadPossible = 0;
			$status = '';
			if((int)$this->t['download_count'] > 0 && ((int)$this->t['download_count'] == (int)$v->download_hits || (int)$this->t['download_count'] < (int)$v->download_hits)) {
				$status .= '<span class="'.$this->s['c']['label.label-danger'].'">'.Text::_('COM_PHOCACART_MAXIMUM_DOWNLOADS_REACHED'). '</span><br />';

			}

			$downloadDays = (int)$this->t['download_days'];
			if (isset($v->download_days) && (int)$v->download_days > -1) {
				$downloadDays = (int)$v->download_days;
			}

			if($downloadDays != 0 && !Download::isActive($v->date, $downloadDays)) {
				$status .= '<span class="'.$this->s['c']['label.label-danger'].'">'.Text::_('COM_PHOCACART_DOWNLOAD_DATE_EXPIRED'). '</span><br />';

			}

			if ($status == '') {
				$status = '<span class="'.$this->s['c']['label.label-success'].'">'.Text::_('COM_PHOCACART_ACTIVE'). '</span><br />';

				$rem	= (int)$this->t['download_count'] - (int)$v->download_hits;
				if ((int)$rem > 0) {
					$status .= ' <span class="ph-small"><b>'.$rem. '</b> ';
					if ($rem == 1) {
						$status .= Text::_('COM_PHOCACART_DOWNLOAD'). ' ';
					} else {
						$status .= Text::_('COM_PHOCACART_DOWNLOADS'). ' ';
					}
					$status .= Text::_('COM_PHOCACART_REMAINING'). '</span>';
				}

				$dateValid = Download::validUntil($v->date, $downloadDays);
				if ($dateValid) {
					$status .= '<br /> <span class="ph-small">'.Text::_('COM_PHOCACART_DOWNLOAD_VALID_UNTIL'). ': ';
					$status .= ' '.$dateValid.'<span>';
				}

				$downloadPossible = 1;
			}

			echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].'">'.$status.'</div>';

			if($downloadPossible ==1) {
				echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].' ph-center">';

				echo '<form action="'.$this->t['linkdownload'].'" method="post">';
				echo '<input type="hidden" name="id" value="'.(int)$v->id.'">';
				echo '<input type="hidden" name="task" value="download.download">';
				echo '<input type="hidden" name="tmpl" value="component" />';
				echo '<input type="hidden" name="option" value="com_phocacart" />';
				echo '<input type="hidden" name="return" value="'.$this->t['actionbase64'].'" />';
				echo '<input type="hidden" name="d" value="'.$this->t['token_download'].'" />';
				echo '<input type="hidden" name="o" value="'.$this->t['token_order'].'" />';
				echo '<button type="submit" class="'.$this->s['c']['btn.btn-primary'].' ph-btn">'.RenderIcon::icon($this->s['i']['download'], '', ' ') .Text::_('COM_PHOCACART_DOWNLOAD').'</button>';
				echo HTMLHelper::_('form.token');
				echo '</form>';

				echo '</div>';

			} else {
				echo '<div class="'.$this->s['c']['col.xs12.sm3.md3'].' ph-center">'.RenderIcon::icon($this->s['i']['ban'] . ' ph-red').'</div>';
			}

			echo '</div>';// end row
		}
		echo '<div class="ph-cb ph-download-item-box-row-line"></div>';

		//echo '</div>';// end download files
	} else {

		echo $layoutAl->render(array('type' => 'error', 'text' => Text::_('COM_PHOCACART_THERE_ARE_NO_FILES_TO_DOWNLOAD')));
	}

} else {

	echo $layoutAl->render(array('type' => 'error', 'text' => Text::_('COM_PHOCACART_NOT_LOGGED_IN_PLEASE_LOGIN')));
}



echo '</div>';// end comparison box
echo '<div>&nbsp;</div>';
echo UtilsInfo::getInfo();
?>

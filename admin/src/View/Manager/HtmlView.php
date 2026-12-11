<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\View\Manager;



defined( '_JEXEC' ) or die();
use Phoca\Component\Phocacart\Administrator\File\File as PhocaFile;
use Phoca\Component\Phocacart\Administrator\File\FileUploadmultiple;
use Phoca\Component\Phocacart\Administrator\File\FileUploadsingle;
use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminmedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderAdminview;
use Phoca\Component\Phocacart\Administrator\Text\Text as PhocaText;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Phoca\Component\Phocacart\Administrator\Utils\UtilsSettings;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Client\ClientHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Object\CMSObject;
use Joomla\CMS\Toolbar\ToolbarHelper;
// jimport( 'joomla.client.helper' );
// jimport( 'joomla.application.component.view' );
// jimport( 'joomla.html.pane' );
class HtmlView extends BaseHtmlView
{
	protected $field;
	protected $fce;
	protected $type;
	protected $folderstate;
	protected $images;
	protected $manager;
	protected $folders;
	protected $tmpl;
	protected $session;
	protected $currentFolder;
	protected $downloadFolder;
	protected $t;
	protected $r;

	public function display($tpl = null) {

		$this->t				= Utils::setVars('manager');
		$this->r				= new RenderAdminview();
		$this->field			= Factory::getApplication()->getInput()->get('field');
		$this->fce 				= 'phocaSelectFileName_'.$this->field;
		$this->manager 			= Factory::getApplication()->getInput()->get( 'manager', '', 'file' );
		$this->downloadFolder	= Factory::getApplication()->getInput()->get( 'downloadfolder', '', 'string' );
		$downloadFolderExists	= PhocaFile::createDownloadFolder($this->downloadFolder);



		$this->folderstate		= $this->get('FolderState');
		$this->files			= $this->get('Files');
		$this->folders			= $this->get('Folders');
		$this->session			= Factory::getSession();
		$params 				= ComponentHelper::getParams($this->t['o']);

		$this->t['uploadmaxsize'] 			= $params->get( 'upload_maxsize', 3145728 );
		$this->t['uploadmaxsizeread'] 		= PhocaFile::getFileSizeReadable($this->t['uploadmaxsize']);
		$this->t['enablemultiple'] 			= $params->get( 'enable_multiple', 0 );


		/*if ($this->manager == 'filemultiple') {
			$this->form			= $this->get('Form');
		}*/


		$this->currentFolder = '';
		if (isset($this->folderstate->folder) && $this->folderstate->folder != '') {
			$this->currentFolder = $this->folderstate->folder;
		}





		// - - - - - - - - - -
		//TABS
		// - - - - - - - - - -
		$this->t['tab'] 					= Factory::getApplication()->getInput()->get('tab', '', '', 'string');
		$this->t['currenttab']['upload'] 	= 1;
		if((int)$this->t['enablemultiple']  >= 0) {
			$this->t['currenttab']['multipleupload'] = 1;
		}

		$group 	= UtilsSettings::getManagerGroup($this->manager);

		// - - - - - - - - - - -
		// Upload
		// - - - - - - - - - - -
		$sU							= new FileUploadsingle();
		$sU->returnUrl				= 'index.php?option=com_phocacart&view=manager&tab=upload'.str_replace('&amp;', '&', $group['c']).'&manager='.PhocaText::filterValue($this->manager, 'alphanumeric').'&field='.PhocaText::filterValue($this->field, 'alphanumeric2').'&folder='. PhocaText::filterValue($this->currentFolder, 'folderpath');
		$sU->tab					= 'upload';
		$this->t['su_output']	= $sU->getSingleUploadHTML();
		$this->t['su_url']		= Uri::base().'index.php?option=com_phocacart&task=upload.upload&amp;'
								  .$this->session->getName().'='.$this->session->getId().'&amp;'
								  . Session::getFormToken().'=1&amp;viewback=phocacartmanager&amp;manager='.PhocaText::filterValue($this->manager, 'alphanumeric').'&amp;field='.PhocaText::filterValue($this->field, 'alphanumeric2').'&amp;'
								  .'folder='. PhocaText::filterValue($this->currentFolder, 'folderpath').'&amp;tab=upload';


		// - - - - - - - - - - -
		// Multiple Upload
		// - - - - - - - - - - -
		// Get infos from multiple upload
		$muFailed						= Factory::getApplication()->getInput()->get( 'mufailed', '0', '', 'int' );
		$muUploaded						= Factory::getApplication()->getInput()->get( 'muuploaded', '0', '', 'int' );
		$this->t['mu_response_msg']	= $muUploadedMsg 	= '';

		if ($muUploaded > 0) {
			$muUploadedMsg = Text::_('COM_PHOCACART_COUNT_UPLOADED_FILE'). ': ' . $muUploaded;
		}
		if ($muFailed > 0) {
			$muFailedMsg = Text::_('COM_PHOCACART_COUNT_NOT_UPLOADED_FILE'). ': ' . $muFailed;
		}
		if ($muFailed > 0 && $muUploaded > 0) {
			$this->t['mu_response_msg'] = '<div class="alert alert-info alert-dismissible fade show" role="alert">'
			.''
			.Text::_('COM_PHOCACART_COUNT_UPLOADED_FILE'). ': ' . $muUploaded .'<br />'
			.Text::_('COM_PHOCACART_COUNT_NOT_UPLOADED_FILE'). ': ' . $muFailed.'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="'.Text::_('COM_PHOCACART_CLOSE').'"></button></div>';
		} else if ($muFailed > 0 && $muUploaded == 0) {
			$this->t['mu_response_msg'] = '<div class="alert alert-error alert-dismissible fade show" role="alert">'
			.''
			.Text::_('COM_PHOCACART_COUNT_NOT_UPLOADED_FILE'). ': ' . $muFailed.'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="'.Text::_('COM_PHOCACART_CLOSE').'"></button></div>';
		} else if ($muFailed == 0 && $muUploaded > 0){
			$this->t['mu_response_msg'] = '<div class="alert alert-success alert-dismissible fade show" role="alert">'
			.''
			.Text::_('COM_PHOCACART_COUNT_UPLOADED_FILE'). ': ' . $muUploaded.'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="'.Text::_('COM_PHOCACART_CLOSE').'"></button></div>';
		} else {
			$this->t['mu_response_msg'] = '';
		}

		if((int)$this->t['enablemultiple']  >= 0) {

			FileUploadmultiple::renderMultipleUploadLibraries();
			$mU						= new FileUploadmultiple();
			$mU->url				= Uri::base().'index.php?option=com_phocacart&task=upload.multipleupload&amp;'
									 .$this->session->getName().'='.$this->session->getId().'&'
									 . Session::getFormToken().'=1&tab=multipleupload&manager='.PhocaText::filterValue($this->manager, 'alphanumeric').'&field='.PhocaText::filterValue($this->field, 'alphanumeric2').'&folder='. PhocaText::filterValue($this->currentFolder, 'folderpath');
			$mU->maxFileSize		= (int)$this->t['uploadmaxsize'];
			$mU->maxFileSizeLabel	= $mU->maxFileSize > 0
				? sprintf(Text::_('COM_PHOCACART_UPLOAD_MAX_SIZE_LABEL'), PhocaFile::getFileSizeReadable($mU->maxFileSize))
				: Text::_('COM_PHOCACART_UPLOAD_NO_SIZE_LIMIT');
			$this->t['mu_output']= $mU->getMultipleUploadHTML();
		}


		$this->t['ftp'] 			= !ClientHelper::hasCredentials('ftp');
		$this->t['path']			= PhocaPath::getPath($this->manager);

		$this->addToolbar();

		$media = new RenderAdminmedia();


		parent::display($tpl);
		echo HTMLHelper::_('behavior.keepalive');
	}

	function setFolder($index = 0) {
		if (isset($this->folders[$index])) {
			$this->_tmp_folder = &$this->folders[$index];
		} else {
			$this->_tmp_folder = new CMSObject;
		}
	}

	function setFile($index = 0) {
		if (isset($this->files[$index])) {
			$this->_tmp_file = &$this->files[$index];
		} else {
			$this->_tmp_file = new CMSObject;
		}
	}

	protected function addToolbar() {

		Factory::getApplication()->getInput()->set('hidemainmenu', true);
		// require_once JPATH_COMPONENT.'/helpers/'.$this->t['task'].'.php';
		$state	= $this->get('State');
		$class	= ucfirst($this->t['task']).'Helper';
		$canDo	= ('\Phoca\Component\Phocacart\Administrator\Helper\\' . $class)::getActions($this->t, $state->get('filter.multiple'));

		//JToolbarHelper::title( Text::_( $this->t['l'].'_MULTIPLE_ADD' ), 'multiple.png' );

		if ($canDo->get('core.create')){
			ToolbarHelper::save($this->t['c'].'m.save', 'JTOOLBAR_SAVE');
		}

		ToolbarHelper::cancel($this->t['c'].'m.cancel', 'JTOOLBAR_CLOSE');
		ToolbarHelper::divider();
		ToolbarHelper::help( 'screen.'.$this->t['c'], true );
	}
}
?>

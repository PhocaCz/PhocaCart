<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\View\Wishlist;



defined('_JEXEC') or die();
use Phoca\Component\Phocacart\Administrator\Access\AccessRights;
use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Path\Path as PhocaPath;
use Phoca\Component\Phocacart\Administrator\Render\RenderFront;
use Phoca\Component\Phocacart\Administrator\Render\RenderMedia;
use Phoca\Component\Phocacart\Administrator\Render\RenderStyle;
use Phoca\Component\Phocacart\Administrator\Route\Route as PhocaRoute;
use Phoca\Component\Phocacart\Administrator\Specification\Specification;
use Phoca\Component\Phocacart\Administrator\Stock\Stock;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;
use Phoca\Component\Phocacart\Administrator\Wishlist\Wishlist;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
// jimport( 'joomla.application.component.view');
class HtmlView extends BaseHtmlView
{
	protected $t;
	protected $r;
	protected $s;
	protected $p;
	protected $u;

	function display($tpl = null)
	{
		$app								= Factory::getApplication();
		$model								= $this->getModel();
		$document							= Factory::getApplication()->getDocument();
		$this->p 							= $app->getParams();
		$this->u							= PhocaUser::getUser();
		$this->s							= RenderStyle::getStyles();

		$rights							= new AccessRights();
		$this->t['can_display_price']	= $rights->canDisplayPrice();

		//$this->t['categories']				= $model->getCategoriesList();

		$this->t['cart_metakey'] 			= $this->p->get( 'cart_metakey', '' );
		$this->t['cart_metadesc'] 			= $this->p->get( 'cart_metadesc', '' );

        $this->t['display_webp_images']			= $this->p->get( 'display_webp_images', 0 );
		//$this->t['hide_addtocart']			= $this->p->get( 'hide_addtocart', 0 );
		//$this->t['category_addtocart']		= $this->p->get( 'category_addtocart', 1 );



		$uri 						= Uri::getInstance();
		$this->t['action']			= $uri->toString();
		$this->t['actionbase64']	= base64_encode($this->t['action']);
		$this->t['linkwishlist']	= Route::_(PhocaRoute::getWishListRoute());

		$wishlist = new Wishlist();
		$this->t['items'] = $wishlist->getFullItems();

		if (!empty($this->t['items'])) {

			foreach ($this->t['items'] as $k => $v) {

			/*	$this->t['items'][$k]['attr_options']= Attribute::getAttributesAndOptions((int)$v['id']);
				if (!empty($this->t['items'][$k]['attr_options'])) {
					$this->t['value']['attrib'] = 1;
				}

				$this->t['items'][$k]['specifications']= Specification::getSpecificationGroupsAndSpecifications((int)$v['id']);
				if (!empty($this->t['items'][$k]['specifications'])) {
					foreach($this->t['items'][$k]['specifications'] as $k2 => $v2) {
						//$this->t['spec'][$k2] = $v2[0];
						$newV2 = $v2;
						unset($newV2[0]);
						if (!empty($newV2)) {
							foreach($newV2 as $k3 => $v3) {
								$this->t['spec'][$v2[0]][$v3['title']][$k] = $v3['value'];
								//$this->t['spec'][$k2][$k3][$k3] = $v3['value'];
							}
						}

					}
				}*/

				$stockStatus = Stock::getStockStatus((int)$v['stock'], (int)$v['min_quantity'], (int)$v['min_multiple_quantity'], (int)$v['stockstatus_a_id'],  (int)$v['stockstatus_n_id'], (int)$v['max_quantity']);
				$this->t['items'][$k]['stock'] = Stock::getStockStatusOutput($stockStatus);
				if ($this->t['items'][$k]['stock'] != '') {
					$this->t['value']['stock'] = 1;
				}
			}
		}

		$media = RenderMedia::getInstance('main');
		$media->loadBase();
        $media->loadSpec();

		$this->t['pathitem'] = PhocaPath::getPath('productimage');
		$this->_prepareDocument();
		parent::display($tpl);

	}

	protected function _prepareDocument() {
		RenderFront::prepareDocument($this->document, $this->p, false, false, Text::_('COM_PHOCACART_WISH_LIST'));
	}
}
?>

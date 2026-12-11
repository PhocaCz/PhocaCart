<?php
/**
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

namespace Phoca\Component\Phocacart\Administrator\Utils;




defined( '_JEXEC' ) or die( 'Restricted access' );
use Phoca\Component\Phocacart\Administrator\I18n\I18nHelper;

use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Discount\DiscountProduct;
use Phoca\Component\Phocacart\Administrator\File\FileAdditional;
use Phoca\Component\Phocacart\Administrator\Group\Group;
use Phoca\Component\Phocacart\Administrator\Image\ImageAdditional;
use Phoca\Component\Phocacart\Administrator\Parameter\Parameter;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Related\Related;
use Phoca\Component\Phocacart\Administrator\Specification\Specification;
use Phoca\Component\Phocacart\Administrator\Tag\Tag;
class UtilsBatchhelper
{
	public static function storeProductItems($idSource, $idDest, $batchParams, $params = array()): bool {
		if ($idSource > 0 && $idDest > 0) {
			Related::copyRelatedItems($idSource, $idDest);

			// Additional Images
			$additonalImages = ImageAdditional::getImagesByProductId($idSource, 2);
			ImageAdditional::storeImagesByProductId((int)$idDest, $additonalImages, 1);

			// Attributes
            $attributes = Attribute::getAttributesById($idSource, 1);
            $attributes = I18nHelper::loadI18nArray($attributes, '#__phocacart_attributes_i18n', ['title', 'alias']);
            if ($attributes) {
                foreach ($attributes as &$attribute) {
                    $attribute['options'] = Attribute::getOptionsById((int)$attribute['id'], 1);
                    $attribute['options'] = I18nHelper::loadI18nArray($attribute['options'], '#__phocacart_attribute_values_i18n', ['title', 'alias']);
                }
            }

            $copy = 1;// When copying attributes or batch products we do a copy of attributes (copy = 1) but in this case without copying download files on the server
            if (isset($batchParams['copy_attributes_download_files']) && $batchParams['copy_attributes_download_files'] == 1) {
                $copy = 2;// The same like 1 but in this case we even copy the download files on the server, see: Attribute::storeAttributesById() for more info
            }
			Attribute::storeAttributesById((int)$idDest, $attributes, 1, $copy);

            // Additional download files
			if (isset($batchParams['copy_download_files']) && $batchParams['copy_download_files'] == 1) {
				$fA = FileAdditional::getProductFilesByProductId($idSource, 2);

				$fANew = [];
				if(!empty($fA)) {
					foreach($fA as $v) {
						if (isset($v['download_file']) && $v['download_file'] != '') {
							$fANew[]['download_file'] = str_replace($params['olddownloadfolder'], $params['newdownloadfolder'], $v['download_file']);
						}
					}
				}

				FileAdditional::storeProductFilesByProductId((int)$idDest, $fANew, 1);
			}

			// Specifications
			$specifications = Specification::getSpecificationsById($idSource, 1);
            $specifications = I18nHelper::loadI18nArray($specifications, '#__phocacart_specifications_i18n', ['title', 'alias', 'value', 'alias_value']);
            Specification::storeSpecificationsById((int)$idDest, $specifications, 1);

			// Discounts
			$discounts = DiscountProduct::getDiscountsById($idSource, 1);
			DiscountProduct::storeDiscountsById((int)$idDest, $discounts, 1);

			// Advanced Stock Options
			// $aSOA = Attribute::getCombinationsStockById($idSource, 1);// NOT POSSIBLE TO COPY
			// We need to create new attributes including new product key, etc.


			$product = [];
			$product['product']			= Product::getProduct((int)$idDest);
			$product['attr_options']	= Attribute::getAttributesAndOptions((int)$idDest);
			$product['combinations']		= [];
			$product['combinations_stock']	= [];

			if (!empty($product['product'])) {
				//Attribute::storeCombinationsById((int)$idDest, $product['attr_options'], 1);
				Attribute::getCombinations( $product['product']->id, $product['product']->title,  $product['attr_options'], $product['combinations']);

				$aSOANew = [];
				if (!empty($product['combinations'])) {
					$i = 0;
					foreach($product['combinations'] as $k => $v) {

						$attributes = Product::getProductKey($v['product_id'], $v['attributes'], 0);
						$aSOANew[$i]['product_id'] = (int)$v['product_id'];
						$aSOANew[$i]['product_key'] = $v['product_key'];
						$aSOANew[$i]['stock'] = 0;// Stock cannot be copied as the attributes are completely new and product key is different
						$aSOANew[$i]['attributes'] = $attributes;
						$i++;
					}

					Attribute::storeCombinationsById((int)$idDest, $aSOANew, 1);
				}
			}

			// Customer groups
			$cA = Group::getGroupsById($idSource, 3, 1);
			Group::storeGroupsById((int)$idDest, 3, $cA);

			// Tags
			$tA = Tag::getTags($idSource, 1);
			if (!isset($tA)) {
				$tA = [];
			}
			Tag::storeTags($tA, (int)$idDest);

			// Tag Labels
			$tLA = Tag::getTagLabels($idSource, 1);
			if (!isset($tLA)) {
				$tLA = [];
			}
			Tag::storeTagLabels($tLA, (int)$idDest);

			// Parameters
			$parameters = Parameter::getAllParameters();
			if (!empty($parameters)) {
				foreach ($parameters as $kP => $vP) {
					if (isset($vP->id) && (int)$vP->id > 0) {
						$idP = (int)$vP->id;

						$pA = Parameter::getParameterValues($idSource, $idP, 1);
						if (!isset($pA)) {
							$pA = [];
						}
						Parameter::storeParameterValues($pA, (int)$idDest, $idP);
					}
				}
			}
		}

		return true;
	}


	public static function storeCategoryItems($idSource, $idDest) {

		if ($idSource > 0 && $idDest > 0) {

			// Customer groups
			$cA = Group::getGroupsById($idSource, 2, 1);
			Group::storeGroupsById((int)$idDest, 2, $cA);

		}
		return true;
	}
}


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
namespace Phoca\Component\Phocacart\Administrator\Id;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Attribute\Attribute;
use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
class Id
{

    /* Change ID (EAN, SKU, ...) based on Advanced Stock Management */
	public function getIdItemsChangedByAttributes(&$item, $attributes, $ajax = 0) {


      //  $paramsC            = Utils::getComponentParameters();

      //  $fullAttributes = [];// Array of integers only
        $thinAttributes = [];// Array of full objects (full options object)
        if ($ajax == 1) {
           // $fullAttributes = Attribute::getAttributeFullValues($attributes);
            $thinAttributes = $attributes;
        } else {
           // $fullAttributes = $attributes;
            $thinAttributes = Attribute::getAttributesSelectedOnly($attributes);
        }


        // Stock Calculation
        // 0 ... Main Product
        // 1 ... Product Variations
        // 2 ... Advanced Stock Management
        // 3 ... Advanced Stock and Price Management

         if ($item->stock_calculation == 2 || $item->stock_calculation == 3) {


            // Advanced Stock Management
            $k       = Product::getProductKey((int)$item->id, $thinAttributes);
            $dataASM = Attribute::getCombinationsDataByKey($k);


            if (isset($dataASM['sku']) && $dataASM['sku'] != '') {
                $item->sku = $dataASM['sku'];
            }

            if (isset($dataASM['ean']) && $dataASM['ean'] != '') {
                $item->ean = $dataASM['ean'];
            }

        }
    }

}

<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Controller;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Response\JsonResponse;
use Joomla\Database\DatabaseInterface;
use Phoca\Component\Phocacart\Administrator\Html\Grid\HtmlGridHelper;
use Phoca\Component\Phocacart\Administrator\MVC\Controller\Ajax\FeaturedControllerTrait;
use Phoca\Component\Phocacart\Administrator\MVC\Controller\Ajax\StateControllerTrait;
class ItemsJsonController extends CommonsController
{
    use StateControllerTrait, FeaturedControllerTrait;

    public function &getModel($name = 'Item', $prefix = 'Administrator', $config = array())
    {
        $model = parent::getModel($name, $prefix, array('ignore_request' => true));
        return $model;
    }

    public function search()
    {
        $search = $this->input->get('search', '', 'string');
        $id     = $this->input->get('productId', '', 'int');

        $search = trim($search);

        if (!$search) {
            echo json_encode([]);
            $this->app->close();
        }

        /** @var DatabaseInterface $db */
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);

        $query->select('DISTINCT a.id AS value, a.title AS text');
        $query->from('`#__phocacart_products` AS a');

        if ($id) {
            $query->where('a.id <> ' . $id);
        }

        $words = explode(' ', $search);
        $words = array_filter($words);

        $searchMatchingOption = Utils::getComponentParameters()->get('search_matching_option_admin', 'exact');

        switch ($searchMatchingOption) {
            case 'all':
            case 'any':
                $wheres = [];
                foreach ($words as $word) {
                    $word        = $db->quote('%' . $db->escape($word, true) . '%', false);
                    $wheresSub   = [];
                    $wheresSub[] = 'a.title LIKE ' . $word;
                    $wheresSub[] = 'a.alias LIKE ' . $word;
                    $wheresSub[] = 'a.sku LIKE ' . $word;
                    $wheresSub[] = 'a.ean LIKE ' . $word;
                    $wheresSub[] = 'exists (select ps.id from #__phocacart_product_stock AS ps WHERE a.id = ps.product_id AND ps.sku LIKE ' . $word . ' OR ps.ean LIKE ' . $word . ') ';
                    $wheres[]    = implode(' OR ', $wheresSub);
                }

                $query->where('((' . implode(($searchMatchingOption == 'all' ? ') AND (' : ') OR ('), $wheres) . '))');
                break;

            case 'exact':
            default:
                $text        = $db->quote('%' . $db->escape(implode(' ', $words), true) . '%', false);
                $wheresSub   = [];
                $wheresSub[] = 'a.title LIKE ' . $text;
                $wheresSub[] = 'a.alias LIKE ' . $text;
                $wheresSub[] = 'a.sku LIKE ' . $text;
                $wheresSub[] = 'a.ean LIKE ' . $text;
                $wheresSub[] = 'exists (select ps.id from #__phocacart_product_stock AS ps WHERE a.id = ps.product_id AND ps.sku LIKE ' . $text . ' OR ps.ean LIKE ' . $text . ') ';
                $query->where('((' . implode(') OR (', $wheresSub) . '))');

                break;
        }

        $query->order('a.ordering');
        $query->setLimit(10);

        $db->setQuery($query);

        try {
            $items = $db->loadObjectList();
        }
        catch (\RuntimeException $e) {
        }

        // TO DO HTML
        echo json_encode($items);
        $this->app->close();
    }
}


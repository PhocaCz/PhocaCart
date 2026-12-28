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
use Joomla\CMS\Session\Session;
use Joomla\Utilities\ArrayHelper;
use Phoca\Component\Phocacart\Administrator\Audio\Waveform;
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

    /** AJAX: Public Files To Play of the selected items */
    public function waveformList() {
        $this->checkWaveformRequest();
        $ids = ArrayHelper::toInteger($this->input->post->get('cid', array(), 'array'));

        $list = array();
        foreach (Waveform::getFiles($ids) as $file) {
            $exists = Waveform::getPlayFilePath((string) $file->public_play_file) !== '';
            $list[] = array(
                'id'    => (int) $file->id,
                'title' => $file->title,
                'file'  => $file->public_play_file,
                'url'   => $exists ? Waveform::getPlayFileUrl($file->public_play_file) : ''
            );
        }
        $this->sendJson(new JsonResponse($list));
    }

    /** AJAX: save the graph of one file */
    public function waveformSave() {
        $this->checkWaveformRequest();
        $id    = $this->input->post->getInt('id');
        $peaks = explode(',', $this->input->post->getString('peaks', ''));

        if (Waveform::store($id, $peaks)) {
            $this->sendJson(new JsonResponse());
        }
        $this->sendJson(new JsonResponse(null, Text::_('COM_PHOCACART_WAVEFORM_ERROR_SAVE'), true));
    }

    private function checkWaveformRequest() {
        if (!Session::checkToken()) {
            $this->sendJson(new JsonResponse(null, Text::_('JINVALID_TOKEN'), true));
        }
        if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
            $this->sendJson(new JsonResponse(null, Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), true));
        }
    }

    private function sendJson(JsonResponse $response) {
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo $response;
        $this->app->close();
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


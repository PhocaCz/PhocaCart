<?php
namespace Phoca\Component\Phocacart\Administrator\View\Orderview;



defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Order\OrderRender;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Price\Price;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event\Invoice\RenderElectronicInvoice;
// jimport('joomla.application.component.view');
class RawView extends HtmlView
{
    public function display($tpl = null)
    {
        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
        $id = $app->getInput()->get('id', 0, 'int');
        $type = $app->getInput()->get('type', 0, 'int');
        $subtype = $app->getInput()->get('subtype', '', 'string');
        $format = $app->getInput()->get('format', '', 'string');

        if ($type == 5 && $subtype != '') {
            $this->renderElectronicInvoice($id, $subtype);
            return;
        }

        $order = new OrderRender();
        $o = $order->render($id, $type, $format);
        echo $o;
    }

    protected function renderElectronicInvoice($id, $subtype)
    {
        /** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();

        if ($id < 1) {
            echo Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND');
            return;
        }

        $orderView = new OrderView();
        $common = $orderView->getItemCommon($id);

        if (!$common || empty($common->order_number)) {
            echo Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND');
            return;
        }

        $price = new Price();
        $price->setCurrency($common->currency_id);

        $orderData = [
            'common' => $common,
            'bas' => $orderView->getItemBaS($id, 1),
            'products' => $orderView->getItemProducts($id),
            'discounts' => $orderView->getItemProductDiscounts($id, 0),
            'total' => $orderView->getItemTotal($id, 1),
            'taxrecapitulation' => $orderView->getItemTaxRecapitulation($id),
            'price' => $price,
            'params' => Utils::getComponentParameters(),
        ];

        $output = null;
        $results = EventDispatcher::dispatch(new RenderElectronicInvoice($orderData, [
            'pluginname' => $subtype,
            'orderData' => $orderData,
        ]));

        if (!empty($results)) {
            foreach ($results as $result) {
                if (is_array($result) && !empty($result['content'])) {
                    $output = $result;
                    break;
                }
            }
        }

        if ($output && !empty($output['content'])) {
            $filename = $output['filename'] ?? 'invoice.xml';

            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($output['content']));
            header('Pragma: no-cache');
            header('Expires: 0');

            echo $output['content'];
            exit;
        } else {
            echo Text::_('COM_PHOCACART_ERROR_NO_ORDER_FOUND');
        }
    }
}

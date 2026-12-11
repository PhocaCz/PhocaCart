<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Administrator\Model;



defined( '_JEXEC' ) or die();

use Phoca\Component\Phocacart\Administrator\Order\Order;
use Phoca\Component\Phocacart\Administrator\Order\OrderStatus;
use Phoca\Component\Phocacart\Administrator\Order\OrderView;
use Phoca\Component\Phocacart\Administrator\Dispatcher\EventDispatcher;
use Phoca\Component\Phocacart\Administrator\Event;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Phoca\Component\Phocacart\Administrator\MVC\Model\AdminModelTrait;

class EditstatusModel extends AdminModel
{
    use AdminModelTrait;
	protected	$option 		= 'com_phocacart';
    protected   $context        = 'com_phocacart.order.status';

	public function getData() {
		$app	= Factory::getApplication();
		$id		= $app->getInput()->get('id', 0, 'int');

		$db = Factory::getContainer()->get('DatabaseDriver');
		$query = 'SELECT a.status_id'
		. ' FROM #__phocacart_orders AS a'
		. ' WHERE a.id = '.(int)$id
		. ' LIMIT 1';
		$db->setQuery( $query );
		$item = $db->loadObject();
		if ($item->status_id > 0) {
			$status = OrderStatus::getStatus($item->status_id);

			$status['select'] = HTMLHelper::_('select.genericlist',  $status['data'],  'jform[status_id]', 'class="form-select"', 'value', 'text', $item->status_id, 'jform_status_id' );
			return $status;
		}

		return [];
	}

	public function getHistoryData() {
		$app	= Factory::getApplication();
		$id		= $app->getInput()->get('id', 0, 'int');

		if ((int)$id > 0) {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$query = 'SELECT h.*,'
			. ' u.name AS user_name, u.username AS user_username,'
			. ' o.title as statustitle, o.params as status_params'
			. ' FROM #__phocacart_order_history AS h'
			. ' LEFT JOIN #__users AS u ON u.id = h.user_id'
			. ' LEFT JOIN #__phocacart_order_statuses AS o ON o.id = h.order_status_id'
			. ' WHERE h.order_id = '.(int)$id
			. ' ORDER BY h.date ASC';
			$db->setQuery( $query );
			$items = $db->loadObjectList();
			return $items;
		}
	}

	public function editStatus($data) {


        $order = $this->getTable('Order', 'Table');
        if (!$order->load(['id' => (int)$data['id']])) {
            return false;
        }

        $oldStatus = (int)($order->status_id ?? 0);
        $statusChanged = $data['status_id'] !== '';
        $commentChanged = !!trim($data['comment_history']);
        $trackingChanged = !!trim($data['tracking_number']);
        $trackingDateChanged = !!trim($data['tracking_date_shipped']);


        $trackingLinkChanged = !!trim($data['tracking_link_custom']);
        //$trackingDescChanged = !!trim($data['tracking_description_custom']);

        if ($statusChanged || $commentChanged || $trackingChanged || $trackingDateChanged) {
            if ($statusChanged) {
                $status = OrderStatus::getStatus($data['status_id']);
            } else {
                $status = OrderStatus::getStatus($order->status_id);
            }

            $status['old_status_id'] = $oldStatus;

            $orderData = [];
            if ($statusChanged || $commentChanged) {
                $orderData['status_id']         = $status['id'];
                $orderData['email_send']        = $data['email_send'] !== '' ? $data['email_send'] : $status['email_send'];
                $orderData['email_send_format'] = $data['email_send_format'] !== '' ? $data['email_send_format'] : $status['email_send_format'];
                $orderData['email_gift']        = $status['email_gift'];
            }

            if ($trackingChanged) {
                $orderData['tracking_number']        = $data['tracking_number'];
            }

            if ($trackingDateChanged) {
                $orderData['tracking_date_shipped'] = $data['tracking_date_shipped'];
            }

            if ($trackingLinkChanged) {
                $orderData['tracking_link_custom'] = $data['tracking_link_custom'];
            }

            /*if ($trackingDescChanged) {
                $orderData['tracking_description_custom'] = $data['tracking_description_custom'];
            }*/

            if (!$order->bind($orderData)) {
                $this->setError($order->getError());

                return false;
            }

            $order->modified = gmdate('Y-m-d H:i:s');


            if (!$order->check()) {
                $this->setError($order->getError());

                return false;
            }

            $isNew = false;
            PluginHelper::importPlugin('pcp');
            //EventDispatcher::dispatchBeforeSave($this->event_before_save, $this->context, $order, $isNew, $data);
            EventDispatcher::dispatch(new Event\Payment\BeforeSaveOrderAdmin($this->context, $order, $isNew, $data));

            if (!$order->store()) {
                $this->setError($order->getError());

                return false;
            }

            if ($statusChanged || $commentChanged) {
                Order::storeOrderReceiptInvoiceId($order->id, false, $status['id'], ['I']);

                $notifyUser           = $data['notify_customer'] !== '' ? !!$data['notify_customer'] : !!$status['email_customer'];
                $notifyOther          = $data['notify_others'] !== '' ? !!$data['notify_others'] : !!$status['email_others'];
                $emailSend            = $data['email_send'] !== '' ? $data['email_send'] : $status['email_send'];
                $stockMovements       = $data['stock_movements'] !== '' ? $data['stock_movements'] : $status['stock_movements'];
                $changeUserGroup      = $data['change_user_group'] !== '' ? $data['change_user_group'] : $status['change_user_group'];
                $changePointsNeeded   = $data['change_points_needed'] !== '' ? $data['change_points_needed'] : $status['change_points_needed'];
                $changePointsReceived = $data['change_points_received'] !== '' ? $data['change_points_received'] : $status['change_points_received'];
                $emailSendFormat      = $data['email_send_format'] !== '' ? $data['email_send_format'] : $status['email_send_format'];

                $notify = OrderStatus::changeStatus($order->id, $status['id'], '', $notifyUser, $notifyOther,
                    $emailSend, $stockMovements, $changeUserGroup, $changePointsNeeded, $changePointsReceived, $emailSendFormat
                );

                OrderStatus::setHistory($order->id, $status['id'], (int) $notify, trim($data['comment_history']));
            }

            $arguments = [
                'context'    => $this->context,
                'order'      => $order,
                'status'    => $status
            ];


            $dispatcher = Factory::getApplication()->getDispatcher();

            $event = new \Joomla\Event\Event('onPhocaCartAfterOrderStatusUpdate', $arguments);
            $dispatcher->dispatch('onPhocaCartAfterOrderStatusUpdate', $event);

            if ($oldStatus !== (int)$status['id']) {
                $orderView = new OrderView();
                $orderCommon = $orderView->getItemCommon((int)$order->id);
                if ($orderCommon) {
                    EventDispatcher::dispatch(new Event\AbstractEvent('system', 'onPhocaCartOrderStatusChange', [
                        'orderId'     => (int)$order->id,
                        'oldStatusId' => $oldStatus,
                        'newStatusId' => (int)$status['id'],
                        'order'       => $orderCommon
                    ]));
                }
            }


            //EventDispatcher::dispatchAfterSave($this->event_after_save, $this->context, $order, $isNew, $data);
        }

        return true;
	}

	public function emptyHistory($id): bool {
		if ((int)$id > 0) {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$db->setQuery('DELETE FROM #__phocacart_order_history WHERE order_id = '.(int)$id);

			return $db->execute();
		}

		return false;
	}

	public function getForm($data = [], $loadData = true)
	{
		return $this->loadForm('com_phocacart.phocacartorderstatus', 'OrderStatus', ['control' => 'jform', 'load_data' => $loadData]);
	}

    protected function loadFormData() {
        $app	= Factory::getApplication();
        $id		= $app->getInput()->get('id', 0, 'int');

        return [
            'id' => $id,
        ];
    }
}

<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocacart\Site\Service;

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Phoca\Component\Phocacart\Administrator\Cart\CartRendercheckout;
use Phoca\Component\Phocacart\Administrator\Coupon\Coupon;
use Phoca\Component\Phocacart\Administrator\Reward\Reward;
use Phoca\Component\Phocacart\Administrator\User\User as PhocaUser;

/**
 * Shared validation and rule helpers for classic and one-page checkout actions.
 */
class CheckoutActionService
{
	public function saveShippingSelection(object $model, bool $guest, int $shippingId, array $shippingParams): array
	{
		if ($shippingId < 1) {
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_NO_SHIPPING_METHOD_SELECTED')]]];
		}

		$saved = $guest
			? $model->saveShippingGuest($shippingId, $shippingParams)
			: $model->saveShipping($shippingId, $shippingParams);

		if (!$saved) {
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')]]];
		}

		$cart = new CartRendercheckout();
		$cart->setInstance(2);
		$cart->setType([0, 1]);
		$cart->setFullItems();
		$cart->updatePayment($shippingId);

		return ['success' => true, 'messages' => [['type' => 'message', 'display' => 'section', 'text' => Text::_('COM_PHOCACART_SUCCESS_DATA_STORED')]]];
	}

	public function savePaymentSelection(
		object $model,
		int $paymentId,
		array $paymentParams,
		bool $guest,
		int $userId,
		?string $couponCode = null,
		?int $rewardPoints = null
	): array {
		if ($paymentId < 1) {
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_NO_PAYMENT_METHOD_SELECTED')]]];
		}

		$params = Factory::getApplication()->getParams();
		$guestCheckout = (int) $params->get('guest_checkout', 0);
		$enableCoupons = (int) $params->get('enable_coupons', 2);
		$messages = [];
		$couponId = -1;
		$rewardUsed = -1;

		if ($couponCode !== null) {
			$couponId = $this->getCouponIdByCouponCode($couponCode);
			if ($enableCoupons === 0 && $couponCode !== '') {
				$couponId = 0;
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_APPLYING_COUPONS_IS_DISABLED')];
			} elseif ($enableCoupons === 2 && !$guest && $userId < 1 && $couponCode !== '') {
				$key = $guestCheckout === 1
					? 'COM_PHOCACART_PLEASE_LOG_IN_OR_ENABLE_GUEST_CHECKOUT_TO_APPLY_COUPON_FIRST'
					: 'COM_PHOCACART_PLEASE_LOG_IN_TO_APPLY_COUPON_FIRST';
				$couponId = 0;
				$messages[] = ['type' => 'error', 'text' => Text::_($key)];
			} elseif ($couponId === -2) {
				$couponId = 0;
				$messages[] = ['type' => 'message', 'display' => 'section', 'text' => Text::_('COM_PHOCACART_COUPON_NOT_SET')];
			} elseif ($couponId < 1) {
				$couponId = 0;
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_COUPON_INVALID_EXPIRED_REACHED_USAGE_LIMIT')];
			} else {
				$messages[] = ['type' => 'message', 'text' => Text::_('COM_PHOCACART_COUPON_ADDED')];
			}
		}

		if ($rewardPoints !== null) {
			$rewards = $this->getRewardPointsByRewardPointsCode($rewardPoints);
			$rewardUsed = $rewards['used'];
			if ($rewardUsed === false) {
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_REWARD_POINTS_NOT_ADDED')];
			} elseif ($rewardUsed === 0) {
				$messages[] = ['type' => 'message', 'display' => 'section', 'text' => Text::_('COM_PHOCACART_REWARD_POINTS_REMOVED')];
			} else {
				$messages[] = ['type' => 'message', 'text' => Text::_('COM_PHOCACART_REWARD_POINTS_ADDED')];
			}
		}

		if ($guest || $userId < 1) {
			$saved = $model->savePaymentAndCouponGuest($paymentId, $couponId, $paymentParams);
		} else {
			$saved = $model->savePaymentAndCouponAndReward($paymentId, $couponId, $rewardUsed, $paymentParams);
		}

		if (!$saved) {
			$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')];
			return ['success' => false, 'messages' => $messages];
		}

		$messages[] = ['type' => 'message', 'display' => 'section', 'text' => Text::_('COM_PHOCACART_SUCCESS_DATA_STORED')];
		return ['success' => true, 'messages' => $messages];
	}

	public function saveCouponCode(object $model, string $code, bool $guest, int $userId, int $guestCheckout, int $enableCoupons): array
	{
		$isEmptyCode = $code === '';
		if (!$isEmptyCode && $enableCoupons === 0) {
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_APPLYING_COUPONS_IS_DISABLED')]]];
		}

		if (!$isEmptyCode && $enableCoupons === 2 && !$guest && $userId < 1) {
			$key = $guestCheckout === 1
				? 'COM_PHOCACART_PLEASE_LOG_IN_OR_ENABLE_GUEST_CHECKOUT_TO_APPLY_COUPON_FIRST'
				: 'COM_PHOCACART_PLEASE_LOG_IN_TO_APPLY_COUPON_FIRST';
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => Text::_($key)]]];
		}

		$couponId = $this->getCouponIdByCouponCode($code);
		$isEmpty = $couponId === -2;
		$isInvalid = $couponId === 0;
		if ($couponId === -2) {
			$couponId = 0;
			$message = Text::_('COM_PHOCACART_COUPON_NOT_SET');
		} elseif ($isInvalid) {
			$message = Text::_('COM_PHOCACART_COUPON_INVALID_EXPIRED_REACHED_USAGE_LIMIT');
		} else {
			$message = Text::_('COM_PHOCACART_COUPON_ADDED');
		}

		$saved = ($guest || $userId < 1)
			? $model->saveCouponGuest($couponId)
			: $model->saveCoupon($couponId);

		if (!$saved) {
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => $message]]];
		}

		$this->refreshShippingAndPayment();

		$type = $isInvalid && !$guest ? 'error' : 'message';
		$display = $isEmpty ? 'section' : 'toast';
		return ['success' => !$isInvalid, 'messages' => [['type' => $type, 'display' => $display, 'text' => $message]]];
	}

	public function saveRewardPoints(object $model, int $points, bool $guest): array
	{
		$rewards = $this->getRewardPointsByRewardPointsCode($points);
		if ($guest) {
			return ['success' => true, 'messages' => []];
		}

		if (!$model->saveRewardPoints($rewards['used'])) {
			$message = $rewards['used'] === false
				? Text::_('COM_PHOCACART_REWARD_POINTS_NOT_ADDED')
				: Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED');
			return ['success' => false, 'messages' => [['type' => 'error', 'text' => $message]]];
		}

		$this->refreshShippingAndPayment();

		$message = $rewards['used'] === false
			? Text::_('COM_PHOCACART_REWARD_POINTS_NOT_ADDED')
			: ($rewards['used'] === 0 ? Text::_('COM_PHOCACART_REWARD_POINTS_REMOVED') : Text::_('COM_PHOCACART_REWARD_POINTS_ADDED'));
		$type = $rewards['used'] === false ? 'error' : 'message';
		$display = $rewards['used'] === 0 ? 'section' : 'toast';
		return ['success' => $rewards['used'] !== false, 'messages' => [['type' => $type, 'display' => $display, 'text' => $message]]];
	}

	private function refreshShippingAndPayment(): void
	{
		$cart = new CartRendercheckout();
		$cart->setType([0, 1]);
		$cart->setFullItems();
		$cart->updateShipping();

		$cart = new CartRendercheckout();
		$cart->setType([0, 1]);
		$cart->setFullItems();
		$cart->updatePayment();
	}

	/**
	 * Validate and persist billing and shipping addresses for checkout.
	 *
	 * @param   object  $model        Checkout model.
	 * @param   array   $formData     Posted address fields.
	 * @param   bool    $guest        Whether the current checkout uses a guest.
	 * @param   bool    $billingSame  Whether shipping uses the billing address.
	 *
	 * @return array Structured action result with messages and validation data.
	 */
	public function saveAddress(object $model, array $formData, bool $guest, bool $billingSame): array
	{
		$validation = $this->validateAddress($model, $formData, $billingSame);
		if (!$validation['success']) {
			return $validation;
		}

		$data = $validation['data'];
		$billing = $validation['billing'];
		$shipping = $validation['shipping'];
		$messages = [];
		$error = false;

		if ($guest) {
			if ($billingSame) {
				$data['ba_sa'] = 1;
				foreach (array_keys($data) as $key) {
					if (strpos($key, '_phs') !== false) {
						unset($data[$key]);
					}
				}
			}

			if (!$model->saveAddressGuest($data)) {
				$error = true;
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')];
			}
		} else {
			if (!empty($billing) && !$model->saveAddress($billing)) {
				$error = true;
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')];
			}

			if (!empty($shipping) && !$billingSame && !$model->saveAddress($shipping, 1)) {
				$error = true;
				$messages[] = ['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_DATA_NOT_STORED')];
			}
		}

		$this->refreshShippingAndPayment();

		if (!$error) {
			$messages[] = ['type' => 'message', 'display' => 'section', 'text' => Text::_('COM_PHOCACART_SUCCESS_DATA_STORED')];
		}

		return [
			'success'  => !$error,
			'messages' => $messages,
			'data'     => $data,
		];
	}

	/**
	 * Normalize and validate posted checkout addresses using the checkout form rules.
	 *
	 * @param   object  $model        Checkout model.
	 * @param   array   $formData     Posted address fields.
	 * @param   bool    $billingSame  Whether shipping uses the billing address.
	 *
	 * @return array Structured validation result with messages and address data.
	 */
	public function validateAddress(object $model, array $formData, bool $billingSame): array
	{
		if (empty($formData)) {
			return [
				'success'  => false,
				'reason'   => 'no_data',
				'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_NO_DATA_STORED')]],
			];
		}

		$checkboxes = PhocaUser::getAllCheckboxesFromFormFields();
		foreach ($checkboxes as $field) {
			if ($field->display_billing == 1 && !isset($formData[$field->title])) {
				$formData[$field->title] = false;
			}

			$shippingFieldName = $field->title . '_phs';
			if ($field->display_shipping == 1 && !isset($formData[$shippingFieldName])) {
				$formData[$shippingFieldName] = false;
			}
		}

		[$billing, $shipping, $shippingWithSuffix] = PhocaUser::convertAddressTwo($formData);
		$form = $model->getForm();
		if (empty($form) || empty($form->getFieldset('user'))) {
			return [
				'success'  => false,
				'reason'   => 'form_unavailable',
				'messages' => [['type' => 'error', 'text' => Text::_('COM_PHOCACART_ERROR_NO_FORM_LOADED')]],
			];
		}

		foreach ($form->getFieldset('user') as $field) {
			$fieldName = $field->fieldname;

			if ($fieldName === 'email' || $fieldName === 'email_phs') {
				$form->setFieldAttribute($fieldName, 'unique', 'false');
			}

			if (strtolower($field->type) === 'checkbox' && !isset($formData[$fieldName])) {
				$formData[$fieldName] = false;
			}

			if (isset($billing[$fieldName])) {
				// Validate billing fields using the configured form rules.
			} elseif (isset($shippingWithSuffix[$fieldName])) {
				if ($billingSame) {
					$billing['ba_sa'] = 1;
					$shipping['ba_sa'] = 1;
					$form->setFieldAttribute($fieldName, 'required', 'false');
					$form->setFieldAttribute($fieldName, 'validate', '');
				} else {
					$billing['ba_sa'] = 0;
					$shipping['ba_sa'] = 0;
				}
			} else {
				$form->setFieldAttribute($fieldName, 'required', 'false');
				$form->setFieldAttribute($fieldName, 'validate', '');
			}

			if ((int) $field->maxLength > 0) {
				$form->setFieldAttribute($fieldName, 'validate', 'Maxlength');
			}
		}

		$validatedData = $model->validate($form, $formData);
		if ($validatedData === false) {
			$messages = [];
			foreach (array_slice($model->getErrors(), 0, 20) as $error) {
				$messages[] = [
					'type' => 'warning',
					'text' => $error instanceof \Exception ? $error->getMessage() : (string) $error,
				];
			}

			$fieldErrors = [];
			$filteredData = $form->filter($formData);
			if (is_array($filteredData)) {
				$input = new Registry($filteredData);
				foreach ($form->getFieldset('user') as $field) {
					$fieldName = $field->fieldname;
					$fieldError = $field->validate($input->get($fieldName), '', $input);
					if ($fieldError instanceof \Exception) {
						$fieldErrors[$fieldName] = $fieldError->getMessage();
					}
				}
			}

			return [
				'success'     => false,
				'reason'      => 'validation',
				'messages'    => $messages,
				'fieldErrors' => $fieldErrors,
			];
		}

		foreach ($billing as $key => $value) {
			if (isset($validatedData[$key])) {
				$billing[$key] = $validatedData[$key];
			}
		}

		foreach ($shipping as $key => $value) {
			$suffixedKey = $key . '_phs';
			if (isset($validatedData[$suffixedKey])) {
				$shipping[$key] = $validatedData[$suffixedKey];
			}
		}

		return [
			'success'       => true,
			'data'          => $validatedData,
			'billing'       => $billing,
			'shipping'      => $shipping,
			'billingSame'   => $billingSame,
			'messages'      => [],
		];
	}

	/**
	 * Resolve a coupon code against the current checkout cart.
	 *
	 * @param   string  $code  Coupon code.
	 *
	 * @return int Coupon ID, 0 when invalid, or -2 when the code is empty.
	 */
	public function getCouponIdByCouponCode(string $code): int
	{
		$params = Factory::getApplication()->getParams();
		if (!isset($code) || $code === '' || $params->get('enable_coupons', 2) <= 0) {
			return -2;
		}

		$coupon = new Coupon();
		$coupon->setType([0, 1]);
		$coupon->setCoupon(0, $code);

		$cart = new CartRendercheckout();
		$cart->setInstance(2);
		$cart->setType([0, 1]);
		$cart->setFullItems();
		$fullItems = $cart->getFullItems();
		$total = $cart->getTotal();
		$isValid = false;

		if (!empty($fullItems[4]) && !empty($total[4])) {
			foreach ($fullItems[4] as $item) {
				if ($coupon->checkCoupon(0, $item['id'], $item['catid'], $total[4]['quantity'], $total[4]['netto']) == 1) {
					$isValid = true;
					break;
				}
			}
		}

		if (!$isValid) {
			return 0;
		}

		$couponData = $coupon->getCoupon();
		return isset($couponData['id']) && (int) $couponData['id'] > 0 ? (int) $couponData['id'] : 0;
	}

	/**
	 * Validate the requested reward points against current checkout rules.
	 *
	 * @param   int|string  $points  Requested reward points.
	 *
	 * @return array Used reward points value, or false when invalid.
	 */
	public function getRewardPointsByRewardPointsCode($points): array
	{
		$rewards = ['used' => 0];
		if (isset($points) && $points !== '' && Factory::getApplication()->getParams()->get('enable_rewards', 1)) {
			$reward = new Reward();
			$rewards['used'] = $reward->checkReward((int) $points, 1);
		}

		return $rewards;
	}
}

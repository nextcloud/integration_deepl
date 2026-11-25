<?php

/**
 * SPDX-FileCopyrightText: 2023 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\IntegrationDeepl\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use OCP\Log\Audit\CriticalActionPerformedEvent;

class ConfigController extends Controller {

	private const SENSITIVE_KEYS = ['apikey'];

	public function __construct(
		string $appName,
		IRequest $request,
		private IAppConfig $appConfig,
		private IEventDispatcher $eventDispatcher,
		private ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	private static function isSensitive(string $key): bool {
		return in_array($key, self::SENSITIVE_KEYS, strict: true);
	}

	/**
	 * Set admin config values
	 *
	 * @param array $values key/value pairs to store in app config
	 * @return DataResponse
	 */
	#[PasswordConfirmationRequired]
	public function setAdminConfig(array $values): DataResponse {
		$changes = [];
		foreach ($values as $key => $value) {
			$sensitive = self::isSensitive($key);
			$oldValue = !$sensitive && $this->appConfig->hasAppKey($key, true)
				? $this->appConfig->getAppValueString($key, lazy: true)
				: null;
			if ($this->appConfig->setAppValueString($key, $value, lazy: true, sensitive: $sensitive)) {
				$changes[] = [$key, $oldValue, $value];
			}
		}

		foreach ($changes as [$key, $oldValue, $newValue]) {
			if (self::isSensitive($key)) {
				$this->audit(
					'The sensitive DeepL admin setting "%s" was changed from "%s" to "%s" by "%s"',
					[
						'setting' => $key,
						'oldValue' => $oldValue === null ? 'unset' : '<redacted>',
						'newValue' => $newValue === '' ? 'unset' : '<redacted>',
						'user' => $this->userId,
					],
					'integration_deepl.admin_setting.updated',
				);
			} else {
				$this->audit(
					'The DeepL admin setting "%s" was changed from "%s" to "%s" by "%s"',
					[
						'setting' => $key,
						'oldValue' => $oldValue,
						'newValue' => $newValue,
						'user' => $this->userId,
					],
					'integration_deepl.admin_setting.updated',
				);
			}
		}
		return new DataResponse(1);
	}

	/**
	 * Log a critical action to the admin audit log
	 *
	 * The `$operation` parameter of `CriticalActionPerformedEvent` only exists since Nextcloud 36,
	 * on older versions the extra constructor argument is ignored by PHP.
	 */
	private function audit(string $message, array $params, string $operation): void {
		/** @psalm-suppress TooManyArguments */
		$this->eventDispatcher->dispatchTyped(new CriticalActionPerformedEvent(
			$message,
			$params,
			false,
			$operation,
		));
	}
}

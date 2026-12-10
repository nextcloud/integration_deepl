<?php

/**
 * SPDX-FileCopyrightText: 2023 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\IntegrationDeepl\Controller;

use OCA\IntegrationDeepl\AuditLog\Operation;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\PasswordConfirmationRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;

class ConfigController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private IAppConfig $appConfig,
		private IEventDispatcher $eventDispatcher,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Set admin config values
	 *
	 * @param array $values key/value pairs to store in app config
	 * @return DataResponse
	 */
	#[PasswordConfirmationRequired]
	public function setAdminConfig(array $values): DataResponse {
		foreach ($values as $key => $value) {
			if ($key === 'apikey') {
				$this->appConfig->setAppValueString($key, $value, lazy: true, sensitive: true);
			} else {
				$this->appConfig->setAppValueString($key, $value, lazy: true);
			}
		}
		if ($values !== []) {
			$this->eventDispatcher->dispatchTyped(Operation::AdminConfigUpdated->event('DeepL admin settings were changed: %s', [
				'changedKeys' => implode(', ', array_keys($values)),
			]));
		}
		return new DataResponse(1);
	}
}

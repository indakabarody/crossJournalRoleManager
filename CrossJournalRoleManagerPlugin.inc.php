<?php

/**
 * @file plugins/generic/crossJournalRoleManager/CrossJournalRoleManagerPlugin.inc.php
 *
 * Copyright (c) 2026 Indaka Barody
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class CrossJournalRoleManagerPlugin
 * @ingroup plugins_generic_crossJournalRoleManager
 *
 * @brief Allow Journal Managers to assign and manage context-scoped roles for
 *  users who are also enrolled in other journals on a multi-journal OJS 3.3 site.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CrossJournalRoleManagerPlugin extends GenericPlugin {

	/**
	 * @copydoc Plugin::register()
	 */
	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('LoadComponentHandler', [$this, 'callbackLoadComponentHandler']);
		}
		return $success;
	}

	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	public function getDisplayName() {
		return __('plugins.generic.crossJournalRoleManager.displayName');
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	public function getDescription() {
		return __('plugins.generic.crossJournalRoleManager.description');
	}

	/**
	 * @copydoc Plugin::isSitePlugin()
	 */
	public function isSitePlugin() {
		return true;
	}

	/**
	 * Intercept UserGridHandler component requests so Journal Managers can
	 * assign context-scoped roles to users who are enrolled in other journals
	 * without exposing global account editing or cross-journal privileges.
	 *
	 * @param string $hookName The name of the invoked hook ('LoadComponentHandler').
	 * @param array $args [&$component, &$op]
	 * @return boolean True if the component handler was overridden, false otherwise.
	 */
	public function callbackLoadComponentHandler($hookName, $args) {
		$component =& $args[0];

		if ($component === 'grid.settings.user.UserGridHandler') {
			$this->import('controllers.grid.CrossJournalUserGridHandler');
			\CrossJournalUserGridHandler::setPlugin($this);
			$component = 'plugins.generic.crossJournalRoleManager.controllers.grid.CrossJournalUserGridHandler';
			return true;
		}

		return false;
	}
}

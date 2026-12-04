<?php

/**
 * @file plugins/generic/crossJournalRoleManager/controllers/grid/CrossJournalUserGridHandler.inc.php
 *
 * Copyright (c) 2026 Indaka Barody
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class CrossJournalUserGridHandler
 * @ingroup plugins_generic_crossJournalRoleManager
 *
 * @brief Extended UserGridHandler enabling Journal Managers to assign context-scoped
 *  roles to users who are also enrolled in other journals.
 */

import('lib.pkp.controllers.grid.settings.user.UserGridHandler');
import('plugins.generic.crossJournalRoleManager.controllers.grid.CrossJournalUserGridRow');
import('plugins.generic.crossJournalRoleManager.controllers.grid.form.CrossJournalUserRoleForm');

class CrossJournalUserGridHandler extends UserGridHandler {

	/** @var CrossJournalRoleManagerPlugin */
	protected static $_plugin;

	/**
	 * Set the owning plugin instance.
	 *
	 * @param CrossJournalRoleManagerPlugin $plugin
	 */
	public static function setPlugin($plugin) {
		self::$_plugin = $plugin;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment(
			[ROLE_ID_MANAGER, ROLE_ID_SITE_ADMIN],
			['assignRoles', 'updateCrossJournalRoles']
		);
	}

	/**
	 * @copydoc GridHandler::getRowInstance()
	 */
	protected function getRowInstance() {
		return new CrossJournalUserGridRow($this->_oldUserId);
	}

	/**
	 * @copydoc UserGridHandler::editUser()
	 *
	 * When a Journal Manager clicks "Edit" on a user who belongs to another journal,
	 * seamlessly open the context-scoped role assignment form instead of blocking
	 * with a permissions error, while keeping global account details protected.
	 */
	public function editUser($args, $request) {
		$userId = $request->getUserVar('rowId');
		if (!$userId) {
			$userId = $request->getUserVar('userId');
		}

		$currentUser = $request->getUser();
		if ($userId !== null && $userId !== '' && !Validation::canAdminister((int) $userId, $currentUser->getId())) {
			$targetUserId = (int) $userId;
			$roleDao = DAORegistry::getDAO('RoleDAO'); /* @var $roleDao RoleDAO */
			if ($roleDao->userHasRole(CONTEXT_SITE, $targetUserId, ROLE_ID_SITE_ADMIN)) {
				return new JSONMessage(false, __('plugins.generic.crossJournalRoleManager.error.cannotManageSiteAdmin'));
			}
			if ($this->_canManageContextRoles($targetUserId, $request)) {
				return $this->assignRoles($args, $request);
			}
		}

		return parent::editUser($args, $request);
	}

	/**
	 * Display the context-scoped role assignment form for a user.
	 *
	 * @param array $args
	 * @param PKPRequest $request
	 * @return JSONMessage
	 */
	public function assignRoles($args, $request) {
		$userId = (int) ($request->getUserVar('rowId') ?: $request->getUserVar('userId'));
		if (!$this->_canManageContextRoles($userId, $request)) {
			return new JSONMessage(false, __('grid.user.cannotAdminister'));
		}

		$context = $request->getContext();
		$form = new CrossJournalUserRoleForm(self::$_plugin, $userId, (int) $context->getId());
		$form->initData();

		return new JSONMessage(true, $form->display($request));
	}

	/**
	 * Save context-scoped role assignments for a cross-journal user.
	 *
	 * @param array $args
	 * @param PKPRequest $request
	 * @return JSONMessage
	 */
	public function updateCrossJournalRoles($args, $request) {
		$userId = (int) $request->getUserVar('userId');
		if (!$this->_canManageContextRoles($userId, $request)) {
			return new JSONMessage(false, __('grid.user.cannotAdminister'));
		}

		$context = $request->getContext();
		$form = new CrossJournalUserRoleForm(self::$_plugin, $userId, (int) $context->getId());
		$form->readInputData();

		if ($form->validate()) {
			$form->execute();

			$notificationManager = new NotificationManager();
			$currentUser = $request->getUser();
			$notificationManager->createTrivialNotification(
				$currentUser->getId(),
				NOTIFICATION_TYPE_SUCCESS,
				['contents' => __('plugins.generic.crossJournalRoleManager.notification.rolesUpdated')]
			);

			return DAO::getDataChangedEvent($userId);
		}

		return new JSONMessage(true, $form->display($request));
	}

	/**
	 * Verify whether the current user is permitted to manage context-scoped roles
	 * for the specified target user in the active journal.
	 *
	 * @param int $targetUserId
	 * @param PKPRequest $request
	 * @return boolean
	 */
	protected function _canManageContextRoles($targetUserId, $request) {
		$context = $request->getContext();
		$currentUser = $request->getUser();
		if (!$context || !$currentUser || $targetUserId <= 0) {
			return false;
		}

		$userDao = DAORegistry::getDAO('UserDAO'); /* @var $userDao UserDAO */
		if (!$userDao->getById($targetUserId)) {
			return false;
		}

		$roleDao = DAORegistry::getDAO('RoleDAO'); /* @var $roleDao RoleDAO */
		$isCurrentSiteAdmin = $roleDao->userHasRole(CONTEXT_SITE, $currentUser->getId(), ROLE_ID_SITE_ADMIN);

		// Protect Site Administrator accounts from being modified by non-Site Admins.
		if (!$isCurrentSiteAdmin && $roleDao->userHasRole(CONTEXT_SITE, $targetUserId, ROLE_ID_SITE_ADMIN)) {
			return false;
		}

		return $isCurrentSiteAdmin || $roleDao->userHasRole($context->getId(), $currentUser->getId(), ROLE_ID_MANAGER);
	}
}

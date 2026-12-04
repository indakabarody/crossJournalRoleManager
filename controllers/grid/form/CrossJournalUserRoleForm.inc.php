<?php

/**
 * @file plugins/generic/crossJournalRoleManager/controllers/grid/form/CrossJournalUserRoleForm.inc.php
 *
 * Copyright (c) 2026 Indaka Barody
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class CrossJournalUserRoleForm
 * @ingroup plugins_generic_crossJournalRoleManager
 *
 * @brief Form for assigning and updating context-scoped roles for a user
 *  without modifying global user profile data or roles in other journals.
 */

import('lib.pkp.classes.form.Form');

class CrossJournalUserRoleForm extends Form {

	/** @var int Target user ID */
	protected $_userId;

	/** @var int Active journal/context ID */
	protected $_contextId;

	/**
	 * Constructor.
	 *
	 * @param CrossJournalRoleManagerPlugin $plugin
	 * @param int $userId
	 * @param int $contextId
	 */
	public function __construct($plugin, $userId, $contextId) {
		parent::__construct($plugin->getTemplateResource('assignRolesForm.tpl'));

		$this->_userId = (int) $userId;
		$this->_contextId = (int) $contextId;

		$this->addCheck(new FormValidatorPost($this));
		$this->addCheck(new FormValidatorCSRF($this));
	}

	/**
	 * @copydoc Form::initData()
	 */
	public function initData() {
		$userGroupDao = DAORegistry::getDAO('UserGroupDAO'); /* @var $userGroupDao UserGroupDAO */
		$userGroups = $userGroupDao->getByUserId($this->_userId, $this->_contextId);

		$userGroupIds = [];
		while ($userGroup = $userGroups->next()) {
			$userGroupIds[] = (int) $userGroup->getId();
		}

		$this->setData('userGroupIds', $userGroupIds);
		parent::initData();
	}

	/**
	 * @copydoc Form::readInputData()
	 */
	public function readInputData() {
		$this->readUserVars(['userGroupIds']);
		parent::readInputData();
	}

	/**
	 * @copydoc Form::display()
	 */
	public function display($request = null, $template = null) {
		$userDao = DAORegistry::getDAO('UserDAO'); /* @var $userDao UserDAO */
		$user = $userDao->getById($this->_userId);

		$userGroupDao = DAORegistry::getDAO('UserGroupDAO'); /* @var $userGroupDao UserGroupDAO */
		$userGroups = $userGroupDao->getByContextId($this->_contextId);

		$allUserGroups = [];
		while ($userGroup = $userGroups->next()) {
			$allUserGroups[(int) $userGroup->getId()] = $userGroup->getLocalizedName();
		}

		$assignedUserGroups = $this->getData('userGroupIds');
		if (!is_array($assignedUserGroups)) {
			$assignedUserGroups = [];
		}

		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign([
			'userId' => $this->_userId,
			'userFullName' => $user ? $user->getFullName() : '',
			'username' => $user ? $user->getUsername() : '',
			'allUserGroups' => $allUserGroups,
			'assignedUserGroups' => array_map('intval', $assignedUserGroups),
		]);

		return $this->fetch($request, $template);
	}

	/**
	 * @copydoc Form::execute()
	 */
	public function execute(...$functionArgs) {
		import('lib.pkp.classes.security.UserGroupAssignmentDAO');
		$userGroupAssignmentDao = DAORegistry::getDAO('UserGroupAssignmentDAO'); /* @var $userGroupAssignmentDao UserGroupAssignmentDAO */
		$userGroupDao = DAORegistry::getDAO('UserGroupDAO'); /* @var $userGroupDao UserGroupDAO */

		// Remove only role assignments belonging to the current journal context.
		$userGroupAssignmentDao->deleteAssignmentsByContextId($this->_contextId, $this->_userId);

		$selectedUserGroupIds = $this->getData('userGroupIds');
		if (is_array($selectedUserGroupIds) && !empty($selectedUserGroupIds)) {
			$contextUserGroupIds = array_map(
				'intval',
				array_keys($userGroupDao->getByContextId($this->_contextId)->toAssociativeArray())
			);

			foreach ($selectedUserGroupIds as $groupId) {
				$groupId = (int) $groupId;
				if (in_array($groupId, $contextUserGroupIds, true)) {
					$userGroupDao->assignUserToGroup($this->_userId, $groupId);
				}
			}
		}

		parent::execute(...$functionArgs);
	}
}

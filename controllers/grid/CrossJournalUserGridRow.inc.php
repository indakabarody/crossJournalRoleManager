<?php

/**
 * @file plugins/generic/crossJournalRoleManager/controllers/grid/CrossJournalUserGridRow.inc.php
 *
 * Copyright (c) 2026 Indaka Barody
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * @class CrossJournalUserGridRow
 * @ingroup plugins_generic_crossJournalRoleManager
 *
 * @brief Extended UserGridRow that exposes a dedicated context-scoped
 *  "Assign Roles" action for users enrolled in multiple journals.
 */

import('lib.pkp.controllers.grid.settings.user.UserGridRow');
import('lib.pkp.classes.linkAction.request.AjaxModal');

class CrossJournalUserGridRow extends UserGridRow {

	/**
	 * @copydoc UserGridRow::initialize()
	 */
	public function initialize($request, $template = null) {
		parent::initialize($request, $template);

		$rowId = $this->getId();
		if (empty($rowId) || !is_numeric($rowId) || $this->getOldUserId()) {
			return;
		}

		$currentUser = $request->getUser();
		$targetUserId = (int) $rowId;
		if (!$currentUser || Validation::canAdminister($targetUserId, $currentUser->getId())) {
			return;
		}

		$roleDao = DAORegistry::getDAO('RoleDAO'); /* @var $roleDao RoleDAO */
		if ($roleDao->userHasRole(CONTEXT_SITE, $targetUserId, ROLE_ID_SITE_ADMIN)) {
			return;
		}

		$router = $request->getRouter();
		$actionArgs = array_merge(
			[
				'gridId' => $this->getGridId(),
				'rowId' => $rowId,
			],
			$this->getRequestArgs()
		);

		$this->addAction(
			new LinkAction(
				'assignRoles',
				new AjaxModal(
					$router->url($request, null, null, 'assignRoles', null, $actionArgs),
					__('plugins.generic.crossJournalRoleManager.action.assignRoles'),
					'modal_edit',
					true
				),
				__('plugins.generic.crossJournalRoleManager.action.assignRoles'),
				'edit'
			)
		);
	}
}

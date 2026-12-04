{**
 * plugins/generic/crossJournalRoleManager/templates/assignRolesForm.tpl
 *
 * Copyright (c) 2026 Indaka Barody
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * Form for managing context-scoped roles for a cross-journal user.
 *}
<script type="text/javascript">
	$(function() {ldelim}
		// Attach the form handler.
		$('#crossJournalUserRoleForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>
<form class="pkp_form" id="crossJournalUserRoleForm" method="post" action="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.user.UserGridHandler" op="updateCrossJournalRoles"}">
	{csrf}

	{include file="controllers/notification/inPlaceNotification.tpl" notificationId="crossJournalUserRoleFormNotification"}

	<h3>{translate key="plugins.generic.crossJournalRoleManager.form.title" userFullName=$userFullName|escape} ({$username|escape})</h3>

	<p class="pkp_help">
		{translate key="plugins.generic.crossJournalRoleManager.form.notice"}
	</p>

	<input type="hidden" id="userId" name="userId" value="{$userId|escape}" />

	{fbvFormSection}
		{fbvFormSection list=true title="plugins.generic.crossJournalRoleManager.form.userRoles" description="plugins.generic.crossJournalRoleManager.form.userRolesDescription"}
			{foreach from=$allUserGroups item="userGroup" key="id"}
				{fbvElement type="checkbox" id="userGroupIds[]" value=$id checked=in_array($id, $assignedUserGroups) label=$userGroup|escape translate=false}
			{/foreach}
		{/fbvFormSection}
	{/fbvFormSection}

	{fbvFormButtons submitText="common.save"}
</form>

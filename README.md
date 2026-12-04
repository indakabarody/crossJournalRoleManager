# Cross-Journal Role Manager Plugin for OJS 3.3

**Author:** Indaka Barody  
**Copyright:** (c) 2026 Indaka Barody  
**License:** GNU General Public License v3.0  
**Compatibility:** Open Journal Systems (OJS) 3.3.x (PHP 7.4 – 8.2)

## Overview
In multi-journal Open Journal Systems (OJS) 3.3 installations, `Validation::canAdminister()` prevents Journal Managers from editing or assigning roles to any user who is also enrolled in another journal on the same site. While this protects global user profiles from unauthorized changes across journals, it also prevents Journal Managers from assigning editorial, reviewer, or author roles within their own journal to shared institutional users.

This plugin resolves the workflow bottleneck safely without modifying core OJS files or compromising multi-journal isolation.

## How It Works
- Intercepts `grid.settings.user.UserGridHandler` via the `LoadComponentHandler` hook.
- For users who only belong to the current journal (or when logged in as Site Administrator), standard OJS behavior is preserved untouched.
- For users enrolled in other journals (excluding Site Administrators):
  - Adds a dedicated **Assign Roles** action in the **Users & Roles → Users** grid row.
  - Redirects the **Edit** action to a context-scoped role assignment modal (`CrossJournalUserRoleForm`).
  - Strictly restricts updates to `user_user_groups` within the active journal context (`context_id`), leaving global profile details, passwords, account status, and roles in other journals completely untouched.

## Security Model
- **Site Administrator protection:** Journal Managers cannot manage or alter Site Administrator accounts.
- **Context isolation:** Incoming `userGroupIds` are validated against the active journal's `user_groups` list; foreign journal group IDs are strictly ignored.
- **Global profile protection:** Global fields (username, email, password, disabled status, and roles in other journals) cannot be modified by Journal Managers of another journal.
- **CSRF & POST enforcement:** Protected by `FormValidatorPost` and `FormValidatorCSRF`.

## Installation
1. Copy the `crossJournalRoleManager` folder into `plugins/generic/` of your OJS 3.3 installation.
2. Ensure proper web server ownership (e.g., `chown -R www-data:www-data plugins/generic/crossJournalRoleManager`).
3. Register the plugin via OJS upgrade/install tool or enable it in **Settings → Website → Plugins → Generic Plugins → Cross-Journal Role Manager**.

## Usage
1. Navigate to **Users & Roles → Users** in your journal dashboard.
2. Click **Search**, check **Include users with no roles in this journal**, and search for the existing user by name, username, or email.
3. Expand the user row and click **Assign Roles** (or **Edit User**).
4. Select the desired roles for your journal and click **Save**.

## Localization
Includes complete translations in both `.po` and `.xml` formats for:
- English (`en_US`)
- Indonesian (`id_ID`)

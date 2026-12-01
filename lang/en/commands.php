<?php

declare(strict_types=1);

return [

    'common' => [
        'ask_email' => 'E-Mail',
        'not_found' => 'No user with the email address ":email" found.',
        'user_found' => 'User found: :name (:email)',
        'trashed_user_found' => 'Soft-deleted user found: :name (:email), deleted at :deleted_at',
        'aborted' => 'Aborted.',
    ],

    'create_user' => [
        'title' => 'Create new user',
        'ask_name' => 'Name',
        'ask_email_confirm' => 'Confirm email',
        'ask_password' => 'Password',
        'ask_password_confirm' => 'Confirm password',
        'ask_role' => 'Role',
        'no_roles' => 'No roles found. Please create a role first using role:create.',
        'success' => 'User ":name" (:email) was successfully created.',
    ],

    'delete_user' => [
        'title' => 'Delete user',
        'confirm_delete' => 'Do you really want to delete this user?',
        'success' => 'User ":name" (:email) was successfully deleted.',
    ],

    'restore_user' => [
        'title' => 'Restore soft-deleted user',
        'not_trashed' => 'User ":email" is not soft-deleted.',
        'confirm_restore' => 'Do you really want to restore this user?',
        'hint' => 'Note: Passkeys were removed and sessions ended on deletion;'
            . ' neither will be restored. The user must log in again and re-register'
            . ' their passkeys if applicable.',
        'permissions_hint' => 'Warning: Roles and direct permissions (e.g. activity-log.view)'
            . ' were not removed on deletion and apply again immediately after restoring.',
        'password_hint' => 'Note: The password was discarded on deletion, and a disabled password'
            . ' login was reopened. Logging in requires the password reset link or'
            . ' user:reset-password.',
        'success' => 'User ":name" (:email) was successfully restored.',
    ],

    'force_delete_user' => [
        'title' => 'Permanently delete soft-deleted user',
        'not_trashed' => 'User ":email" must be soft-deleted via user:delete first'
            . ' before it can be permanently deleted.',
        'warning' => 'Warning: This action is GDPR-compliant and irreversible.'
            . ' The user and all personal activity log entries will be deleted.',
        'confirm_force_delete' => 'Do you really want to permanently delete this user?',
        'success' => 'User ":email" was permanently deleted.',
    ],

    'list_users' => [
        'no_users' => 'No users found.',
        'header_name' => 'Name',
        'header_email' => 'E-Mail',
        'header_role' => 'Roles',
        'header_verified' => 'Verified',
        'header_approved' => 'Approved',
        'header_created_at' => 'Created at',
        'header_deleted_at' => 'Deleted at',
        'total' => 'Total: :count users',
    ],

    'create_role' => [
        'title' => 'Create new role',
        'ask_name' => 'Role name',
        'success' => 'Role ":name" was successfully created.',
    ],

    'delete_role' => [
        'title' => 'Delete role',
        'ask_name' => 'Role name',
        'role_found' => 'Role found: :name (:users_count users assigned)',
        'confirm_delete' => 'Do you really want to delete this role?',
        'has_sole_users' => 'Role ":name" cannot be deleted because :count users have only this role assigned.',
        'success' => 'Role ":name" was successfully deleted.',
    ],

    'list_roles' => [
        'no_roles' => 'No roles found.',
        'header_name' => 'Name',
        'header_users_count' => 'Users',
        'header_created_at' => 'Created at',
        'total' => 'Total: :count roles',
    ],

    'assign_role' => [
        'title' => 'Assign role',
        'ask_role' => 'Role',
        'no_roles' => 'No roles found. Please create a role first using role:create.',
        'already_assigned' => 'User ":name" (:email) already has the role ":role".',
        'success' => 'User ":name" (:email) was successfully assigned the role ":role".',
    ],

    'revoke_role' => [
        'title' => 'Revoke role',
        'ask_role' => 'Role',
        'no_roles' => 'User ":name" (:email) has no roles.',
        'last_role' => 'User ":name" (:email) only has the role ":role". The last role stays;'
            . ' to replace it, first assign the new role with role:assign.',
        'not_assigned' => 'User ":name" (:email) no longer has the role ":role".',
        'success' => 'The role ":role" was successfully revoked from user ":name" (:email).',
    ],

    'activity_log_grant' => [
        'title' => 'Grant activity log access',
        'already_granted' => 'User ":name" (:email) can already view the activity log.',
        'success' => 'User ":name" (:email) can now view the activity log.',
    ],

    'activity_log_revoke' => [
        'title' => 'Revoke activity log access',
        'not_granted' => 'User ":name" (:email) does not have activity log access.',
        'success' => 'Activity log access for user ":name" (:email) was revoked.',
    ],

    'approve_user' => [
        'title' => 'Approve user',
        'already_approved' => 'User ":name" (:email) is already approved.',
        'success' => 'User ":name" (:email) was successfully approved.',
    ],

    'verify_user' => [
        'title' => 'Verify user',
        'already_verified' => 'User ":name" (:email) is already verified.',
        'success' => 'User ":name" (:email) was successfully verified.',
    ],

    'enable_two_factor' => [
        'title' => 'Enable two-factor authentication',
        'already_enabled' => 'User ":name" (:email) already has two-factor authentication enabled.',
        'secret_label' => 'TOTP secret:',
        'qr_code_label' => 'QR code (for setting up in an authenticator app):',
        'ask_code' => 'Please enter the 6-digit code from your authenticator app',
        'invalid_code' => 'Invalid code. Two-factor authentication was not enabled.',
        'success' => 'Two-factor authentication for user ":name" (:email) was successfully enabled.',
        'recovery_codes_label' => 'Recovery codes:',
    ],

    'disable_two_factor' => [
        'title' => 'Disable two-factor authentication',
        'not_enabled' => 'User ":name" (:email) does not have two-factor authentication enabled.',
        'confirm_disable' => 'Do you really want to disable two-factor authentication?',
        'success' => 'Two-factor authentication for user ":name" (:email) was successfully disabled.',
    ],

    'reset_password' => [
        'title' => 'Reset user password',
        'ask_password' => 'New password',
        'ask_password_confirm' => 'Confirm new password',
        'success' => 'Password for user ":name" (:email) was successfully reset.',
        'confirm_reenable_password_login' => 'Signing in by password is turned off for this account.'
            . ' Should it be turned back on?',
        'password_login_reenabled' => 'Note: signing in by password was turned off for this account'
            . ' and applies again now.',
        'password_login_kept_disabled' => 'Note: signing in by password stays turned off for this account.'
            . ' The new password will not apply until it is turned back on.',
    ],

    'cleanup_pending_email_changes' => [
        'none' => 'No expired email change requests to clean up.',
        'success' => 'Cleaned up :count expired email change request(s).',
    ],

];

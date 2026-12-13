<?php

declare(strict_types=1);

return [

    // Navigation
    'dashboard' => 'Dashboard',
    'login' => 'Log in',
    'log_in' => 'Log in',
    'log_out' => 'Log Out',
    'register' => 'Register',
    'manage_account' => 'Manage Account',
    'manage_team' => 'Manage Team',
    'team_settings' => 'Team Settings',
    'create_new_team' => 'Create New Team',
    'switch_teams' => 'Switch Teams',
    'profile' => 'Profile',

    // Welcome page
    'welcome_title' => 'Welcome to :name',
    'welcome_subtitle' => 'This web application is designed for the central management of your association.'
        . ' Members, contributions, and other internal data can be recorded and maintained here in a clear'
        . ' and organized manner.',
    'to_dashboard' => 'Go to Dashboard',

    // Language switcher
    'language' => 'Language',
    'lang_de' => 'Deutsch',
    'lang_en' => 'English',

    // Common
    'email' => 'Email',
    'password' => 'Password',
    'name' => 'Name',
    'save' => 'Save',
    'saved' => 'Saved.',
    'cancel' => 'Cancel',
    'close' => 'Close',
    'confirm' => 'Confirm',
    'delete' => 'Delete',
    'enable' => 'Enable',
    'disable' => 'Disable',
    'unknown' => 'Unknown',
    'done' => 'Done.',
    'whoops' => 'Whoops! Something went wrong.',

    // Auth - Login
    'remember_me' => 'Remember me',
    'forgot_password' => 'Forgot your password?',
    'forgot_password_description' => 'Forgot your password? No problem. Just let us know your email address'
        . ' and we will email you a password reset link that will allow you to choose a new one.',
    'email_password_reset_link' => 'Email Password Reset Link',
    'save_password' => 'Save Password',
    'confirm_password' => 'Confirm Password',
    'already_registered' => 'Already registered?',

    // Auth - Two Factor
    'two_factor_auth' => 'Two Factor Authentication',
    'two_factor_description' => 'Add additional security to your account using two factor authentication.',
    'two_factor_finish_enabling' => 'Finish enabling two factor authentication.',
    'two_factor_enabled' => 'You have enabled two factor authentication.',
    'two_factor_not_enabled' => 'You have not enabled two factor authentication.',
    'two_factor_prompt' => 'When two factor authentication is enabled, you will be prompted for a secure,'
        . ' random token during authentication. You may retrieve this token from your phone\'s'
        . ' Google Authenticator application.',
    'two_factor_scan_qr_finish' => 'To finish enabling two factor authentication, scan the following QR code'
        . ' using your phone\'s authenticator application or enter the setup key and provide the generated OTP code.',
    'two_factor_scan_qr_enabled' => 'Two factor authentication is now enabled. Scan the following QR code'
        . ' using your phone\'s authenticator application or enter the setup key.',
    'setup_key' => 'Setup Key',
    'two_factor_recovery_store' => 'Store these recovery codes in a secure password manager. They can be used'
        . ' to recover access to your account if your two factor authentication device is lost.',
    'code' => 'Code',
    'recovery_code' => 'Recovery Code',
    'use_recovery_code' => 'Use a recovery code',
    'use_auth_code' => 'Use an authentication code',
    'regenerate_recovery_codes' => 'Regenerate Recovery Codes',
    'show_recovery_codes' => 'Show Recovery Codes',
    'two_factor_confirm_code' => 'Please confirm access to your account by entering the authentication code'
        . ' provided by your authenticator application.',
    'two_factor_confirm_recovery' => 'Please confirm access to your account by entering one of your emergency'
        . ' recovery codes.',

    // Auth - Confirm Password
    'confirm_password_title' => 'Confirm Password',
    'confirm_identity_title' => 'Confirm identity',
    'confirm_password_security' => 'For your security, please confirm your password to continue.',
    'secure_area' => 'This is a secure area of the application. Please confirm your password before continuing.',
    'password_confirmation_unavailable' => 'Password login is turned off for this account and no passkey is'
        . ' registered. Confirmation is not possible here — please contact an administrator.',

    // Auth - Email Verification
    'verify_email_description' => 'Before continuing, please verify your email address via a link we send you by'
        . ' email. If you haven\'t received one or it has expired, request a new one below.',
    'verification_link_sent_profile' => 'A new verification link has been sent to the email address you provided'
        . ' in your profile settings.',
    'resend_verification_email' => 'Send Verification Email',
    'edit_profile' => 'Edit Profile',
    'email_already_verified_message' => 'Your email address was already verified.',
    'email_verified_message' => 'Your email address has been verified.',
    'password_set_pending_approval_message' => 'Your password has been saved. We will notify you once an'
        . ' administrator has approved your account.',
    'login_pending_approval_message' => 'Your account is still awaiting approval. We will notify you once an'
        . ' administrator has approved it.',

    // Auth - Registration Pending
    'registration_pending_title' => 'Account awaiting approval',
    'registration_pending_message' => 'Thank you for registering. An administrator is reviewing your account and'
        . ' will approve it shortly. You will be notified as soon as you can sign in.',

    // Auth - Registration
    'registration_submitted' => 'Thank you! We have sent you an email with the next steps.'
        . ' If it does not arrive, use "Forgot your password?" to request a link.',
    'agree_terms' => 'I agree to the :terms_of_service and :privacy_policy',
    'terms_of_service' => 'Terms of Service',
    'privacy_policy' => 'Privacy Policy',

    // Profile Information
    'profile_information' => 'Profile Information',
    'profile_information_description' => 'Update your account\'s profile information and email address.',
    'photo' => 'Photo',
    'select_new_photo' => 'Select A New Photo',
    'remove_photo' => 'Remove Photo',
    'profile_photo_max_size' => 'Maximum file size: :size',
    'profile_photo_limited_by_server' => '(limited by server configuration)',
    'profile_photo_upload_failed' => 'The photo could not be uploaded — '
        . 'it likely exceeds the allowed limit of :size.',

    // Profile photo optimizer: exception messages for unexpected GD/IO failures.
    // Only surfaced via the 500 error path (logs, debug output).
    'profile_photo_optimizer_read_failed' => 'The uploaded profile photo could not be read.',
    'profile_photo_optimizer_not_an_image' => 'The uploaded profile photo could not be parsed as an image.',
    'profile_photo_optimizer_too_many_pixels' => 'The profile photo has too many pixels'
        . ' (maximum of :max_megapixels megapixels).',
    'profile_photo_optimizer_rotation_failed' => 'The profile photo could not be rotated into the correct orientation.',
    'profile_photo_optimizer_thumbnail_buffer_failed' => 'Could not allocate an image buffer for the profile photo'
        . ' thumbnail.',
    'profile_photo_optimizer_temp_file_failed' => 'Could not create a temporary file for the optimized profile photo.',
    'profile_photo_optimizer_encode_failed' => 'The profile photo could not be encoded as AVIF.',

    'role' => 'Role|Roles',
    'email_unverified' => 'Your email address is unverified.',
    'resend_verification' => 'Click here to re-send the verification email.',
    'verification_link_sent_email' => 'A new verification link has been sent to your email address.',

    // Update Password
    'update_password' => 'Update Password',
    'update_password_description' => 'Ensure your account is using a long, random password to stay secure.',
    'current_password' => 'Current Password',
    'new_password' => 'New Password',

    // Browser Sessions
    'browser_sessions' => 'Browser Sessions',
    'browser_sessions_description' => 'Manage and log out your active sessions on other browsers and devices.',
    'browser_sessions_info' => 'If necessary, you may log out of all of your other browser sessions across all'
        . ' of your devices. Some of your recent sessions are listed below; however, this list may not be exhaustive.'
        . ' If you feel your account has been compromised, you should also update your password.',
    'this_device' => 'This device',
    'last_active' => 'Last active',
    'logout_other_sessions' => 'Log Out Other Browser Sessions',
    'logout_other_sessions_confirm' => 'Do you really want to log out of your other browser sessions across all of'
        . ' your devices?',

    // My Data
    'my_data' => 'My Data',
    'my_data_description' => 'Download all data stored about you.',
    'my_data_info' => 'You will receive a ZIP file with an overview to read in your browser, the same data in a'
        . ' machine-readable format and, if available, your profile photo. For your security, an email is sent to'
        . ' you after each download.',
    'my_data_download' => 'Download Data',

    // Delete Account
    'delete_account' => 'Delete Account',
    'delete_account_description' => 'Permanently delete your account.',
    'delete_account_info' => 'Once your account is deleted, all of its resources and data will be permanently deleted.'
        . ' Before deleting your account, please download any data or information that you wish to retain.',
    'delete_account_confirm' => 'Are you sure you want to delete your account? Once your account is deleted,'
        . ' all of its resources and data will be permanently deleted.',

    // Team Invitation Email
    'team_invitation' => 'You have been invited to join the :team team!',
    'team_invitation_no_account' => 'If you do not have an account, you may create one by clicking the button below.'
        . ' After creating an account, you may click the invitation acceptance button in this email to accept the'
        . ' team invitation:',
    'create_account' => 'Create Account',
    'team_invitation_has_account' => 'If you already have an account, you may accept this invitation by clicking'
        . ' the button below:',
    'team_invitation_accept' => 'You may accept this invitation by clicking the button below:',
    'accept_invitation' => 'Accept Invitation',
    'team_invitation_discard' => 'If you did not expect to receive an invitation to this team, you may discard'
        . ' this email.',

    // Passkeys
    'passkeys' => 'Passkeys',
    'passkeys_description' => 'Manage your passkeys for passwordless sign-in.'
        . ' Passkeys are more secure than passwords and much easier to use.',
    'passkeys_empty' => 'You have not registered any passkeys yet.',
    'passkey_second_hint' => 'You have only one passkey. It is best to set up a second one,'
        . ' for example on a security key or in another password manager,'
        . ' so you can still get into your account if the first one is lost.',
    'add_passkey' => 'Add Passkey',
    'passkey_name' => 'Passkey Name',
    'passkey_name_placeholder' => 'e.g. iPhone, MacBook, YubiKey',
    'passkey_default_name' => 'My Passkey',
    'passkey_added' => 'Passkey added successfully.',
    'passkey_deleted' => 'Passkey deleted.',
    'passkey_delete_confirm' => 'Are you sure you want to delete this passkey?',
    'passkey_delete_last_blocked' => 'This is your last passkey.'
        . ' With password login turned off, nobody could get into the account.',
    'password_login_title' => 'Password login',
    'password_login_description' => 'Controls whether this account may still sign in with email address and password.',
    'password_login_state_on' => 'Signing in with a password is possible.',
    'password_login_state_off' => 'Signing in is only possible with a passkey.',
    'password_login_disable' => 'Turn off password login',
    'password_login_enable' => 'Allow password login again',
    'password_login_needs_passkey' => 'Register a passkey first — otherwise no way into the account is left.',
    'password_login_disabled_flash' => 'Password login is turned off.',
    'password_login_enabled_flash' => 'Password login is allowed again.',
    'password_change_passkey_hint' => 'Confirm the change with your passkey.'
        . ' Your previous password no longer counts for this account.',
    'password_login_disabled_hint' => 'From then on you confirm changes on this page with your passkey'
        . ' instead of your password, and the reset link is no longer sent.'
        . ' Anyone who loses their last passkey needs help from an administrator.',
    'password_login_enable_warning' => 'Your password from before the switch-off is discarded in the process,'
        . ' and your other devices are signed out.'
        . ' To sign in with a password again afterwards, set a new one under "Update Password" above first'
        . ' — otherwise only "Forgot your password?" on the login page remains, after you have signed out.',
    'passkey_rename' => 'Rename',
    'passkey_renamed' => 'Passkey renamed.',
    'passkey_registered_at' => 'Registered on',
    'passkey_last_used' => 'Last used',
    'passkey_never_used' => 'Never used',
    'sign_in_with_passkey' => 'Sign in with Passkey',
    'passkey_auth_error' => 'Passkey authentication failed. Please try again.',
    'passkey_session_expired' => 'Authentication session expired. Please try again.',
    'passkey_registration_session_expired' => 'Registration session expired. Please try again.',
    'passkey_empty_request' => 'Empty request body.',
    'passkey_authentication_failed' => 'Authentication failed.',
    'passkey_registration_failed' => 'Passkey registration failed.',
    'passkey_registration_server_error' => 'The passkey could not be saved. Please try again later.',
    'passkey_confirmation_failed' => 'Confirming with your passkey failed. Please try again.',
    'passkey_confirmation_server_error' => 'The confirmation could not be completed. Please try again later.',
    'passkey_confirmation_no_passkey' => 'No passkey is registered for this account.',
    'confirm_with_passkey' => 'Confirm with passkey',
    'confirm_password_or_passkey_security' => 'For your security, please prove again that it is you in order'
        . ' to continue.',
    'passkey_registration_aborted' => 'The passkey was not created. The process may have been cancelled'
        . ' — or, if you are using a security key, it may be out of space.',
    'passkey_confirmation_expired' => 'Your password confirmation has expired. Please confirm your password'
        . ' again.',
    'passkey_too_many_attempts' => 'Too many attempts. Please wait a moment and try again.',
    'passkey_page_expired' => 'Your session has expired. Please reload the page.',
    'passkey_login_expired' => 'Your login has expired. Please log in again.',
    'unsupported_media_type' => 'Unsupported Media Type.',
    'request_payload_too_large' => 'Request payload too large.',

    // Welcome Component (Jetstream Dashboard)
    'welcome_jetstream' => 'Welcome to your Jetstream application!',
    'welcome_jetstream_description' => 'Laravel Jetstream provides a beautiful, robust starting point for your'
        . ' next Laravel application. Laravel is designed to help you build your application using a development'
        . ' environment that is simple, powerful, and enjoyable. We believe you should love expressing your'
        . ' creativity through programming, so we have spent time carefully crafting the Laravel ecosystem to be a'
        . ' breath of fresh air. We hope you love it.',
    'documentation' => 'Documentation',
    'documentation_description' => 'Laravel has wonderful documentation covering every aspect of the framework.'
        . ' Whether you\'re new to the framework or have previous experience, we recommend reading all of the'
        . ' documentation from beginning to end.',
    'explore_documentation' => 'Explore the documentation',
    'laracasts' => 'Laracasts',
    'laracasts_description' => 'Laracasts offers thousands of video tutorials on Laravel, PHP, and JavaScript'
        . ' development. Check them out, see for yourself, and massively level up your development skills in'
        . ' the process.',
    'start_watching_laracasts' => 'Start watching Laracasts',
    'tailwind' => 'Tailwind',
    'tailwind_description' => 'Laravel Jetstream is built with Tailwind, an amazing utility first CSS framework'
        . ' that doesn\'t get in your way. You\'ll be amazed how easily you can build and maintain fresh, modern'
        . ' designs with this wonderful framework at your fingertips.',
    'authentication' => 'Authentication',
    'authentication_description' => 'Authentication and registration views are included with Laravel Jetstream,'
        . ' as well as support for user email verification and resetting forgotten passwords. So, you\'re free to'
        . ' get started with what matters most: building your application.',

    // Activity log (admin)
    'activity_log' => 'Activity log',
    'activity_log_empty' => 'No entries in the activity log yet.',
    'activity_log_when' => 'When',
    'activity_log_log_name' => 'Category',
    'activity_log_event' => 'Event',
    'activity_log_causer' => 'Triggered by',
    'activity_log_subject' => 'Subject',
    'activity_log_description' => 'Description',
    'activity_log_properties' => 'Details',
    'activity_log_properties_show' => 'Show details',
    'activity_log_properties_modal_title' => 'Activity details',
    'activity_log_properties_modal_close' => 'Close',
    'activity_log_deleted_record' => ':type (deleted)',
    'activity_log_filter_toggle' => 'Filters',
    'activity_log_filter_date_from' => 'From',
    'activity_log_filter_date_to' => 'To',
    'activity_log_filter_all' => 'All',
    'activity_log_filter_reset' => 'Reset filters',
    'activity_log_filter_date_invalid' => 'Please enter a valid date (YYYY-MM-DD).',
    'activity_log_filter_date_range' => 'The To date must not be earlier than the From date.',
    'activity_log_no_matches' => 'No entries match the current filters.',

    // User management (admin)
    'users' => 'Users',
    'users_name' => 'Name',
    'users_email' => 'Email',
    'users_roles' => 'Roles',
    'users_verified' => 'Email verified',
    'users_approved' => 'Approved',
    'users_created_at' => 'Created',
    'users_yes' => 'Yes',
    'users_no' => 'No',
    'users_filter_pending' => 'Only accounts awaiting approval',
    'users_none_pending' => 'No account is awaiting approval.',
    'users_actions' => 'Actions',
    'users_approve' => 'Approve',
    'users_approve_success' => 'The account of :name is now approved.',
    'users_already_approved' => 'The account of :name was already approved.',
    'users_change_roles' => 'Change roles',
    'users_roles_of' => 'Roles of :name',
    'users_role_assign' => 'Assign',
    'users_role_revoke' => 'Revoke',
    'users_role_assigned' => 'The account of :name now has the role :role.',
    'users_role_already_assigned' => 'The account of :name already had the role :role.',
    'users_role_revoked' => 'The role :role has been revoked from the account of :name.',
    'users_role_not_assigned' => 'The account of :name no longer had the role :role.',
    'users_role_last' => 'The role :role stays because it is the last one of the account of :name.'
        . ' To replace it, assign the new role first.',
    'users_delete' => 'Delete',
    'users_delete_title' => 'Delete the account of :name',
    'users_delete_confirm' => 'The account disappears from the list and is signed out. Its passkeys and password'
        . ' are removed. It can only be restored from the console.',
    'users_deleted' => 'The account of :name has been deleted.',
    'users_confirmation_expired' => 'Your confirmation has expired, nothing was changed. Please confirm your'
        . ' identity again on your next attempt.',

    // Club details (admin)
    'club' => 'Club',
    'club_details' => 'Club details',
    'club_details_description' => 'Name and address of the club. The address may stay empty, otherwise it needs'
        . ' street, postal code and city.',
    'club_name' => 'Club name',
    'club_street' => 'Street and number',
    'club_postal_code' => 'Postal code',
    'club_city' => 'City',
    'club_outdated' => 'Someone changed the club details in the meantime. The form now shows the current details.'
        . ' Please enter your change again.',

    // Activity log: domain-specific event descriptions
    'activity_passkey_registered' => 'Passkey registered',
    'activity_passkey_renamed' => 'Passkey renamed',
    'activity_passkey_removed' => 'Passkey deleted',
    'activity_passkey_login_succeeded' => 'Passkey login succeeded',
    'activity_passkey_login_failed' => 'Passkey login failed',
    'activity_passkey_registration_failed' => 'Passkey registration failed',
    'activity_passkey_confirmation_succeeded' => 'Confirmation via passkey succeeded',
    'activity_passkey_confirmation_failed' => 'Confirmation via passkey failed',
    'activity_authorization_denied' => 'Authorization denied',
    'activity_activity_log_viewed' => 'Activity log viewed',
    'activity_personal_data_exported' => 'Personal data export created',
    'activity_password_login_succeeded' => 'Password login succeeded',
    'activity_remember_login_succeeded' => 'Login via "remember me"',
    'activity_logout' => 'Logout',
    'activity_login_failed' => 'Login failed',
    'activity_login_unapproved' => 'Login denied (account not approved)',
    'activity_login_password_disabled' => 'Login denied (password login turned off)',
    'activity_login_locked_out' => 'Login locked out (too many failed attempts)',
    'activity_password_updated' => 'Password changed',
    'activity_password_update_failed' => 'Password change failed',
    'activity_password_confirmation_failed' => 'Password confirmation failed',
    'activity_password_attempts_locked_out' => 'Logged out (too many password attempts)',
    'activity_password_login_disabled' => 'Password login turned off',
    'activity_password_login_enabled' => 'Password login turned back on',
    'activity_password_reset' => 'Password reset',
    'activity_password_reset_requested' => 'Password reset link requested',
    'activity_password_reset_failed' => 'Password reset denied',
    'activity_user_self_registered' => 'Account created via self-registration',
    'activity_registration_email_taken' => 'Registration with an email address already in use',
    'activity_user_created' => 'Account created',
    'activity_user_approved' => 'Account approved',
    'activity_user_renamed' => 'Name changed',
    'activity_user_deleted' => 'Account deleted (soft delete)',
    'activity_user_restored' => 'Account restored',
    'activity_email_verified' => 'Email address verified',
    'activity_email_verification_requested' => 'Verification email re-requested',
    'activity_email_change_requested' => 'Email change requested',
    'activity_email_changed' => 'Email address changed',
    'activity_email_change_cancelled' => 'Email change cancelled',
    'activity_email_change_confirmation_rejected' => 'Email change confirmation rejected',
    'activity_email_change_request_failed' => 'Email change failed',
    'activity_email_verification_failed' => 'Email verification failed',
    'activity_other_sessions_logged_out' => 'Other browser sessions logged out',
    'activity_other_devices_logged_out' => 'Other devices logged out',
    'activity_account_self_deleted' => 'Account self-deleted by user (anonymised)',
    'activity_account_admin_force_deleted' => 'Account permanently deleted by administrator (anonymised)',
    'activity_api_token_created' => 'API token created',
    'activity_api_token_revoked' => 'API token revoked',
    'activity_api_token_permissions_changed' => 'API token permissions changed',
    'activity_profile_photo_updated' => 'Profile photo updated',
    'activity_profile_photo_removed' => 'Profile photo removed',
    'activity_2fa_enabled' => 'Two-factor authentication enabled',
    'activity_2fa_confirmed' => 'Two-factor authentication confirmed',
    'activity_2fa_disabled' => 'Two-factor authentication disabled',
    'activity_2fa_setup_aborted' => 'Two-factor setup aborted',
    'activity_2fa_recovery_codes_regenerated' => 'Recovery codes regenerated',
    'activity_2fa_recovery_code_used' => 'Recovery code used',
    'activity_2fa_failed' => 'Two-factor code invalid',
    'activity_role_attached' => 'Role assigned',
    'activity_role_detached' => 'Role revoked',
    'activity_role_created' => 'Role created',
    'activity_role_deleted' => 'Role deleted',
    'activity_permission_attached' => 'Permission granted',
    'activity_permission_detached' => 'Permission revoked',
    'activity_club_updated' => 'Club details changed',

    // Morph types (display names for the morph map registered in AppServiceProvider)
    'morph_user' => 'User',
    'morph_passkey' => 'Passkey',
    'morph_role' => 'Role',
    'morph_club' => 'Club',

    // Greeting of the app's own emails
    'mail_greeting' => 'Hello :name,',
    'mail_greeting_without_name' => 'Hello,',

    // Closing of all emails, followed by the club name
    'mail_salutation' => 'Regards,',

    // Hint below the button of all emails, followed by the link
    'mail_action_hint' => 'If you\'re having trouble clicking the ":actionText" button, copy and paste the URL below'
        . ' into your web browser:',

    // Email change: mail texts
    'email_change_verify_subject' => 'Confirm your new email address',
    'email_change_verify_intro' => 'A change of the email address for your account to :email has been requested.'
        . ' Click the following button to confirm the new address — only then will it be applied.',
    'email_change_verify_action' => 'Confirm new email address',
    'email_change_verify_ttl' => 'For security reasons, this link expires after 60 minutes.',
    'email_change_verify_ignore' => 'If you did not request this change, simply ignore this email.'
        . ' An additional notice email with a cancel link has been sent to your previous address.',
    'email_change_requested_subject' => 'Security notice: email address change requested',
    'email_change_requested_intro' => 'A change of the email address for your account to :email has been requested.'
        . ' That address will receive a separate confirmation email.',
    'email_change_requested_warning' => 'If you did NOT initiate this change, cancel it immediately.'
        . ' Until the new address is confirmed, this current address remains valid for your login.',
    'email_change_requested_cancel_action' => 'Cancel change',
    'email_change_requested_ttl' => 'The request expires automatically after 60 minutes.',
    'email_change_requested_self_hint' => 'If you initiated the change yourself, no further action is required.',
    'email_change_target_taken_subject' => 'Your email address was entered for another account',
    'email_change_target_taken_intro' => 'Someone just requested to change the email address of another account to'
        . ' yours. It already belongs to your account, so the change will not be applied.',
    'email_change_target_taken_hint' => 'If you wanted to use your address for another account, please contact an'
        . ' administrator. Otherwise, you can ignore this email. Nothing about your account has changed.',

    // Passkey inventory: notice email to the account owner
    'passkey_added_subject' => 'Security notice: new passkey added to your account',
    'passkey_removed_subject' => 'Security notice: passkey removed from your account',
    'passkey_added_intro' => 'The passkey ":passkey" has just been added to your account.',
    'passkey_removed_intro' => 'The passkey ":passkey" has just been removed from your account.',
    'passkey_changed_warning' => 'If this was NOT you, review the passkeys in your profile immediately'
        . ' and change your password.',
    'passkey_changed_action' => 'Manage passkeys',
    'passkey_changed_self_hint' => 'If you made the change yourself, no further action is required.',

    // Personal data downloaded: notice email to the account owner
    'personal_data_exported_subject' => 'Security notice: your data was downloaded',
    'personal_data_exported_intro' => 'An export of all data the application has stored about you has just been'
        . ' downloaded from your account.',
    'personal_data_exported_warning' => 'If this was NOT you, someone else has access to your account. Log out all'
        . ' other browser sessions in your profile immediately and change your password.',
    'personal_data_exported_action' => 'Open profile',
    'personal_data_exported_self_hint' => 'If you downloaded the export yourself, no further action is required.',

    // Sign-up with a taken address: notice email to the account owner
    'account_exists_subject' => 'Sign-up attempt with your email address',
    'account_exists_intro' => 'Someone just tried to sign up with your email address. You already have an account,'
        . ' so no new one was created.',
    'account_exists_action' => 'Go to login',
    'account_exists_ignore' => 'If this wasn\'t you, you can ignore this email. Nothing about your account'
        . ' has changed.',

    // Approval by an administrator
    'account_approved_subject' => 'Your account has been approved',
    'account_approved_intro' => 'An administrator has approved your account. You can sign in now.',
    'account_approved_action' => 'Go to login',
    'account_approved_password_hint' => 'If you have not set a password yet, use "Forgot your password?" on the'
        . ' login page to request a link.',
    'account_approved_ignore' => 'If you did not sign up, you can ignore this email.',

    // Registration awaiting approval: notice to everyone who may approve
    'registration_pending_subject' => 'A registration is awaiting approval',
    'registration_pending_intro' => 'Someone has signed up and confirmed their email address. The account is now'
        . ' awaiting approval.',
    'registration_pending_action' => 'View pending accounts',
    'registration_pending_reason' => 'You are receiving this email because you can approve accounts.',

    // Inbox: one text per `NotificationType`
    'notification_registration_awaiting_approval' => 'A registration is awaiting approval.',

    // Inbox: bell and dropdown in the navigation
    'notifications_title' => 'Notifications',
    'notifications_bell_label' => '{0} Notifications|{1} Notifications, 1 unread|[2,*] Notifications, :count unread',
    'notifications_mark_all_read' => 'Mark all as read',
    'notifications_unread' => 'Unread',
    'notifications_empty' => 'No notifications.',

    // Personal data export: title, purpose, origin, retention and field names per `PersonalDataSection`
    'personal_data_account_title' => 'Account',
    'personal_data_account_purpose' => 'So that you can sign in and use the application. Your roles and'
        . ' individually granted permissions determine what you may do. The security details protect your account'
        . ' against access by others.',
    'personal_data_account_origin' => 'You provided your name and email address when registering or in your'
        . ' profile, or the operator entered them when creating the account. Approval and roles are granted by'
        . ' an admin or the operator, individually granted permissions only by the operator. Timestamps,'
        . ' identifiers and security details are generated by the application.',
    'personal_data_account_retention' => 'Until the account is deleted. If you delete it yourself in your'
        . ' profile, the data is deleted permanently right away. If an admin deletes it, it remains stored so'
        . ' that it can be restored, until the operator deletes it permanently.',
    'personal_data_account_field_id' => 'Internal identifier',
    'personal_data_account_field_name' => 'Name',
    'personal_data_account_field_email' => 'Email address',
    'personal_data_account_field_email_verified_at' => 'Email address verified at',
    'personal_data_account_field_pending_email' => 'New email address, not yet confirmed',
    'personal_data_account_field_pending_email_confirm_token_hash' => 'Link to confirm the new address stored',
    'personal_data_account_field_pending_email_cancel_token_hash' => 'Link to cancel the change stored',
    'personal_data_account_field_pending_email_sent_at' => 'Email address change requested at',
    'personal_data_account_field_approved_at' => 'Approved at',
    'personal_data_account_field_password' => 'Password stored',
    'personal_data_account_field_password_changed_at' => 'Password last set at',
    'personal_data_account_field_password_login_disabled_at' => 'Password sign-in disabled at',
    'personal_data_account_field_remember_token' => 'Key for “Remember me” stored',
    'personal_data_account_field_two_factor_secret' => 'Two-factor authentication secret stored',
    'personal_data_account_field_two_factor_recovery_codes' => 'Recovery codes stored',
    'personal_data_account_field_two_factor_confirmed_at' => 'Two-factor authentication confirmed at',
    'personal_data_account_field_webauthn_user_handle' => 'Account identifier on your passkeys',
    'personal_data_account_field_profile_photo_path' => 'Profile photo (file name)',
    'personal_data_account_field_roles' => 'Roles',
    'personal_data_account_field_permissions' => 'Individually granted permissions',
    'personal_data_account_field_password_reset_token' => 'Password reset link stored',
    'personal_data_account_field_password_reset_requested_at' => 'Password reset link requested at',
    'personal_data_account_field_created_at' => 'Created at',
    'personal_data_account_field_updated_at' => 'Last changed at',
    'personal_data_account_field_deleted_at' => 'Deleted at',
    'personal_data_passkeys_title' => 'Passkeys',
    'personal_data_passkeys_purpose' => 'So that you can sign in with your passkeys and see in your profile which'
        . ' ones are set up.',
    'personal_data_passkeys_origin' => 'Your device created the passkey when you set it up in your profile. You'
        . ' chose the name yourself. The application updates the counter, backup status and last use each time'
        . ' you sign in with the passkey.',
    'personal_data_passkeys_retention' => 'Until you remove the passkey in your profile or the account is deleted.',
    'personal_data_passkeys_field_id' => 'Internal identifier',
    'personal_data_passkeys_field_uuid' => 'Public identifier',
    'personal_data_passkeys_field_name' => 'Name',
    'personal_data_passkeys_field_credential_id' => 'Passkey identifier',
    'personal_data_passkeys_field_credential_public_key' => 'Public key with details of your device',
    'personal_data_passkeys_field_counter' => 'Signature counter',
    'personal_data_passkeys_field_transports' => 'Ways the device connects',
    'personal_data_passkeys_field_backup_eligible' => 'Can be backed up',
    'personal_data_passkeys_field_backup_state' => 'Is backed up',
    'personal_data_passkeys_field_aaguid' => 'Device model (AAGUID)',
    'personal_data_passkeys_field_last_used_at' => 'Last used at',
    'personal_data_passkeys_field_created_at' => 'Set up at',
    'personal_data_passkeys_field_updated_at' => 'Last changed at',
    'personal_data_sessions_title' => 'Sessions',
    'personal_data_sessions_purpose' => 'So that you stay signed in and can see in your profile where you are'
        . ' signed in. This lets you spot and end sessions that are not yours.',
    'personal_data_sessions_origin' => 'Your browser sends the IP address and browser details with every request.'
        . ' The application records the time of the last activity.',
    'personal_data_sessions_retention' => 'Until you sign out. A session that has not been used for :minutes'
        . ' minutes expires and is deleted soon after. If the account is deleted, right away.',
    'personal_data_sessions_field_ip_address' => 'IP address',
    'personal_data_sessions_field_user_agent' => 'Browser (user agent)',
    'personal_data_sessions_field_last_activity' => 'Last active at',
    'personal_data_notifications_title' => 'Notifications',
    'personal_data_notifications_purpose' => 'So that your inbox shows you what needs your attention.',
    'personal_data_notifications_origin' => 'The application creates them when something happens that you should'
        . ' take care of.',
    'personal_data_notifications_retention' => 'After :days days, read or not. If the account is deleted'
        . ' permanently, right away.',
    'personal_data_notifications_field_id' => 'Identifier',
    'personal_data_notifications_field_type' => 'Type',
    'personal_data_notifications_field_text' => 'Text',
    'personal_data_notifications_field_url' => 'Link',
    'personal_data_notifications_field_read_at' => 'Read at',
    'personal_data_notifications_field_created_at' => 'Received at',
    'personal_data_notifications_field_updated_at' => 'Last changed at',
    'personal_data_activity_log_title' => 'Activity log',
    'personal_data_activity_log_purpose' => 'So that it can be shown who changed what about accounts, roles and'
        . ' access and when, and so that attacks on your account stand out.',
    'personal_data_activity_log_origin' => 'The application writes an entry when you sign in, change something about'
        . ' your account or act as an admin, when an admin changes your account, and when someone tries to sign in'
        . ' or register with your address.',
    'personal_data_activity_log_retention' => 'After :days days, entries in the “forensic” category after'
        . ' :forensic_days days. If the account is deleted permanently, the entries about the account are deleted'
        . ' right away, and entries in which you acted no longer refer to you.',
    'personal_data_activity_log_field_created_at' => 'Time',
    'personal_data_activity_log_field_channel' => 'Category',
    'personal_data_activity_log_field_event' => 'Event',
    'personal_data_activity_log_field_description' => 'Description',
    'personal_data_activity_log_field_causer' => 'Triggered by',
    'personal_data_activity_log_field_subject' => 'Subject',
    'personal_data_activity_log_field_subject_id' => 'Subject identifier',
    'personal_data_activity_log_field_attribute_changes' => 'Changes',
    'personal_data_activity_log_field_properties' => 'Details',

    // Data access: fixed texts of the HTML file, including the information under Art. 15(1) GDPR that does not
    // depend on a section
    'personal_data_export_title' => 'Your stored data',
    'personal_data_export_intro' => 'This file lists everything the application has stored about you, as of'
        . ' :created_at. The same data is included in machine-readable form in the file :json, for example to'
        . ' import it into another program.',
    'personal_data_export_photo' => 'Your profile photo is included as the file :file.',
    'personal_data_export_timestamps' => 'Times are given in ISO 8601 format: date, time and offset from'
        . ' Coordinated Universal Time (UTC).',
    'personal_data_export_secrets' => 'Passwords, keys and codes you sign in with are only listed as stored or'
        . ' not. Their values mean nothing to you, but in a lost file they would be a key to your account.',
    'personal_data_export_rights_title' => 'Your rights',
    'personal_data_export_recipients' => 'Who the club passes your data on to, such as the hosting or email'
        . ' provider, and whether data goes to a country outside the European Union or to an international'
        . ' organization, is set out in its privacy notice.',
    'personal_data_export_rights' => 'You can ask the club to correct inaccurate data (Art. 16 GDPR), to erase'
        . ' your data (Art. 17 GDPR) or to restrict its processing (Art. 18 GDPR). On grounds relating to your'
        . ' particular situation, you can object to processing based on a legitimate interest or on a task carried'
        . ' out in the public interest (Art. 21 GDPR). Contact the club to do so.',
    'personal_data_export_complaint' => 'You can lodge a complaint with a data protection supervisory authority,'
        . ' in particular in the EU member state where you habitually reside or work or where the alleged'
        . ' infringement took place (Art. 77 GDPR).',
    'personal_data_export_automated_decision' => 'There is no automated decision-making, including profiling,'
        . ' under Art. 22 GDPR.',
    'personal_data_export_purpose' => 'Purpose',
    'personal_data_export_origin' => 'Source',
    'personal_data_export_retention' => 'Storage period',
    'personal_data_export_empty' => 'Nothing is stored here.',
    'personal_data_export_not_listable' => 'This data is stored, but this installation cannot list it.',
    'personal_data_export_yes' => 'yes',
    'personal_data_export_no' => 'no',

    // Sign-up with a free or unconfirmed address: reset link to the mailbox
    'complete_registration_subject' => 'Complete your sign-up',
    'complete_registration_intro' => 'A sign-up with your email address has not been confirmed yet. Set your'
        . ' password using the button below; this also confirms your email address.',
    'complete_registration_action' => 'Set password',
    'complete_registration_ignore' => 'If you did not sign up, you can ignore this email.',

    // Forgot password: reset link
    'reset_password_subject' => 'Reset your password',
    'reset_password_intro' => 'A link to reset the password of your account has been requested.',
    'reset_password_action' => 'Reset password',
    'reset_password_ttl' => 'For security reasons, this link expires after :count minutes.',
    'reset_password_ignore' => 'If you did not request this, you can ignore this email.',

    // Email address verification
    'verify_email_subject' => 'Verify your email address',
    'verify_email_intro' => 'Please verify your email address using the button below.',
    'verify_email_action' => 'Verify email address',
    'verify_email_ignore' => 'If you did not create an account, you can ignore this email.',

    // Email change: landing pages (GET side-effect free, action via POST)
    'email_change_confirm_prompt' => 'Confirm the change of your email address here. The new address only takes'
        . ' effect once you click the button.',
    'email_change_confirm_button' => 'Confirm new email address',
    'email_change_cancel_prompt' => 'Cancel the requested change of your email address here. Your current'
        . ' address will be kept.',
    'email_change_cancel_button' => 'Cancel change',

    // Email change: view messages
    'email_change_confirmed_message' => 'Your new email address is now active. You can log in with it from now on.',
    'email_change_expired_message' => 'This confirmation link has expired. Please restart the email change from'
        . ' your profile.',
    'email_change_conflict_message' => 'This email address is now in use by another account. Please choose a'
        . ' different address and restart the change.',
    'email_change_invalid_message' => 'This link is invalid.',
    'email_change_cancelled_message' => 'If a pending email change matched this link, it has been cancelled.'
        . ' Your existing email address remains unchanged.',

    // Email change: profile form (re-authentication)
    'email_change_passkey_hint' => 'Confirm the change of your email address with your passkey.'
        . ' Your password no longer counts for this account.',
    'email_change_current_password_hint' => 'Confirm the change of your email address with your current password.',
    'email_change_current_password_required' => 'Changing your email address requires your current password.',
    'email_change_too_many_requests' => 'You have requested too many email address changes. Please try again later.',
];

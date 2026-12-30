<?php

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

// Register admin page
qa_register_plugin_module('module', 'qa-misc-admin.php', 'qa_misc_admin', 'Misc Tweaks Settings');

// Register ask page layer
qa_register_plugin_layer('qa-ask-reorder-layer.php', 'ASK page reorder Layer');

// Register main navigation reorder layer
qa_register_plugin_layer('qa-nav-reorder-layer.php', 'Main Navigation Reorder Layer');

// Register user profile hide and edit page layer
qa_register_plugin_layer('qa-user-profile-hide-layer.php', 'Hiding spam users profile from normal users, Restricting users for updating their own profiles');

// Register favorites page layer
qa_register_plugin_layer('qa-favorite-list-link-layer.php', 'Adding lists link to the title of questions division in the favorites page Layer');

// Register User Navigation toggle layer
qa_register_plugin_layer('qa-sidebar-toggle-layer.php', 'Add Hide sidepanel toggle to User Navigation');


// Register print page layer
qa_register_plugin_layer('qa-print-layer.php', 'Adding buttons to questions');

// Register print page
qa_register_plugin_module('page', 'qa-print.php', 'qa_print_page', 'Page for printing questions/blogs');

// Register a widget
qa_register_plugin_module('widget', 'qa-sidebar-toggle-widget.php', 'qa_sidebar_toggle_widget', 'Sidebar Toggle Widget');

// Register account page layer for username change
qa_register_plugin_layer('qa-username-change-layer.php', 'Username Change Layer');
qa_register_plugin_module('page', 'qa-username-check-ajax.php',    'qa_username_check_ajax',    'Username Check AJAX');

// Register layer for admin "Grant username change" button on user profiles
qa_register_plugin_layer('qa-username-grant-layer.php', 'Username Grant Layer');

// Register event for catching the username change event
qa_register_plugin_module('event', 'qa-username-change-event.php', 'qa_username_change_event', 'Username Change Event');

// Register the admin username change history page
qa_register_plugin_module('page', 'qa-username-change-history.php', 'qa_username_change_history', 'Username Change History');

// Register filer module to show the errors on the account page.
qa_register_plugin_module('filter','qa-username-filter.php','qa_username_filter','Username Change Filter');

// Register lang
qa_register_plugin_phrases('qa-lang-misc.php', 'qa_misc_lang');

//logout from all devices page
qa_register_plugin_module('page', 'logout-all-page.php', 'qa_logout_all_page', 'Logout From All Devices Page');
qa_register_plugin_layer('qa-logout-all-layer.php', 'Logout From All Devices Layer');
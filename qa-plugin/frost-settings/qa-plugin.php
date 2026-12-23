<?php
/*
	Frost settings plugin for Question2Answer: settings page for the Frost theme.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

qa_register_plugin_module('process', 'frost-settings.php', 'frost_settings', 'frost settings');

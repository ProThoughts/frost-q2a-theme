<?php
/*
	Frost settings plugin for Question2Answer: the form under Admin > Plugins > Frost settings > options.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

class frost_settings
{
	private $switches = array(
		'hills' => 'Show the hills along the bottom of the header',
		'icons' => 'Show icons on the menu tabs',
		'welcome' => 'Side box: welcome, with the number of questions, answers and members',
		'help' => 'Side box: "Can you help?", with questions nobody has answered yet',
		'cats' => 'Side box: categories',
		'tags' => 'Side box: popular tags',
		'users' => 'Side box: top users',
		'related' => 'Side box: related questions, beside each question',
	);

	public function admin_form(&$qa_content)
	{
		$lib = QA_THEME_DIR . 'frost/frost-lib.php';

		if (!is_file($lib))
			return array('fields' => array(array('type' => 'static', 'value' => 'The Frost theme was not found. Copy the frost folder into qa-theme first.')));

		require_once $lib;

		$ok = null;
		$errors = array();

		if (qa_clicked('frost_use')) {
			$errors = $this->save(); // keep anything else changed on the form
			qa_opt('site_theme', 'frost');
			qa_opt('site_theme_mobile', 'frost');
			$ok = 'Frost is now used on computers and phones.';
		}
		if (qa_clicked('frost_save')) {
			$errors = $this->save();
			$ok = count($errors) ? null : 'Settings saved.';
		}

		$modes = array('auto' => 'Follow each visitor\'s device', 'light' => 'Light', 'dark' => 'Dark');
		$fonts = array('inter' => 'Inter', 'system' => 'The visitor\'s system font');
		$local = count(glob(QA_THEME_DIR . 'frost/fonts/inter*.woff2') ?: array()) > 0;

		$fields = array();

		if (qa_opt('site_theme') !== 'frost' || qa_opt('site_theme_mobile') !== 'frost') {
			$fields[] = array(
				'type' => 'custom',
				'label' => 'Frost is not used on every device yet',
				'html' => '<input type="submit" name="frost_use" value="Use Frost on computers and phones" class="qa-form-tall-button">',
				'note' => 'Question2Answer has one theme setting for computers and another for phones.',
			);
		}

		$fields['brand'] = array('label' => 'Main colour', 'type' => 'custom', 'html' => $this->colours(), 'error' => isset($errors['custom']) ? $errors['custom'] : null);
		$fields['mode'] = array(
			'label' => 'Light or dark:', 'type' => 'select', 'tags' => 'name="frost_mode"', 'options' => $modes, 'match_by' => 'key', 'value' => frost_opt('mode'),
			'note' => 'Visitors can always switch for themselves at the top of the page.',
		);
		$fields['font'] = array(
			'label' => 'Font:', 'type' => 'select', 'tags' => 'name="frost_font"', 'options' => $fonts, 'match_by' => 'key', 'value' => frost_opt('font'),
			'note' => $local ? 'Inter is loaded from your own site.'
				: 'Inter is loaded from Google Fonts. To load it from your own site, put inter-400.woff2, inter-500.woff2, inter-600.woff2 and inter-700.woff2 in qa-theme/frost/fonts.',
		);
		$fields['tagline'] = array(
			'label' => 'Line under the site name', 'tags' => 'name="frost_tagline" maxlength="90"', 'value' => qa_html(frost_opt('tagline')),
			'note' => 'Shown on the home page. Leave empty to use the home page description from Admin > General.',
		);
		$fields['logo'] = array(
			'label' => 'Logo picture', 'type' => 'custom',
			'html' => 'To show a picture instead of the site name, go to <a href="' . qa_path_html('admin/layout') . '">Admin &gt; Layout</a> and tick "Show a logo image in the page header".',
		);
		foreach ($this->switches as $name => $label)
			$fields[$name] = array('label' => $label, 'type' => 'checkbox', 'tags' => 'name="frost_' . $name . '"', 'value' => frost_opt($name));

		return array(
			'ok' => $ok,
			'fields' => $fields,
			'buttons' => array(array('label' => 'Save Changes', 'tags' => 'name="frost_save"')),
		);
	}

	/**
	 * Store the form. Returns an array of errors; valid fields are saved even if another one has an error.
	 */
	private function save()
	{
		$errors = array();
		$brand = (string)qa_post_text('frost_brand');
		$custom = strtolower(trim((string)qa_post_text('frost_custom')));
		$mode = (string)qa_post_text('frost_mode');

		if (preg_match('/^#[0-9a-f]{6}$/', $custom))
			qa_opt('frost_custom', $custom);
		elseif ($brand === 'custom')
			$errors['custom'] = 'Please enter the colour as # and six letters or numbers, such as #2b5fa8.';

		if (!isset($errors['custom']) && ($brand === 'custom' || array_key_exists($brand, frost_presets())))
			qa_opt('frost_brand', $brand);

		qa_opt('frost_mode', in_array($mode, array('auto', 'light', 'dark')) ? $mode : 'auto');
		qa_opt('frost_font', qa_post_text('frost_font') === 'system' ? 'system' : 'inter');
		qa_opt('frost_tagline', qa_substr(trim((string)qa_post_text('frost_tagline')), 0, 90));
		foreach (array_keys($this->switches) as $name)
			qa_opt('frost_' . $name, qa_post_text('frost_' . $name) ? '1' : '0');

		return $errors;
	}

	private function colours()
	{
		$now = frost_opt('brand');
		$own = qa_html(frost_opt('custom'));
		$html = '<div class="frs-colours">';
		foreach (frost_presets() as $key => $preset)
			$html .= '<label><input type="radio" name="frost_brand" value="' . $key . '"' . ($now === $key ? ' checked' : '') . '><i style="background:' . $preset[1] . '"></i>' . $preset[0] . '</label>';

		return $html . '<label><input type="radio" name="frost_brand" value="custom"' . ($now === 'custom' ? ' checked' : '') . '><i style="background:' . $own . '"></i>My own</label></div>' .
			'<div class="frs-own"><label>My own colour: <input type="text" name="frost_custom" value="' . $own . '" size="9" maxlength="7" class="qa-form-tall-number" style="width:auto;min-width:100px;margin-inline-start:8px"></label> ' .
			'<input type="color" value="' . $own . '" aria-label="Pick a colour"> <small>Light colours are darkened a little so white text stays easy to read.</small></div>' .
			'<style>
.frs-colours{display:flex;flex-wrap:wrap;gap:8px}
.frs-colours label{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px 0 10px;border:1px solid #8886;border-radius:5px;cursor:pointer}
.frs-colours input{margin:0!important}.frs-colours i{width:22px;height:22px;border-radius:5px}
.frs-own{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px}.frs-own input[type=color]{width:50px;height:44px;padding:2px;border:1px solid #8886;border-radius:5px;background:none}
</style>
<script>
(function () {
	var text = document.querySelector("[name=frost_custom]"), pick = document.querySelector(".frs-own [type=color]"), own = document.querySelector("[name=frost_brand][value=custom]");
	function set(v) { own.checked = true; if (/^#[0-9a-f]{6}$/i.test(v)) own.nextElementSibling.style.background = v; }
	pick.addEventListener("input", function () { text.value = pick.value; set(pick.value); });
	text.addEventListener("input", function () { set(text.value); if (/^#[0-9a-f]{6}$/i.test(text.value)) pick.value = text.value; });
})();
</script>';
	}
}

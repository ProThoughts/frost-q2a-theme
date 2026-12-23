<?php
/*
	Frost theme for Question2Answer

	The clean look of the Snow theme, made new: a header with hills, menu tabs, uncrowded lists, side boxes.
	Settings live in the companion plugin, frost-settings; without it the theme uses its defaults.

	Author: ProThoughts, https://github.com/prothoughts
	Inspired by Snow, by Q2A Market. All icons and drawings here were made for this theme.
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

require_once __DIR__ . '/frost-lib.php';

class qa_html_theme extends qa_html_theme_base
{
	protected $theme = 'frost';
	protected $ranking_block_layout = true;

	protected $fr_words;
	protected $fr_filter = null; // what the home page shows: recent, popular or unanswered
	protected $fr_no_icons = false;
	protected $fr_person = false; // details for the top of user pages

	// Pages that are one list of questions
	protected $fr_lists = array('qa', 'questions', 'hot', 'unanswered', 'activity', 'tag', 'search', 'user-questions', 'user-answers', 'user-activity');


	// ---- Setup ----

	public function initialize()
	{
		parent::initialize();

		if (!is_array($this->content)) // refreshing part of a page
			return;

		$home = $this->template === 'qa' && !count($this->fr_category_ids());

		$this->content['html_tags'] = (isset($this->content['html_tags']) ? $this->content['html_tags'] : '') .
			($this->isRTL ? ' dir="rtl"' : '') . ' data-mode="' . (frost_opt('mode') === 'dark' ? 'dark' : 'light') . '"' .
			($home ? ' data-home' : '') . (frost_opt('hills') ? '' : ' data-flat') . (frost_opt('icons') ? '' : ' data-plain') .
			(frost_opt('brand') === 'blue' ? '' : ' style="--base:' . frost_accent() . '"');

		if ($home && isset($this->content['q_list']))
			$this->fr_filter_home();

		// the answer form comes after the answers, where "Write an answer" is
		if (isset($this->content['a_form']['id'], $this->content['a_list']) && $this->content['a_form']['id'] === 'anew') {
			$form = $this->content['a_form'];
			unset($this->content['a_form']);
			$content = array();
			foreach ($this->content as $key => $part) {
				$content[$key] = $part;
				if ($key === 'a_list')
					$content['a_form'] = $form;
			}
			$this->content = $content;
		}
	}

	/**
	 * Recent is what Q2A shows on the home page; the other two lists are read here.
	 */
	protected function fr_filter_home()
	{
		$show = qa_get('show');
		$this->fr_filter = in_array($show, array('popular', 'unanswered'), true) ? $show : 'recent';

		if ($this->fr_filter === 'recent')
			return;

		require_once QA_INCLUDE_DIR . 'app/q-list.php';
		require_once QA_INCLUDE_DIR . 'app/posts.php';

		$userid = qa_get_logged_in_userid();
		$size = max(1, (int)qa_opt('page_size_home'));
		$questions = qa_db_select_with_pending($this->fr_filter === 'popular'
			? qa_db_qs_selectspec($userid, 'netvotes', 0, null, null, false, false, $size)
			: qa_db_unanswered_qs_selectspec($userid, null, 0, null, false, false, $size));
		$people = qa_userids_handles_html(qa_any_get_userids_handles($questions));
		$defaults = qa_post_html_defaults('Q');

		$this->content['title'] = $this->fr_t($this->fr_filter === 'popular' ? 'popular_title' : 'waiting_title');
		$this->content['q_list']['qs'] = array();
		foreach ($questions as $question) {
			$fields = qa_any_to_q_html_fields($question, $userid, qa_cookie_get(), $people, null, qa_post_html_options($question, $defaults));
			if (qa_post_is_closed($question))
				$fields['closed'] = array('state' => qa_lang_html('main/closed'));
			$this->content['q_list']['qs'][] = $fields;
		}
	}

	/**
	 * A phrase from the theme's language file, as HTML. ^ (or ^1, ^2) is replaced by the HTML given.
	 */
	protected function fr_t($key, $first = '', $second = '')
	{
		if (!isset($this->fr_words)) {
			$this->fr_words = require __DIR__ . '/lang/frost-lang-default.php';
			$code = preg_replace('/[^A-Za-z0-9-]/', '', (string)qa_opt('site_language'));
			$file = __DIR__ . '/lang/frost-lang-' . $code . '.php';
			if ($code !== '' && $code !== 'default' && is_file($file))
				$this->fr_words = array_merge($this->fr_words, (array)(require $file));
		}

		return strtr(qa_html($this->fr_words[$key]), array('^1' => $first, '^2' => $second, '^' => $first));
	}

	protected function fr_number($n)
	{
		return qa_html(qa_format_number((int)$n));
	}

	/**
	 * 1.2k instead of 1,204, so the column of numbers stays narrow.
	 */
	protected function fr_short($n)
	{
		if (abs($n) < 1000)
			return $this->fr_number($n);

		$big = abs($n) >= 999500;
		$n = $n / ($big ? 1000000 : 1000);

		return qa_html(qa_format_number(round($n, 1), abs($n) < 100 && round($n, 1) != round($n) ? 1 : 0)) . qa_lang_html($big ? 'main/_millions_suffix' : 'main/_thousands_suffix');
	}

	/**
	 * "3 questions" and the like, from Q2A's own language files.
	 */
	protected function fr_count($n, $word)
	{
		return $n == 1 ? qa_lang_html_sub('main/1_' . $word, '1', '1') : qa_lang_html_sub('main/x_' . $word . 's', $this->fr_number($n));
	}

	protected function fr_capture($method, ...$args)
	{
		ob_start();
		$this->$method(...$args);

		return trim(ob_get_clean());
	}

	protected function fr_category_ids()
	{
		return isset($this->content['categoryids']) ? array_filter((array)$this->content['categoryids']) : array();
	}

	protected function fr_can_ask()
	{
		return isset($this->content['navigation']['main']['ask']['url']) ? $this->content['navigation']['main']['ask'] : null;
	}

	protected function fr_ask_button($class = '', $short = false)
	{
		$ask = $this->fr_can_ask();
		if ($ask)
			$this->output('<a class="fr-btn' . rtrim(' ' . $class) . '" href="' . $ask['url'] . '">' . ($short ? '+ ' . $this->fr_t('ask') : $this->fr_t('ask_a_question')) . '</a>');
	}

	protected function fr_is_list()
	{
		return in_array($this->template, $this->fr_lists) && isset($this->content['q_list']);
	}

	/**
	 * "3 hours ago" from a post, with whatever the language puts around it.
	 */
	protected function fr_when($post)
	{
		if (!isset($post['when']['data']))
			return '';

		return (isset($post['when']['prefix']) ? $post['when']['prefix'] : '') . $post['when']['data'] . (isset($post['when']['suffix']) ? $post['when']['suffix'] : '');
	}


	// ---- Head ----

	public function head_metas()
	{
		$this->output(
			'<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>',
			'<meta name="theme-color" content="' . frost_accent() . '"/>'
		);
		parent::head_metas();

		// before the stylesheet, so a visitor's own choice never flashes
		$this->output('<script>(function(r,d){var m;try{m=localStorage.getItem("frost-mode")}catch(e){}' .
			'if(!m&&d=="auto"&&matchMedia("(prefers-color-scheme:dark)").matches)m="dark";' .
			'if(m=="dark"||m=="light")r.dataset.mode=m})(document.documentElement,' . qa_js(frost_opt('mode')) . ')</script>');
	}

	public function head_css()
	{
		$this->fr_font();
		parent::head_css();
	}

	public function css_name()
	{
		return 'qa-styles.css?' . FROST_VERSION;
	}

	/**
	 * Inter from the theme's fonts folder if the files are there, otherwise from Google Fonts.
	 */
	protected function fr_font()
	{
		if (frost_opt('font') !== 'inter')
			return;

		$css = '';
		foreach (array('400', '500', '600', '700', 'variable') as $weight) {
			foreach (glob(__DIR__ . '/fonts/inter*-' . $weight . '.woff2') ?: array() as $file)
				$css .= '@font-face{font-family:"Inter";font-weight:' . ($weight === 'variable' ? '100 900' : $weight) . ';font-display:swap;src:url(' . $this->rooturl . 'fonts/' . rawurlencode(basename($file)) . ') format("woff2")}';
		}

		if ($css !== '')
			$this->output('<style>' . $css . '</style>');
		else {
			$this->output(
				'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>',
				'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap"/>'
			);
		}
	}

	public function head_script()
	{
		parent::head_script();
		$this->output('<script src="' . $this->rooturl . 'js/frost.js?' . FROST_VERSION . '" defer></script>');
	}


	// ---- Page layout ----

	public function body_content()
	{
		$this->output('<a class="fr-skip" href="#fr-main">' . $this->fr_t('skip') . '</a>');
		$this->body_prefix();
		$this->notices();
		$this->widgets('full', 'top');
		$this->header();

		$extratags = isset($this->content['wrapper_tags']) ? $this->content['wrapper_tags'] : '';
		$rail = $this->template === 'admin' ? '' : $this->fr_capture('sidepanel');

		$this->output('<div class="qa-body-wrapper fr-w fr-outer"' . $extratags . '>', '');
		$this->widgets('full', 'high');
		$this->output('<div class="fr-sheet">');
		$this->fr_menu();
		$this->output('<div class="fr-cols' . ($rail === '' ? ' fr-single' : '') . '">');
		$this->main();
		$this->output_raw($rail);
		$this->output('</div>', '</div>');
		$this->widgets('full', 'low');
		$this->output('</div> <!-- END body-wrapper -->');

		$this->footer();
		if (!in_array($this->template, array('ask', 'login', 'register', 'admin')))
			$this->fr_ask_button('fr-fab', true);
		$this->body_suffix();
	}

	public function main()
	{
		$content = $this->content;
		$words = '';
		foreach (array('copy', 'copied', 'not_copied', 'sort_answers', 'best_first', 'newest', 'oldest') as $key)
			$words .= ' data-' . strtr($key, '_', '-') . '="' . $this->fr_t($key) . '"';

		$this->output('<main class="qa-main' . (!empty($content['hidden']) ? ' qa-main-hidden' : '') . '" id="fr-main" tabindex="-1"' . $words . '>');
		$this->widgets('main', 'top');
		$this->fr_cap();
		$this->page_title_error();
		$this->widgets('main', 'high');

		$this->main_parts($content);
		$empty = $this->fr_is_list() && empty($content['q_list']['qs']);
		if ($empty)
			$this->fr_nothing();
		elseif ($this->template === 'not-found')
			$this->fr_empty('say', '', '<p>' . $this->fr_t('gone_text') . '</p>', $this->fr_recent_link());
		$this->fr_know();

		$this->widgets('main', 'low');
		$this->page_links();
		if ($this->fr_is_list() && !$empty && strpos($this->template, 'user') !== 0 && $this->fr_can_ask()) {
			$this->output('<div class="fr-know fr-stuckbox">', '<p><b>' . $this->fr_t('still_stuck') . '</b>' . $this->fr_t('still_stuck_text') . '</p>');
			$this->fr_ask_button();
			$this->output('</div>');
		}
		if (!$empty && $this->template !== 'not-found') // those pages say what to do next
			$this->suggest_next();
		$this->widgets('main', 'bottom');
		$this->output('</main> <!-- END qa-main -->', '');
	}

	/**
	 * The title is shown by fr_cap(), so only messages are left here.
	 */
	public function page_title_error()
	{
		if (isset($this->content['success']))
			$this->success($this->content['success']);
		if (isset($this->content['error']) && $this->template !== 'not-found')
			$this->error($this->content['error']);
	}

	public function main_part($key, $part)
	{
		if ($this->template === 'categories' && $key === 'nav_list' && count(frost_categories()))
			$this->fr_all_categories();
		else
			parent::main_part($key, $part);
	}


	// ---- Header: account and search on top, then the site name ----

	public function header()
	{
		$this->output('<header class="qa-header">', '<div class="fr-bar">', '<div class="fr-w">');
		$this->fr_account();
		$this->search();
		$this->output('</div>', '</div>', '<div class="fr-w fr-top">', '<div class="fr-brand">');
		$this->logo();

		if ($this->template === 'qa' && !count($this->fr_category_ids())) {
			$tagline = trim(frost_opt('tagline'));
			if ($tagline === '')
				$tagline = frost_one_line((string)qa_opt('home_description'), 90);
			$this->output('<p>' . ($tagline === '' ? $this->fr_t('tagline') : qa_html($tagline)) . '</p>');
		}
		$this->output('</div>');

		if ($this->template !== 'ask') {
			$this->fr_ask_button('fr-ask-long');
			$this->fr_ask_button('fr-ask-short', true);
		}
		$this->output('<button type="button" class="fr-mb" data-fr-menu aria-controls="fr-nav" aria-expanded="false" aria-label="' . $this->fr_t('menu') . '">' . frost_svg('menu') . '</button>', '</div>');
		$this->output('</header> <!-- END qa-header -->', '');
	}

	/**
	 * Members: name, points and account links. Visitors: a small log in form, like Snow's.
	 */
	protected function fr_account()
	{
		$links = isset($this->content['navigation']['user']) ? $this->content['navigation']['user'] : array();
		$form = !qa_is_logged_in() && !QA_FINAL_EXTERNAL_USERS && isset($links['login']['url']) && $this->template !== 'login';

		$this->output('<div class="fr-me">');
		if ($form) {
			$name = trim(qa_lang_html(qa_opt('allow_login_email_only') ? 'users/email_label' : 'users/email_handle_label'), ':');
			$pass = trim(qa_lang_html('users/password_label'), ':');
			$this->output(
				'<form class="fr-in" action="' . $links['login']['url'] . '" method="post">',
				'<input type="text" name="emailhandle" dir="auto" autocomplete="username" placeholder="' . $name . '" aria-label="' . $name . '"/>',
				'<input type="password" name="password" dir="auto" autocomplete="current-password" placeholder="' . $pass . '" aria-label="' . $pass . '"/>',
				'<label><input type="checkbox" name="remember" value="1"/>' . qa_lang_html('users/remember') . '</label>',
				'<input type="hidden" name="code" value="' . qa_html(qa_get_form_security_code('login')) . '"/>',
				'<button type="submit" name="dologin" value="1" class="fr-btn">' . qa_lang_html('users/login_button') . '</button>',
				'</form>',
				'<a class="fr-btn fr-login" href="' . $links['login']['url'] . '">' . $links['login']['label'] . '</a>'
			);
		}

		// goes through nav('user'), which also shows the name, so plugins can still change it
		if (isset($this->content['navigation']['main']['admin']))
			$links = array('admin' => $this->content['navigation']['main']['admin']) + $links;
		$all = isset($this->content['navigation']['user']) ? $this->content['navigation']['user'] : array();
		if ($form)
			unset($links['login']);
		$this->content['navigation']['user'] = $links;
		$this->nav('user');
		$this->content['navigation']['user'] = $all;

		$this->output('<button type="button" class="fr-mode" data-fr-mode><span>' . $this->fr_t('dark') . '</span><span>' . $this->fr_t('light') . '</span><span class="fr-wide"> ' . $this->fr_t('mode') . '</span></button>', '</div>');
	}

	public function logged_in()
	{
		if (!qa_is_logged_in())
			return;

		parent::logged_in();
		if (!QA_FINAL_EXTERNAL_USERS)
			$this->output('<span class="fr-mypoints">(' . $this->fr_count((int)qa_get_logged_in_points(), 'point') . ')</span>');
	}

	public function search()
	{
		$this->output('<div class="qa-search">', '<form ' . $this->content['search']['form_tags'] . ' role="search">',
			isset($this->content['search']['form_extra']) ? $this->content['search']['form_extra'] : '');
		$this->search_field($this->content['search']);
		$this->search_button($this->content['search']);
		$this->output('</form>', '</div>');
	}

	public function search_field($search)
	{
		$hint = $this->fr_t('search');
		$this->output('<input type="search" ' . $search['field_tags'] . ' value="' . (isset($search['value']) ? $search['value'] : '') .
			'" class="qa-search-field" placeholder="' . $hint . '" aria-label="' . $hint . '"/>');
	}

	public function search_button($search)
	{
		$this->output('<button type="submit" class="qa-search-button" aria-label="' . $search['button_label'] . '" title="' . $search['button_label'] . '">' . frost_svg('search') . '</button>');
	}


	// ---- Menu tabs ----

	protected function fr_menu()
	{
		$this->output('<nav class="fr-nav" id="fr-nav" aria-label="' . $this->fr_t('main_menu') . '">');
		$this->nav('main');

		// on phones the account links are here instead of in the top bar
		$links = isset($this->content['navigation']['user']) ? $this->content['navigation']['user'] : array();
		if (isset($this->content['navigation']['main']['admin']))
			$links = array('admin' => $this->content['navigation']['main']['admin']) + $links;
		if (count($links))
			$this->nav_list($links, 'nav-me');
		$this->output('</nav>');
		$this->nav('sub');
	}

	/**
	 * Main links get an icon, and "Unanswered" the number waiting. Admin is with the account links.
	 */
	public function nav($navtype, $level = null)
	{
		if ($navtype === 'main' && isset($this->content['navigation']['main'])) {
			$all = $this->content['navigation']['main'];
			$links = $all;
			unset($links['admin']);

			$icons = array('$' => 'home', 'qa' => 'home', 'activity' => 'activity', 'questions' => 'questions', 'hot' => 'hot', 'unanswered' => 'unanswered', 'tag' => 'tag', 'categories' => 'categories', 'user' => 'user', 'ask' => 'ask');
			$waiting = (int)qa_opt('cache_unaqcount');
			$chosen = false;

			foreach ($links as $key => $link) {
				if (!isset($link['label']))
					continue;
				$chosen = $chosen || !empty($link['selected']);
				$links[$key]['label'] = frost_svg(isset($icons[$key]) ? $icons[$key] : 'page') . '<span>' . $link['label'] . '</span>' .
					($key === 'unanswered' && $waiting ? '<i class="fr-n" title="' . $this->fr_t('waiting', $this->fr_count($waiting, 'question')) . '">' . $this->fr_short($waiting) . '</i>' : '');
			}
			if (!$chosen && isset($this->fr_filter, $links['activity'])) // the home page is a short version of it
				$links['activity']['selected'] = true;
			if (!$chosen && $this->template === 'question' && isset($links['questions']))
				$links['questions']['selected'] = true;

			$this->content['navigation']['main'] = $links;
			parent::nav($navtype, $level);
			$this->content['navigation']['main'] = $all;
			return;
		}

		parent::nav($navtype, $level);
	}


	// ---- Page headings ----

	protected function fr_cap()
	{
		if (preg_match('/^user(-|$)/', $this->template) && $this->fr_load_person()) {
			$this->fr_cap_person();
			return;
		}

		$question = $this->template === 'question' && isset($this->content['q_view']['raw']);
		if ($question)
			$this->fr_crumb();

		$title = null;
		if ($this->template === 'not-found' && isset($this->content['error']))
			$title = $this->content['error'];
		elseif (!isset($this->content['title']))
			$title = $this->content['site_title'];

		$this->output('<div class="fr-hd' . ($this->fr_filter === null ? '' : ' fr-with-filter') . '">');
		$this->fr_heading($title);
		if ($question && !empty($this->content['q_view']['closed']['state']))
			$this->output('<span class="fr-pill">' . $this->content['q_view']['closed']['state'] . '</span>');

		if ($this->fr_filter !== null) {
			$this->output('<div class="fr-filter" role="group" aria-label="' . $this->fr_t('show') . '">');
			foreach (array('recent', 'popular', 'unanswered') as $filter)
				$this->output('<a href="' . qa_path_html(qa_request(), $filter === 'recent' ? null : array('show' => $filter)) . '"' . ($filter === $this->fr_filter ? ' aria-current="page"' : '') . '>' . $this->fr_t($filter) . '</a>');
			$this->output('</div>');
		} elseif (!empty($this->content['feed']['url']))
			$this->output('<a class="fr-feed" href="' . $this->content['feed']['url'] . '" title="' . $this->content['feed']['label'] . '" aria-label="' . $this->content['feed']['label'] . '">' . frost_svg('rss') . '</a>');
		$this->fr_follow();
		$this->output('</div>');

		$ids = $this->fr_category_ids();
		$categories = frost_categories();
		if ($this->fr_is_list() && count($ids) && isset($categories[end($ids)]))
			$this->fr_cap_category($categories[end($ids)], $categories);
	}

	protected function fr_heading($html = null)
	{
		$this->output('<div class="qa-main-heading">', '<h1 dir="auto">');
		if (isset($html))
			$this->output($html);
		else
			$this->title();
		$this->output('</h1>', '</div>');
	}

	/**
	 * "Closed" is shown as a label beside the title, not inside it.
	 */
	public function title()
	{
		$url = isset($this->content['q_view']['url']) ? $this->content['q_view']['url'] : false;

		if (isset($this->content['title']))
			$this->output($url ? '<a href="' . $url . '">' : '', $this->content['title'], $url ? '</a>' : '');
	}

	/**
	 * The star that adds something to your favorites, in the form it needs.
	 */
	protected function fr_follow()
	{
		if (!isset($this->content['favorite']))
			return;

		$favorite = $this->content['favorite'];
		$this->output('<form class="fr-star" ' . $favorite['form_tags'] . '>');
		$this->favorite();
		$this->form_hidden_elements(isset($favorite['form_hidden']) ? $favorite['form_hidden'] : null);
		$this->output('</form>');
	}

	public function favorite_button($tags, $class)
	{
		if (isset($tags)) {
			$label = preg_match('/title="([^"]*)"/', $tags, $match) ? ' aria-label="' . $match[1] . '"' : '';
			$this->output('<button type="submit" ' . $tags . $label . ' value="1" class="' . $class . '-button"><svg class="fr-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3 6.500 7 .8-5.200 4.800 1.400 7L12 17.600 5.800 21.100l1.400-7L2 9.300l7-.8z"></path></svg></button>');
		}
	}

	protected function fr_crumb()
	{
		$categories = frost_categories();
		$id = isset($this->content['q_view']['raw']['categoryid']) ? $this->content['q_view']['raw']['categoryid'] : null;
		$html = '';

		for ($i = 0; $i < 6 && $id && isset($categories[$id]); $i++) {
			$html = ' <span aria-hidden="true">&rsaquo;</span> <a href="' . $categories[$id]['url'] . '">' . qa_html($categories[$id]['title']) . '</a>' . $html;
			$id = $categories[$id]['parent'];
		}
		if ($html !== '')
			$this->output('<p class="fr-crumb"><a href="' . qa_path_html('categories') . '">' . qa_lang_html('main/nav_categories') . '</a>' . $html . '</p>');
	}

	protected function fr_cap_category($category, $categories)
	{
		if ($category['about'] !== '')
			$this->output('<p class="fr-about">' . qa_html($category['about']) . '</p>');

		$html = '';
		foreach ($categories as $child) {
			if ($child['parent'] == $category['id'])
				$html .= '<a href="' . $child['url'] . '">' . qa_html($child['title']) . '<i>' . $this->fr_number($child['count']) . '</i></a>';
		}
		if ($html !== '')
			$this->output('<div class="fr-kids">' . $html . '</div>');
	}

	/**
	 * Account, points and rank of the person a user page is about.
	 */
	protected function fr_load_person()
	{
		if (QA_FINAL_EXTERNAL_USERS || !strlen((string)qa_request_part(1)))
			return false;

		$handle = qa_request_part(1);
		list($account, $points, $rank) = qa_db_select_with_pending(
			qa_db_user_account_selectspec($handle, false), qa_db_user_points_selectspec($handle), qa_db_user_rank_selectspec($handle)
		);

		if (!is_array($account) || !isset($account['userid']))
			return false;

		$this->fr_person = array('account' => $account, 'points' => is_array($points) ? $points : array(), 'rank' => (int)$rank);

		return true;
	}

	protected function fr_cap_person()
	{
		$account = $this->fr_person['account'];
		$points = $this->fr_person['points'];
		$rank = $this->fr_person['rank'];
		$time = qa_html(qa_time_to_string(max(1, qa_opt('db_time') - $account['created'])));
		$level = $account['level'] > QA_USER_LEVEL_BASIC ? qa_html(qa_user_level_string($account['level'])) . '. ' : '';

		$this->output('<header class="fr-person">', $this->fr_face($account, 64, false), '<div>');
		$this->fr_heading(qa_html($account['handle']));
		$this->output('<p>' . $level . ($rank ? $this->fr_t('ranked_member', $this->fr_number($rank), $time) : $this->fr_t('member_for', $time)) . '</p>', '</div>');
		if (qa_opt('allow_private_messages') && qa_is_logged_in() && qa_get_logged_in_userid() != $account['userid'] && !($account['flags'] & QA_USER_FLAGS_NO_MESSAGES))
			$this->output('<a class="fr-btn" href="' . qa_path_html('message/' . $account['handle']) . '">' . $this->fr_t('send_message') . '</a>');
		$this->fr_follow();
		$this->output('</header>');

		$this->output('<ul class="fr-nums">');
		foreach (array('points' => 'point', 'qposts' => 'question', 'aposts' => 'answer', 'aselecteds' => 'best') as $key => $word) {
			$n = isset($points[$key]) ? (int)$points[$key] : 0;
			$this->output('<li class="fr-num-' . $word . '"><b>' . $this->fr_number($n) . '</b>' . $this->fr_t($word === 'best' || $n == 1 ? $word : $word . 's') . '</li>');
		}
		$this->output('</ul>');
	}


	// ---- Empty pages ----

	protected function fr_recent_link()
	{
		return '<a href="' . qa_path_html('questions') . '">' . $this->fr_t('recent_questions') . '</a>';
	}

	protected function fr_empty($icon, $title, $html, $link = '')
	{
		$this->output('<div class="fr-empty">' . frost_svg($icon), $title === '' ? '' : '<h2>' . $title . '</h2>', $html, '<p class="fr-go">' . $link);
		$this->fr_ask_button();
		$this->output('</p>', '</div>');
	}

	/**
	 * What to do next when a list has no questions. The page heading already says that there are none.
	 */
	protected function fr_nothing()
	{
		if ($this->template === 'search') {
			if (!strlen((string)qa_get('q')))
				return;
			$html = '';
			foreach (array_slice(array_keys(frost_popular_tags()), 0, 6) as $tag)
				$html .= $this->fr_tag($tag);
			$this->fr_empty('search', '', '<p>' . $this->fr_t('no_match_text') . '</p><div class="fr-tags">' . $html . '</div>');
		} elseif ($this->template === 'unanswered' || $this->fr_filter === 'unanswered')
			$this->fr_empty('check', $this->fr_t('all_answered'), '<p>' . $this->fr_t('all_answered_text') . '</p>', $this->fr_recent_link());
		elseif (strpos($this->template, 'user') === 0)
			$this->output('<p class="fr-none">' . $this->fr_t('nothing_here') . '</p>');
		else {
			$request = $this->template === 'tag' ? 'tags' : 'categories';
			$link = $this->template === 'tag' || count($this->fr_category_ids()) ? '<a href="' . qa_path_html($request) . '">' . qa_lang_html('main/nav_' . $request) . '</a>' : '';
			$this->fr_empty('say', '', '<p>' . $this->fr_t('be_first') . '</p>', $link);
		}
	}

	protected function fr_tag($tag)
	{
		return '<a class="qa-tag-link" href="' . qa_path_html('tag/' . $tag) . '">' . qa_html($tag) . '</a>';
	}


	// ---- People ----

	/**
	 * Avatar at a given size: the person's picture, or a square with their initial. $prefix 'o' reads the
	 * other person in activity lists.
	 */
	protected function fr_face($raw, $size, $link = true, $prefix = '', $name = null)
	{
		$get = function ($key) use ($raw, $prefix) {
			return isset($raw[$prefix . $key]) ? $raw[$prefix . $key] : null;
		};
		$handle = $get('handle');
		$html = null;

		if (QA_FINAL_EXTERNAL_USERS) {
			if ($get('userid') !== null)
				$html = qa_get_external_avatar_html($get('userid'), $size * 2, false);
		} elseif (strlen((string)$handle))
			$html = qa_get_user_avatar_html($get('flags'), $get('email'), $handle, $get('avatarblobid'), $get('avatarwidth'), $get('avatarheight'), $size * 2);

		$inner = '';
		if (strlen((string)$html) && preg_match('/<img[^>]*>/', $html, $match))
			$inner = str_replace('<img', '<img loading="lazy"', $match[0]);

		return $this->fr_square($inner, strlen((string)$handle) ? $handle : $name, $size, $link && strlen((string)$handle) && !QA_FINAL_EXTERNAL_USERS ? qa_path_html('user/' . $handle) : null);
	}

	protected function fr_square($image, $name, $size, $url = null)
	{
		$name = trim((string)$name);
		if ($image === '')
			$image = $name === '' ? frost_svg('person') : qa_html(frost_initial($name));
		$tag = $url === null ? 'span' : 'a';

		return '<' . $tag . ' class="fr-av" style="--s:' . $size . 'px"' . ($url === null ? '' : ' href="' . $url . '" tabindex="-1"') . ' aria-hidden="true">' . $image . '</' . $tag . '>';
	}

	public function avatar($item, $class, $prefix = null)
	{
		if ($class === 'qa-c-item' || (!isset($item['raw']) && !isset($item['avatar'])))
			return;

		$raw = isset($item['raw']) && is_array($item['raw']) ? $item['raw'] : array();
		if (isset($raw['fromhandle'])) {
			foreach (array('handle', 'flags', 'email', 'avatarblobid', 'avatarwidth', 'avatarheight') as $key)
				$raw[$key] = isset($raw['from' . $key]) ? $raw['from' . $key] : null;
		}
		$name = isset($item['who']['data']) ? strip_tags($item['who']['data']) : (isset($item['label']) ? strip_tags($item['label']) : '');
		if (isset($raw['handle']) || !isset($item['avatar']))
			$html = $this->fr_face($raw, 40, true, '', $name);
		else
			$html = $this->fr_square(preg_match('/<img[^>]*>/', $item['avatar'], $match) ? $match[0] : '', $name, 40);
		$this->output('<span class="' . $class . '-avatar">', $html, '</span>');
	}


	// ---- Question lists: votes, answers and views as text beside the title ----

	public function q_list_item($q_item)
	{
		$raw = isset($q_item['raw']) ? $q_item['raw'] : array();
		$plain = $this->template === 'admin' || !empty($q_item['form']) || !isset($raw['acount']); // lists for moderators

		$this->output('<div class="qa-q-list-item' . ($plain ? ' fr-mod' : '') . rtrim(' ' . (isset($q_item['classes']) ? $q_item['classes'] : '')) . '" ' . (isset($q_item['tags']) ? $q_item['tags'] : '') . '>');
		if (!$plain) {
			$this->output('<div class="fr-stats">');
			if (!empty($q_item['vote_view'])) {
				$votes = isset($raw['netvotes']) ? (int)$raw['netvotes'] : 0;
				$this->output('<b>' . $this->fr_short($votes) . ' ' . $this->fr_t(abs($votes) == 1 ? 'vote' : 'votes') . '</b>');
			}
			$n = (int)$raw['acount'];
			$solved = isset($raw['selchildid']);
			$this->output('<span class="fr-ans ' . ($solved ? 'fr-solved" title="' . $this->fr_t('solved') : ($n ? 'fr-some' : 'fr-zero')) . '">' . ($solved ? frost_svg('check') : '') . $this->fr_count($n, 'answer') . '</span>');
			if (isset($q_item['views_raw']) || isset($q_item['views'])) {
				$views = isset($raw['views']) ? (int)$raw['views'] : 0;
				$this->output('<span class="fr-views">' . $this->fr_short($views) . ' ' . $this->fr_t($views == 1 ? 'view' : 'views') . '</span>');
			}
			$this->output('</div>');
		}

		$this->output('<div class="qa-q-item-main">');
		$this->q_item_title($q_item);
		$this->q_item_content($q_item);

		$other = isset($raw['opostid']) && array_key_exists('ohandle', $raw);
		$this->output('<div class="fr-meta">');
		if (!empty($q_item['closed']['state']))
			$this->output('<span class="fr-pill">' . $q_item['closed']['state'] . '</span>');
		if (isset($q_item['who']))
			$this->output($this->fr_face($raw, 21, true, $other ? 'o' : '', isset($q_item['who']['data']) ? strip_tags($q_item['who']['data']) : null));
		$this->post_meta($q_item, 'qa-q-item');
		$this->output('</div>');
		$this->post_tags($q_item, 'qa-q-item');
		if ($plain)
			$this->q_item_buttons($q_item);
		$this->output('</div>', '</div> <!-- END qa-q-list-item -->', '');
	}

	public function q_item_title($q_item)
	{
		$this->output('<h2 class="qa-q-item-title" dir="auto"><a href="' . $q_item['url'] . '">' . $q_item['title'] . '</a></h2>');
	}


	// ---- Voting: buttons instead of inputs, so they can hold icons. Also used when a vote is refreshed. ----

	public function post_hover_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-button"' . $this->fr_button_face($element, $post[$element]) . '</button>');
	}

	public function post_disabled_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-disabled" disabled="disabled"' . $this->fr_button_face($element, $post[$element]) . '</button>');
	}

	protected function fr_button_face($element, $tags)
	{
		if ($element === 'select_tags')
			return '>' . frost_svg('check') . '<span>' . $this->fr_t('choose_best') . '</span>';
		if ($element === 'unselect_tags')
			return '><span>' . $this->fr_t('remove_best') . '</span>';

		return (strpos($tags, 'aria-label') === false ? ' aria-label="' . $this->fr_t($element === 'vote_up_tags' ? 'vote_up' : 'vote_down') . '"' : '') .
			'><svg class="fr-arrow" viewBox="0 0 14 18" aria-hidden="true"><path d="' . ($element === 'vote_up_tags' ? 'M7 0l7 10.500H9.500L11 18H3l1.500-7.500H0z' : 'M7 18l7-10.500H9.500L11 0H3l1.500 7.500H0z') . '"></path></svg>';
	}


	// ---- Question page ----

	public function q_view($q_view)
	{
		if (empty($q_view))
			return;

		if (isset($this->content['form_q_edit'])) { // the form shows the question, so only its comments are left
			$this->c_list(isset($q_view['c_list']) ? $q_view['c_list'] : null, 'qa-q-view');
			return;
		}

		$this->output('<div class="qa-q-view fr-post' . (!empty($q_view['hidden']) ? ' qa-q-view-hidden' : '') .
			rtrim(' ' . (isset($q_view['classes']) ? $q_view['classes'] : '')) . '"' . rtrim(' ' . (isset($q_view['tags']) ? $q_view['tags'] : '')) . '>');
		$this->fr_votes($q_view);

		$this->output('<div class="qa-q-view-main">');
		$this->q_view_content($q_view);
		$this->q_view_extra($q_view);
		$this->q_view_follows($q_view);
		$this->q_view_closed($q_view);
		$this->post_tags($q_view, 'qa-q-view');
		$this->fr_end($q_view, 'qa-q-view', 'q_view_buttons');
		$this->c_list(isset($q_view['c_list']) ? $q_view['c_list'] : null, 'qa-q-view');
		$this->c_form(isset($q_view['c_form']) ? $q_view['c_form'] : null);
		$this->output('</div>', '</div> <!-- END qa-q-view -->', '');
	}

	public function a_list_item($a_item)
	{
		$best = !empty($a_item['selected']);
		$raw = isset($a_item['raw']) ? $a_item['raw'] : array();
		$class = !empty($a_item['hidden']) ? ' qa-a-list-item-hidden' : ($best ? ' qa-a-list-item-selected fr-best' : '');

		$this->output('<div class="qa-a-list-item fr-post' . $class . rtrim(' ' . (isset($a_item['classes']) ? $a_item['classes'] : '')) . '" ' . (isset($a_item['tags']) ? $a_item['tags'] : '') .
			' data-votes="' . (isset($raw['netvotes']) ? (int)$raw['netvotes'] : 0) . '" data-time="' . (isset($raw['created']) ? (int)$raw['created'] : 0) . '">');
		$this->fr_votes($a_item, $best);

		$this->output('<div class="qa-a-item-main">');
		$this->error(isset($a_item['error']) ? $a_item['error'] : '');
		$this->a_item_content($a_item);
		$this->fr_end($a_item, 'qa-a-item', 'a_item_buttons');
		$this->c_list(isset($a_item['c_list']) ? $a_item['c_list'] : null, 'qa-a-item');
		$this->c_form(isset($a_item['c_form']) ? $a_item['c_form'] : null);
		$this->output('</div>', '</div> <!-- END qa-a-list-item -->', '');
	}

	/**
	 * The column beside a post: the vote box, and a tick on the best answer.
	 */
	protected function fr_votes($post, $best = false)
	{
		$this->output('<div class="fr-side">');
		if (isset($post['main_form_tags'])) {
			$this->output('<form ' . $post['main_form_tags'] . '>');
			$this->voting($post);
			$this->form_hidden_elements(isset($post['voting_form_hidden']) ? $post['voting_form_hidden'] : null);
			$this->output('</form>');
		} else
			$this->voting($post);
		if ($best)
			$this->output('<div class="fr-tick"><svg viewBox="0 0 46 42" aria-hidden="true"><path d="M1 23l7-6 8 9C24 14 33 6 45 1 34 12 25 25 18 41z"></path></svg>' . $this->fr_t('best_answer') . '</div>');
		$this->output('</div>');
	}

	/**
	 * Under a post: who wrote it, then its buttons.
	 */
	protected function fr_end($post, $class, $buttons)
	{
		$name = isset($post['who']['data']) ? strip_tags($post['who']['data']) : null;
		if (isset($post['who']['prefix']))
			$post['who']['prefix'] = '';

		// on the best answer, "selected ... by" is said once, on the right
		$chosen = !empty($post['selected']) && isset($this->content['q_view']['who']['data']) ? strip_tags($this->content['q_view']['who']['data']) : null;
		if ($chosen !== null && isset($post['raw']['updatetype']) && $post['raw']['updatetype'] === 'S') // QA_UPDATE_SELECTED
			unset($post['what_2']);

		$this->output('<div class="fr-by">', $this->fr_face(isset($post['raw']) ? $post['raw'] : array(), 34, true, '', $name), '<div>');
		$this->post_meta_who($post, $class);
		$this->output('<div>');
		$this->post_meta_what($post, $class);
		$this->post_meta_when($post, $class);
		if (!empty($post['what_2'])) {
			$this->output('<span class="fr-then">' . $post['what_2'] . '</span>');
			$this->output_split(isset($post['when_2']) ? $post['when_2'] : null, $class . '-when');
			$this->output_split(isset($post['who_2']) ? $post['who_2'] : null, $class . '-who');
		}
		$this->output('</div>', '</div>');
		$this->post_meta_flags($post, $class);
		if ($chosen !== null)
			$this->output('<span class="fr-chosen">' . $this->fr_t('chosen_by', $chosen) . '</span>');
		$this->output('</div>');

		$answer = $buttons === 'a_item_buttons';
		if (!$answer && empty($post['form']))
			return;

		$this->output('<div class="fr-acts">');
		if (isset($post['main_form_tags']))
			$this->output('<form ' . $post['main_form_tags'] . '>');
		if ($answer)
			$this->a_selection($post);
		$this->$buttons($post);
		if ($answer && isset($post['what_url']))
			$this->output('<a class="qa-form-light-button fr-link" href="' . $post['what_url'] . '">' . frost_svg('link') . '<span>' . $this->fr_t('link') . '</span></a>');
		if (isset($post['main_form_tags'])) {
			$this->form_hidden_elements(isset($post['buttons_form_hidden']) ? $post['buttons_form_hidden'] : null);
			$this->output('</form>');
		}
		$this->output('</div>');
	}

	public function a_selection($post)
	{
		$this->post_hover_button($post, 'select_tags', '', 'qa-a-select');
		$this->post_hover_button($post, 'unselect_tags', '', 'qa-a-unselect');
	}

	/**
	 * Answering and commenting come first, housekeeping after it.
	 */
	protected function fr_order($post)
	{
		if (!empty($post['form']['buttons'])) {
			$buttons = $post['form']['buttons'];
			$post['form']['buttons'] = array_intersect_key($buttons, array('answer' => 1, 'comment' => 1)) + $buttons;
		}

		return $post;
	}

	public function q_view_buttons($q_view)
	{
		parent::q_view_buttons($this->fr_order($q_view));
	}

	public function a_item_buttons($a_item)
	{
		parent::a_item_buttons($this->fr_order($a_item));
	}

	public function c_item_buttons($c_item)
	{
		$this->fr_no_icons = true;
		parent::c_item_buttons($c_item);
		$this->fr_no_icons = false;
	}

	/**
	 * The small buttons under a post: real buttons, so they can hold an icon. The ones on comments stay plain.
	 */
	public function form_button_data($button, $key, $style)
	{
		if ($style !== 'light' || !isset($button['label'])) {
			parent::form_button_data($button, $key, $style);
			return;
		}

		$icons = array('answer' => 'say', 'comment' => 'say', 'flag' => 'flag', 'unflag' => 'flag', 'clearflags' => 'flag', 'edit' => 'edit', 'retagcat' => 'tag', 'hide' => 'hide', 'reshow' => 'hide',
			'close' => 'close', 'reopen' => 'close', 'delete' => 'bin', 'follow' => 'ask', 'approve' => 'check', 'reject' => 'hide', 'claim' => 'person');
		$tags = isset($button['tags']) ? $button['tags'] : '';
		$icon = isset($icons[$key]) && !$this->fr_no_icons ? frost_svg($icons[$key]) : '';

		$this->output('<button type="submit" ' . $tags . ' value="' . $button['label'] . '" title="' . (isset($button['popup']) ? $button['popup'] : '') .
			'" class="qa-form-light-button qa-form-light-button-' . $key . '">' . $icon . '<span>' . $button['label'] . '</span></button>');
	}

	public function a_form($a_form)
	{
		if (empty($a_form))
			return;

		$this->output('<div class="qa-a-form"' . (isset($a_form['id']) ? (' id="' . $a_form['id'] . '"') : '') . (!empty($a_form['collapse']) ? ' style="display:none;"' : '') . '>');
		$this->form($a_form);
		$this->c_list(isset($a_form['c_list']) ? $a_form['c_list'] : null, 'qa-a-item');
		$this->output('</div> <!-- END qa-a-form -->', '');
	}

	/**
	 * After the answers: an invitation to write one. It makes way for the form (see the stylesheet).
	 */
	protected function fr_know()
	{
		$form = isset($this->content['a_form']) ? $this->content['a_form'] : null;
		if ($this->template !== 'question' || !isset($form['id']) || $form['id'] !== 'anew' || empty($form['collapse']))
			return;

		if (isset($form['tags']))
			$button = '<button type="button" class="fr-btn" data-fr-answer>' . $this->fr_t('write_answer') . '</button>';
		else {
			$links = qa_is_logged_in() ? array() : qa_get_login_links(qa_path_to_root(), qa_path(qa_request(), null, ''));
			if (empty($links['login']))
				return;
			$button = '<a class="fr-btn" href="' . qa_html($links['login']) . '">' . $this->fr_t('write_answer') . '</a>';
		}

		$this->output('<div class="fr-know fr-invite"><p><b>' . $this->fr_t(empty($this->content['a_list']['as']) ? 'know' : 'know_better') . '</b>' . $this->fr_t('know_text') . '</p>' . $button . '</div>');
	}


	// ---- Similar questions on the ask page ----

	public function q_ask_similar($q_list, $pretext = '')
	{
		if (!count($q_list))
			return;

		$block = qa_get_block_words_preg();
		$this->output('<div class="qa-ask-similar">', '<p class="qa-ask-similar-title">' . $this->fr_t('already_asked') . '</p>', '<ul>');
		foreach ($q_list as $q)
			$this->output('<li><a href="' . qa_q_path_html($q['postid'], $q['title']) . '" target="_blank">' . qa_html(qa_block_words_replace($q['title'], $block)) . '</a></li>');
		$this->output('</ul>', '</div>');
	}


	// ---- Users ----

	public function ranking($ranking)
	{
		if (isset($ranking['type'], $ranking['items']) && $ranking['type'] === 'users') {
			$points = !isset($ranking['sort']) || $ranking['sort'] === 'points';
			foreach ($ranking['items'] as $key => $item) {
				$ranking['items'][$key]['avatar'] = isset($item['avatar']) ? $item['avatar'] : ''; // so everyone gets one
				if ($points && isset($item['score']))
					$ranking['items'][$key]['score'] = $item['score'] . ' ' . $this->fr_t($item['score'] === '1' ? 'point' : 'points');
			}
		}

		parent::ranking($ranking);
	}


	// ---- Categories ----

	/**
	 * A box for every top category, with its sub-categories inside.
	 */
	protected function fr_all_categories()
	{
		$children = array();
		foreach (frost_categories() as $category)
			$children[$category['parent'] ? $category['parent'] : 0][] = $category;

		$this->output('<ul class="fr-cats">');
		foreach (isset($children[0]) ? $children[0] : array() as $category) {
			$this->output('<li><a class="fr-cat" href="' . $category['url'] . '">' . qa_html($category['title']) . '</a><small>' . $this->fr_count($category['count'], 'question') . '</small>');
			if ($category['about'] !== '')
				$this->output('<p>' . qa_html($category['about']) . '</p>');
			$html = $this->fr_subcategories($children, $category['id']);
			$this->output($html === '' ? '' : '<div class="fr-kids">' . $html . '</div>', '</li>');
		}
		$this->output('</ul>');
	}

	protected function fr_subcategories($children, $id)
	{
		$html = '';
		foreach (isset($children[$id]) ? $children[$id] : array() as $category)
			$html .= '<a href="' . $category['url'] . '">' . qa_html($category['title']) . '<i>' . $this->fr_number($category['count']) . '</i></a>' . $this->fr_subcategories($children, $category['id']);

		return $html;
	}


	// ---- Side column ----

	/**
	 * Is a standard widget already placed somewhere? Then the theme does not add its own version.
	 */
	protected function fr_has_widget($classname)
	{
		if (!empty($this->content['widgets'])) {
			foreach ($this->content['widgets'] as $region) {
				foreach ($region as $place) {
					foreach ($place as $module) {
						if ($module instanceof $classname)
							return true;
					}
				}
			}
		}

		return false;
	}

	public function sidepanel()
	{
		$html = $this->fr_capture('fr_rail');
		if ($html !== '') {
			$this->output('<aside class="qa-sidepanel">');
			$this->output_raw($html);
			$this->output('</aside>', '');
		}
	}

	protected function fr_rail()
	{
		$question = $this->template === 'question' && isset($this->content['q_view']['raw']);
		$lists = in_array($this->template, array('qa', 'questions', 'hot', 'unanswered', 'activity', 'tag', 'search'));
		$account = in_array($this->template, array('login', 'register', 'forgot', 'reset', 'confirm'));

		$this->widgets('side', 'top');
		if ($this->template === 'ask') {
			$html = '';
			foreach (array('tip_1', 'tip_2', 'tip_3', 'tip_4') as $tip)
				$html .= '<li>' . $this->fr_t($tip) . '</li>';
			$this->fr_box($this->fr_t('tips_title'), 'tip', '<ol class="fr-tips">' . $html . '</ol>');
		} elseif ($question) {
			$this->fr_rail_about();
			if (frost_opt('related') && !$this->fr_has_widget('qa_related_qs'))
				$this->fr_rail_related();
		}
		if ($this->template !== 'ask' && (!$question || !qa_is_logged_in()) && frost_opt('welcome'))
			$this->fr_rail_welcome($account);
		$this->widgets('side', 'high');

		if ($lists) {
			if (frost_opt('help') && $this->template !== 'unanswered' && $this->fr_filter !== 'unanswered')
				$this->fr_rail_help();
			if (frost_opt('cats') && !$this->fr_has_widget('qa_category_list'))
				$this->fr_rail_categories();
		}
		if ($lists || preg_match('/^(user|categories)/', $this->template)) {
			if (frost_opt('tags') && !$this->fr_has_widget('qa_tag_cloud'))
				$this->fr_rail_tags();
		}
		if ($lists && frost_opt('users') && !QA_FINAL_EXTERNAL_USERS)
			$this->fr_rail_users();

		$this->widgets('side', 'low');
		if (isset($this->content['sidepanel']))
			$this->output_raw($this->content['sidepanel']);
		if ($lists)
			$this->feed();
		$this->widgets('side', 'bottom');
	}

	protected function fr_box($title, $icon, $html, $class = '', $request = null)
	{
		$this->output('<section class="fr-box' . rtrim(' ' . $class) . '">', '<header>' . frost_svg($icon) . '<h2>' . $title . '</h2>' .
			($request === null ? '' : '<a href="' . qa_path_html($request) . '" aria-label="' . $this->fr_t('see_all') . ': ' . $title . '">' . $this->fr_t('see_all') . '</a>') . '</header>');
		$this->output_raw('<div class="fr-in-box">' . $html . '</div>');
		$this->output('</section>');
	}

	/**
	 * The site's own side bar text (Admin > Layout), with how much there is on the site.
	 */
	protected function fr_rail_welcome($account)
	{
		$user = qa_is_logged_in() && !QA_FINAL_EXTERNAL_USERS;
		$this->output('<section class="fr-box fr-welcome">', '<header><h2>' . ($user ? $this->fr_t('welcome_back', qa_html(qa_get_logged_in_handle())) : $this->fr_t('welcome')) . '</h2></header>', '<div class="fr-in-box">');
		$this->sidebar();

		$links = isset($this->content['navigation']['user']) ? $this->content['navigation']['user'] : array();
		if (!qa_is_logged_in() && !$account && isset($links['login']['url'])) {
			$this->output('<p class="fr-join">' . (isset($links['register']['url']) ? '<a class="fr-btn" href="' . $links['register']['url'] . '">' . $links['register']['label'] . '</a>' : '') .
				'<a href="' . $links['login']['url'] . '">' . $links['login']['label'] . '</a></p>');
		}

		$this->output('<ul class="fr-totals">');
		foreach (array('question' => 'cache_qcount', 'answer' => 'cache_acount', 'member' => 'cache_userpointscount') as $word => $option) {
			$n = (int)qa_opt($option);
			$this->output('<li><b>' . $this->fr_short($n) . '</b>' . $this->fr_t($n == 1 ? $word : $word . 's') . '</li>');
		}
		$this->output('</ul>', '</div>', '</section>');
	}

	protected function fr_question_links($questions, $asked = false)
	{
		$block = qa_get_block_words_preg();
		$html = '';
		foreach ($questions as $q) {
			$html .= '<li><a href="' . qa_q_path_html($q['postid'], $q['title']) . '" dir="auto">' . qa_html(qa_block_words_replace($q['title'], $block)) . '</a>' .
				($asked ? '<small>' . $this->fr_t('asked_no_answers', $this->fr_when(array('when' => qa_when_to_html($q['created'], qa_opt('show_full_date_days'))))) . '</small>' : '') . '</li>';
		}

		return '<ul class="fr-qs">' . $html . '</ul>';
	}

	protected function fr_rail_help()
	{
		$waiting = qa_db_single_select(qa_db_unanswered_qs_selectspec(null, null, 0, null, false, false, 2));
		if (count($waiting))
			$this->fr_box($this->fr_t('can_you_help'), 'help', $this->fr_question_links($waiting, true), 'fr-help', 'unanswered');
	}

	/**
	 * The busiest top categories, at most eight, so the box stays short however many there are.
	 */
	protected function fr_rail_categories()
	{
		$tops = array();
		foreach (frost_categories() as $category) {
			if (!$category['parent'])
				$tops[] = $category;
		}
		if (!count($tops))
			return;
		if (count($tops) > 8) {
			usort($tops, function ($a, $b) {
				return $b['count'] - $a['count'];
			});
			$tops = array_slice($tops, 0, 8);
		}

		$html = '';
		foreach ($tops as $category)
			$html .= '<li><a href="' . $category['url'] . '"><span>' . qa_html($category['title']) . '</span><i>' . $this->fr_short($category['count']) . '</i></a></li>';
		$this->fr_box(qa_lang_html('main/nav_categories'), 'categories', '<ul class="fr-keys">' . $html . '</ul>', '', 'categories');
	}

	protected function fr_rail_tags()
	{
		$html = '';
		foreach (array_keys(frost_popular_tags()) as $tag)
			$html .= $this->fr_tag($tag);
		if ($html !== '')
			$this->fr_box($this->fr_t('popular_tags'), 'tag', '<div class="fr-tags">' . $html . '</div>', '', 'tags');
	}

	protected function fr_rail_users()
	{
		$users = array();
		foreach (qa_db_single_select(qa_db_top_users_selectspec(0, 4)) as $user) {
			if ($user['points'] > 0)
				$users[] = $user;
		}
		if (!count($users))
			return;

		$html = '';
		foreach ($users as $i => $user) {
			$html .= '<li><i>' . ($i + 1) . '</i>' . $this->fr_face($user, 34, false) . '<span>' . qa_get_one_user_html($user['handle'], false) .
				'<small>' . $this->fr_count((int)$user['points'], 'point') . '</small><s style="--p:' . (int)round($user['points'] / $users[0]['points'] * 100) . '%"></s></span></li>';
		}
		$this->fr_box($this->fr_t('top_users'), 'top', '<ol class="fr-users">' . $html . '</ol>', '', 'users');
	}

	protected function fr_rail_about()
	{
		$q_view = $this->content['q_view'];
		$facts = array();
		$when = $this->fr_when($q_view);
		if ($when !== '')
			$facts['asked'] = $when;
		if (isset($q_view['raw']['views']) && qa_opt('do_count_q_views'))
			$facts['views_title'] = $this->fr_number($q_view['raw']['views']);
		$facts['answers_title'] = $this->fr_number($q_view['raw']['acount']);

		$html = '';
		foreach ($facts as $key => $value)
			$html .= '<li><span>' . $this->fr_t($key) . '</span><b>' . $value . '</b></li>';
		$this->fr_box($this->fr_t('about_question'), 'info', '<ul class="fr-facts">' . $html . '</ul>');
	}

	protected function fr_rail_related()
	{
		require_once QA_INCLUDE_DIR . 'app/format.php';
		require_once QA_INCLUDE_DIR . 'app/options.php';

		$questions = qa_db_single_select(qa_db_related_qs_selectspec(null, $this->content['q_view']['raw']['postid'], 5));
		$least = qa_match_to_min_score(qa_opt('match_related_qs'));
		foreach ($questions as $key => $question) {
			if ($question['score'] < $least)
				unset($questions[$key]);
		}
		if (count($questions))
			$this->fr_box(qa_lang_html('main/related_qs_title'), 'questions', $this->fr_question_links($questions));
	}

	public function feed()
	{
		if (!empty($this->content['feed']['url']))
			$this->output('<section class="fr-box fr-rss"><a href="' . $this->content['feed']['url'] . '">' . frost_svg('rss') . '<span>' . $this->content['feed']['label'] . '</span></a></section>');
	}


	// ---- Footer ----

	public function footer()
	{
		$this->output('<footer class="qa-footer">');
		$this->widgets('full', 'bottom');
		$this->output('<div class="fr-w fr-foot">', '<div class="fr-site">', '<b>' . qa_html(qa_opt('site_title')) . '</b>');
		$about = trim((string)qa_opt('home_description'));
		$this->output('<p>' . ($about === '' ? $this->fr_t('tagline') : qa_html($about)) . '</p>');
		$this->fr_ask_button();
		$this->output('</div>');

		$main = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		unset($main['admin'], $main['ask']);
		$questions = array_intersect_key($main, array('activity' => 1, 'questions' => 1, 'hot' => 1, 'unanswered' => 1));
		$this->fr_foot_column(qa_lang_html('main/nav_qs'), $questions);
		$this->fr_foot_column($this->fr_t('browse'), array_slice(array_diff_key($main, $questions), 0, 6));

		$this->output('<div>', '<h2>' . $this->fr_t('more') . '</h2>');
		$this->nav('footer');
		if (!empty($this->content['feed']['url']))
			$this->output('<ul><li><a href="' . $this->content['feed']['url'] . '">RSS</a></li></ul>');
		$this->output('</div>', '</div>');
		$this->attribution();
		$this->output('</footer> <!-- END qa-footer -->', '');
	}

	protected function fr_foot_column($title, $links)
	{
		$html = '';
		foreach ($links as $link) {
			if (isset($link['url']))
				$html .= '<li><a href="' . $link['url'] . '">' . $link['label'] . '</a></li>';
		}
		if ($html !== '')
			$this->output('<div>', '<h2>' . $title . '</h2>', '<ul>' . $html . '</ul>', '</div>');
	}

	public function attribution()
	{
		$this->output(
			'<div class="qa-attribution">', '<div class="fr-w">',
			'<span>Powered by <a href="http://www.question2answer.org/">Question2Answer</a></span>',
			'<span>' . $this->fr_t('theme_by', '<a href="https://github.com/prothoughts">ProThoughts</a>') . '</span>',
			'</div>', '</div>'
		);
	}
}

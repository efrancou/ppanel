<?php
/*
 * HTTP client of the ISPConfig panel with its own session (cookie jar). The panel loads pages by AJAX; a page
 * like "sites/web_vhost_domain_edit.php" returns the HTML of the content area. A form save that succeeds
 * answers with a redirect (302), a failed validation shows the form again with the errors in div.alert-danger.
 */

class PanelError extends Exception {
}

class PanelResponse {
	public $status;
	public $headers;
	public $body;

	public function __construct($status, $headers, $body) {
		$this->status = $status;
		$this->headers = $headers;
		$this->body = $body;
	}

	public function location() {
		return isset($this->headers['location']) ? $this->headers['location'] : null;
	}

	/* The text of the error box of a tform page, '' when there is none */
	public function formErrors() {
		if(!preg_match('/<div class=\'alert alert-danger[^>]*>(.*?)<\/ul>/s', $this->body, $m)) return '';
		return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<br', ' <br', $m[1])))));
	}

	/* PHP errors printed into the page (display_errors on) */
	public function phpErrors() {
		preg_match_all('/<b>(Fatal error|Parse error|Warning|Notice|Deprecated)<\/b>:.*?(<br|\n)/s', $this->body, $m);
		return array_map('strip_tags', $m[0]);
	}
}

/*
 * PHP messages of the panel written since the object was created. The panel runs as php-cgi (mod_fcgid) without
 * display_errors, its messages go to the Apache error log. Warnings, notices and deprecations are only logged with
 * $conf['error_reporting'] = E_ALL in interface/lib/config.inc.local.php (tests/docker sets it).
 * The log is shared: messages of panel requests of parallel tests show up as well.
 */
class PanelErrorLog {
	private $file;
	private $offset;

	public function __construct($file = '/var/log/apache2/error.log') {
		$this->file = $file;
		$this->offset = $this->size();
	}

	private function size() {
		clearstatcache();
		return is_file($this->file) ? filesize($this->file) : 0;
	}

	/* array('errors' => array(...), 'notices' => array(...)), notices = Warning, Notice and Deprecated (ISPConfig has many of them) */
	public function newMessages() {
		$size = $this->size();
		// log rotated
		if($size < $this->offset) $this->offset = 0;
		$text = $size > $this->offset ? file_get_contents($this->file, false, null, $this->offset, $size - $this->offset) : '';
		$messages = array('errors' => array(), 'notices' => array());
		foreach(explode("\n", $text) as $line) {
			if(!preg_match('/PHP (Fatal error|Parse error|Recoverable fatal error|Warning|Notice|Deprecated):\s+(.*?)(, referer: .*)?$/', $line, $m)) continue;
			$messages[in_array($m[1], array('Warning', 'Notice', 'Deprecated')) ? 'notices' : 'errors'][] = $m[1].': '.$m[2];
		}
		return $messages;
	}
}

class PanelClient {
	private $base;
	private $cookie_file;

	public function __construct($base) {
		$this->base = rtrim($base, '/');
		$this->cookie_file = tempnam(sys_get_temp_dir(), 'ispc-test-cookie');
	}

	public function __destruct() {
		if(is_file($this->cookie_file)) unlink($this->cookie_file);
	}

	/* GET or POST of a panel path ("client/client_list.php"), redirects are not followed */
	public function request($path, $query = array(), $post = null) {
		$url = $this->base.'/'.ltrim($path, '/').($query ? '?'.http_build_query($query) : '');
		$headers = array();
		$ch = curl_init($url);
		curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,
			CURLOPT_COOKIEFILE => $this->cookie_file, CURLOPT_COOKIEJAR => $this->cookie_file, CURLOPT_TIMEOUT => 30,
			CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers) {
				$parts = explode(':', $line, 2);
				if(count($parts) == 2) $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
				return strlen($line);
			}));
		if($post !== null) {
			curl_setopt($ch, CURLOPT_POST, true);
			// a CURLFile value (file upload) needs multipart/form-data, the other fields must then be strings
			$upload = array_filter($post, function ($v) { return $v instanceof CURLFile; });
			curl_setopt($ch, CURLOPT_POSTFIELDS, $upload ? $post : http_build_query($post));
		}
		$body = curl_exec($ch);
		if($body === false) throw new PanelError("$url: ".curl_error($ch));
		// the cookie jar is written when the handle is closed (curl_close() has no effect since PHP 8)
		$status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
		unset($ch);
		return new PanelResponse($status, $headers, $body);
	}

	public function get($path, $query = array()) {
		return $this->request($path, $query);
	}

	public function post($path, $fields, $query = array()) {
		return $this->request($path, $query, $fields);
	}

	public function login($username, $password) {
		$this->get('login/');
		$r = $this->post('login/index.php', array('username' => $username, 'password' => $password, 's_mod' => 'login', 's_pg' => 'index'));
		// success: redirect to the panel, failure: the login form with the error (users with 2FA are not supported)
		if(!($r->status == 302 && $r->location() == '../index.php') && !preg_match('/^(HEADER|LOGIN)_REDIRECT:/', trim($r->body))) {
			throw new PanelError("login of $username failed: ".substr(trim(strip_tags($r->body)), 0, 300));
		}
	}

	public function logout() {
		$this->get('login/logout.php');
	}

	/* The panel session ID of this client (cookie ISPCSESS), null without a session */
	public function sessionId() {
		// Netscape cookie file: domain, flag, path, secure, expiry, name, value; HttpOnly lines start with #HttpOnly_
		foreach(file($this->cookie_file, FILE_IGNORE_NEW_LINES) as $line) {
			$f = explode("\t", $line);
			if(count($f) == 7 && $f[5] == 'ISPCSESS') return $f[6];
		}
		return null;
	}

	/* "Login as" a client (admin, or the reseller of the client): the "Yes" button of login/login_as.php */
	public function loginAs($client_id) {
		$this->submitLoginAs($this->get('login/login_as.php', array('cid' => (int)$client_id)));
	}

	/* Back to the admin or reseller after loginAs(): the re-login button of login/logout.php */
	public function switchBack() {
		$this->submitLoginAs($this->get('login/logout.php'));
	}

	private function submitLoginAs($page) {
		$r = $this->post('login/index.php', self::formFields($page->body));
		if(!preg_match('/^LOGIN_REDIRECT:/', trim($r->body))) {
			throw new PanelError('login as failed: '.substr(trim(strip_tags($page->body.' '.$r->body)), 0, 300));
		}
	}

	/* The values a browser would submit for the first form of a page: inputs, selects, textareas */
	public static function formFields($html) {
		$fields = array();
		$doc = new DOMDocument();
		libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
		libxml_clear_errors();
		$xpath = new DOMXPath($doc);
		foreach($xpath->query('//input[@name] | //select[@name] | //textarea[@name]') as $el) {
			$name = $el->getAttribute('name');
			if($el->hasAttribute('disabled')) continue;
			if($el->nodeName == 'input') {
				$type = strtolower($el->getAttribute('type'));
				if(in_array($type, array('submit', 'button', 'reset', 'file', 'image'))) continue;
				if(in_array($type, array('checkbox', 'radio')) && !$el->hasAttribute('checked')) continue;
				$value = $el->getAttribute('value');
			} elseif($el->nodeName == 'textarea') {
				$value = $el->textContent;
			} else {
				$selected = array();
				$first = null;
				foreach($xpath->query('.//option', $el) as $opt) {
					$v = $opt->hasAttribute('value') ? $opt->getAttribute('value') : $opt->textContent;
					if($first === null) $first = $v;
					if($opt->hasAttribute('selected')) $selected[] = $v;
				}
				if($el->hasAttribute('multiple')) {
					$value = $selected;
				} else {
					$value = $selected ? $selected[0] : $first;
				}
				if($value === null) continue;
			}
			if(substr($name, -2) == '[]') {
				$fields[substr($name, 0, -2)] = array_merge(isset($fields[substr($name, 0, -2)]) ? $fields[substr($name, 0, -2)] : array(), (array)$value);
			} else {
				$fields[$name] = $value;
			}
		}
		return $fields;
	}

	/*
	 * Loads a tform page (new record: $id = 0), changes $fields and submits it as the browser does, incl. the CSRF
	 * token of the page. $tab selects the tab. Returns the PanelResponse of the save; ok = $r->status == 302.
	 */
	public function submitForm($path, $id, $fields, $tab = null) {
		$query = array();
		if($id) $query['id'] = $id;
		if($tab !== null) $query['next_tab'] = $tab;
		$page = $this->get($path, $query);
		if($page->status != 200) throw new PanelError("$path: HTTP {$page->status}");
		$form = self::formFields($page->body);
		if(!isset($form['_csrf_id'])) throw new PanelError("$path: no form with a CSRF token: ".substr(strip_tags($page->body), 0, 300));
		// a field that is not in the form (e.g. another tab) would be ignored by the panel, the save still answers 302
		// unchecked checkboxes are not in $form, so take the names from the HTML
		preg_match_all('/\sname=["\']([^"\'\[]+)/', $page->body, $m);
		$missing = array_diff(array_keys($fields), $m[1]);
		if($missing) throw new PanelError("$path".($tab !== null ? " tab $tab" : '').': fields not in the form: '.implode(', ', $missing));
		$form = array_merge($form, $fields);
		// as the "Save" button of the panel: no next tab
		$form['next_tab'] = '';
		return $this->post($path, $form);
	}

	/* Deletes a record through the delete link of its list page (incl. the CSRF token of the list) */
	public function deleteFromList($list_path, $del_path, $id) {
		$list = $this->get($list_path);
		$pattern = '/'.preg_quote($del_path, '/').'\?id='.(int)$id.'&(?:amp;)?_csrf_id=([^&\']+)&(?:amp;)?_csrf_key=([^&\']+)/';
		if(!preg_match($pattern, $list->body, $m)) throw new PanelError("no delete link for id $id in $list_path");
		return $this->get($del_path, array('id' => (int)$id, '_csrf_id' => html_entity_decode($m[1]), '_csrf_key' => html_entity_decode($m[2])));
	}
}

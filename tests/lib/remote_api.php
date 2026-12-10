<?php
/* Client of the JSON remote API (remote/json.php) */

class RemoteApiError extends Exception {
}

class RemoteApiClient {
	private $url;
	private $session_id;

	public function __construct($url) {
		$this->url = $url;
	}

	/* Calls a function without the session, returns the decoded answer array(code, message, response) */
	public function raw($method, $params) {
		$ch = curl_init($this->url.'?'.$method);
		curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($params),
			CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_TIMEOUT => 30));
		$body = curl_exec($ch);
		if($body === false) throw new RemoteApiError("$method: ".curl_error($ch));
		$answer = json_decode($body, true);
		if(!is_array($answer) || !isset($answer['code'])) throw new RemoteApiError("$method: invalid answer: ".substr($body, 0, 500));
		return $answer;
	}

	/* Calls a function with the session, returns the response, throws RemoteApiError when the code is not "ok" */
	public function call($method, $params = array()) {
		$answer = $this->raw($method, array_merge(array('session_id' => $this->session_id), $params));
		if($answer['code'] !== 'ok') throw new RemoteApiError("$method: ".$answer['message']);
		return $answer['response'];
	}

	public function login($username, $password) {
		$answer = $this->raw('login', array('username' => $username, 'password' => $password));
		if($answer['code'] !== 'ok') throw new RemoteApiError('login failed: '.$answer['message']);
		$this->session_id = $answer['response'];
	}

	public function logout() {
		if($this->session_id) {
			try {
				$this->call('logout');
			} catch(RemoteApiError $e) {
			}
			$this->session_id = null;
		}
	}
}

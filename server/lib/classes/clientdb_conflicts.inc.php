<?php

/*
Copyright (c) 2026, Till Brehm, projektfarm Gmbh
All rights reserved.

Redistribution and use in source and binary forms, with or without modification,
are permitted provided that the following conditions are met:

    * Redistributions of source code must retain the above copyright notice,
      this list of conditions and the following disclaimer.
    * Redistributions in binary form must reproduce the above copyright notice,
      this list of conditions and the following disclaimer in the documentation
      and/or other materials provided with the distribution.
    * Neither the name of ISPConfig nor the names of its contributors
      may be used to endorse or promote products derived from this software without
      specific prior written permission.

THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE DISCLAIMED.
IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT,
INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING,
BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF
LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE
OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE,
EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
*/

/*
	Client database records whose name was refused on this server (the database existed already).
	A slave server can not correct the record in the master database, so the next changes of the
	record still carry the refused name. They are applied to the database the record has on this
	server instead, or skipped when it has none. Stored in server/temp/clientdb_conflicts.json.
*/

class clientdb_conflicts {

	private function file() {
		return dirname(__FILE__) . '/../../temp/clientdb_conflicts.json';
	}

	private function load() {
		$file = $this->file();
		$entries = is_file($file) ? json_decode(file_get_contents($file), true) : array();
		return is_array($entries) ? $entries : array();
	}

	private function save($entries) {
		$file = $this->file();
		if(empty($entries)) {
			if(is_file($file)) unlink($file);
			return;
		}
		file_put_contents($file, json_encode($entries));
		chmod($file, 0600);
	}

	//* $own: the database the record has on this server, '' when it has none
	public function add($database_id, $refused_name, $own) {
		if((int)$database_id < 1 || (string)$refused_name === '') return;
		$entries = $this->load();
		$entries[(int)$database_id] = array('name' => $refused_name, 'own' => $own);
		$this->save($entries);
	}

	//* The data of an update or delete event to apply on this server, false when the record has no database here
	public function apply($data) {
		global $app;

		$record = is_array($data['old'] ?? null) ? $data['old'] : $data['new'];
		$id = (int)$record['database_id'];
		$entries = $this->load();
		if(!isset($entries[$id])) return $data;
		$entry = $entries[$id];

		//* the master record no longer has the refused name
		if(!is_array($data['old'] ?? null) || $data['old']['database_name'] !== $entry['name']) {
			unset($entries[$id]);
			$this->save($entries);
			return $data;
		}

		$deleted = !is_array($data['new'] ?? null);
		$renamed = !$deleted && $data['new']['database_name'] !== $entry['name'];

		//* a record without a database on this server gets none, until it is deleted
		if($entry['own'] === '') {
			if($deleted) unset($entries[$id]);
			else $entries[$id]['name'] = $data['new']['database_name'];
			$this->save($entries);
			if(!$deleted) $app->log('Database record ' . $id . ' has no database on this server, the name ' . $entry['name'] . ' belongs to an existing database. Delete the record.', LOGLEVEL_WARN);
			return false;
		}

		//* a delete or a new name ends the entry, a refused new name adds it again
		if($deleted || $renamed) {
			unset($entries[$id]);
			$this->save($entries);
		}

		$data['old']['database_name'] = $entry['own'];
		if(!$deleted && !$renamed) {
			$data['new']['database_name'] = $entry['own'];
			$app->log('Database record ' . $id . ' names ' . $entry['name'] . ', its database on this server is ' . $entry['own'] . '. Set the name back to ' . $entry['own'] . '.', LOGLEVEL_WARN);
		}
		return $data;
	}
}

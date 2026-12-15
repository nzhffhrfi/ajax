<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa_model extends CI_Model
{
	public function get_by_user_id($user_id)
	{
		return $this->db
			->get_where('mahasiswa', array('user_id' => $user_id))
			->row();
	}

	public function get_by_id_for_user($id, $user_id)
	{
		return $this->db
			->get_where('mahasiswa', array('id' => $id, 'user_id' => $user_id))
			->row();
	}

	public function email_is_used_by_another_user($email, $user_id)
	{
		return $this->db
			->where('email', $email)
			->where('id !=', $user_id)
			->count_all_results('users') > 0;
	}

	public function update_for_user($id, $user_id, $data)
	{
		$this->db->trans_begin();

		$this->db
			->where('id', $user_id)
			->update('users', array(
				'name' => $data['nama'],
				'email' => $data['email']
			));

		$this->db
			->where('id', $id)
			->where('user_id', $user_id)
			->update('mahasiswa', $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			return FALSE;
		}

		return $this->db->trans_commit();
	}
}

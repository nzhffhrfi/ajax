<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
	public function login()
	{
		if ($this->session->userdata('is_logged_in')) {
			redirect('dashboard');
		}

		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]');
		$this->form_validation->set_rules('password', 'Password', 'required');

		if ($this->input->method(TRUE) !== 'POST' || $this->form_validation->run() === FALSE) {
			$this->load->view('auth/login');
			return;
		}

		$email = strtolower(trim($this->input->post('email', TRUE)));
		$password = $this->input->post('password');
		$user = $this->db->get_where('users', array('email' => $email))->row();

		if ($user && password_verify($password, $user->password)) {
			$this->session->sess_regenerate(TRUE);
			$this->session->set_userdata(array(
				'user_id' => $user->id,
				'user_name' => $user->name,
				'user_email' => $user->email,
				'is_logged_in' => TRUE
			));
			redirect('dashboard');
		}

		$this->session->set_flashdata('error', 'Email atau password salah!');
		redirect('login');
	}

	public function register()
	{
		if ($this->session->userdata('is_logged_in')) {
			redirect('dashboard');
		}

		$this->form_validation->set_rules('name', 'Nama', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]');
		$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
		$this->form_validation->set_rules('passconf', 'Konfirmasi Password', 'required|matches[password]');

		if ($this->input->method(TRUE) !== 'POST' || $this->form_validation->run() === FALSE) {
			$this->load->view('auth/register');
			return;
		}

		$email = strtolower(trim($this->input->post('email', TRUE)));
		$existing_user = $this->db->get_where('users', array('email' => $email))->row();
		if ($existing_user) {
			$this->session->set_flashdata('error', 'Email sudah terdaftar!');
			redirect('register');
		}

		$this->db->trans_begin();
		$inserted = $this->db->insert('users', array(
			'name' => trim($this->input->post('name', TRUE)),
			'email' => $email,
			'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT)
		));

		$user_id = $this->db->insert_id();
		$profile_inserted = $inserted && $this->db->insert('mahasiswa', array(
			'user_id' => $user_id,
			'nim' => '',
			'nama' => trim($this->input->post('name', TRUE)),
			'email' => $email
		));

		if (!$profile_inserted || $this->db->trans_status() === FALSE || !$this->db->trans_commit()) {
			$this->db->trans_rollback();
			show_error('Registrasi gagal disimpan. Silakan coba lagi.', 500);
		}

		$this->session->set_flashdata('success', 'Registrasi berhasil. Silakan login.');
		redirect('login');
	}

	public function forgot_password()
	{
		if ($this->session->userdata('is_logged_in')) {
			redirect('dashboard');
		}

		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]');

		if ($this->input->method(TRUE) !== 'POST' || $this->form_validation->run() === FALSE) {
			$this->load->view('auth/forgot_password');
			return;
		}

		$email = strtolower(trim($this->input->post('email', TRUE)));
		$user = $this->db->get_where('users', array('email' => $email))->row();
		if (!$user) {
			$this->session->set_flashdata('error', 'Email tidak terdaftar!');
			redirect('forgot-password');
		}

		$token = bin2hex(random_bytes(32));
		$updated = $this->db->where('id', $user->id)->update('users', array(
			'reset_token' => $token,
			'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600)
		));

		if (!$updated) {
			show_error('Link reset password gagal dibuat. Silakan coba lagi.', 500);
		}

		$this->session->set_flashdata('reset_link', site_url('reset-password/' . $token));
		$this->session->set_flashdata('success', 'Link reset password berhasil dibuat.');
		redirect('forgot-password');
	}

	public function reset_password($token = '')
	{
		if ($this->session->userdata('is_logged_in')) {
			redirect('dashboard');
		}

		$user = $this->db->get_where('users', array('reset_token' => $token))->row();
		if (!$user || strtotime($user->reset_expires_at) < time()) {
			$this->session->set_flashdata('error', 'Token tidak valid atau kedaluwarsa!');
			redirect('forgot-password');
		}

		$this->form_validation->set_rules('password', 'Password Baru', 'required|min_length[6]');
		$this->form_validation->set_rules('passconf', 'Konfirmasi Password', 'required|matches[password]');

		if ($this->input->method(TRUE) !== 'POST' || $this->form_validation->run() === FALSE) {
			$this->load->view('auth/reset_password', array('reset_token' => $token));
			return;
		}

		$updated = $this->db->where('id', $user->id)->update('users', array(
			'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
			'reset_token' => NULL,
			'reset_expires_at' => NULL
		));

		if (!$updated) {
			show_error('Password gagal diperbarui. Silakan coba lagi.', 500);
		}

		$this->session->set_flashdata('success', 'Password berhasil diubah, silakan login.');
		redirect('login');
	}

	public function logout()
	{
		$this->session->sess_destroy();
		redirect('login');
	}
}

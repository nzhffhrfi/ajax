<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
		$this->output->set_header('Pragma: no-cache');
		$this->output->set_header('Expires: 0');

		if (!$this->session->userdata('is_logged_in')) {
			if ($this->input->is_ajax_request()) {
				$this->json_response(array('error' => 'Sesi login berakhir. Silakan masuk kembali.'), 401);
				exit;
			}

			redirect('login');
		}

		$this->load->model('Mahasiswa_model');
	}

	public function index()
	{
		$mahasiswa = $this->Mahasiswa_model->get_by_user_id($this->session->userdata('user_id'));

		$this->load->view('dashboard', array(
			'mahasiswa_id' => $mahasiswa ? $mahasiswa->id : ''
		));
	}

	public function get_mahasiswa($id = '')
	{
		if ($this->input->method(TRUE) !== 'GET') {
			$this->json_response(array('error' => 'Metode request tidak diizinkan.'), 405);
			return;
		}

		if (!ctype_digit((string) $id) || (int) $id < 1) {
			$this->json_response(array('error' => 'ID mahasiswa tidak valid.'), 400);
			return;
		}

		$mahasiswa = $this->Mahasiswa_model->get_by_id_for_user(
			(int) $id,
			$this->session->userdata('user_id')
		);

		if (!$mahasiswa) {
			$this->json_response(array('error' => 'Data mahasiswa tidak ditemukan.'), 404);
			return;
		}

		$this->json_response(array(
			'id' => (int) $mahasiswa->id,
			'nim' => $mahasiswa->nim,
			'nama' => $mahasiswa->nama,
			'email' => $mahasiswa->email
		));
	}

	public function update_mahasiswa()
	{
		if ($this->input->method(TRUE) !== 'POST') {
			$this->json_response(array(
				'status' => FALSE,
				'pesan' => 'Metode request tidak diizinkan.'
			), 405);
			return;
		}

		$this->form_validation->set_rules('id', 'ID mahasiswa', 'required|integer|greater_than[0]');
		$this->form_validation->set_rules('nim', 'NIM', 'required|trim|max_length[20]');
		$this->form_validation->set_rules('nama', 'Nama', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]');

		if ($this->form_validation->run() === FALSE) {
			$this->json_response(array(
				'status' => FALSE,
				'pesan' => trim(strip_tags(validation_errors(' ', ' ')))
			), 422);
			return;
		}

		$id = (int) $this->input->post('id');
		$user_id = $this->session->userdata('user_id');
		$mahasiswa = $this->Mahasiswa_model->get_by_id_for_user($id, $user_id);

		if (!$mahasiswa) {
			$this->json_response(array(
				'status' => FALSE,
				'pesan' => 'Data mahasiswa tidak ditemukan.'
			), 404);
			return;
		}

		$data = array(
			'nim' => trim($this->input->post('nim', TRUE)),
			'nama' => trim($this->input->post('nama', TRUE)),
			'email' => strtolower(trim($this->input->post('email', TRUE)))
		);

		if ($this->Mahasiswa_model->email_is_used_by_another_user($data['email'], $user_id)) {
			$this->json_response(array(
				'status' => FALSE,
				'pesan' => 'Email sudah digunakan oleh akun lain.'
			), 422);
			return;
		}

		if (!$this->Mahasiswa_model->update_for_user($id, $user_id, $data)) {
			log_message('error', 'Gagal memperbarui profil mahasiswa untuk user ID '.$user_id.'.');
			$this->json_response(array(
				'status' => FALSE,
				'pesan' => 'Data gagal diperbarui. Silakan coba lagi.'
			), 500);
			return;
		}

		$this->session->set_userdata(array(
			'user_name' => $data['nama'],
			'user_email' => $data['email']
		));

		$this->json_response(array(
			'status' => TRUE,
			'pesan' => 'Data mahasiswa berhasil diperbarui.',
			'mahasiswa' => array(
				'id' => $id,
				'nim' => $data['nim'],
				'nama' => $data['nama'],
				'email' => $data['email']
			)
		));
	}

	private function json_response($data, $status = 200)
	{
		if (isset($data['status']) || $status >= 400) {
			$data['csrf'] = array(
				'name' => $this->security->get_csrf_token_name(),
				'hash' => $this->security->get_csrf_hash()
			);
		}

		$this->output
			->set_status_header($status)
			->set_content_type('application/json', 'utf-8')
			->set_output(json_encode($data));
	}
}

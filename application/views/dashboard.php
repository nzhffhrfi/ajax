<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php $page_title = 'Dashboard'; $this->load->view('layouts/header', array('page_title' => $page_title, 'wide_layout' => TRUE)); ?>
	<div class="dashboard-heading">
		<div>
			<p class="eyebrow">Area anggota</p>
			<h1>Dashboard</h1>
			<p class="subtitle" style="margin-bottom: 0">Cari dan perbarui data mahasiswa tanpa memuat ulang halaman.</p>
		</div>
		<?= form_open('logout') ?>
			<button class="danger" type="submit">Logout</button>
		<?= form_close() ?>
	</div>
	<div class="account">
		<p class="eyebrow">Profil mahasiswa</p>
		<div class="field">
			<label for="cari_id">ID mahasiswa</label>
			<div class="search-row">
				<input type="number" min="1" step="1" id="cari_id" value="<?= html_escape($mahasiswa_id) ?>" placeholder="Masukkan ID mahasiswa">
				<button type="button" id="btn_cari">Cari</button>
			</div>
		</div>
		<p id="info_mahasiswa" class="ajax-message" role="status" aria-live="polite"></p>
		<div class="field">
			<label for="nim">NIM</label>
			<input type="text" id="nim" maxlength="20" autocomplete="off" disabled>
		</div>
		<div class="field">
			<label for="nama">Nama</label>
			<input type="text" id="nama" maxlength="100" autocomplete="name" disabled>
		</div>
		<div class="field">
			<label for="email">Email</label>
			<input type="email" id="email" maxlength="100" autocomplete="email" disabled>
		</div>
		<input type="hidden" id="id">
		<input type="hidden" id="csrf_token_name" value="<?= html_escape($this->security->get_csrf_token_name()) ?>">
		<input type="hidden" id="csrf_token_hash" value="<?= html_escape($this->security->get_csrf_hash()) ?>">
		<button type="button" id="btn_simpan" disabled>Simpan Perubahan</button>
	</div>
	<style>
		.search-row { display: flex; gap: 10px; }
		.search-row input { flex: 1; min-width: 0; }
		.ajax-message { min-height: 20px; margin: 0 0 14px; color: #58647b; font-size: 13px; }
		.ajax-message.error { color: #a52e3b; }
		.ajax-message.success { color: #206b42; }
		@media (max-width: 520px) { .search-row { flex-direction: column; } }
	</style>
	<script>
	(function () {
		var idInput = document.getElementById('cari_id');
		var hiddenId = document.getElementById('id');
		var nimInput = document.getElementById('nim');
		var namaInput = document.getElementById('nama');
		var emailInput = document.getElementById('email');
		var searchButton = document.getElementById('btn_cari');
		var saveButton = document.getElementById('btn_simpan');
		var message = document.getElementById('info_mahasiswa');
		var csrfName = document.getElementById('csrf_token_name').value;
		var csrfHash = document.getElementById('csrf_token_hash').value;
		var lookupUrl = <?= json_encode(site_url('dashboard/get_mahasiswa')) ?>;
		var updateUrl = <?= json_encode(site_url('dashboard/update_mahasiswa')) ?>;

		function showMessage(text, type) {
			message.textContent = text;
			message.className = 'ajax-message' + (type ? ' ' + type : '');
		}

		function updateCsrf(data) {
			if (data && data.csrf) {
				csrfName = data.csrf.name;
				csrfHash = data.csrf.hash;
				document.getElementById('csrf_token_name').value = csrfName;
				document.getElementById('csrf_token_hash').value = csrfHash;
			}
		}

		function setBusy(isBusy) {
			searchButton.disabled = isBusy;
			saveButton.disabled = isBusy || !hiddenId.value;
		}

		function clearRecord() {
			hiddenId.value = '';
			nimInput.value = '';
			namaInput.value = '';
			emailInput.value = '';
			nimInput.disabled = true;
			namaInput.disabled = true;
			emailInput.disabled = true;
			saveButton.disabled = true;
		}

		async function readResponse(response) {
			var data = await response.json();
			updateCsrf(data);
			if (!response.ok) {
				throw new Error(data.pesan || data.error || 'Request gagal. Silakan coba lagi.');
			}
			return data;
		}

		async function cariMahasiswa() {
			var id = idInput.value.trim();
			if (!/^[1-9][0-9]*$/.test(id)) {
				showMessage('ID harus berupa angka lebih dari 0.', 'error');
				return;
			}

			clearRecord();
			setBusy(true);
			showMessage('Sedang mencari data...');
			try {
				var response = await fetch(lookupUrl + '/' + encodeURIComponent(id), {
					method: 'GET',
					credentials: 'same-origin',
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				});
				var data = await readResponse(response);
				hiddenId.value = data.id;
				nimInput.value = data.nim;
				namaInput.value = data.nama;
				emailInput.value = data.email;
				nimInput.disabled = false;
				namaInput.disabled = false;
				emailInput.disabled = false;
				saveButton.disabled = false;
				showMessage('Data mahasiswa ditemukan.', 'success');
			} catch (error) {
				showMessage(error.message || 'Request gagal. Silakan coba lagi.', 'error');
			} finally {
				searchButton.disabled = false;
			}
		}

		async function simpanMahasiswa() {
			if (!hiddenId.value) {
				showMessage('Cari data mahasiswa terlebih dahulu.', 'error');
				return;
			}

			setBusy(true);
			showMessage('Menyimpan perubahan...');
			var body = new URLSearchParams();
			body.append('id', hiddenId.value);
			body.append('nim', nimInput.value.trim());
			body.append('nama', namaInput.value.trim());
			body.append('email', emailInput.value.trim());
			body.append(csrfName, csrfHash);

			try {
				var response = await fetch(updateUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
						'X-Requested-With': 'XMLHttpRequest'
					},
					body: body.toString()
				});
				var data = await readResponse(response);
				nimInput.value = data.mahasiswa.nim;
				namaInput.value = data.mahasiswa.nama;
				emailInput.value = data.mahasiswa.email;
				showMessage(data.pesan, 'success');
			} catch (error) {
				showMessage(error.message || 'Request gagal. Silakan coba lagi.', 'error');
			} finally {
				setBusy(false);
			}
		}

		searchButton.addEventListener('click', cariMahasiswa);
		saveButton.addEventListener('click', simpanMahasiswa);
		idInput.addEventListener('input', function () {
			if (idInput.value !== hiddenId.value) {
				clearRecord();
			}
		});
		idInput.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				cariMahasiswa();
			}
		});

		if (idInput.value) {
			cariMahasiswa();
		} else {
			showMessage('Profil mahasiswa belum tersedia untuk akun ini.', 'error');
		}
	}());
	</script>
<?php $this->load->view('layouts/footer'); ?>

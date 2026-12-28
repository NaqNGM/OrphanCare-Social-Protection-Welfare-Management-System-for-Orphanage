<?php
require_once __DIR__ . '/components/auth.php';
require_once __DIR__ . '/components/connect.php';
require_once __DIR__ . '/components/alert.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? null;
$role = function_exists('get_user_role') ? get_user_role() : '';

$errors = [];
$successRef = '';

function upload_file(string $field, string $targetDir, array $allowedExt, int $maxBytes): ?string {
    $error = $_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE;
    if (empty($_FILES[$field]['name']) || $error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Gagal memuat naik fail: {$field}");
    }
    if (($_FILES[$field]['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException("Saiz fail melebihi had: {$field}");
    }

    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException("Format fail tidak dibenarkan untuk {$field}");
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException("Tidak dapat mencipta direktori muat naik.");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
        throw new RuntimeException("Tidak dapat menyimpan fail: {$field}");
    }

    return 'uploads/' . basename($targetDir) . '/' . $filename;
}

<?php
    require_once __DIR__ . '/components/functions.php'; ?>

<!DOCTYPE html>
<html lang="mel">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PKAYIDJ OrphanCare</title>
    <link rel="stylesheet" href="registration_user_style.css">
</head>

<body>
    <?php require_once __DIR__ . '/components/header.php'; ?>

        <div class="content-area">
            <header class="topbar">
                <h1>Borang Pendaftaran Maklumat Pelajar</h1>

            </header>

            <main>
                <section>
                    <article>

                        <p class="center">
                            <a href="#biodatapelajar">Biodata Pelajar</a>
                            <a href="#ibubapapenjaga">Ibu / Bapa / Penjaga</a>
                            <a href="#tanggungan">Tanggungan</a>
                            <a href="#laporankesihatan">Laporan Kesihatan</a>
                        </p>
                        <header>
                            <h2 id="biodatapelajar">Seksyen A: Maklumat Peribadi Pelajar</h2>
                            <ol class="orderedList">

                                <h3>Biodata Pelajar</h3>
                                <p class="left">Ruangan yang ditandakan <strong>*</strong> adalah diwajibkan isi.</p>
                        </header>

                        <form action="form.html" method="post" enctype="multipart/form.data">
                            <table class="tblCenter">


                                <div>
                                    <p><strong>Gambar pelajar</strong></p>
                                    <p>Format PNG / JPG, maksimum 2MB.</p>
                                    <input type="file" name="passport_photo" id="passport_photo"
                                        accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                                        onchange="const f=this.files[0];if(!f)return;if(f.size>2*1024*1024){alert('Max 2MB');this.value='';return;}passport_preview.src=URL.createObjectURL(f);">
                                    <label for="passport_photo">Pilih foto pasport</label>
                                    <img id="passport_preview" alt="Tiada Gambar"
                                        style="width:120px;height:150px;object-fit:cover;">
                                </div>

                                <tr>
                                    <td><label for="fname">1. Nama Pelajar (seperti di dalam kad pengenalan)*</label>
                                    </td>
                                    <td><input required type="text" name="fname" id="fname" autofocus minlength="3"
                                            maxlength="50" placeholder="CONTOH: ALI BIN ABDULLAH" /></td>
                                </tr>
                                <tr>
                                    <td><label for="icno">2. No. Kad Pengenalan*</label></td>
                                    <td><input required type="text" name="icno" id="icno" inputmode="numeric"
                                            maxlength="12" pattern="[0-90] {12}" placeholder="CONTOH: 010234567890" />
                                    </td>

                                </tr>
                                <tr>
                                    <td><label for="nosijil">3. No. Sijil Lahir*</label></td>
                                    <td><input required type="text" name="nosijil" id="nosijil"
                                            placeholder="CONTOH: BW010101" /></td>
                                </tr>
                                <tr>
                                    <td><label for="birthday">4. Tarikh Lahir*</label></td>
                                    <td><input required type="date" name="birthday" id="birthday"></td>
                                </tr>
                                <tr>
                                    <td><label for="locbirth">5. Tempat Lahir*</label></td>
                                    <td><input required type="text" name="locbirth" id="locbirth"
                                            placeholder="CONTOH: HOSPITAL SERDANG" /></td>
                                </tr>
                                <tr>
                                    <td><label for="races">6. Bangsa*</label></td>
                                    <td><input required type="text" name="races" id="races"
                                            placeholder="CONTOH: MELAYU" />
                                    </td>
                                </tr>
                                <tr>
                                    <td><label for="religion">7. Agama*</label></td>
                                    <td><input required type="text" name="religion" id="religion"
                                            placeholder="CONTOH: ISLAM" /></td>
                                </tr>
                                <tr>
                                    <td><label for="address">8. Alamat Rumah*</label></td>
                                    <td><input required type="text" name="address" id="address"
                                            placeholder="CONTOH: NO.RUMAH, JALAN, KAMPUNG / TAMAN, POSKOD, DAERAH, MELAKA" />
                                    </td>
                                </tr>
                                <tr>
                                    <td><label for="housephone">9. No. Telefon Rumah</label></td>
                                    <td><input required type="tel" name="housephone" id="housephone"
                                            pattern="01[0-9]-[0-9]{7,8}" title="Format: 01x-xxxxxxx"
                                            placeholder="0X-XXXXXXX"></td>
                                </tr>
                                <tr>
                                    <td><label for="mobilephone">10.No. Telefon Bimbit*</label></td>
                                    <td><input required type="tel" name="mobilephone" id="mobilephone"
                                            pattern="01[0-9]-[0-9]{7,8}" title="Format: 01x-xxxxxxx"
                                            placeholder="CONTOH 01X-XXXXXXXX"></td>
                                </tr>
                                <tr>
                                    <td><label for="boysiblings">11. Bil. Adik-Beradik Lelaki</label></td>
                                    <td><input required type="number" min="0" max="10" name="boysiblings"
                                            id="boysiblings">
                                    </td>
                                </tr>
                                <tr>
                                    <td><label for="girlsiblings">12.Bil. Adik-Beradik Perempuan</label></td>
                                    <td><input required type="number" min="0" max="10" name="girlsiblings"
                                            id="girlsiblings"></td>
                                </tr>
                                <tr>
                                    <td><label for="countchild">13.Anak ke-Berapa dalam Keluarga</label></td>
                                    <td><input required type="number" min="0" max="10" name="countchild"
                                            id="countchild">
                                    </td>
                                </tr>
                                <tr>
                                    <td><label for="guardian">14.Penjaga Sekarang*</label></td>
                                    <td>
                                        <select name="guardian" id="guardian">
                                            <option value="tiada"></option>
                                            <option value="bapakandung">Bapa Kandung</option>
                                            <option value="ibukandung">Ibu Kandung</option>
                                            <option value="bapatiri">Bapa Tiri</option>
                                            <option value="ibutiri">Ibu Tiri</option>
                                            <option value="abangkandung">Abang Kandung</option>
                                            <option value="kakakkandung">Kakak Kandung</option>
                                            <option value="nenek">Nenek</option>
                                            <option value="datuk">Datuk</option>
                                            <option value="bapasaudara">Bapa Saudara</option>
                                            <option value="ibusaudara">Ibu Saudara</option>
                                        </select>
                                    </td>
                                </tr>
                                </ol>
                            </table>
                        </form>
                    </article>
                </section>
                <section>
                    <article>
                        <header>

                            <h2><span id="ibubapapenjaga">Seksyen B: Maklumat ibu / bapa / penjaga</span></h2>
                            <ol class="orderedList">

                                <h3>Ibu / Bapa / Penjaga</h3>
                                <p>Sila masukkan maklumat yang berkaitan dengan betul.</p>
                        </header>
                        <table class="tblCenter">



                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Butiran</th>
                                    <th>Bapa / penjaga pertama</th>
                                    <th>Ibu / penjaga ke-2</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td><label for="g1_nama">Nama Penuh (seperti di dalam kad pengenalan)</label></td>
                                    <td><input type="text" name="g1_nama" id="g1_nama"
                                            placeholder="NAMA PENJAGA PERTAMA">
                                    </td>
                                    <td><input type="text" name="g2_nama" id="g2_nama" placeholder="NAMA PENJAGA KEDUA">
                                    </td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td><label for="g1_ic">No. Kad Pengenalan</label></td>
                                    <td><input type="text" name="g1_ic" id="g1_ic" placeholder="Contoh: 730201-04-XXXX">
                                    </td>
                                    <td><input type="text" name="g2_ic" id="g2_ic" placeholder="Contoh: 780512-04-XXXX">
                                    </td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td><label for="g1_dob">Tarikh Lahir</label></td>
                                    <td><input type="text" name="g1_dob" id="g1_dob" placeholder="mm/dd/yyyy"></td>
                                    <td><input type="text" name="g2_dob" id="g2_dob" placeholder="mm/dd/yyyy"></td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td><label for="g1_citizenship">Warganegara</label></td>
                                    <td><input type="text" name="g1_citizenship" id="g1_citizenship"
                                            placeholder="Warganegara Malaysia"></td>
                                    <td><input type="text" name="g2_citizenship" id="g2_citizenship"
                                            placeholder="Warganegara Malaysia"></td>
                                </tr>
                                <tr>
                                    <td>5</td>
                                    <td><label for="g1_address">Alamat Sekarang</label></td>
                                    <td><input type="text" name="g1_address" id="g1_address"
                                            placeholder="Alamat kediaman semasa"></td>
                                    <td><input type="text" name="g2_address" id="g2_address"
                                            placeholder="Alamat kediaman semasa (jika berlainan)"></td>
                                </tr>
                                <tr>
                                    <td>6</td>
                                    <td><label for="g1_phone">No. Telefon (R / HP)</label></td>
                                    <td><input type="tel" name="g1_phone" id="g1_phone"
                                            placeholder="Contoh: 019-XXXXXXX">
                                    </td>
                                    <td><input type="tel" name="g2_phone" id="g2_phone"
                                            placeholder="Contoh: 012-XXXXXXX">
                                    </td>
                                </tr>
                                <tr>
                                    <td>7</td>
                                    <td><label for="g1_job">Pekerjaan</label></td>
                                    <td><input type="text" name="g1_job" id="g1_job" placeholder="Pekerjaan / Sektor">
                                    </td>
                                    <td><input type="text" name="g2_job" id="g2_job"
                                            placeholder="Pekerjaan / Suri Rumah">
                                    </td>
                                </tr>
                                <tr>
                                    <td>8</td>
                                    <td><label for="g1_employer">Alamat Majikan</label></td>
                                    <td><input type="text" name="g1_employer" id="g1_employer"
                                            placeholder="Nama Syarikat / Tempat Bekerja"></td>
                                    <td><input type="text" name="g2_employer" id="g2_employer"
                                            placeholder="Nama Syarikat / Tempat Bekerja"></td>
                                </tr>
                                <tr>
                                    <td>9</td>
                                    <td><label for="g1_office_phone">No. Telefon Pejabat</label></td>
                                    <td><input type="tel" name="g1_office_phone" id="g1_office_phone"
                                            placeholder="No. Tel Pejabat"></td>
                                    <td><input type="tel" name="g2_office_phone" id="g2_office_phone"
                                            placeholder="No. Tel Pejabat"></td>
                                </tr>
                                <tr>
                                    <td>10</td>
                                    <td>
                                        <label for="g1_income">Pendapatan Bulanan</label>
                                        <small>Sila lampirkan slip gaji</small>
                                    </td>
                                    <td><input type="number" step="0.01" min="0" name="g1_income" id="g1_income"
                                            placeholder="RM 0.00"></td>
                                    <td><input type="number" step="0.01" min="0" name="g2_income" id="g2_income"
                                            placeholder="RM 0.00"></td>
                                </tr>
                            </tbody>
                        </table>

                        <div>
                            <p><strong>Lampiran dokumen penjaga</strong></p>
                            <p>Salinan slip gaji bulanan / pengesahan pendapatan / kad pengenalan penjaga, PDF atau PNG,
                                maksimum 5MB.</p>
                            <input type="file" name="guardian_doc" id="guardian_doc"
                                accept=".pdf,.png,application/pdf,image/png">
                            <label for="guardian_doc">Pilih fail PDF / PNG</label>
                        </div>
                    </article>
                </section>
                <section>
                    <article>
                        <header>

                            <h2><span id="tanggungan">Lampiran C: Tanggungan ibu bapa / penjaga di bawah 18 tahun</span>
                            </h2>
                            <ol class="orderedList">

                                <h3>Tanggungan</h3>
                                <p>Sila senaraikan semua anak/tanggungan yang masih bersekolah atau berumur bawah 18
                                    tahun.
                                </p>
                                <button type="button" id="addDependentBtn">+ Tambah tanggungan</button>
                        </header>



                        <table class="tblCenter" id="dependentsTable">
                            <thead>
                                <tr>
                                    <th>Bil.</th>
                                    <th>Nama</th>
                                    <th>No. Kad Pengenalan</th>
                                    <th>Umur</th>
                                    <th>Sekolah</th>
                                    <th>Tindakan</th>
                                </tr>
                            </thead>
                            <tbody id="dependentsBody">
                                <tr>
                                    <td class="bil">1</td>
                                    <td><input type="text" name="dep_nama[]" placeholder="Nama tanggungan"></td>
                                    <td><input type="text" name="dep_ic[]" placeholder="No. MyKid/KP"></td>
                                    <td><input type="text" name="dep_tahun[]" placeholder="Tingkatan 2"></td>
                                    <td><input type="text" name="dep_sekolah[]" placeholder="Nama sekolah"></td>
                                    <td><button type="button" class="remove-dep">Padam</button></td>
                                </tr>
                                <tr>
                                    <td class="bil">2</td>
                                    <td><input type="text" name="dep_nama[]" placeholder="Nama tanggungan"></td>
                                    <td><input type="text" name="dep_ic[]" placeholder="No. MyKid/KP"></td>
                                    <td><input type="text" name="dep_tahun[]" placeholder="Darjah 1"></td>
                                    <td><input type="text" name="dep_sekolah[]" placeholder="Nama sekolah"></td>
                                    <td><button type="button" class="remove-dep">Padam</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </article>
                </section>
                <section>
                    <article>
                        <header>
                            <h2><span id="laporankesihatan">Seksyen D: Laporan Kesihatan Pelajar</span></h2>
                            <ol class="orderedList">
                                <h3>Laporan Kesihatan</h3>
                        </header>

                        <p>Diisi oleh pegawai perubatan / ibu bapa / penjaga</p>
                        <p></p>
                        <p>Adakah pelajar menghidap penyakit-penyakit berikut? [Ada] atau [Tiada] dan berikan bukti
                            pengesahan jika ada.</p>
                    </article>

                    <table class="tblCenter">
                        <tr>
                        <tr>
                            <td colspan="2">
                                <legend>1. Penyakit Kulit Berjangkit</legend>
                                <input required type="radio" name="ques1" id="ya" value="ya">
                                <label for="ya">Ya</label>
                                <input type="radio" name="ques1" id="tidak" value="tidak">
                                <label for="tidak">Tidak</label>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="2">
                                <legend>2. Lelah / Semput (Asma)</legend>
                                <input required type="radio" name="ques2" id="ya" value="ya">
                                <label for="ya">Ya</label>
                                <input type="radio" name="ques2" id="tidak" value="tidak">
                                <label for="tidak">Tidak</label>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="2">
                                <legend>3. Sawan</legend>
                                <input required type="radio" name="ques3" id="ya" value="ya">
                                <label for="ya">Ya</label>
                                <input type="radio" name="ques3" id="tidak" value="tidak">
                                <label for="tidak">Tidak</label>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="2">
                                <legend>4. Buah Pinggang</legend>
                                <input required type="radio" name="ques4" id="ya" value="ya">
                                <label for="ya">Ya</label>
                                <input type="radio" name="ques4" id="tidak" value="tidak">
                                <label for="tidak">Tidak</label>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="2">
                                <legend>5. Lemah Jantung</legend>
                                <input required type="radio" name="quest5" id="ya" value="ya">
                                <label for="ya">Ya</label>
                                <input type="radio" name="ques4" id="tidak" value="tidak">
                                <label for="tidak">Tidak</label>
                            </td>
                        </tr>

                        <tr>
                            <td><label for="ques6">6. Penyakit-penyakit Lain (jika ada)</label></td>
                            <td><input required type="text" name="ques6" id="ques6" minlength="3" maxlength="100"
                                    placeholder="Sila nyatakan jika ada atau tulis 'Tiada'"></td>
                        </tr>

                        <tr>
                            <td><label for="ques7">7. Alahan Ubat (sila nyatakan)</label></td>
                            <td><input required type="text" name="ques7" id="ques7" minlength="3" maxlength="100"
                                    placeholder="CONTOH: Penicilin / Paracetamol atau tulis 'Tiada'"></td>
                        </tr>

                        <tr>
                            <td><label for="ques8">Alahan Makanan (sila nyatakan)</label></td>
                            <td><input required type="text" name="ques8" id="ques8" minlength="3" maxlength="100"
                                    placeholder="CONTOH: Makanan Laut / Kacang atau tulis 'Tiada'"></td>
                        </tr>
                    </table>

                    <div>
                        <p><strong>Lamporan Perubatan / Rekod Kesihatan KKM (jika ada)</strong></p>
                        <p>Muat naik laporan kesihatan yang berkaitan dalam format PDF atau PNG,
                            maksimum 5MB.</p>
                        <input type="file" name="health_doc" id="health_doc"
                            accept=".pdf,.png,application/pdf,image/png">
                        <label for="guardian_doc">Pilih fail rekod kesihatan</label>
                    </div>
                </section>

                <div class="form-actions">
                    <button type="submit">Hantar Borang</button>
                    <button type="reset">Set Semula</button>
                </div>
            </main>

            <?php require_once__DIR__. '/components/footer.php'; ?>
        </div>

    <script src="registration_user.js" defer></script>
</body>

</html>
</main>
</div>
</body>

</html>

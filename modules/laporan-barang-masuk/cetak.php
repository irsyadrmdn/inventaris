<?php
session_start();      // mengaktifkan session

// include autoloader untuk load dompdf, libraries, dan helper functions
require_once("../../assets/js/plugin/dompdf/autoload.inc.php");
// mereferensikan Dompdf namespace
use Dompdf\Dompdf;

// pengecekan session login user 
// jika user belum login
if (empty($_SESSION['username']) && empty($_SESSION['password'])) {
  // alihkan ke halaman login dan tampilkan pesan peringatan login
  header('location: ../../login.php?pesan=2');
}
// jika user sudah login, maka jalankan perintah untuk cetak
else {
  // panggil file "database.php" untuk koneksi ke database
  require_once "../../config/database.php";
  // panggil file "fungsi_tanggal_indo.php" untuk membuat format tanggal indonesia
  require_once "../../helper/fungsi_tanggal_indo.php";

  // ambil data GET dari tombol cetak
  $tanggal_awal  = $_GET['tanggal_awal'];
  $tanggal_akhir = $_GET['tanggal_akhir'];

  // gunakan dompdf class
  $dompdf = new Dompdf();
  // setting options
  $options = $dompdf->getOptions();
  $options->setIsRemoteEnabled(true); // aktifkan akses file untuk bisa mengakses file gambar dan CSS
  $options->setChroot('C:\xampp\htdocs\gudang'); // tentukan path direktori aplikasi
  $dompdf->setOptions($options);

  // halaman HTML yang akan diubah ke PDF
  $html = '<!DOCTYPE html>
  <html>
  <head>
    <meta charset="UTF-8">
    <title>Laporan Data Barang Masuk</title>
    <style>
      body {
        font-family: Arial, sans-serif;
        font-size: 12px;
        color: #000;
      }
      .header {
        text-align: center;
        margin-bottom: 10px;
      }
      .header h2 {
        margin: 0;
        font-size: 20px;
      }
      .header p {
        margin: 2px 0;
        font-size: 12px;
      }
      .title {
        text-align: center;
        font-size: 16px;
        font-weight: bold;
        margin-bottom: 5px;
        text-transform: uppercase;
      }
      .sub-title {
        text-align: center;
        font-size: 12px;
        margin-bottom: 10px;
      }
      table {
        border-collapse: collapse;
        width: 100%;
        font-size: 12px;
      }
      table th, table td {
        border: 1px solid #000;
        padding: 6px 4px;
        text-align: center;
      }
      table th {
        background-color: #f2f2f2;
      }
      .text-right {
        text-align: right;
      }
      .footer {
        margin-top: 30px;
        text-align: right;
        font-size: 12px;
      }
    </style>
  </head>
  <body>
    <div class="header">
      <h2>Dimension Photography</h2>
      <p>Jl. Pagang Raya, Kec. Nanggalo, Kota Padang</p>
      <p>Telp. 082171783678</p>
    </div>
    <div class="title">LAPORAN DATA BARANG MASUK</div>
    <div class="sub-title">Periode: ' . tanggal_indo($tanggal_awal) . ' s.d. ' . tanggal_indo($tanggal_akhir) . '</div>
    <hr>
    <table>
      <thead>
        <tr>
          <th>No.</th>
          <th>ID Transaksi</th>
          <th>Tanggal</th>
          <th>Barang</th>
          <th>Jumlah Masuk</th>
          <th>Satuan</th>
        </tr>
      </thead>
      <tbody>';
  
  // ubah format tanggal menjadi Tahun-Bulan-Hari (Y-m-d)
  $tanggal_awal  = date('Y-m-d', strtotime($tanggal_awal));
  $tanggal_akhir = date('Y-m-d', strtotime($tanggal_akhir));
  // variabel untuk nomor urut tabel 
  $no = 1;
  // sql statement untuk menampilkan data dari tabel "tbl_barang_masuk", tabel "tbl_barang", dan tabel "tbl_satuan" berdasarkan "tanggal"
  $query = mysqli_query($mysqli, "SELECT a.id_transaksi, a.tanggal, a.barang, a.jumlah, b.nama_barang, c.nama_satuan
                                  FROM tbl_barang_masuk as a INNER JOIN tbl_barang as b INNER JOIN tbl_satuan as c 
                                  ON a.barang=b.id_barang AND b.satuan=c.id_satuan 
                                  WHERE a.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir' ORDER BY a.id_transaksi ASC")
                                  or die('Ada kesalahan pada query tampil data : ' . mysqli_error($mysqli));
  // ambil data hasil query
  while ($data = mysqli_fetch_assoc($query)) {
    // tampilkan data
    $html .= '		<tr>
                    <td width="50" class="text-center">' . $no++ . '</td>
                    <td width="90" class="text-center">' . $data['id_transaksi'] . '</td>
                    <td width="70" class="text-center">' . date('d-m-Y', strtotime($data['tanggal'])) . '</td>
                    <td width="220">' . $data['barang'] . ' - ' . $data['nama_barang'] . '</td>
                    <td width="70" class="text-right">' . number_format($data['jumlah'], 0, '', '.') . '</td>
                    <td width="70">' . $data['nama_satuan'] . '</td>
                  </tr>';
  }
  $html .= '</tbody>
        </table>
        <div class="footer">Padang, ' . tanggal_indo(date('Y-m-d')) . '</div>
      </body>
    </html>';


  // load html
  $dompdf->loadHtml($html);
  // mengatur ukuran dan orientasi kertas
  $dompdf->setPaper('A4', 'landscape');
  // mengubah dari HTML menjadi PDF
  $dompdf->render();
  // menampilkan file PDF yang dihasilkan ke browser dan berikan nama file "Laporan Data Barang Masuk.pdf"
  $dompdf->stream('Laporan Data Barang Masuk.pdf', array('Attachment' => 0));
}

<?php
session_start();      // mengaktifkan session

// panggil file "autoload.inc.php" untuk load dompdf, libraries, dan helper functions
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
  $stok = $_GET['stok'];

  // variabel untuk nomor urut tabel 
  $no = 1;

  // gunakan dompdf class
  $dompdf = new Dompdf();
  // setting options
  $options = $dompdf->getOptions();
  $options->setIsRemoteEnabled(true); // aktifkan akses file untuk bisa mengakses file gambar dan CSS
  $options->setChroot('C:\xampp\htdocs\gudang'); // tentukan path direktori aplikasi
  $dompdf->setOptions($options);

  // mengecek filter data stok
  // jika filter data stok "Seluruh" dipilih, tampilkan laporan stok seluruh barang
  if ($stok == 'Seluruh') {
    // halaman HTML yang akan diubah ke PDF
    $html = '<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Laporan Stok Barang</title>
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
    h1.title {
      text-align: center;
      font-size: 16px;
      text-transform: uppercase;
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
    .text-left {
      text-align: left;
    }
    .footer {
      margin-top: 30px;
      text-align: right;
      font-size: 12px;
    }
    .badge-warning {
      background-color: #ffc107;
      padding: 2px 6px;
      border-radius: 3px;
      color: #000;
    }
  </style>
</head>
<body>
  <div class="header">
    <h2>Dimension Photography</h2>
    <p>Jl. Pagang Raya, Kec. Nanggalo, Kota Padang</p>
    <p>Telp. 082171783678</p>
  </div>
  <h1 class="title">LAPORAN STOK ' . ($stok == 'Seluruh' ? 'SELURUH BARANG' : 'BARANG YANG MENCAPAI BATAS MINIMUM') . '</h1>
  <hr style="margin: 10px 0;">
  <table>
    <thead>
      <tr>
        <th>No.</th>
        <th>ID Barang</th>
        <th>Nama Barang</th>
        <th>Jenis Barang</th>
        <th>Stok</th>
        <th>Satuan</th>
      </tr>
    </thead>
    <tbody>';

    // sql statement untuk menampilkan data dari tabel "tbl_barang", tabel "tbl_jenis", dan tabel "tbl_satuan"
    $query = mysqli_query($mysqli, "SELECT a.id_barang, a.nama_barang, a.jenis, a.stok_minimum, a.stok, a.satuan, b.nama_jenis, c.nama_satuan
										                FROM tbl_barang as a INNER JOIN tbl_jenis as b INNER JOIN tbl_satuan as c 
										                ON a.jenis=b.id_jenis AND a.satuan=c.id_satuan 
                                    ORDER BY a.id_barang ASC")
                                    or die('Ada kesalahan pada query tampil data : ' . mysqli_error($mysqli));
    // ambil data hasil query
    while ($data = mysqli_fetch_assoc($query)) {
      // tampilkan data
      $html .= '		<tr>
                      <td width="50" class="text-center">' . $no++ . '</td>
                      <td width="80" class="text-center">' . $data['id_barang'] . '</td>
                      <td width="200">' . $data['nama_barang'] . '</td>
                      <td width="140">' . $data['nama_jenis'] . '</td>';
      // mengecek data "stok"
      // jika data stok minim, tampilkan data dengan warna background
      if ($data['stok'] <= $data['stok_minimum']) {
        $html .= '		<td width="70" class="text-right">
                        <span class="badge badge-warning">' . $data['stok'] . '</span>
                      </td>';
      }
      // jika data stok tidak minim, tampilkan data tanpa warna background
      else {
        $html .= '		<td width="70" class="text-right">' . $data['stok'] . '</td>';
      }
      $html .= '			<td width="80">' . $data['nama_satuan'] . '</td>
								    </tr>';
    }
    $html .= '    </tbody>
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
    // menampilkan file PDF yang dihasilkan ke browser dan berikan nama file "Laporan Stok Seluruh Barang.pdf"
    $dompdf->stream('Laporan Stok Seluruh Barang.pdf', array('Attachment' => 0));
  }
  // jika filter data stok "Minimum" dipilih, tampilkan laporan stok barang yang mencapai batas minimum
  else {
    // halaman HTML yang akan diubah ke PDF
    $html = '<!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <title>Laporan Stok Barang</title>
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
        h1.title {
          text-align: center;
          font-size: 16px;
          text-transform: uppercase;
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
        .text-left {
          text-align: left;
        }
        .footer {
          margin-top: 30px;
          text-align: right;
          font-size: 12px;
        }
        .badge-warning {
          background-color: #ffc107;
          padding: 2px 6px;
          border-radius: 3px;
          color: #000;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h2>Dimension Photography</h2>
        <p>Jl. Pagang Raya, Kec. Nanggalo, Kota Padang</p>
        <p>Telp. 082171783678</p>
      </div>
      <h1 class="title">LAPORAN STOK ' . ($stok == 'Seluruh' ? 'SELURUH BARANG' : 'BARANG YANG MENCAPAI BATAS MINIMUM') . '</h1>
      <hr style="margin: 10px 0;">
      <table>
        <thead>
          <tr>
            <th>No.</th>
            <th>ID Barang</th>
            <th>Nama Barang</th>
            <th>Jenis Barang</th>
            <th>Stok</th>
            <th>Satuan</th>
          </tr>
        </thead>
        <tbody>';
    
    // sql statement untuk menampilkan data dari tabel "tbl_barang", tabel "tbl_jenis", dan tabel "tbl_satuan" berdasarkan "stok"
    $query = mysqli_query($mysqli, "SELECT a.id_barang, a.nama_barang, a.jenis, a.stok_minimum, a.stok, a.satuan, b.nama_jenis, c.nama_satuan
										                FROM tbl_barang as a INNER JOIN tbl_jenis as b INNER JOIN tbl_satuan as c 
                                    ON a.jenis=b.id_jenis AND a.satuan=c.id_satuan 
										                WHERE a.stok<=a.stok_minimum ORDER BY a.id_barang ASC")
                                    or die('Ada kesalahan pada query tampil data : ' . mysqli_error($mysqli));
    // ambil data hasil query
    while ($data = mysqli_fetch_assoc($query)) {
      // tampilkan data
      $html .= '		<tr>
                      <td width="50" class="text-center">' . $no++ . '</td>
                      <td width="80" class="text-center">' . $data['id_barang'] . '</td>
                      <td width="200">' . $data['nama_barang'] . '</td>
                      <td width="140">' . $data['nama_jenis'] . '</td>
                      <td width="70" class="text-right">' . $data['stok'] . '</td>
                      <td width="80">' . $data['nama_satuan'] . '</td>
                    </tr>';
    }
    $html .= '    </tbody>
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
    // menampilkan file PDF yang dihasilkan ke browser dan berikan nama file "Laporan Stok Barang Minimum.pdf"
    $dompdf->stream('Laporan Stok Barang Minimum.pdf', array('Attachment' => 0));
  }
}

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title> </title>
    <style>
        /* Gaya Dasar & Tipografi Modern */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            color: #2c3e50; 
            line-height: 1.6; 
            padding: 0; 
            margin: 0; 
            background-color: #fff;
        }
        .container { width: 90%; margin: 30px auto; }
        
        /* Desain Kop Surat yang Lebih Elegan */
        .kop-surat { text-align: left; display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .brand h1 { margin: 0; font-size: 36px; color: #d32f2f; font-weight: 800; letter-spacing: -1px; }
        .brand p { margin: 0; font-size: 14px; color: #7f8c8d; }
        
        .kontak-info { text-align: right; font-size: 12px; color: #7f8c8d; }
        
        /* Garis Pemisah Modern */
        .divider { border-bottom: 3px solid #2c3e50; margin: 15px 0 25px 0; }
        
        /* Judul Laporan */
        .judul-laporan { 
            text-align: center; 
            font-size: 18px; 
            font-weight: bold; 
            color: #2c3e50; 
            margin-bottom: 30px; 
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        /* Tabel Utama */
table { 
    width: 100%; 
    border-collapse: collapse; 
    margin-bottom: 40px;
    border-spacing: 0;
}

/* Header Tabel */
th { 
    text-align: left; 
    padding: 12px 10px; 
    /* Gunakan ketebalan yang tegas dan seragam untuk header */
    border-bottom: 2px solid #2c3e50; 
    /* Hapus border atas agar tidak terjadi penumpukan piksel */
    border-top: none; 
    font-size: 13px; 
    color: #2c3e50;
    text-transform: uppercase;
}

/* Baris Data */
td { 
    padding: 15px 10px; 
    /* Gunakan ketebalan standar untuk pemisah baris */
    border-bottom: 1px solid #dee2e6; 
    /* KUNCI PERBAIKAN: Hilangkan border-top agar tidak menumpuk dengan border header */
    border-top: none; 
    font-size: 12px; 
    vertical-align: top; 
}
        /* Zebra Striping Halus agar mudah dibaca */
        tbody tr:nth-child(even) { background-color: #f9f9f9; }

        /* Pengaturan Lebar Kolom */
        .col-inv { width: 15%; }
        .col-wkt { width: 15%; }
        .col-det { width: 40%; }
        .col-met { width: 15%; text-align: center; }
        .col-tot { width: 15%; text-align: right; }

        /* Footer & Tanda Tangan */
        .footer-section { margin-top: 50px; display: flex; justify-content: flex-end; }
        .ttd-box { text-align: center; min-width: 200px; }
        .ttd-box p { margin-bottom: 60px; font-size: 14px; }
        .ttd-box .nama-admin { 
            font-weight: bold; 
            border-bottom: 2px solid #2c3e50; 
            display: inline-block; 
            padding: 0 15px;
            color: #2c3e50;
        }

        .meta-print { 
            margin-top: 30px; 
            font-size: 10px; 
            color: #bdc3c7; 
            font-style: italic; 
            border-top: 1px dashed #ecf0f1;
            padding-top: 10px;
        }

        /* Optimasi Khusus untuk Hasil Cetak (Printout) */
@media print {
    th {
        /* Menggunakan satuan point (pt) untuk akurasi printer */
        border-bottom: 1.5pt solid #2c3e50 !important;
    }
    td {
        border-bottom: 0.5pt solid #dee2e6 !important;
    }
}
    </style>
</head>
<body>

<div class="container">
    <div class="kop-surat">
        <div class="brand">
            <h1>GoEat</h1>
            <p>Cafe & Resto Premium Experience</p>
        </div>
        <div class="kontak-info">
            Jl. Jenderal Sudirman No. 45, Kota Bekasi, Jawa Barat<br>
            Email: contact@goeat.com | Telp: (021) 123-4567
        </div>
    </div>
    
    <div class="divider"></div>

    <div class="judul-laporan">
        Laporan Transaksi Penjualan
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-inv">Invoice</th>
                <th class="col-wkt">Waktu</th>
                <th class="col-det">Detail Pesanan</th>
                <th class="col-met">Metode</th>
                <th class="col-tot">Total</th>
            </tr>
        </thead>
        <tbody id="isiTabel">
            </tbody>
    </table>

    <div class="footer-section">
        <div class="ttd-box">
            <p>Bekasi, <?= date('d M Y') ?><br>Penanggung Jawab,</p>
            <div class="nama-admin">Ahmad Ramadhani</div>
        </div>
    </div>
    
    <div class="meta-print">
        Dokumen ini dicetak secara digital melalui sistem manajemen GoEat pada tanggal <?= date('d/m/Y H:i:s') ?>.
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        const data = JSON.parse(sessionStorage.getItem('dataCetak'));

        if (data && data.length > 0) {
            let html = "";
            data.forEach(item => {
                html += `<tr>
                    <td style="font-weight: bold; color: #d32f2f;">#${item.invoice.replace('#', '')}</td>
                    <td>${item.waktu}</td>
                    <td style="color: #34495e;">${item.pesanan}</td>
                    <td style="text-align: center;"><span style="padding: 2px 8px; border-radius: 4px; background: #eee; font-size: 10px;">${item.metode}</span></td>
                    <td style="text-align: right; font-weight: bold;">${item.total}</td>
                </tr>`;
            });
            $('#isiTabel').html(html);

            setTimeout(() => {
                window.print();
            }, 800);
        } else {
            document.body.innerHTML = "<div style='text-align:center; margin-top:100px;'><h2>Data tidak ditemukan.</h2><p>Silakan kembali ke dashboard.</p></div>";
        }
    });
</script>
</body>
</html>
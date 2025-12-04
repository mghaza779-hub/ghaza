<?php
// Simple single-file CRUD for toko_penjualan database
// === DATABASE CONNECTION ===
try {
    $pdo = new PDO('mysql:host=localhost;dbname=toko_penjualan', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Koneksi gagal: ' . $e->getMessage());
}

// Determine action
$action = $_GET['action'] ?? 'list';
$table  = $_GET['table']  ?? 'pelanggan';

// Helper: fetch all
function all($pdo,$table){ return $pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC); }

// Helper: get columns
function cols($pdo,$table){ return $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_ASSOC); }

// Insert / Update
if($action=='save'){
    $table=$_POST['table'];
    $idCol = cols($pdo,$table)[0]['Field'];
    $isUpdate = !empty($_POST[$idCol]);

    if($isUpdate){
        $set="";$vals=[];
        foreach($_POST as $k=>$v){ if($k!='table'){ $set.="$k=?,"; $vals[]=$v;} }
        $set = rtrim($set,',');
        $sql="UPDATE $table SET $set WHERE $idCol=?";
        $vals[]=$_POST[$idCol];
        $pdo->prepare($sql)->execute($vals);

    }else{

        // === INSERT UMUM ===
        $colsArr=[];$q=[];$vals=[];
        foreach($_POST as $k=>$v){ if($k!='table' && $k!=$idCol){ $colsArr[]=$k; $q[]='?'; $vals[]=$v; } }

        // SIMPAN DATA UTAMA
        $sql="INSERT INTO $table (".implode(',',$colsArr).") VALUES (".implode(',',$q).")";
        $pdo->prepare($sql)->execute($vals);

        // === FITUR KHUSUS PENJUALAN: KURANGI STOK ===
        if($table == "penjualan"){
            $id_produk = $_POST['id_produk'];
            $jumlah    = $_POST['jumlah'];

            // Ambil stok produk
            $stmt = $pdo->prepare("SELECT stok FROM produk WHERE id_produk=?");
            $stmt->execute([$id_produk]);
            $stok = $stmt->fetchColumn();

            if($stok === false){
                die("<h2>Produk tidak ditemukan!</h2>");
            }

            // Cek stok cukup atau tidak
            if($jumlah > $stok){
                die("
                    <h2 style='color:red'>❌ Stok tidak cukup!</h2>
                    <p>Stok tersedia: $stok</p>
                    <a href='?table=penjualan&action=add'>Kembali</a>
                ");
            }

            // Kurangi stok
            $stmt = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk=?");
            $stmt->execute([$jumlah, $id_produk]);
        }

    }

    header("Location:?table=$table"); exit;
}

// Delete
if($action=='delete'){
    $id=$_GET['id'];
    $idCol = cols($pdo,$table)[0]['Field'];
    $pdo->prepare("DELETE FROM $table WHERE $idCol=?")->execute([$id]);
    header("Location:?table=$table"); exit;
}

$data  = all($pdo,$table);
$columns = cols($pdo,$table);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>CRUD Toko Penjualan</title>
<style>
body{font-family:Arial;background:#eef2f3;margin:0;padding:20px;}
.container{max-width:1100px;margin:auto;background:white;padding:20px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);animation:fadeIn .6s ease;}
table{width:100%;border-collapse:collapse;margin-top:20px;}td,th{border:1px solid #ddd;padding:8px;}th{background:#444;color:white;}
a.btn{padding:6px 14px;background:#0066ff;color:white;text-decoration:none;border-radius:6px;transition:.3s;}a.btn:hover{background:#0044cc;}
form{margin-top:20px;}input{padding:8px;width:100%;margin:4px 0;border-radius:6px;border:1px solid #aaa;}
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.nav a{margin-right:10px;font-weight:bold;}
</style>
</head>
<body>
<div class="container">
    <h1>CRUD Toko Penjualan (Single File)</h1>
    <div class="nav">
        <a href="?table=pelanggan">Pelanggan</a>
        <a href="?table=produk">Produk</a>
        <a href="?table=penjualan">Penjualan</a>
    </div>

    <h2>Tabel: <?= $table ?></h2>
    <a href="?table=<?=$table?>&action=add" class="btn">Tambah Data</a>

    <table>
        <tr>
            <?php foreach($columns as $c): ?>
                <th><?= $c['Field'] ?></th>
            <?php endforeach; ?>
            <th>Aksi</th>
        </tr>
        <?php foreach($data as $row): ?>
        <tr>
            <?php foreach($columns as $c): ?>
                <td><?= $row[$c['Field']] ?></td>
            <?php endforeach; ?>
            <td>
                <a class="btn" href="?table=<?=$table?>&action=edit&id=<?= $row[$columns[0]['Field']] ?>">Edit</a>
                <a class="btn" style="background:#e60000" href="?table=<?=$table?>&action=delete&id=<?= $row[$columns[0]['Field']] ?>" onclick="return confirm('Hapus?')">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <?php if($action=='add' || $action=='edit'): ?>
        <?php $value=[]; if($action=='edit'){ $id=$_GET['id']; $idCol=$columns[0]['Field']; $value=$pdo->query("SELECT * FROM $table WHERE $idCol=$id")->fetch(PDO::FETCH_ASSOC);} ?>
        <h2><?= $action=='add'?'Tambah':'Edit' ?> Data</h2>
        <form method="POST" action="?action=save">
            <input type="hidden" name="table" value="<?=$table?>">
            <?php foreach($columns as $c): ?>
                <label><?= $c['Field'] ?></label>
                <input name="<?= $c['Field'] ?>" value="<?= $value[$c['Field']] ?? '' ?>" <?= $c===$columns[0]?'readonly':'' ?>>
            <?php endforeach; ?>
            <button class="btn" style="margin-top:10px">Simpan</button>
        </form>
    <?php endif; ?>

</div>
</body>
</html>

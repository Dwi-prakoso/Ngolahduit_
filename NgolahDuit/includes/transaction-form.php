<form id="transaction-form">
    <label>Nama transaksi <input name="name" required></label>
    <label>Jumlah <input name="amount" type="number" min="0" required></label>
    <label>Jenis
        <select name="type"><option value="income">Pemasukan</option><option value="spending">Pengeluaran</option></select>
    </label>
    <button type="submit">Simpan</button>
</form>

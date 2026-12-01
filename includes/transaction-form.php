<fieldset class="preview-fields">
    <legend class="sr-only">Contoh form transaksi, belum menyimpan data</legend>
    <div class="field">
        <label for="transaction-type">Transaction type</label>
        <select
            id="transaction-type"
            name="type"
        >
            <option value="income">Income</option>
            <option value="expense">Expense</option>
            <option value="paylater">PayLater</option>
        </select>
    </div>
    <?php field('Amount · Rupiah', 'amount', 'number', '0'); ?>
    <div class="form-row">
        <div class="field">
            <label for="category">Source / Category</label>
            <select
                id="category"
                name="category"
            >
                <option>Freelance</option>
                <option>Allowance</option>
                <option>Salary</option>
                <option>Gift</option>
                <option>Food</option>
                <option>Transport</option>
                <option>Shopping</option>
                <option>Other</option>
            </select>
        </div>
        <div class="field">
            <label for="payment">Payment</label>
            <select
                id="payment"
                name="payment"
            >
                <option>E-wallet</option>
                <option>Cash</option>
                <option>Bank</option>
            </select>
        </div>
    </div>
    <?php field('Date', 'transaction-date', 'date'); ?>
    <div class="field">
        <label for="note">Note (opsional)</label>
        <textarea
            id="note"
            name="note"
            placeholder="Tentang transaksi ini…"
        ></textarea>
    </div>
    <div class="modal-footer"><?php previewButton('Save transaction', 'check'); ?></div>
</fieldset>

<template id="transaction-form-template">
    <form data-editor="transaction" novalidate>
        <div class="field"><label for="tx-type">Transaction type</label><select id="tx-type" name="type"><option value="income">Income</option><option value="expense">Expense</option><option value="installment">PayLater</option></select></div>
        <div class="field"><label for="tx-amount">Amount · Rupiah</label><input id="tx-amount" name="amount" type="number" min="1" max="999999999999" step="1" required placeholder="0" inputmode="numeric"></div>
        <div class="field"><label for="tx-category">Source / Category</label><select id="tx-category" name="category"><option>Freelance</option><option>Allowance</option><option>Salary</option><option>Gift</option><option>Food</option><option>Transport</option><option>Shopping</option><option>Productivity</option><option>Internet</option><option>Entertainment</option><option>Other</option></select></div>
        <div class="form-row"><div class="field"><label for="tx-payment">Payment</label><select id="tx-payment" name="payment"><option>E-wallet</option><option>Cash</option><option>Bank</option></select></div><div class="field"><label for="tx-date">Date</label><input id="tx-date" name="date" type="date" required></div></div>
        <div class="field"><label for="tx-note">Note (opsional)</label><textarea id="tx-note" name="note" maxlength="250" placeholder="Tentang transaksi ini…"></textarea></div>
        <div class="modal-footer"><button type="button" class="neo-button outline" data-close-modal>Cancel</button><button type="submit" class="neo-button">Save transaction</button></div>
    </form>
</template>

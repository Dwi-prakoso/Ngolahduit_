// Display state loaded from the PHP API; changes are committed by account.js first.
export const state = {
    transactions: [], wishlist: [], installments: [], fixed: [],
    profile: { name: '', status: 'Mahasiswa', goal: '' },
    settings: { monthly: 0, weekly: 0, safe: 10, warning: 300000 },
    opening: 0, setupDraft: {}, setupStep: 0, setupComplete: false,
    categories: [], syncError: '',
};
export const money = value => `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
export function today() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
export const month = () => today().slice(0, 7);
export const uid = () => crypto.randomUUID();
export const isPaid = id => state.transactions.some(t => t.obligationId === id && t.type === 'expense' && t.date.startsWith(month()));
export const financialStatus = available => available < 0 ? 'Risk' : available <= state.settings.warning ? 'Caution' : 'Safe';
const expenseWarningKey = 'ngolahduit:expense-warning';
let expenseWarning = '';
const warningContext = () => `${month()}:${state.settings.warning}:`;
function readExpenseWarning() {
    try {
        return sessionStorage.getItem(expenseWarningKey) || expenseWarning;
    } catch {
        return expenseWarning;
    }
}
function writeExpenseWarning(value) {
    expenseWarning = value;
    try {
        if (value) sessionStorage.setItem(expenseWarningKey, value);
        else sessionStorage.removeItem(expenseWarningKey);
    } catch {
        // Keep the acknowledgement for this page when browser storage is unavailable.
    }
}
export function syncExpenseWarning(available) {
    const acknowledged = readExpenseWarning();
    if (available > state.settings.warning || !acknowledged.startsWith(warningContext())) {
        writeExpenseWarning('');
    } else if (available >= 0 && acknowledged.endsWith(':Risk')) {
        writeExpenseWarning(warningContext() + 'Caution');
    }
}
export function expenseWarningRequired(before, after) {
    syncExpenseWarning(before);
    if (after >= before || after > state.settings.warning) return false;
    const acknowledged = readExpenseWarning();
    return after < 0
        ? acknowledged !== warningContext() + 'Risk'
        : !acknowledged.startsWith(warningContext());
}
export function acknowledgeExpenseWarning(available) {
    writeExpenseWarning(warningContext() + financialStatus(available));
}
export const purchaseImpact = amount => totals().available - amount * (1 - state.settings.safe / 100);
export const escape = value => String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export function totals() {
    const current = state.transactions.filter(t => t.date.startsWith(month()));
    const balance = state.opening + state.transactions.reduce((s, t) => s + (t.type === 'income' ? t.amount : -t.amount), 0);
    const installment = state.installments.filter(i => i.months > 0 && !isPaid(i.id)).reduce((s, i) => s + i.amount, 0);
    const fixed = state.fixed.filter(i => !isPaid(i.id)).reduce((s,i) => s + i.amount, 0);
    const safe = balance * state.settings.safe / 100;
    const start = new Date(`${today()}T00:00:00`);
    start.setDate(start.getDate() - (start.getDay() + 6) % 7);
    const end = new Date(start); end.setDate(end.getDate() + 7);
    const weekly = state.transactions.filter(t => t.type === 'income' && new Date(`${t.date}T00:00:00`) >= start && new Date(`${t.date}T00:00:00`) < end).reduce((s,t) => s + t.amount,0);
    return {
        income: current.filter(t => t.type === 'income').reduce((s, t) => s + t.amount, 0),
        expense: current.filter(t => t.type === 'expense').reduce((s, t) => s + t.amount, 0),
        balance, installment, fixed, safe, weekly, available: balance - installment - fixed - safe,
    };
}
export function reset() {
    writeExpenseWarning('');
    state.transactions = []; state.wishlist = []; state.installments = []; state.fixed = [];
    state.profile = { name: '', status: 'Mahasiswa', goal: '' };
    state.settings = { monthly: 0, weekly: 0, safe: 10, warning: 300000 };
    state.opening = 0; state.setupDraft = {}; state.setupStep = 0;
    state.setupComplete = false;
    state.categories = []; state.syncError = '';
}

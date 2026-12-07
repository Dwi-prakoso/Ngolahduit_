import { escape, money } from '../core/state.js';
export function chart(host, transactions) {
    const grouped = new Map();
    transactions.forEach(t => grouped.set(t.category, (grouped.get(t.category) || 0) + t.amount));
    if (!grouped.size) { host.innerHTML = '<p class="muted">Belum ada data untuk grafik. Tambahkan transaksi demo.</p>'; return; }
    const sorted = [...grouped].sort((a,b) => b[1] - a[1]);
    const max = sorted[0][1];
    host.innerHTML = `<div class="category-chart" aria-label="Jumlah transaksi per kategori">${sorted.map(([label,value]) => `<div class="chart-row"><span>${escape(label)}</span><strong>${money(value)}</strong><div class="chart-track"><span style="--bar:${value / max}" title="${escape(label)}: ${money(value)}"></span></div></div>`).join('')}</div>`;
}

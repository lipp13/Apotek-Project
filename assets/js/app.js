// assets/js/app.js

// Simple helper: show Bootstrap toast-like alerts via auto-dismiss alerts (optional)
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-autodismiss="true"]').forEach((el) => {
    setTimeout(() => {
      try {
        const alert = bootstrap.Alert.getOrCreateInstance(el);
        alert.close();
      } catch (_) {}
    }, 3500);
  });
});

// Transaksi: auto-calculate total/subtotal
function rupiah(number) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(number || 0);
}

window.SIPObat = {
  rupiah,
  calcTransaksi() {
    const obatSelect = document.getElementById('id_obat');
    const jumlahInput = document.getElementById('jumlah');
    const hargaInput = document.getElementById('harga');
    const subtotalInput = document.getElementById('subtotal');

    if (!obatSelect || !jumlahInput || !hargaInput || !subtotalInput) return;

    const opt = obatSelect.options[obatSelect.selectedIndex];
    const harga = Number(opt?.dataset?.harga || 0);
    const jumlah = Number(jumlahInput.value || 0);
    const subtotal = harga * jumlah;

    hargaInput.value = harga;
    subtotalInput.value = subtotal;

    const subtotalLabel = document.getElementById('subtotal_label');
    if (subtotalLabel) subtotalLabel.textContent = rupiah(subtotal);
  }
};


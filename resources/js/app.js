document.addEventListener('click', (event) => {
    const trigger = event.target instanceof Element
        ? event.target.closest('[data-password-toggle]')
        : null;

    if (!(trigger instanceof HTMLButtonElement)) {
        return;
    }

    const targetSelector = trigger.getAttribute('data-password-toggle');
    const field = targetSelector ? document.querySelector(targetSelector) : null;

    if (!(field instanceof HTMLInputElement)) {
        return;
    }

    const shouldShow = field.type === 'password';

    field.type = shouldShow ? 'text' : 'password';
    trigger.textContent = shouldShow ? 'Sembunyikan' : 'Tampilkan';
    trigger.setAttribute('aria-label', shouldShow ? 'Sembunyikan password' : 'Tampilkan password');
});

// Setelah login gagal, pesan "lupa password" mengikuti email yang sedang tertulis,
// sehingga salah ketik yang sudah diperbaiki tidak ikut terkirim.
document.addEventListener('input', (event) => {
    const link = document.querySelector('[data-lupa-password]');

    if (!(link instanceof HTMLAnchorElement) || !(event.target instanceof HTMLInputElement) || event.target.id !== 'email') {
        return;
    }

    link.href = `${link.href.split('?')[0]}?text=${encodeURIComponent(link.dataset.lupaPassword + event.target.value.trim())}`;
});

// Formulir bertanda data-submit-once: tombol dikunci selama pengiriman agar tidak terkirim dua kali.
const setSubmitBusy = (form, isBusy) => {
    const button = form.querySelector('button[data-busy-label]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    button.dataset.idleLabel ??= button.textContent;
    button.disabled = isBusy;
    button.textContent = isBusy ? button.dataset.busyLabel : button.dataset.idleLabel;
    form.setAttribute('aria-busy', String(isBusy));
};

document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.matches('[data-submit-once]')) {
        setSubmitBusy(event.target, true);
    }
});

// Saat halaman dipulihkan lewat tombol Kembali, tombol harus aktif lagi.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-submit-once]').forEach((form) => setSubmitBusy(form, false));
    }
});

// Keranjang RFQ: Enter di kotak Jumlah menyimpan jumlah, bukan langsung mengirim permintaan.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || !(event.target instanceof HTMLInputElement) || !event.target.matches('[data-jumlah-rfq]')) {
        return;
    }

    event.preventDefault();
    event.target.closest('li')?.querySelector('[data-ubah-jumlah]')?.click();
});

// Pesan validasi browser berbahasa Indonesia, apa pun bahasa browsernya.
document.addEventListener('invalid', (event) => {
    const field = event.target;

    if (field.validity.customError) {
        return;
    }

    const pesan = field.validity.valueMissing ? field.dataset.wajib : field.dataset.salah;

    if (pesan) {
        field.setCustomValidity(pesan);
    }
}, true);

const hapusPesanValidasi = (event) => event.target.setCustomValidity?.('');

document.addEventListener('input', hapusPesanValidasi);
document.addEventListener('change', (event) => {
    hapusPesanValidasi(event);

    // Radio satu grup berbagi status wajib, jadi pesan di pilihan lain ikut dibersihkan.
    if (event.target instanceof HTMLInputElement && event.target.type === 'radio') {
        document.querySelectorAll(`input[name="${CSS.escape(event.target.name)}"]`).forEach((radio) => radio.setCustomValidity(''));
    }
});

// Keranjang RFQ: alamat penjemputan hanya diminta untuk metode Jemput.
document.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-metode]')) {
        return;
    }

    const kotak = document.getElementById(event.target.dataset.metode);
    const jemput = event.target.value === 'jemput';

    kotak.hidden = !jemput;
    kotak.querySelector('textarea').required = jemput;
});

// Foto tangki yang terlalu besar ditahan sebelum diunggah; server PHP menolak kiriman
// yang melewati batasnya tanpa bisa menampilkan pesan di kolom.
document.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-foto-tangki]')) {
        return;
    }

    const semua = [...document.querySelectorAll('[data-foto-tangki]')];
    const total = semua.reduce((jumlah, input) => jumlah + (input.files[0]?.size ?? 0), 0);

    semua.forEach((input) => {
        const ukuran = input.files[0]?.size ?? 0;
        const maksTotal = Number(input.dataset.maksTotal);
        let pesan = '';

        if (ukuran > Number(input.dataset.maksByte)) {
            pesan = 'Ukuran foto tangki paling besar 2 MB.';
        } else if (ukuran > 0 && maksTotal > 0 && total > maksTotal) {
            pesan = `Total semua foto terlalu besar (paling banyak ${Math.floor(maksTotal / 1048576)} MB). Kecilkan atau lepas salah satu foto.`;
        }

        input.setCustomValidity(pesan);
    });

    event.target.reportValidity();
});

// Pengaturan WhatsApp: pratinjau mengikuti template yang sedang diketik, diisi data contoh.
document.addEventListener('input', (event) => {
    if (!(event.target instanceof HTMLTextAreaElement) || !event.target.matches('[data-template-rfq]')) {
        return;
    }

    const preview = document.querySelector('[data-pratinjau-rfq]');
    const contoh = JSON.parse(preview.dataset.contoh);
    const pesan = event.target.value.replace(/\{\w+\}/g, (variabel) => contoh[variabel] ?? variabel);

    preview.textContent = pesan.trim() === '' ? preview.dataset.kosong : pesan;
});

// Popup stok masuk dan koreksi pada halaman stok dan kartu stok.
const formatAngka = new Intl.NumberFormat('id-ID');

const updateStockPreview = (dialog) => {
    const input = dialog.querySelector('[data-stock-input]');
    const preview = dialog.querySelector('[data-stock-preview]');
    const current = Number(dialog.dataset.stock);
    const entered = Number(input.value);

    if (input.value === '' || !Number.isInteger(entered) || entered < 0) {
        preview.textContent = '';

        return;
    }

    const next = dialog.dataset.stockDialog === 'masuk' ? current + entered : entered;
    const difference = next - current;

    preview.textContent = difference === 0
        ? `Stok tidak berubah (${formatAngka.format(current)}).`
        : `Stok ${formatAngka.format(current)} menjadi ${formatAngka.format(next)} (${difference > 0 ? '+' : ''}${formatAngka.format(difference)}).`;
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();

    const opener = event.target.closest('[data-stock-open]');
    const dialog = opener ? document.querySelector(`[data-stock-dialog="${opener.dataset.stockOpen}"]`) : null;

    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    dialog.dataset.stock = opener.dataset.productStock;
    dialog.querySelector('[data-stock-id]').value = opener.dataset.productId;
    dialog.querySelector('[data-stock-name]').textContent = opener.dataset.productName;
    dialog.querySelector('[data-stock-current]').textContent = formatAngka.format(Number(opener.dataset.productStock));
    dialog.querySelector('[data-stock-input]').value = '';
    dialog.querySelector('[data-stock-note]').value = '';
    dialog.querySelector('[data-stock-error]')?.remove();
    updateStockPreview(dialog);
    dialog.showModal();
});

document.addEventListener('input', (event) => {
    const dialog = event.target instanceof Element ? event.target.closest('[data-stock-dialog]') : null;

    if (dialog) {
        updateStockPreview(dialog);
    }
});

// Popup dibuka kembali bila kiriman sebelumnya gagal validasi.
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => {
    updateStockPreview(dialog);
    dialog.showModal();
});

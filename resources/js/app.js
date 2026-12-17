import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// Dialog konfirmasi kustom & perlindungan klik ganda (anti double-submit)
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const pesanKonfirmasi = form.dataset.konfirmasi;
    if (pesanKonfirmasi && form.dataset.terkonfirmasi !== '1') {
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('konfirmasi-aksi', {
            detail: {
                form,
                judul: form.dataset.konfirmasiJudul || 'Konfirmasi tindakan',
                pesan: pesanKonfirmasi,
                labelYa: form.dataset.konfirmasiYa || 'Ya, lanjutkan',
                jenis: form.dataset.konfirmasiJenis || 'bahaya',
            },
        }));
        return;
    }

    const method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get' || form.dataset.tanpaLoading === '1') {
        return;
    }

    if (form.dataset.sedangKirim === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.sedangKirim = '1';
    const submitter = event.submitter instanceof HTMLButtonElement
        ? event.submitter
        : form.querySelector('button[type="submit"]:not(:disabled)');

    if (submitter) {
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
        submitter.dataset.teksAsli = submitter.innerHTML;
        submitter.classList.add('opacity-75', 'cursor-wait');
    }
});

// Pulihkan status tombol bila pengguna kembali lewat tombol Back (bfcache)
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-sedang-kirim="1"]').forEach((form) => {
        delete form.dataset.sedangKirim;
        delete form.dataset.terkonfirmasi;
        form.querySelectorAll('button[aria-busy="true"]').forEach((btn) => {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.classList.remove('opacity-75', 'cursor-wait');
            if (btn.dataset.teksAsli) {
                btn.innerHTML = btn.dataset.teksAsli;
                delete btn.dataset.teksAsli;
            }
        });
    });
});

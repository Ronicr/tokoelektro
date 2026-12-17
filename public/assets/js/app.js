document.addEventListener('DOMContentLoaded', function () {
    // Buka/tutup sidebar di layar kecil
    var toggle = document.querySelector('[data-sidebar-toggle]');
    var backdrop = document.querySelector('.sidebar-backdrop');
    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Alert sukses menutup sendiri setelah 5 detik
    document.querySelectorAll('.alert-auto').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 5000);
    });
});

// Konfirmasi sebelum aksi berbahaya: <form data-confirm="Hapus data ini?">
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute && event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

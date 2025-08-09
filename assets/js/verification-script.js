document.addEventListener('DOMContentLoaded', function () {
    const codeInputs = document.querySelectorAll('.verification-code-input');

    codeInputs.forEach((input, index) => {
        input.addEventListener('keyup', (e) => {
            // Jika tombol yang ditekan bukan angka, hapus inputnya
            if (!/^[0-9]$/.test(input.value)) {
                input.value = '';
                return;
            }

            // Jika input sudah terisi dan bukan input terakhir, pindah fokus
            if (input.value.length === 1 && index < codeInputs.length - 1) {
                codeInputs[index + 1].focus();
            }
        });

        input.addEventListener('keydown', (e) => {
            // Jika tombol backspace ditekan di kotak yang kosong dan bukan kotak pertama
            if (e.key === 'Backspace' && input.value.length === 0 && index > 0) {
                codeInputs[index - 1].focus();
            }
        });
    });
});
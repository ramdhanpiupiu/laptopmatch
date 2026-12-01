// =====================================================================
// Interaksi halaman rekomendasi TOPSIS
// - Sinkronisasi slider & input angka
// - Total bobot otomatis
// - Pilih/Kosongkan semua alternatif
// =====================================================================
document.addEventListener('DOMContentLoaded', function () {
    const sliders = document.querySelectorAll('.weight-slider');
    const numbers = document.querySelectorAll('.weight-input');
    const totalDisplay = document.getElementById('totalWeightDisplay');

    function updateTotal() {
        if (!totalDisplay) return;
        let total = 0;
        numbers.forEach(function (input) {
            total += parseInt(input.value || '0', 10);
        });
        totalDisplay.textContent = total;
    }

    sliders.forEach(function (slider) {
        const target = document.getElementById(slider.dataset.target);
        slider.addEventListener('input', function () {
            if (target) target.value = slider.value;
            updateTotal();
        });
    });

    numbers.forEach(function (input) {
        const index = input.id.replace('num_w_', '');
        const slider = document.getElementById('slider_w_' + index);
        input.addEventListener('input', function () {
            let value = parseInt(input.value || '0', 10);
            if (isNaN(value)) value = 0;
            if (value < 1) value = 1;
            if (value > 100) value = 100;
            if (slider) slider.value = value;
            updateTotal();
        });
    });

    const resetBtn = document.getElementById('btnResetWeights');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            numbers.forEach(function (input) {
                input.value = 20;
                const index = input.id.replace('num_w_', '');
                const slider = document.getElementById('slider_w_' + index);
                if (slider) slider.value = 20;
            });
            updateTotal();
        });
    }

    const checkboxes = document.querySelectorAll('.laptop-checkbox');
    const selectAll = document.getElementById('btnSelectAll');
    const deselectAll = document.getElementById('btnDeselectAll');

    if (selectAll) {
        selectAll.addEventListener('click', function () {
            checkboxes.forEach(function (cb) { cb.checked = true; });
        });
    }
    if (deselectAll) {
        deselectAll.addEventListener('click', function () {
            checkboxes.forEach(function (cb) { cb.checked = false; });
        });
    }

    const form = document.getElementById('topsisForm');
    if (form) {
        form.addEventListener('submit', function (event) {
            const checked = document.querySelectorAll('.laptop-checkbox:checked').length;
            if (checked < 2) {
                event.preventDefault();
                alert('Pilih minimal 2 laptop agar perhitungan TOPSIS dapat dilakukan.');
            }
        });
    }

    updateTotal();
});

/**
 * Страница зала: переключение фото в галерее и калькулятор стоимости банкета.
 * Отдельным файлом, потому что встроенные <script> блокирует Content-Security-Policy.
 */
document.addEventListener('DOMContentLoaded', () => {
    const mainPhoto = document.getElementById('main-venue-photo');
    const thumbs = document.querySelectorAll('.gallery-thumb');
    thumbs.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (mainPhoto && btn.dataset.src) {
                mainPhoto.src = btn.dataset.src;
            }
            thumbs.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    const box = document.querySelector('.calc-box[data-price]');
    const guestsInput = document.getElementById('calc-guests-input');
    const totalOutput = document.getElementById('calc-total-output');
    if (!box || !guestsInput || !totalOutput) {
        return;
    }

    const price = Number(box.dataset.price || 0);
    const currency = box.dataset.currency || '';
    const recalc = () => {
        const guests = Math.max(0, parseInt(guestsInput.value || '0', 10) || 0);
        const total = (guests * price).toLocaleString('ru-RU').replace(/ /g, ' ');
        totalOutput.textContent = `${total} ${currency}`;
    };
    guestsInput.addEventListener('input', recalc);
    recalc();
});

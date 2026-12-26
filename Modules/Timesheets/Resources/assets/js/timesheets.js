(() => {
    const form = document.querySelector('form.entry');
    if (!form) return;

    const start = form.querySelector('[name="start"]');
    const end = form.querySelector('[name="end"]');
    const preview = form.querySelector('.duration-preview');
    if (!start || !end || !preview) return;

    const minutes = (value) => {
        if (!/^\d{2}:\d{2}$/.test(value)) return null;
        const [hours, mins] = value.split(':').map(Number);
        return hours < 24 && mins < 60 ? hours * 60 + mins : null;
    };
    const update = () => {
        const from = minutes(start.value);
        const to = minutes(end.value);
        if (from === null || to === null) {
            preview.hidden = true;
            preview.textContent = '';
            return;
        }
        const duration = (to - from + 1440) % 1440;
        preview.hidden = false;
        if (duration === 0 || duration > 720) {
            preview.textContent = 'Thời lượng phải lớn hơn 0 và không quá 12 giờ.';
            preview.classList.add('invalid');
            return;
        }
        const hours = Math.floor(duration / 60);
        const rest = duration % 60;
        const parts = [hours ? hours + ' giờ' : '', rest ? rest + ' phút' : ''].filter(Boolean);
        preview.textContent = 'Dự kiến ' + parts.join(' ');
        preview.classList.remove('invalid');
    };
    start.addEventListener('input', update);
    end.addEventListener('input', update);
    update();
})();

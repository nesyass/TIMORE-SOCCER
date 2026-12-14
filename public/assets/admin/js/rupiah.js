(() => {
    const format = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
    function initialize() {
        document.querySelectorAll('input[type=number][data-rupiah]').forEach(field => {
            // Keep the original numeric control for native min, max, step and form submission.
            const display = () => {
                const value = field.value;
                field.type = 'text';
                field.inputMode = 'numeric';
                field.value = value ? format.format(Number(value)) : '';
            };
            const edit = () => {
                const value = field.value.replaceAll('.', '').replace(',', '.');
                field.type = 'number';
                field.value = value;
            };
            display();
            field.addEventListener('focus', () => {
                if (!field.readOnly && field.type === 'text') edit();
            });
            field.addEventListener('blur', () => {
                if (field.type === 'number' && field.validity.valid) display();
            });
            field.form.addEventListener('formdata', event => {
                if (!field.disabled && field.type === 'text') {
                    event.formData.set(field.name, field.value.replaceAll('.', '').replace(',', '.'));
                }
            });
        });
    }
    initialize();
    document.addEventListener('admin:content-updated', initialize);
})();

// Comportamiento pequeño de la tienda: tema claro/oscuro, selector de cantidad y confirmaciones.
(function () {
    const raiz = document.documentElement;

    document.querySelectorAll('[data-cambiar-tema]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const tema = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            raiz.setAttribute('data-bs-theme', tema);
            try { localStorage.setItem('tema', tema); } catch (e) { /* modo privado */ }
        });
    });

    // Botones − y + junto al campo de cantidad. Si el campo pide envío automático (carrito), se envía el formulario.
    document.querySelectorAll('.selector-cantidad').forEach((selector) => {
        const campo = selector.querySelector('input');
        const cambiar = (paso) => {
            const minimo = Number(campo.min || 1);
            const maximo = Number(campo.max || 99);
            const valor = Math.min(maximo, Math.max(minimo, Number(campo.value || minimo) + paso));
            if (valor === Number(campo.value)) return;
            campo.value = valor;
            if (campo.hasAttribute('data-enviar-al-cambiar')) campo.form.requestSubmit();
        };
        selector.querySelector('[data-menos]')?.addEventListener('click', () => cambiar(-1));
        selector.querySelector('[data-mas]')?.addEventListener('click', () => cambiar(1));
        if (campo.hasAttribute('data-enviar-al-cambiar')) {
            campo.addEventListener('change', () => campo.form.requestSubmit());
        }
    });

    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (evento) => {
            if (!window.confirm(form.dataset.confirmar)) evento.preventDefault();
        });
    });
})();

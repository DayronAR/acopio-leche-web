// Efectos del panel: tema claro/oscuro con barrido circular, números que cuentan solos y la
// pestaña activa que se desliza. Livewire trae Alpine: lo de Alpine se registra en alpine:init.

const CLAVE_TEMA = 'acopio-tema';

function temaGuardadoEsOscuro() {
    try {
        const guardado = localStorage.getItem(CLAVE_TEMA);
        if (guardado) return guardado === 'oscuro';
    } catch (e) {
        // Sin acceso a localStorage (modo privado): se sigue la preferencia del sistema.
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

function aplicarTema(oscuro) {
    document.documentElement.classList.toggle('dark', oscuro);
}

// Cambia de tema abriendo el nuevo en un círculo desde el botón que se tocó. Sin View
// Transitions (Firefox viejo) o con "reducir movimiento", cambia directo.
window.cambiarTema = function (evento) {
    const oscuro = !document.documentElement.classList.contains('dark');
    try {
        localStorage.setItem(CLAVE_TEMA, oscuro ? 'oscuro' : 'claro');
    } catch (e) {}

    const sinAnimacion = !document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (sinAnimacion) {
        aplicarTema(oscuro);
        return;
    }

    const x = evento?.clientX ?? window.innerWidth - 40;
    const y = evento?.clientY ?? 40;
    const radio = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
    const transicion = document.startViewTransition(() => aplicarTema(oscuro));

    transicion.ready.then(() => {
        document.documentElement.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radio}px at ${x}px ${y}px)`] },
            { duration: 650, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', pseudoElement: '::view-transition-new(root)' },
        );
    });
};

aplicarTema(temaGuardadoEsOscuro());
// wire:navigate cambia el documento: se vuelve a aplicar por si el <html> nuevo no trae la clase.
document.addEventListener('livewire:navigated', () => aplicarTema(temaGuardadoEsOscuro()));

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // x-contar: el número del elemento sube desde 0 hasta su valor, conservando el formato
    // ("S/ 1,234.50", "95.5", "12 L"). Solo la primera vez que aparece.
    Alpine.directive('contar', (el) => {
        const texto = el.textContent;
        const coincidencia = texto.match(/-?\d[\d,]*(?:\.\d+)?/);
        if (!coincidencia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const crudo = coincidencia[0];
        const final = parseFloat(crudo.replace(/,/g, ''));
        if (!isFinite(final) || final === 0) return;

        const decimales = (crudo.split('.')[1] || '').length;
        const conMiles = crudo.includes(',');
        const formato = new Intl.NumberFormat('en-US', {
            minimumFractionDigits: decimales,
            maximumFractionDigits: decimales,
            useGrouping: conMiles,
        });
        const antes = texto.slice(0, coincidencia.index);
        const despues = texto.slice(coincidencia.index + crudo.length);
        const duracion = 1100;
        const retraso = parseInt(el.dataset.retraso || '250', 10);
        let inicio = null;

        const paso = (t) => {
            if (inicio === null) inicio = t;
            const avance = Math.min(1, (t - inicio) / duracion);
            const suave = 1 - Math.pow(1 - avance, 3);
            el.textContent = antes + formato.format(final * suave) + despues;
            if (avance < 1) requestAnimationFrame(paso);
        };
        el.textContent = antes + formato.format(0) + despues;
        setTimeout(() => requestAnimationFrame(paso), retraso);
    });

    // Pestañas con una "pastilla" que se desliza hasta la activa. Recuerda dónde estaba en la
    // pantalla anterior (sessionStorage) para deslizarse desde ahí al navegar.
    Alpine.data('pestanas', (clave) => ({
        estilo: 'opacity:0',
        init() {
            this.$nextTick(() => {
                const activa = this.$el.querySelector('[data-activa]');
                if (!activa) return;
                const destino = { left: activa.offsetLeft, width: activa.offsetWidth };
                let previo = null;
                try {
                    previo = JSON.parse(sessionStorage.getItem('pestana-' + clave) || 'null');
                    sessionStorage.setItem('pestana-' + clave, JSON.stringify(destino));
                } catch (e) {}

                const css = (p, transicion) =>
                    `left:${p.left}px;width:${p.width}px;opacity:1;transition:${transicion ? 'left .45s cubic-bezier(.22,1,.36,1), width .45s cubic-bezier(.22,1,.36,1)' : 'none'}`;

                if (previo && (previo.left !== destino.left || previo.width !== destino.width)) {
                    this.estilo = css(previo, false);
                    requestAnimationFrame(() => requestAnimationFrame(() => (this.estilo = css(destino, true))));
                } else {
                    this.estilo = css(destino, false);
                }
                activa.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            });
        },
    }));
});

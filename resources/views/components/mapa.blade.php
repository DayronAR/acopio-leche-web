@props([
    // 'seleccionar': clic para marcar un punto (proveedor/centro/acopiador).
    // 'ver-ruta': paradas numeradas + línea, sin interacción.
    'modo' => 'seleccionar',
    'lat' => null,
    'lng' => null,
    // Nombres de las propiedades Livewire donde escribir lat/lng al hacer clic (modo seleccionar).
    'wireLat' => null,
    'wireLng' => null,
    // modo ver-ruta: list<array{orden:int, etiqueta:string, lat:float, lng:float}>
    'puntos' => [],
    'alto' => '320px',
])

{{--
    EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): componente único y
    reutilizable para todo el mapa de la aplicación (Leaflet + OpenStreetMap, sin API key).
    - @assets carga Leaflet una sola vez por página, con versión fija + SRI, y funciona con
      wire:navigate sin duplicar la carga (Livewire deduplica por el hash del bloque).
    - El contenedor lleva wire:ignore: Livewire nunca toca su DOM interno: toda la comunicación
      hacia el componente Livewire va por $wire, nunca al revés.
    - Si Leaflet no carga (sin internet o CDN caído), se muestra un aviso y el formulario sigue
      funcionando con los campos de latitud/longitud editables a mano — el mapa nunca bloquea
      el guardado.
    - "isolate" en el contenedor: Leaflet usa z-index internos altos para sus panes (400-700) y
      controles (1000) — sin aislar, esos valores comparan directo contra el resto de la
      página (por ejemplo, el fondo y la ventana de <x-modal>) y pueden terminar tapándolos.
      "isolate" crea un contexto de apilamiento propio para el mapa: esos z-index quedan
      atrapados adentro, sin escaparse hacia afuera.
--}}
<div
    wire:ignore
    x-data="mapaLeaflet(@js([
        'modo' => $modo,
        'lat' => $lat,
        'lng' => $lng,
        'wireLat' => $wireLat,
        'wireLng' => $wireLng,
        'puntos' => $puntos,
    ]))"
    x-init="iniciar()"
    {{ $attributes->class(['relative']) }}
>
    <div x-ref="contenedor" style="height: {{ $alto }}" class="isolate w-full rounded-xl border border-brand-light bg-brand-light/40"></div>

    <template x-if="!disponible">
        <p class="mt-2 rounded-lg border border-dashed border-brand-amber/50 bg-brand-amber/10 px-3 py-2 text-xs text-brand-amber-text">
            Mapa no disponible (sin conexión a internet). Puedes ingresar las coordenadas manualmente en los campos de este formulario.
        </p>
    </template>
</div>

@assets
<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"
    integrity="sha512-h9FcoyWjHcOcmEVkxOfTLnmZFWIH0iZhZT1H2TbOq55xssQGEJHEaIm+PgoUaZbRvQTNTluNOEfb1ZRy6D3BOw=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
>
<script
    src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"
    integrity="sha512-puJW3E/qXDqYp9IfhAI54BJEaWIfloJ7JWs7OeD5i6ruC9JZL1gERT1wjtwXFlh7CjE7ZJ+/vcRZRkIYIb6p4g=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
></script>
@endassets

@script
<script>
    Alpine.data('mapaLeaflet', (config) => ({
        disponible: true,
        mapa: null,
        marcador: null,

        iniciar() {
            if (typeof L === 'undefined') {
                this.disponible = false;
                return;
            }

            // Huata, Puno — centro por defecto cuando no hay ningún punto que mostrar todavía.
            const centroPorDefecto = [-15.75, -69.95];
            const centroInicial = config.modo === 'seleccionar' && config.lat !== null && config.lng !== null
                ? [config.lat, config.lng]
                : (config.puntos.length > 0 ? [config.puntos[0].lat, config.puntos[0].lng] : centroPorDefecto);

            this.mapa = L.map(this.$refs.contenedor).setView(centroInicial, config.lat !== null || config.puntos.length > 0 ? 15 : 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
                maxZoom: 19,
            }).addTo(this.mapa);

            if (config.modo === 'seleccionar') {
                this.iniciarSeleccion();
            } else {
                this.iniciarVerRuta();
            }

            setTimeout(() => this.mapa && this.mapa.invalidateSize(), 150);
        },

        iniciarSeleccion() {
            if (config.lat !== null && config.lng !== null) {
                this.marcador = L.marker([config.lat, config.lng]).addTo(this.mapa);
            }

            this.mapa.on('click', (evento) => {
                const lat = Number(evento.latlng.lat.toFixed(6));
                const lng = Number(evento.latlng.lng.toFixed(6));

                if (this.marcador) {
                    this.marcador.setLatLng([lat, lng]);
                } else {
                    this.marcador = L.marker([lat, lng]).addTo(this.mapa);
                }

                if (config.wireLat) this.$wire.set(config.wireLat, lat);
                if (config.wireLng) this.$wire.set(config.wireLng, lng);
            });
        },

        iniciarVerRuta() {
            const puntosConUbicacion = (config.puntos || []).filter((p) => p.lat !== null && p.lng !== null);
            const coordenadas = [];

            puntosConUbicacion.forEach((punto) => {
                L.marker([punto.lat, punto.lng])
                    .addTo(this.mapa)
                    .bindPopup(`${punto.orden}. ${punto.etiqueta}`);
                coordenadas.push([punto.lat, punto.lng]);
            });

            if (coordenadas.length > 1) {
                L.polyline(coordenadas, { color: '#B3402F', weight: 3 }).addTo(this.mapa);
            }

            if (coordenadas.length > 0) {
                this.mapa.fitBounds(coordenadas, { padding: [30, 30] });
            }
        },
    }))
</script>
@endscript

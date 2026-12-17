<?php

declare(strict_types=1);

namespace Tests\Feature\Components;

use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Contrato HTML del componente <x-modal> compartido (Fase 1 del rediseño a modales, ver
 * conversación): cerrado no renderiza nada, abierto expone dialog/aria-modal/título/contenido,
 * y cada tamaño aplica su clase. El comportamiento en el navegador (Esc, foco, scroll,
 * "¿Descartar cambios?") es de Alpine y no es verificable desde PHPUnit.
 */
class ModalTest extends TestCase
{
    public function test_cerrado_no_renderiza_nada(): void
    {
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="false" titulo="No debería verse" cerrar="cerrarModal">
                            Contenido oculto
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        $this->assertStringNotContainsString('role="dialog"', $html);
        $this->assertStringNotContainsString('No debería verse', $html);
        $this->assertStringNotContainsString('Contenido oculto', $html);
    }

    public function test_abierto_expone_dialog_titulo_y_contenido(): void
    {
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="Título de prueba" cerrar="cerrarModal">
                            <p>Contenido del formulario</p>
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('Título de prueba', $html);
        $this->assertStringContainsString('Contenido del formulario', $html);
        // El botón de cerrar (X) debe estar presente y accesible.
        $this->assertStringContainsString('aria-label="Cerrar"', $html);
    }

    public function test_se_teletransporta_al_body_para_no_depender_del_contexto_de_apilamiento_del_padre(): void
    {
        // Ningún z-index del modal alcanza si nace dentro de un contenedor con su propio
        // contexto de apilamiento (transform/filter/contain/isolate/opacity<1 en un ancestro) —
        // pasó en Rutas con el mapa de la página. x-teleport="body" lo saca de cualquier
        // ancestro de la pantalla que lo abre, sin importar cuál sea.
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="X" cerrar="cerrarModal">
                            Y
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        $this->assertStringContainsString('x-teleport="body"', $html);
    }

    public function test_el_fondo_y_la_ventana_quedan_por_encima_de_los_controles_de_leaflet(): void
    {
        // Leaflet mete z-index 1000 en sus controles fuera del contexto de apilamiento que
        // aísla <x-mapa> (ver ese componente) — el modal necesita superar eso, no solo z-50.
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="X" cerrar="cerrarModal">
                            Y
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        $this->assertStringContainsString('z-[1100]', $html);
        $this->assertStringContainsString('z-[1110]', $html);
    }

    public function test_tamano_normal_aplica_su_clase_de_ancho(): void
    {
        $html = $this->renderConTamano('normal');

        $this->assertStringContainsString('sm:max-w-[560px]', $html);
    }

    public function test_tamano_grande_aplica_su_clase_de_ancho(): void
    {
        $html = $this->renderConTamano('grande');

        $this->assertStringContainsString('sm:max-w-[760px]', $html);
    }

    public function test_tamano_panel_se_ancla_al_borde_derecho(): void
    {
        $html = $this->renderConTamano('panel');

        $this->assertStringContainsString('justify-end', $html);
        $this->assertStringContainsString('sm:w-[480px]', $html);
    }

    public function test_sin_slot_acciones_no_renderiza_ningun_pie(): void
    {
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="X" cerrar="cerrarModal">
                            Contenido sin pie
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        $this->assertStringNotContainsString('border-t border-brand-light p-6', $html);
    }

    public function test_con_slot_acciones_lo_renderiza_como_pie_fijo_fuera_del_cuerpo_con_scroll(): void
    {
        $componente = new class extends Component
        {
            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="X" cerrar="cerrarModal">
                            <form id="modal-prueba-form">Campos del formulario</form>

                            <x-slot:acciones>
                                <button type="submit" form="modal-prueba-form">Guardar</button>
                            </x-slot:acciones>
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        $html = Livewire::test($componente)->html();

        // El pie es una franja hermana del cuerpo (border-t), no vive dentro del <form>.
        $this->assertStringContainsString('border-t border-brand-light p-6', $html);
        $this->assertStringContainsString('form="modal-prueba-form"', $html);
        // El cuerpo (donde va el <form>) es la única franja con scroll propio.
        $this->assertStringContainsString('flex-1 overflow-y-auto p-6', $html);
    }

    public function test_el_contenedor_no_muestra_contorno_de_foco(): void
    {
        $html = $this->renderConTamano('normal');

        $this->assertStringContainsString('outline-none focus:outline-none focus-visible:outline-none', $html);
    }

    public function test_alto_maximo_85vh(): void
    {
        $html = $this->renderConTamano('normal');

        $this->assertStringContainsString('sm:max-h-[85vh]', $html);
    }

    private function renderConTamano(string $tamano): string
    {
        $componente = new class extends Component
        {
            public string $tamano = 'normal';

            public function mount(string $tamano): void
            {
                $this->tamano = $tamano;
            }

            public function render()
            {
                return <<<'HTML'
                    <div>
                        <x-modal nombre="prueba" :abierto="true" titulo="X" :tamano="$tamano" cerrar="cerrarModal">
                            Y
                        </x-modal>
                    </div>
                HTML;
            }

            public function cerrarModal(): void {}
        };

        return Livewire::test($componente::class, ['tamano' => $tamano])->html();
    }
}

# AcopioLeche Web — Sistema de acopio y producción láctea

Panel web para gestionar el acopio de leche, el control de calidad, el pago a productores y la producción de derivados lácteos. Se desarrolló en el programa de Proyección Social 2026 de la Universidad Peruana Unión, en alianza con la Municipalidad de Huata (Puno), para una cuenca de unos 500 productores ganaderos. Quedó en 2.º lugar entre las propuestas para implementarse en la municipalidad.

Trabaja junto a la app móvil y de escritorio [AcopioLeche](https://github.com/DayronAR/Proyecto-AcopiodeLeche), que registra el acopio en el campo sin conexión y se sincroniza con esta web a través de su API.

![Panel de control](docs/capturas/panel.png)

## Qué hace

| Área | Módulos |
| --- | --- |
| Acopio | Proveedores, centros de acopio, acopiadores, rutas de acopio, entregas |
| Calidad | Análisis de calidad (densidad, acidez, grasa), rangos de calidad, sanciones por adulteración |
| Pagos | Precios por temporada, liquidaciones, pagos por entrega |
| Producción | Recetas, producción de derivados, insumos lácteos, inventario, compras |
| Ventas | Productos de venta, ventas con comprobante e IGV |
| Gestión | Reuniones y asistencia, reclamos, reportes en PDF y Excel, auditoría, usuarios por rol |

| Control de calidad | Reportes PDF y Excel |
| --- | --- |
| ![Calidad](docs/capturas/calidad.png) | ![Reportes](docs/capturas/reportes.png) |

## Tecnologías

- **Backend:** PHP 8.3+, Laravel 13, Laravel Sanctum (API con tokens para la app)
- **Interfaz:** Livewire 4, Tailwind CSS 4, Vite
- **Base de datos:** MySQL
- **Reportes:** DomPDF (PDF) y Laravel Excel (Excel)

## Cómo correrlo

```bash
composer install
cp .env.example .env
php artisan key:generate
# configura la base de datos MySQL en .env
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

## Equipo

Proyecto universitario de la UPeU, campus Juliaca, hecho en equipo de 4 con SCRUM.

- **Dayron Apaza Rodriguez** — desarrollo de la web (este repositorio) y de la app móvil
- Alicia Vizcarra Ramos — coordinación
- Jorge Luis Riveros Larico — interfaz
- Deysi Yaneth Mamani Jinez — QA y documentación

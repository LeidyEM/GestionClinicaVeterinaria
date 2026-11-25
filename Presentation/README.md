# Ailumi Clínica Veterinaria · Capa de presentación (Angular)

Misma estructura que el proyecto de clase **CitasMedicas** (Angular 22, componentes standalone,
signals, `httpResource`, signal forms, Angular Material y Tailwind) con la identidad de
Ailumi (paleta lila, página pública de inicio e imágenes en `public/imagenes`).

## Estructura

```
src/
├─ environments/            servidor y archivos: en desarrollo la capa de negocio (:9090); en producción /api y /uploads por nginx
├─ styles.css               estilos globales del proyecto viejo (botones, tablas, filtros, estados…)
├─ material-theme.scss      tema de Angular Material
└─ app/
   ├─ app.ts / app.html     barra superior + menú lateral según el rol
   ├─ app.routes.ts         rutas protegidas con authGuard + data.role
   ├─ components/
   │  ├─ inicio-publico-component  página pública (antes del login): quiénes somos,
   │  │                     servicios, ubicación, contacto y redes
   │  ├─ publico/           encabezado y pie de página públicos (derechos reservados)
   │  ├─ forms/             diálogos: login, formulario genérico, cita, atender,
   │  │                     acomodar foto de mascota, ver foto en grande,
   │  │                     agenda del veterinario, historial de mascota, detalle de cita
   │  ├─ home-component     dashboard por rol
   │  ├─ citas-component    agenda / mis citas (todas las acciones de la cita)
   │  ├─ mascota-component  mascotas, foto e historial
   │  ├─ dueno-component    dueños y cuenta web
   │  ├─ inventario-component  medicamentos: existencias, stock bajo y entradas
   │  ├─ ventas-component      ventas sin cita: mostrador y pedidos en línea (entregar, cancelar, anular)
   │  ├─ tienda-component      tienda del cliente: pedido de venta libre para retirar y Mis pedidos
   │  ├─ veterinario-component, servicio-, horario-, feriado-, personal-, usuario-,
   │  ├─ catalogo-component (especies y razas), reporte-component
   │  └─ login-, registro-, perfil-, error403-, error404-component
   └─ shared/
      ├─ models/            interfaces de cada entidad y roles
      ├─ services/          CrudService base (httpResource) + un servicio por recurso
      └─ helpers/           guards, interceptor JWT, pipes (fecha, colones) y utilidades
```

## Página pública

Sin sesión, `/` muestra la página de la clínica con el logo y el nombre arriba, y en la misma línea
Quiénes somos, Servicios, Ubicación, Contacto, Redes sociales e **Iniciar sesión**.
Los datos de contacto (teléfono, correo, dirección, redes) están en
`src/app/shared/models/clinica.ts`: son de ejemplo, cámbielos por los reales.

## Usuarios de prueba (contraseña `Clinica123*`)

| Usuario | Rol |
|---|---|
| `administrador` | Administrador |
| `recepcion` | Recepcionista |
| `danielamora`, `andresvargas`, `sofiachaves` | Veterinario |
| `marialopez`, `carlosrojas` | Cliente |

## Qué ve cada rol

| Rol | Menú |
|---|---|
| Administrador | Inicio (dashboard con ingresos), Citas, Dueños, Mascotas, Especies y razas, Veterinarios (con horario y ausencias), Servicios, Inventario (medicamentos, precios y entradas de existencias), Ventas (mostrador, entregar pedidos en línea y anular), Horario clínica, Feriados, Personal, Usuarios, Reportes |
| Recepcionista | Inicio, Citas (agendar, reprogramar, reasignar, cancelar, no asistió), Dueños, Mascotas, Especies y razas, Inventario (solo consulta), Ventas (mostrador, entregar y cancelar pedidos en línea) |
| Veterinario | Inicio, Mi agenda (atender: observaciones, servicios y receta de medicamentos), Dueños y Mascotas (solo consulta) |
| Cliente | Inicio, Mis citas (agendar y cancelar), Mis mascotas (con foto), Tienda (pedido para retirar en la clínica y Mis pedidos), Mi perfil |

El cliente se registra solo en **/registro** (la cuenta queda con rol Cliente).

## Ejecutar con Docker (todo el sistema)

Desde la carpeta raíz del proyecto:

```bash
docker compose up -d --build
```

- Presentación: http://localhost:4201
- Negocio (API): http://localhost:9090/api  (documentación: http://localhost:9090/docs/)
- Datos: sin puerto publicado (solo la usa la capa de negocio)

## Ejecutar en modo desarrollo

```bash
cd Presentation
pnpm install
pnpm start          # http://localhost:4201
```

Los contenedores de datos y negocio deben estar levantados.

## App Android (Capacitor)

```bash
pnpm install
npx cap add android        # solo la primera vez
pnpm run android           # ng build --configuration android + cap sync + abre Android Studio
```

En un celular físico cambie `10.0.2.2` en `src/environments/environment.android.ts`
por la IP de la PC en la red. La capa de negocio ya acepta el origen `http://localhost`
que usa Capacitor con `androidScheme: 'http'` (CORS en `docker-compose.yml`).

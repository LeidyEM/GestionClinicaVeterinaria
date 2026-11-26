# Ailumi Clínica Veterinaria (GestionClinicaVeterinaria)

Proyecto final de IF0009 Desarrollo de Software IV. Sigue la misma estructura del proyecto de clase
**CitasMedicas**: capa de datos (Slim + Eloquent), capa de negocio (Slim + JWT), capa de presentación
(Angular + Capacitor) y MySQL, cada una en su contenedor.

```
GestionClinicaVeterinaria/
├─ Data/            capa de datos   (PHP 8.5, Slim 4, Eloquent)          sin puerto publicado
├─ Business/        capa de negocio (PHP 8.5, Slim 4, Guzzle, JWT)       http://localhost:9090/api
│  ├─ tests/        pruebas unitarias (PHPUnit)
│  └─ public/docs/  documentación de la API (Swagger / OpenAPI)          http://localhost:9090/docs/
├─ Presentation/    Angular 22 + Material + Capacitor (Android)          http://localhost:4201
├─ db_dump/         scripts.sql (tablas, procedimientos, datos) y usuario_app.sql
├─ docker-compose.yml        entorno local
├─ docker-compose.prod.yml   producción en una VM (con Caddy y HTTPS)
└─ render.yaml               despliegue en Render (nube)
```

## Levantar el sistema

```bash
docker compose up -d --build
```

> Si ya tenía la carpeta `mysql/` de una versión anterior, bórrela antes de levantar: la base se
> vuelve a crear con `db_dump/scripts.sql` (ahora tiene columnas nuevas y el usuario `clinica_app`).
>
> Para actualizar una base existente **sin borrar los datos**, use los scripts de `db_dump/migraciones/`
> (cada uno se ejecuta una sola vez, como root). Por ejemplo, el catálogo de especialidades:
>
> ```bash
> docker exec base_datos_vet sh -c 'mysql -uroot -p$(cat /run/secrets/db_password) < /docker-entrypoint-initdb.d/migraciones/2026-11-24_especialidades.sql'
> ```

Usuarios de prueba (contraseña `Clinica123*`): `administrador`, `recepcion`, `danielamora`
(veterinaria de Medicina General), `andresvargas`, `sofiachaves`, `marialopez` y `carlosrojas` (clientes).

## Inventario de medicamentos

- `marcas`, `medicamentos` y `cita_medicamentos` (receta de cada cita) en `db_dump/scripts.sql`.
- Al atender, el veterinario puede recetar medicamentos (opcional) con cantidad y dosis, e indicar si se
  **entregan en la clínica** (rebajan el inventario y se cobran en la cita) o si el dueño los compra afuera.
  La receta se guarda en una sola transacción: si algún medicamento no tiene existencias, no se guarda nada.
- El administrador mantiene el inventario (precios, stock mínimo y entradas de existencias); recepción y
  veterinarios lo consultan. El total de la cita y el reporte de ingresos suman servicios y medicamentos entregados.
- **Ventas sin cita** (`ventas` y `venta_detalles`): cuando el cliente llega solo a comprar, recepción o
  administración registran la venta en mostrador (cliente opcional, método de pago: efectivo, tarjeta o SINPE Móvil).
  Rebaja el inventario en una transacción; solo el administrador puede anularla y las unidades vuelven al inventario.
  El reporte de ingresos suma citas atendidas y ventas entregadas.
- **Pedidos en línea para retirar en la clínica**: el cliente ve en **Tienda** los productos de venta libre
  (`medicamentos.venta_libre`, lo marca el administrador) y hace un pedido. Las unidades quedan apartadas
  (`ventas.origen = 'En línea'`, estado `Pendiente`); paga al retirar y recepción lo marca como entregado
  con el método de pago (`fecha_entrega`, que es la fecha que cuenta en el reporte de ingresos).
  Tiene 3 días hábiles para retirarlo: no cuentan los domingos ni los feriados en que la clínica cierra, y vence a la
  hora de cierre del último día (`ventas.fecha_limite`). Si no lo retira, se cancela solo y las unidades vuelven al
  inventario (`Data/src/app/pedidos_vencidos.php`).

## Pruebas unitarias

```bash
docker compose exec webnegocio composer test
```

## Seguridad

| Control | Dónde |
|---|---|
| JWT HS256 (1 hora) + token de refresco (`tkRef`, 8 horas) como en CitasMedicas | `Business/src/controllers/Tokens.php`, `Auth.php` |
| El `tkRef` se guarda como SHA-256 y se borra al cerrar sesión | `Data/src/controllers/Auth.php` |
| Roles por ruta (401 sin token, 403 sin permiso) y datos propios para el cliente | `Business/src/Middleware/Roles.php`, controladores |
| Máximo 5 intentos fallidos de inicio de sesión cada 15 minutos (429) | `Business/src/Services/LimiteIntentos.php` |
| Validación en las dos capas (cédula: 9 dígitos sin guiones o DIMEX de 11–12) | `Business/src/Validators`, `Data/src/controllers` |
| Contraseñas con `password_hash` (bcrypt) | capa de datos |
| La capa de datos solo acepta peticiones con `X-Internal-Key` | `Data/docker-entrypoint.sh` |
| La capa de datos no publica puerto; MySQL solo en 127.0.0.1 | `docker-compose.yml` |
| La aplicación usa el usuario `clinica_app`, no `root` | `db_dump/usuario_app.sql` |
| Llaves fuera de la imagen: el `.env` lo genera el entrypoint con secretos de Docker | `*/docker-entrypoint.sh`, `*.txt` |
| CORS con lista de orígenes y cabeceras de seguridad | `Business/src/app/App.php`, `Presentation/nginx` |
| Errores sin detalles internos | `addErrorMiddleware(false, …)` |

## Citas: Medicina General y remisión

Si al agendar no se elige veterinario, la capa de negocio asigna uno de **Medicina General**
(`AgendaService::asignarVeterinario`). Al atender, el médico puede **remitir** la mascota a una
especialidad; luego la recepción o el dueño agendan con el especialista desde la cita atendida
(botón "Agendar con …"). La cita nueva guarda `cita_origen_id`.

## App Android

```bash
cd Presentation
pnpm install
npx cap add android        # solo la primera vez
pnpm run android           # compila con environment.android.ts, sincroniza y abre Android Studio
```

En el emulador la API es `http://10.0.2.2:9090/api`; en un celular físico cambie esa IP en
`src/environments/environment.android.ts`. En la app, el botón de la cámara de cada mascota abre la
cámara del teléfono para tomar la foto.

## Despliegue en la nube

- **VM con Docker** (Oracle Cloud, Google Cloud…): `cp .env.prod.example .env.prod`, editar y
  `docker compose --env-file .env.prod -f docker-compose.prod.yml up -d --build`.
- **Render + Aiven**: `render.yaml` crea los tres servicios; la base MySQL va en Aiven.

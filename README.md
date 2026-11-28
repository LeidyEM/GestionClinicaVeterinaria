# Ailumi Clínica Veterinaria (GestionClinicaVeterinaria)

Proyecto final de IF0009 Desarrollo de Software IV. Sigue la misma estructura del proyecto de clase
**CitasMedicas**: capa de datos (Slim + Eloquent), capa de negocio (Slim + JWT), capa de presentación
(Angular + Capacitor) y MySQL, cada una en su contenedor.

```
GestionClinicaVeterinaria/
├─ Data/            capa de datos   (PHP 8.5, Slim 4, Eloquent)          sin puerto publicado
├─ Business/        capa de negocio (PHP 8.5, Slim 4, Guzzle, JWT)       http://localhost:9090/api
│  ├─ tests/        pruebas unitarias (PHPUnit)
│  └─ public/docs/  documentación de la API (Swagger / OpenAPI)          http://localhost:9090/docs/ (solo local)
├─ Presentation/    Angular 22 + Material + Capacitor (Android)          http://localhost:4201
├─ db_dump/         scripts.sql (tablas, procedimientos, datos) y usuario_app.sh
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

Usuarios de prueba (contraseña `Clinica123*`; **en producción es temporal**: al entrar por primera vez el sistema
obliga a cambiarla, ver `db_dump/produccion/contrasenas_temporales.sql`): `administrador`, `recepcion`, `danielamora`
(veterinaria de Medicina General), `andresvargas`, `sofiachaves`, `marialopez` y `carlosrojas` (clientes).

## Inventario de medicamentos

- `marcas`, `categorias_medicamento`, `medicamentos`, `medicamento_especies` y `cita_medicamentos` (receta de
  cada cita) en `db_dump/scripts.sql`. El catálogo trae **137 productos** de 11 categorías (antipulgas, desparasitantes,
  antibióticos, vacunas, productos para aves, conejos y reptiles…) con precio, descripción, imagen, especies y
  rango de peso del animal (`peso_min_kg`, `peso_max_kg`).
- Las imágenes están en `Presentation/public/imagenes/medicamentos/<categoría>/` en `.webp` de 600×600 (la base
  solo guarda la ruta). En la **Tienda** el cliente filtra por categoría, especie o directamente por una de sus
  mascotas (usa su especie y su peso) y ve el detalle de cada producto.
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

## Cuenta web de los clientes registrados en mostrador

- Al registrar un dueño en mostrador se le crea su cuenta web (se puede desmarcar). El **usuario** se arma con
  el nombre (`Elena Brown Salas → elenabrown`; si ya existe, `elenabrown2`) y la **contraseña es temporal**
  (por ejemplo `Kmtq#4827`, sin letras que se confundan). Se muestran **una sola vez** para copiarlas o
  imprimirlas y entregárselas al cliente; en la base la contraseña queda encriptada.
- `usuarios.debe_cambiar_password`: con contraseña temporal el JWT lleva `cambiar_password` y el middleware
  `Roles` responde 403 (`codigo: CAMBIAR_PASSWORD`) en todo salvo cambiar la contraseña, ver la sesión y salir.
  La interfaz lo lleva a **Cree su contraseña** y no muestra el menú hasta que la cambie.
- Si el cliente olvida su contraseña, recepción le genera una temporal nueva desde **Dueños** (se cierran sus
  sesiones abiertas). Si el administrador le pone una contraseña a otro usuario en **Usuarios**, también es temporal.
- Si alguien registrado en mostrador intenta registrarse en la web, se le indica que pida su usuario en recepción.
- No se envían correos: haría falta un servicio SMTP (queda como mejora futura).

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
| Contraseñas temporales (`random_int`) que se deben cambiar al entrar | `Business/src/Services/PasswordTemporal.php`, `Roles.php` |
| Validación en las dos capas (cédula: 9 dígitos sin guiones o DIMEX de 11–12) | `Business/src/Validators`, `Data/src/controllers` |
| Contraseñas con `password_hash` (bcrypt) | capa de datos |
| La capa de datos solo acepta peticiones con `X-Internal-Key` | `Data/docker-entrypoint.sh` |
| La capa de datos no publica puerto; MySQL solo en 127.0.0.1 | `docker-compose.yml` |
| La aplicación usa el usuario `clinica_app`, no `root`; su contraseña se lee de un secreto, no está en el repositorio | `db_dump/usuario_app.sh` |
| Llaves fuera de la imagen: el `.env` lo genera el entrypoint con secretos de Docker | `*/docker-entrypoint.sh`, `*.txt` |
| CORS con lista de orígenes y cabeceras de seguridad | `Business/src/app/App.php`, `Presentation/nginx` |
| Content-Security-Policy: el navegador solo ejecuta scripts del propio sitio (protege la sesión si se colara código en un dato) | `Presentation/nginx/cabeceras-seguridad.conf` |
| HTTPS en producción: Caddy obtiene el certificado, redirige `http://` a `https://` y envía `Strict-Transport-Security` (Render también da HTTPS) | `Caddyfile` |
| Librerías revisadas con `composer audit` y `pnpm audit`; las dependencias indirectas con fallas se fijan en versiones corregidas | `Presentation/pnpm-workspace.yaml` (`overrides`) |
| Errores sin detalles internos | `addErrorMiddleware(false, …)` |
| La documentación de la API (Swagger) no se publica en producción | `Business/Dockerfile` (`MOSTRAR_DOCS`) |

**Decisión sobre las fotos de las mascotas:** se sirven sin iniciar sesión (`/uploads/mascotas/<id>.jpg`)
porque las etiquetas `<img>` del navegador no envían el token. El nombre del archivo es solo un número y la
ruta está validada (no permite `../`). Se aceptó el riesgo porque son fotos de animales, sin datos personales;
para protegerlas habría que servirlas con un enlace firmado que venza.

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

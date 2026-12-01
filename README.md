# Ailumi Clínica Veterinaria

Proyecto final del curso IF0009 Desarrollo de Software IV. Es un sistema para administrar una clínica veterinaria: dueños, mascotas, citas, inventario de medicamentos, ventas y reportes. Tiene una página web y una app para Android.

El sistema está dividido en tres capas, igual que el proyecto de clase CitasMedicas, y cada una corre en su propio contenedor de Docker junto con la base de datos MySQL. La capa de datos (carpeta Data) es la única que habla con la base. La capa de negocio (carpeta Business) recibe las peticiones de la página y de la app, revisa los permisos y las reglas, y le pide los datos a la capa de datos. La capa de presentación (carpeta Presentation) es la página hecha en Angular, y de ahí mismo sale la app de Android. En la carpeta db_dump está el script que crea las tablas y carga los datos de ejemplo.

### Cómo levantar el sistema

Con Docker abierto, en la carpeta del proyecto:

```bash
docker compose up -d --build
```

La primera vez hay que esperar uno o dos minutos mientras se crea la base de datos. Después la página queda en http://localhost:4201 y la API en http://localhost:9090/api. La documentación de la API (Swagger) se ve en http://localhost:9090/docs/ solo cuando el sistema corre en la computadora.

Si la base no arranca o se quiere empezar de cero, se apagan los contenedores con docker compose down, se borra la carpeta mysql y se vuelve a levantar.

Los usuarios de prueba son administrador, recepcion, danielamora, andresvargas, sofiachaves (veterinarios), marialopez y carlosrojas (clientes). Todos tienen la contraseña Clinica123*. En la versión publicada esa contraseña es temporal y el sistema pide cambiarla la primera vez que se entra.

### Qué hace cada usuario

El administrador maneja todo: el personal, los veterinarios con su horario y sus ausencias, los servicios, el horario de la clínica, los feriados, el inventario, las ventas y los reportes. Recepción registra dueños y mascotas, agenda citas, hace ventas en mostrador y entrega los pedidos. El veterinario ve su agenda y atiende las citas: anota lo que encontró, agrega los servicios, receta medicamentos y, si hace falta, remite la mascota a un especialista. El cliente ve sus mascotas y sus citas, agenda citas y compra en la tienda en línea.

### Inventario, ventas y pedidos

El catálogo tiene 137 productos con su precio, imagen, especies y rango de peso del animal. Cuando el veterinario receta un medicamento puede marcar si se entrega en la clínica; en ese caso se rebaja del inventario y se cobra en la cita. Si falta algún producto, no se guarda nada de la receta.

Recepción también puede vender productos sin cita. El cliente puede apartar productos desde la tienda en línea y pagarlos cuando los retira en la clínica. Tiene tres días hábiles para retirarlos; si no llega, el pedido se cancela solo y los productos vuelven al inventario.

### Cuentas de los clientes

Cuando recepción registra un dueño, el sistema le crea una cuenta web con un usuario y una contraseña temporal, que se muestran una sola vez para entregárselas al cliente. Con una contraseña temporal no se puede usar el sistema hasta cambiarla. Si el cliente la olvida, recepción le genera otra.

### Seguridad

Para entrar se usa un token que dura una hora y se renueva solo mientras la persona sigue usando el sistema. Cada rol solo puede ver y hacer lo que le corresponde, y un cliente solo ve sus propios datos. Después de cinco intentos fallidos de inicio de sesión, el usuario se bloquea por quince minutos. Las contraseñas se guardan encriptadas y los datos se validan tanto en la página como en el servidor.

La capa de datos no se puede usar desde afuera: solo acepta peticiones que traigan una llave secreta que conoce la capa de negocio. La aplicación entra a MySQL con un usuario propio y no con el usuario principal, y las contraseñas y llaves no están en el repositorio sino en archivos aparte. En la versión publicada la página funciona con HTTPS, no se muestra la documentación de la API y el navegador solo ejecuta código que venga del propio sitio.

Las fotos de las mascotas se pueden ver sin iniciar sesión, porque el navegador no manda el token al cargar una imagen. Se decidió dejarlo así porque son fotos de animales y no tienen datos personales.

### Citas y remisiones

Si al agendar una cita no se escoge veterinario, el sistema asigna uno de Medicina General que esté libre a esa hora. Si al atender el veterinario remite la mascota a una especialidad, después se puede agendar la cita con el especialista desde la cita atendida. Una cita que nadie atendió pasa sola a "No asistió" una hora después de su hora.

### Pruebas

```bash
docker compose exec webnegocio composer test
```

### App de Android

La app usa la API publicada en Render, así que funciona en cualquier celular con internet sin tener la computadora encendida. Para compilarla y abrirla en Android Studio:

```bash
cd Presentation
pnpm install
pnpm run build:android
pnpm exec cap open android
```

En la app, el botón de la cámara en Mascotas abre la cámara del teléfono para tomarle la foto a la mascota. La app tiene una hoja de estilos propia (styles-android.css) para que se vea mejor en el celular, sin cambiar la página web.

Para sacar el archivo que se instala en el celular:

```powershell
cd Presentation\android
$env:JAVA_HOME = "C:\Program Files\Android\Android Studio\jbr"
.\gradlew.bat assembleDebug
```

El archivo queda en android/app/build/outputs/apk/debug/app-debug.apk. El que se genera con el botón de ejecutar de Android Studio solo sirve para probar y no se puede instalar desde un archivo.

### Versión publicada

La página está publicada en https://clinica-veterinaria-y8mf.onrender.com. Las tres capas están en Render y la base de datos MySQL está en filess.io, las dos en servidores de Europa para que se comuniquen rápido. La base se cargó con el mismo script de db_dump.

Como es el plan gratis, Render apaga los servicios cuando nadie los usa por quince minutos. Por eso la primera vez que se entra puede tardar hasta un minuto; mientras tanto, la capa de negocio vuelve a intentar hasta que la capa de datos responde.

También se puede publicar en un servidor propio con Docker usando docker-compose.prod.yml, que agrega HTTPS automático.

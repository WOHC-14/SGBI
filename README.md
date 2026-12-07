# SGBI – Sistema de Gestión Bibliotecaria Integral

Aplicación web para administrar las reservas de **libros** y **computadoras** de una biblioteca universitaria. Fue pensada para la biblioteca Gil Blas Tejeira de la Universidad de Panamá.

> Proyecto académico desarrollado con fines de aprendizaje. No incluye datos reales: la base de datos del repositorio contiene solo la estructura y los catálogos.

## ¿Qué hace?

**Para los usuarios (`/client`)**
- Reservar un libro del catálogo, ya sea para consulta en sala o como préstamo externo.
- Reservar una computadora para internet o trabajo académico.
- Registro automático en la primera reserva, identificándose con la cédula. Admite estudiantes y profesores de la Universidad de Panamá, de otras universidades y público particular.

**Para los bibliotecarios (`/admin`)**
- Inicio de sesión con cédula y contraseña, con bloqueo de 30 minutos tras 3 intentos fallidos.
- Registro de reservas directamente en el mostrador, con aviso en pantalla cuando llega una nueva reserva desde el módulo de usuarios.
- Gestión de usuarios, libros y computadoras.
- Control de reservas de libros y computadoras (entregas y devoluciones).
- Estadísticas con gráficos (ApexCharts).
- Reportes en PDF de libros, computadoras, usuarios y estadísticas, con filtro por fechas (FPDF).
- Panel de administración, solo para administradores: bibliotecarios, facultades, carreras y copias de seguridad de la base de datos y de los archivos.

## Tecnologías

PHP (sin framework) · MySQL / MariaDB · PDO · HTML, CSS y JavaScript · [FPDF](http://www.fpdf.org) · [ApexCharts](https://apexcharts.com) y [Font Awesome](https://fontawesome.com) (cargados por CDN)

Desarrollado y probado con XAMPP (PHP 8.2 y MariaDB 10.4).

## Estructura

```
SGBI/
├── admin/            Panel de bibliotecarios (login, reservas, estadísticas, administración)
├── client/           Módulo público para reservar libros y computadoras
├── config/           Clase de conexión a la base de datos
├── config_segura/    Plantilla del archivo de credenciales (sin datos reales)
├── css/  img/        Estilos e imágenes
├── database/         schema.sql (estructura + catálogos, sin datos personales)
├── fpdf/             Librería FPDF para los reportes
├── includes/         Funciones y utilidades de seguridad
└── generar_pdf.php   Generador de reportes
```

## Requisitos

- XAMPP (o cualquier servidor con Apache, PHP 8.x y MySQL/MariaDB)
- Extensiones de PHP: `pdo_mysql`, `mbstring` y `zip` (esta última para la copia de seguridad de archivos)
- Conexión a internet en el navegador, para cargar los gráficos e iconos desde CDN

## Instalación

**1. Copiar el proyecto.** Coloca la carpeta en `C:\xampp\htdocs\SGBI`.

**2. Crear la base de datos.** Inicia Apache y MySQL desde XAMPP, abre `http://localhost/phpmyadmin`, entra en la pestaña **Importar** y selecciona `database/schema.sql`. Esto crea la base `sb_up_cruc` con todas sus tablas y los catálogos iniciales.

**3. Configurar las credenciales.** Por seguridad, la conexión a la base de datos se lee de un archivo **fuera** de la carpeta del proyecto. Copia la carpeta `config_segura` del repositorio a `C:\xampp\config_segura\` y edita el archivo de configuración:

```php
<?php
return [
    'host'     => 'localhost',
    'db_name'  => 'sb_up_cruc',
    'username' => 'root',
    'password' => '',
];
```

Los valores anteriores sirven para pruebas locales con XAMPP. Si usas otro usuario de MySQL, cámbialos aquí. **Nunca escribas credenciales reales dentro de la carpeta del proyecto.**

> La ruta se calcula a tres niveles por encima de `config/`. Si el proyecto no está en `htdocs/SGBI/`, ajusta `$configPath` en `config/database.php`.

**4. Crear el primer administrador.** La base se importa sin cuentas, así que hay que crear la primera. Primero genera el hash de la contraseña (elige una sin comillas) desde una terminal:

```
C:\xampp\php\php.exe -r "echo password_hash('TuContraseñaSegura', PASSWORD_DEFAULT);"
```

Luego, en phpMyAdmin, abre la base `sb_up_cruc`, ve a la pestaña **SQL** y ejecuta lo siguiente, pegando el hash obtenido:

```sql
INSERT INTO bibliotecario (nombre_completo, cedula, contrasena, es_administrador)
VALUES ('Nombre Apellido', '8-000-000', 'PEGA_AQUI_EL_HASH', 1);
```

**5. Probar.**
- Módulo de usuarios: `http://localhost/SGBI/client/`
- Panel de bibliotecarios: `http://localhost/SGBI/admin/` (ingresa con la cédula y contraseña del paso anterior)

Desde **Administración → Bibliotecarios** puedes crear el resto de las cuentas sin tocar la base de datos.

## Estado del proyecto y mejoras pendientes

El sistema está funcional y usa buenas prácticas básicas: consultas preparadas con PDO, contraseñas con `password_hash`, protección CSRF, escape de salida contra XSS, verificación de rol en el servidor y credenciales fuera del directorio público. Aun así, está pensado para uso local o en red interna. Antes de publicarlo en internet habría que resolver, como mínimo:

- Regenerar el ID de sesión al iniciar sesión y configurar las cookies de sesión (`HttpOnly`, `Secure`, `SameSite`).
- Usar HTTPS y no guardar en la sesión el registro completo del bibliotecario (incluye el hash de la contraseña).
- Hacer configurable la carpeta de copias de seguridad, que hoy está fija en `C:/BibliotecaBackups/` (`admin/backup_handler.php`).

## Créditos

- Autor: *William Herrera*
- [FPDF](http://www.fpdf.org) – librería de uso libre para generar PDF.
- El logotipo de la Universidad de Panamá (`img/up.png`) pertenece a su institución y se usa aquí con fines académicos.
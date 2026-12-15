# Mesa de Ayuda TI (PHP 8, MongoDB)

## Instalación en Windows con XAMPP
1. Instale XAMPP, Composer, MongoDB Community Server, Compass y Postman.
2. Abra `http://localhost/dashboard/phpinfo.php` y anote versión de PHP, arquitectura y Thread Safety.
3. Descargue el `php_mongodb.dll` correspondiente (github.com/mongodb/mongo-php-driver/releases), cópielo en `C:\xampp\php\ext`.
4. En `php.ini` agregue `extension=mongodb` y active `extension=zip`, `extension=gd`, `extension=mbstring`. Reinicie Apache.
5. Copie la carpeta en `C:\xampp\htdocs\helpdesk` y ejecute en ella:

       composer install
       copy .env.example .env
       C:\xampp\php\php.exe seed\seed.php

   (seed.php borra y vuelve a cargar las colecciones.)
6. Ejecute `ipconfig`, ponga su IPv4 en `APP_URL` dentro de `.env`.
7. Abra esa URL en el navegador (no use `localhost`). Permita Apache en el Firewall (red privada).

## Usuarios de prueba (clave `Espeu2026*`)
admin@espeu.local, tecnico@espeu.local (técnicos) y usuario@espeu.local (usuario final).

## Lectura del QR
- Celular: misma red Wi-Fi, escanee con la cámara, inicie sesión y se abre el equipo.
- Lector USB: haga clic en el buscador de Tickets y escanee (debe enviar Enter).

## Exportar colecciones
    C:\xampp\php\php.exe seed\export.php

## API
| Ruta | Métodos |
|---|---|
| api/auth.php | GET, POST, DELETE |
| api/activos.php | GET, POST, PUT, DELETE |
| api/tickets.php | GET, POST, PATCH, DELETE |
| api/stats.php | GET |
| api/pdf.php?id= | GET (devuelve PDF) |

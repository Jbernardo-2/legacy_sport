# Legacy Sports

Aplicacion de tienda en PHP con catalogo, pedidos y panel administrativo.

## Requisitos

- PHP 8.1 o superior, con las extensiones `pdo_mysql` y `mbstring`.
- MySQL o MariaDB.
- Apache/LiteSpeed o un servidor configurado para ejecutar PHP.

## Configuracion local

1. Copia `config/config.example.php` como `config/config.php`.
2. Edita `config/config.php` con los datos de una base de datos ya creada y define un correo y una contrasena segura para el administrador inicial.
3. Da al usuario de MySQL permisos para crear y modificar tablas dentro de esa base de datos.
4. Abre el proyecto desde un servidor PHP local.

`config/config.php` contiene credenciales y esta excluido de Git. No lo agregues con `git add -f`.

Al iniciar la aplicacion se crean las tablas y se cargan los datos iniciales del catalogo. El administrador inicial se crea solo si no existe uno con el correo configurado; `ADMIN_PASSWORD` no se usa para cambiar la contrasena de un administrador existente.

## Publicar en GitHub

Se recomienda mantener el repositorio **privado**. Desde la carpeta del proyecto, en PowerShell:

```powershell
git init -b main
git add .
git status --short
```

Antes de confirmar, comprueba que `config/config.php` no aparezca en la lista. Luego crea un repositorio privado vacio en GitHub (sin README ni otros archivos iniciales) y ejecuta:

```powershell
git commit -m "Initial project upload"
git remote add origin https://github.com/USUARIO/NOMBRE-DEL-REPOSITORIO.git
git push -u origin main
```

GitHub solicitara autenticarte al conectar. No pegues contrasenas ni tokens en el codigo o en este repositorio.

## Despliegue en Hostinger

1. Crea una base de datos MySQL y un usuario desde hPanel. Anota el host, nombre, usuario y contrasena que muestra Hostinger.
2. Despliega la rama `main` del repositorio privado usando la opcion Git de Hostinger o sube el codigo al directorio del sitio.
3. En el servidor, crea `config/config.php` copiando `config/config.example.php` y reemplaza los valores con los de hPanel. Este archivo no se publica en GitHub.
4. Usa PHP 8.1+ y habilita `pdo_mysql` y `mbstring`. El usuario de la base de datos necesita permisos para crear y actualizar tablas.
5. Abre el sitio para que se ejecuten la migracion y la carga inicial. Inicia sesion con el correo y la contrasena configurados en el paso 3.
6. Verifica que `assets/img/productos` tenga permisos de escritura para PHP si vas a cargar imagenes desde el panel.

No subas `config/config.php` ni compartas sus credenciales. Si ya publicaste una contrasena real en GitHub, aunque el repositorio sea privado, cambiala.

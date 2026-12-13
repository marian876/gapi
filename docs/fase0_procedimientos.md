# GAPI — Fase 0: Procedimientos operativos

## 1. Levantar el entorno local (desarrollo)

### Requisitos
- PHP 8.x (ya instalado vía Homebrew en tu Mac)
- Acceso a internet para conectar con la BD de Hostinger pruebas

### Pasos
```bash
# 1. Ir a la carpeta del proyecto
cd /Users/mariaeugeniagonzalez/Documents/PPHP/GAPI

# 2. Copiar el archivo de configuración y completar los datos de Hostinger pruebas
cp .env.example .env
# Abrir .env y completar DB_HOST, DB_NAME, DB_USER, DB_PASS con los datos
# de la BD de pruebas de Hostinger

# 3. Levantar el servidor PHP local (el sitio vive en la raíz del proyecto; index.php enruta todo)
php -S localhost:8000

# 4. Abrir en el navegador
# http://localhost:8000
```

---

## 2. Configuración en Hostinger (hacer una sola vez)

### Entorno de pruebas
1. En hPanel → Subdominios: crear `pruebas.gapi.proyectosmeg.es`
2. En hPanel → Bases de datos MySQL: crear una BD llamada `gapi_pruebas` con su usuario
3. Subir los archivos a la carpeta del subdominio vía FTP (ver sección 4)
4. Crear el archivo `.env` en el servidor con las credenciales de la BD de pruebas
5. Ejecutar el esquema SQL (ver sección 3)

### Entorno de producción
1. Dominio principal: `gapi.proyectosmeg.es`
2. En hPanel → Bases de datos MySQL: crear una BD llamada `gapi_produccion` con su usuario
3. Subir los archivos vía FTP
4. Crear el archivo `.env` en el servidor con las credenciales de la BD de producción
5. Ejecutar el esquema SQL

**IMPORTANTE:** Las BDs de pruebas y producción son SIEMPRE bases de datos separadas.
Nunca compartir credenciales entre entornos.

---

## 3. Crear las tablas en la base de datos

### Opción A — desde hPanel (más fácil)
1. hPanel → Bases de datos → phpMyAdmin
2. Seleccionar la BD correcta
3. Ir a la pestaña "SQL"
4. Pegar el contenido de `database/esquema.sql`
5. Ejecutar

### Opción B — desde línea de comandos (si tenés acceso SSH a Hostinger)
```bash
mysql -h HOST -u USUARIO -p NOMBRE_BD < database/esquema.sql
```

---

## 4. Subir archivos a Hostinger (FTP)

### Datos de conexión FTP (obtenerlos desde hPanel → FTP)
- Host: ftp.proyectosmeg.es (o el que indique hPanel)
- Usuario y contraseña: los del plan de Hostinger

### Qué subir
Subir **todo el contenido de la carpeta `GAPI/`** a la carpeta del subdominio en Hostinger,
**EXCEPTO** estos archivos/carpetas:
- `.env` (se crea directamente en el servidor, nunca se sube desde acá)
- `Documentación/`
- `docs/`
- `.git/` (si usás Git)

### Clientes FTP recomendados para Mac
- **Cyberduck** (gratuito): https://cyberduck.io
- **FileZilla** (gratuito): https://filezilla-project.org

---

## 5. Crear el usuario administrador

Una vez que la BD tiene las tablas creadas:

```bash
# Primero completar la contraseña en el script
# Abrir database/crear_usuario_admin.php y completar el campo $contrasena

# Ejecutar el script (apuntando a la BD de pruebas o producción según el .env)
php database/crear_usuario_admin.php
```

Después de ejecutarlo: **eliminar o renombrar** `crear_usuario_admin.php` para que no quede accesible.

---

## 6. Verificar backups en Hostinger

1. Ingresar a hPanel
2. Ir a **Backups** (en la sección de Hosting o Archivos)
3. Verificar que los backups automáticos estén activos y anotar la frecuencia:
   - Plan Business: backups diarios (últimos 7 días)
   - Verificar el plan contratado porque varía

### Prueba de restauración (obligatoria antes de cerrar Fase 0)
1. Cargar un registro de prueba en la BD de pruebas (por ejemplo, un alumno ficticio)
2. Ir a hPanel → Backups → seleccionar el backup más reciente
3. Restaurar solo la BD de pruebas
4. Verificar que el registro de prueba sigue estando
5. Documentar la fecha de esta prueba acá: __________________

---

## 7. Checklist de cierre de Fase 0

- [ ] Login funciona con email + contraseña
- [ ] Logout destruye la sesión correctamente
- [ ] BD de pruebas tiene las 10 tablas con sus foreign keys
- [ ] BD de producción tiene las 10 tablas con sus foreign keys
- [ ] Las dos BDs son independientes (distinto nombre, distinto usuario)
- [ ] El archivo `.env` NO está en el repositorio (está en `.gitignore`)
- [ ] Backups automáticos activos en Hostinger — frecuencia: __________
- [ ] Prueba de restauración realizada — fecha: __________
- [ ] Script `crear_usuario_admin.php` eliminado del servidor tras crear el usuario

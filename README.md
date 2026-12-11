# Logística Integral Perú – Ambiente de desarrollo con Docker

Sistema web para consultar los envíos de **Logística Integral Perú**, empresa dedicada a la distribución de mercancías a nivel nacional. El ambiente de desarrollo está completamente automatizado con **Docker** y **Docker Compose**: cualquier desarrollador puede clonar este repositorio y levantar el proyecto sin instalar Apache, PHP ni MySQL en su computadora.

> Evaluación final – Herramientas de Desarrollo (UTP).

---

## 1. Descripción del proyecto

| Componente | Detalle |
|---|---|
| Servidor web | Apache + PHP 8.4, imagen personalizada `logistica-web:1.0` (Dockerfile, extensión `mysqli`) |
| Base de datos | MySQL 8.4, base `logistica_db`, usuario `developer` |
| Comunicación | Red Docker personalizada `logistica-network` (PHP se conecta al host `mysql`) |
| Código fuente | Bind mount `./www` → `/var/www/html` |
| Persistencia | Volumen nombrado `logistica-data` → `/var/lib/mysql` |
| Inicialización | `database/init.sql` crea la tabla `envios` y carga 10 registros |
| Configuración | Variables de entorno en `.env` (plantilla: `.env.example`) |

### Estructura

```
proyecto-logistica/
├── Dockerfile          # Imagen personalizada logistica-web:1.0
├── compose.yaml        # Servicios web y mysql, red, volumen, healthcheck
├── .dockerignore       # Archivos excluidos del contexto de build
├── .gitignore          # Excluye .env del repositorio
├── .env.example        # Plantilla de variables de entorno
├── .env                # Variables reales (NO se sube a GitHub)
├── README.md
├── database/
│   └── init.sql        # Tabla envios + 10 registros iniciales
└── www/
    ├── index.html      # Página principal
    └── envios.php      # Consulta de envíos (mysqli)
```

### Contenedores

| Servicio | Contenedor | Imagen | Puertos (host:contenedor) |
|---|---|---|---|
| `web` | `web-logistica` | `logistica-web:1.0` | `8090:80` |
| `mysql` | `mysql-logistica` | `mysql:8.4` | `3308:3306` |

El servicio `web` espera a que `mysql` esté **saludable** (`healthcheck` + `depends_on: condition: service_healthy`) antes de iniciar.

---

## 2. Requisitos

- **Docker Desktop** (Windows / macOS) o **Docker Engine** (Linux) con **Docker Compose v2** (`docker compose version`).
- **Git**.
- Puertos **8090** y **3308** libres (se pueden cambiar en `.env`).

No es necesario instalar Apache, PHP ni MySQL.

---

## 3. Configuración

1. Clonar el repositorio:

   ```bash
   git clone https://github.com/<usuario>/proyecto-logistica.git
   cd proyecto-logistica
   ```

2. Crear el archivo `.env` a partir de la plantilla y definir las contraseñas:

   ```bash
   cp .env.example .env        # Linux / macOS / Git Bash
   copy .env.example .env      # Windows CMD
   ```

   | Variable | Propósito | Valor de ejemplo |
   |---|---|---|
   | `MYSQL_ROOT_PASSWORD` | Contraseña administrativa de MySQL | `cambiar_root_password` |
   | `MYSQL_DATABASE` | Nombre de la base de datos | `logistica_db` |
   | `MYSQL_USER` | Usuario de la aplicación | `developer` |
   | `MYSQL_PASSWORD` | Contraseña de la aplicación | `cambiar_developer_password` |
   | `WEB_PORT` | Puerto publicado del servidor web | `8090` |
   | `MYSQL_PORT` | Puerto publicado de MySQL | `3308` |

   `envios.php` lee las credenciales con `getenv()`; no hay contraseñas escritas en el código. El archivo `.env` está en `.gitignore` y nunca se sube a GitHub.

---

## 4. Levantamiento del ambiente

```bash
docker compose up -d --build
```

Este comando construye la imagen `logistica-web:1.0`, crea la red `logistica-network` y el volumen `logistica-data`, inicia MySQL (que ejecuta `init.sql` la primera vez) y, cuando MySQL está saludable, inicia el servidor web.

Verificar el estado:

```bash
docker compose ps
```

Ambos contenedores deben aparecer `Up` y MySQL como `(healthy)`.

---

## 5. Direcciones de acceso

| Recurso | Dirección |
|---|---|
| Página principal | <http://localhost:8090> |
| Consulta de envíos | <http://localhost:8090/envios.php> |
| MySQL desde el host (Workbench, DBeaver, etc.) | `localhost:3308`, usuario `developer` |
| MySQL desde otro contenedor de la red | `mysql:3306` |

---

## 6. Comandos de administración

```bash
# Estado y logs
docker compose ps
docker compose logs -f web
docker compose logs -f mysql

# Detener / iniciar sin eliminar contenedores
docker compose stop
docker compose start

# Eliminar contenedores y red (CONSERVA el volumen y los datos)
docker compose down

# Reconstruir la imagen después de cambiar el Dockerfile
docker compose up -d --build

# Verificar la imagen, la red y el volumen
docker images logistica-web
docker network inspect logistica-network
docker volume inspect logistica-data

# Comprobar que mysqli está instalado en la imagen
docker exec web-logistica php -m | grep mysqli

# Entrar a MySQL dentro del contenedor (pide la contraseña de developer)
docker exec -it mysql-logistica mysql -u developer -p logistica_db

# Consultas rápidas
docker exec -it mysql-logistica mysql -u developer -p logistica_db -e "SELECT COUNT(*) FROM envios;"
docker exec -it mysql-logistica mysql -u developer -p logistica_db -e "SELECT * FROM envios;"

# Insertar un nuevo envío
docker exec -it mysql-logistica mysql -u developer -p logistica_db -e \
  "INSERT INTO envios (codigo, cliente, origen, destino, peso, costo, estado, fecha_envio)
   VALUES ('ENV011','Textiles Chiclayo','Chiclayo','Lima',70,300,'Pendiente','2026-11-30');"
```

### Modificar el código fuente (bind mount)

La carpeta local `./www` está montada en `/var/www/html`. Cualquier cambio en `www/index.html` o `www/envios.php` se refleja de inmediato al recargar el navegador, **sin reconstruir la imagen ni reiniciar contenedores**.

---

## 7. Persistencia de datos

Los datos de MySQL se guardan en el volumen nombrado **`logistica-data`**, que existe de forma independiente a los contenedores.

| Comando | Contenedores | Red | Volumen `logistica-data` | Datos |
|---|---|---|---|---|
| `docker compose stop` | Se detienen | Se conserva | Se conserva | Se conservan |
| `docker compose down` | Se eliminan | Se elimina | **Se conserva** | **Se conservan** |
| `docker compose down -v` | Se eliminan | Se elimina | **Se elimina** | **Se pierden** |

Prueba de persistencia:

```bash
docker compose up -d --build                      # 1. Levantar (10 registros)
# 2. Insertar ENV011 (ver comando arriba)          #    -> 11 registros
docker compose down                               # 3. Eliminar contenedores, conservar volumen
docker compose up -d                              # 4. Levantar de nuevo
# 5. SELECT COUNT(*) FROM envios;                  #    -> siguen 11 registros
```

**Importante:** `init.sql` solo se ejecuta cuando MySQL arranca con un volumen **vacío**. Si se modifica `init.sql` y se quiere volver a cargar desde cero, hay que ejecutar `docker compose down -v` (se borran todos los datos) y luego `docker compose up -d --build`.

---

## 8. Solución de problemas

- **Puerto ocupado:** cambiar `WEB_PORT` o `MYSQL_PORT` en `.env` y volver a levantar.
- **La web muestra error de conexión:** revisar `docker compose ps` (MySQL debe estar `healthy`) y que `.env` tenga las mismas credenciales con las que se creó el volumen. Si se cambiaron las contraseñas después de crear el volumen, usar `docker compose down -v` para reinicializar.
- **Tildes mal mostradas:** la base y la conexión usan `utf8mb4`; si se editó `init.sql`, guardarlo en UTF-8.

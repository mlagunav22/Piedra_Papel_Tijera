# Piedra, papel o tijera

API REST para jugar a piedra, papel o tijera contra la máquina. Cada jugador tiene su cuenta, juega partidas al mejor de varias rondas y compite en un ranking.

![PHP](https://img.shields.io/badge/PHP-8.1+-777bb4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-10-ff2d20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Eloquent-4479a1?logo=mysql&logoColor=white)
![Tests](https://github.com/mlagunav22/piedra_papel_tijera/actions/workflows/tests.yml/badge.svg)

## Cómo se juega

1. Te registras y recibes un token.
2. Creas una partida eligiendo cuántas rondas: al mejor de 1, 3, 5 o 7.
3. En cada ronda envías tu movimiento y la máquina elige el suyo al azar.
4. Piedra vence a tijera, tijera vence a papel y papel vence a piedra. Si coinciden, la ronda es un empate y no cuenta.
5. Gana quien primero consigue la mayoría de rondas (2 en una partida al mejor de 3).

## Instalación

Requisitos: PHP 8.1 o superior, Composer y MySQL.

```bash
git clone https://github.com/mlagunav22/piedra_papel_tijera.git
cd piedra_papel_tijera
composer install
cp .env.example .env
php artisan key:generate
```

Crea una base de datos vacía, pon sus datos en `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) y ejecuta:

```bash
php artisan migrate --seed
php artisan serve
```

La API queda en `http://localhost:8000/api`.

El seeder crea dos cuentas para desarrollo: `admin` (contraseña `admin1234`, administrador) y `ana` (contraseña `ana12345`). Cámbialas si despliegas la aplicación.

## Pruebas

```bash
php artisan test
```

Las pruebas usan SQLite en memoria, así que no necesitan MySQL.

## Autenticación

Los endpoints protegidos usan un token de [Laravel Sanctum](https://laravel.com/docs/10.x/sanctum). Se obtiene en `/api/registro` o `/api/login` y se envía en cada petición:

```
Authorization: Bearer <token>
```

Todas las respuestas son JSON.

## Endpoints

### Públicos

| Método | Ruta | Descripción |
| --- | --- | --- |
| `POST` | `/api/registro` | Crea una cuenta. Campos: `nombre` (3 a 30 caracteres, único) y `password` (mínimo 6). Devuelve el jugador y su token. |
| `POST` | `/api/login` | Inicia sesión con `nombre` y `password`. Devuelve el jugador y un token. |
| `GET` | `/api/movimientos` | Lista los movimientos y a cuál vence cada uno. |
| `GET` | `/api/ranking` | Los 10 mejores jugadores por partidas ganadas. |

### Con sesión iniciada

| Método | Ruta | Descripción |
| --- | --- | --- |
| `POST` | `/api/logout` | Cierra la sesión y anula el token. |
| `GET` | `/api/perfil` | Tus datos y estadísticas (`partidas_jugadas`, `partidas_ganadas`). |
| `POST` | `/api/partidas` | Crea una partida. Campo opcional `mejor_de`: 1, 3, 5 o 7 (por defecto 3). |
| `GET` | `/api/partidas` | Lista tus partidas, de la más reciente a la más antigua. |
| `GET` | `/api/partidas/{id}` | Detalle de una partida con todas sus rondas. |
| `POST` | `/api/partidas/{id}/movimientos` | Juega una ronda. Campo: `movimiento` (`piedra`, `papel` o `tijera`). |
| `GET` | `/api/partidas/{id}/ganador` | Indica si la partida ha terminado y quién ha ganado. |

### Gestión de jugadores

| Método | Ruta | Quién puede |
| --- | --- | --- |
| `GET` | `/api/jugadores` | Solo administradores. |
| `GET` | `/api/jugadores/{id}` | El propio jugador o un administrador. |
| `PUT` | `/api/jugadores/{id}` | El propio jugador o un administrador. Admite `nombre`, `password` y `rol`; solo un administrador puede cambiar el rol. |
| `DELETE` | `/api/jugadores/{id}` | El propio jugador o un administrador. Borra también sus partidas. |

Una partida solo la juega su dueño; los administradores pueden consultarla pero no jugarla.

## Ejemplo

```bash
# Registro
curl -X POST http://localhost:8000/api/registro \
  -d nombre=lucia -d password=clave123

# Nueva partida al mejor de 3 (usa el token recibido)
curl -X POST http://localhost:8000/api/partidas \
  -H "Authorization: Bearer <token>" -d mejor_de=3

# Jugar una ronda en la partida 1
curl -X POST http://localhost:8000/api/partidas/1/movimientos \
  -H "Authorization: Bearer <token>" -d movimiento=piedra
```

Respuesta de la ronda:

```json
{
  "ronda": { "jugador": "piedra", "maquina": "tijera", "resultado": "jugador" },
  "partida": {
    "id": 1,
    "mejor_de": 3,
    "estado": "en_curso",
    "ganador": null,
    "marcador": { "jugador": 1, "maquina": 0 },
    "rondas": [
      { "jugador": "piedra", "maquina": "tijera", "resultado": "jugador" }
    ]
  }
}
```

Cuando alguien alcanza la mayoría de rondas, `estado` pasa a `finalizada` y `ganador` vale `jugador` o `maquina`. Jugar en una partida terminada devuelve `409`.

## Códigos de error

| Código | Cuándo |
| --- | --- |
| `401` | Falta el token o el inicio de sesión es incorrecto. |
| `403` | No tienes permiso sobre ese jugador o esa partida. |
| `404` | El recurso no existe. |
| `409` | La partida ya ha terminado. |
| `422` | Los datos enviados no son válidos; la respuesta indica qué campo falla. |

## Estructura

```
app/
├── Enums/         Movimiento y Resultado, con las reglas del juego
├── Http/          Controladores, recursos JSON y middleware
├── Models/        Jugador, Partida y Ronda
└── Services/      Maquina, que elige su movimiento al azar
database/          Migraciones, factories y seeder
routes/api.php     Rutas de la API
tests/             Pruebas unitarias y de la API
```

## Licencia

MIT.

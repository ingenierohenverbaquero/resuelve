# Resuelve

Mesa de ayuda web para reportar fallas, asignarlas y cerrarlas antes de que se venza el plazo. Hecha con PHP, MySQL y JavaScript, sin frameworks.

![Pantalla de entrada](docs/entrada.png)

![Panel con los casos abiertos, del más urgente al menos urgente](docs/panel.png)

## Qué hace

- **Plazos a la vista.** Cada ticket tiene un límite según su prioridad y su tiempo restante crece en pantalla a medida que se acerca el límite.
- **Pausa.** Si un caso queda en espera, el reloj se detiene. Al retomarlo, el límite se corre el mismo tiempo.
- **Tablero.** Los casos cambian de estado al arrastrarlos. En celular o con teclado se usa la lista de cada tarjeta.
- **Tres roles.** El cliente ve solo sus casos, el técnico los gestiona y el administrador también maneja usuarios y categorías.
- **Historial.** Queda registrado quién cambió qué y cuándo. El equipo puede dejar notas internas.
- **Panel.** Vencimientos, casos por día, categorías, carga por técnico y cumplimiento del plazo.
- **Búsqueda, filtros y descarga en CSV.**

![Tablero de casos](docs/tablero.png)

## Instalación con XAMPP

Funciona con PHP 5.6 en adelante; se recomienda PHP 8. También necesitas MySQL o MariaDB.

1. Copia la carpeta `resuelve` en `C:\xampp\htdocs\`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. En `http://localhost/phpmyadmin`, abre **Importar** y carga `database/esquema.sql`. Repite con `database/datos_ejemplo.sql`.
4. Entra a `http://localhost/resuelve`.

`esquema.sql` borra y vuelve a crear las tablas: no lo importes si ya tienes datos que quieras conservar.

Si tu MySQL usa otro usuario o clave, crea `config.local.php`:

```php
<?php
return ['db_user' => 'mi_usuario', 'db_pass' => 'mi_clave'];
```

## Cuentas de prueba

La clave de todas es `Demo1234`. No uses estos datos en un servidor real.

| Rol | Correo |
| --- | --- |
| Administrador | `admin@demo.test` |
| Técnico | `tecnico@demo.test` |
| Cliente | `cliente@demo.test` |

## Estructura

```
api/         Respuestas JSON para el tablero y el panel
assets/      Estilos, JavaScript y tipografías
database/    Tablas y datos de ejemplo
src/         Conexión, sesión y permisos, tickets y plantilla
*.php        Una página por archivo
```

## Seguridad

Consultas preparadas, claves con `password_hash`, protección CSRF en los formularios, texto escapado al mostrarlo, permisos revisados en el servidor y límite de intentos al entrar.

## Diseño

El tamaño del texto indica la urgencia: entre menos tiempo le queda a un caso, más grande se lee. Los niveles se definen en `assets/js/tiempo.js`. La interfaz usa un solo color de acento, reservado para lo urgente.

## Créditos

Tipografía [Schibsted Grotesk](https://github.com/schibsted/schibsted-grotesk), con licencia SIL Open Font License.

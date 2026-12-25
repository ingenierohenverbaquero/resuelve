# Resuelve – Mesa de ayuda web

Aplicación web para **reportar fallas, asignarlas y cerrarlas antes de que se venza el plazo**. Está hecha con **PHP, MySQL y JavaScript**, sin frameworks, y tiene tres roles: cliente, técnico y administrador. Este documento explica cómo instalarla, cómo se usa y cómo funciona por dentro, con capturas de pantalla (haz clic en cualquiera para verla en tamaño completo).

![Panel con los casos abiertos, del más urgente al menos urgente](docs/panel.png)

## Tabla de contenido

- [Idea del proyecto](#idea-del-proyecto)
- [Arquitectura](#arquitectura)
- [1. Instalación con XAMPP](#1-instalación-con-xampp)
- [2. Recorrido por la aplicación](#2-recorrido-por-la-aplicación)
- [3. Base de datos](#3-base-de-datos)
- [4. Cómo funciona por dentro](#4-cómo-funciona-por-dentro)
- [5. Seguridad](#5-seguridad)
- [6. Pruebas realizadas](#6-pruebas-realizadas)
- [7. Problemas resueltos](#7-problemas-resueltos)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Créditos](#créditos)

---

## Idea del proyecto

En una mesa de ayuda, lo difícil no es anotar los casos, sino saber **cuál atender primero**. Resuelve responde esa pregunta con el tamaño del texto: **entre menos tiempo le queda a un caso, más grande se lee**. El técnico no tiene que comparar fechas ni colores.

Cada caso recibe un plazo según su prioridad:

| Prioridad | Plazo |
| --- | --- |
| Crítica | 4 horas |
| Alta | 8 horas |
| Media | 24 horas |
| Baja | 72 horas |

Los casos de ejemplo son inventados y representan la mesa de ayuda de una universidad.

---

## Arquitectura

```mermaid
flowchart LR
    U["Navegador<br/>HTML, CSS y JavaScript"]
    subgraph XAMPP["Servidor XAMPP"]
        P["Páginas PHP<br/>panel, tablero, tickets"]
        A["api/<br/>respuestas JSON"]
        S["src/<br/>sesión, permisos y tickets"]
        DB[("MySQL<br/>base resuelve")]
    end
    U -->|"abre páginas y envía formularios"| P
    U -->|"fetch: mover y estadísticas"| A
    P --> S
    A --> S
    S -->|"PDO, consultas preparadas"| DB
```

- **Servidor web:** Apache, incluido en XAMPP.
- **Lenguaje del servidor:** PHP 5.6 o superior. Se recomienda PHP 8, porque la 5.6 ya no recibe actualizaciones de seguridad.
- **Base de datos:** MySQL o MariaDB, con llaves foráneas y transacciones.
- **Interfaz:** HTML, CSS y JavaScript propios. Las gráficas se dibujan en SVG, sin librerías.
- **Zona horaria:** America/Bogota, tanto en PHP como en MySQL.

---

# 1. Instalación con XAMPP

1. **Copiar el proyecto.** Descarga el repositorio y deja la carpeta en `C:\xampp\htdocs\resuelve`. También se puede clonar:

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/ingenierohenverbaquero/resuelve.git
   ```

2. **Encender los servicios.** En el panel de XAMPP, inicia **Apache** y **MySQL**.

3. **Crear la base de datos.** Entra a `http://localhost/phpmyadmin`, abre la pestaña **Importar** y carga `database/esquema.sql`.

   **Para qué sirve:** crea la base `resuelve`, sus tablas, las categorías y las prioridades.

   > ⚠️ Este archivo borra y vuelve a crear las tablas de `resuelve`. No lo importes si ya tienes datos que quieras conservar.

4. **Cargar los datos de ejemplo.** Importa `database/datos_ejemplo.sql` de la misma forma.

   **Para qué sirve:** agrega seis usuarios y 24 casos. Las fechas se calculan desde el momento de la importación, así que al importarlos hay casos por vencer.

5. **Abrir la aplicación.** Entra a `http://localhost/resuelve` con una de estas cuentas. La clave de todas es `Demo1234`:

   | Rol | Correo |
   | --- | --- |
   | Administrador | `admin@demo.test` |
   | Técnico | `tecnico@demo.test` |
   | Cliente | `cliente@demo.test` |

**Si MySQL usa otro usuario o clave,** crea `config.local.php` en la raíz del proyecto. Ese archivo está en `.gitignore`, para que los datos de conexión no lleguen al repositorio:

```php
<?php
return ['db_user' => 'mi_usuario', 'db_pass' => 'mi_clave'];
```

---

# 2. Recorrido por la aplicación

## 2.1 Entrada y registro

1. **Pantalla de entrada.** Las cuatro frases que crecen, de "Mañana" a "Ahora", muestran la idea del proyecto.
2. **Crear cuenta.** Quien se registra entra siempre como cliente. Solo un administrador puede cambiar el rol.

<details>
<summary>📷 Capturas: Entrada y registro</summary>

|  |  |
| --- | --- |
| <a href="docs/entrada.png"><img src="docs/entrada.png" width="420" alt="Pantalla de entrada"></a><br><sub><b>1.</b> Pantalla de entrada</sub> | <a href="docs/registro.png"><img src="docs/registro.png" width="420" alt="Crear cuenta"></a><br><sub><b>2.</b> Crear cuenta</sub> |

</details>

## 2.2 Cliente: reportar un caso

3. **Mis tickets.** El cliente ve solo los casos que reportó, con su estado y el tiempo que les queda.
4. **Crear ticket.** Describe la falla, elige la categoría y la prioridad. El plazo empieza a correr al guardar.

<details>
<summary>📷 Capturas: Cliente</summary>

|  |  |
| --- | --- |
| <a href="docs/cliente-mis-tickets.png"><img src="docs/cliente-mis-tickets.png" width="420" alt="Mis tickets"></a><br><sub><b>3.</b> Mis tickets</sub> | <a href="docs/crear-ticket.png"><img src="docs/crear-ticket.png" width="420" alt="Crear ticket"></a><br><sub><b>4.</b> Crear ticket</sub> |

</details>

## 2.3 Técnico: atender los casos

5. **Tablero.** Los casos están en cuatro columnas: Abierto, En proceso, En espera y Resuelto. Se mueven arrastrándolos, o con la lista de cada tarjeta en celular y con teclado.
6. **Lista de tickets.** Permite buscar por texto o número, filtrar por estado y prioridad, ver solo los asignados y descargar el resultado en CSV.
7. **Detalle del caso.** Reúne los comentarios y el historial de cambios. Las notas internas solo las ve el equipo.
8. **Caso en pausa.** Mientras el caso está en espera, el tiempo se detiene.

<details>
<summary>📷 Capturas: Técnico</summary>

|  |  |
| --- | --- |
| <a href="docs/tablero.png"><img src="docs/tablero.png" width="420" alt="Tablero"></a><br><sub><b>5.</b> Tablero</sub> | <a href="docs/tickets.png"><img src="docs/tickets.png" width="420" alt="Lista de tickets"></a><br><sub><b>6.</b> Lista de tickets</sub> |
| <a href="docs/ticket.png"><img src="docs/ticket.png" width="420" alt="Detalle del caso"></a><br><sub><b>7.</b> Detalle del caso</sub> | <a href="docs/ticket-en-pausa.png"><img src="docs/ticket-en-pausa.png" width="420" alt="Caso en pausa"></a><br><sub><b>8.</b> Caso en pausa</sub> |

</details>

## 2.4 Administrador: configurar

9. **Categorías.** Se agregan, se renombran y se eliminan las que no tienen casos.
10. **Usuarios.** Se cambia el rol y se activan o desactivan cuentas. Un administrador no puede modificar la suya, para no quedarse sin acceso.

<details>
<summary>📷 Capturas: Administrador</summary>

|  |  |
| --- | --- |
| <a href="docs/categorias.png"><img src="docs/categorias.png" width="420" alt="Categorías"></a><br><sub><b>9.</b> Categorías</sub> | <a href="docs/usuarios.png"><img src="docs/usuarios.png" width="420" alt="Usuarios"></a><br><sub><b>10.</b> Usuarios</sub> |

</details>

## 2.5 En el celular

11. **Panel.** La fila de casos pasa a una sola columna y conserva los tamaños según la urgencia.
12. **Detalle del caso.** Primero aparece el problema y después las opciones.

<details>
<summary>📷 Capturas: En el celular</summary>

|  |  |
| --- | --- |
| <a href="docs/celular-panel.png"><img src="docs/celular-panel.png" width="420" alt="Panel en el celular"></a><br><sub><b>11.</b> Panel en el celular</sub> | <a href="docs/celular-ticket.png"><img src="docs/celular-ticket.png" width="420" alt="Detalle en el celular"></a><br><sub><b>12.</b> Detalle en el celular</sub> |

</details>

---

# 3. Base de datos

```mermaid
erDiagram
    usuarios ||--o{ tickets : reporta
    usuarios |o--o{ tickets : atiende
    categorias ||--o{ tickets : clasifica
    prioridades ||--o{ tickets : "define el plazo"
    tickets ||--o{ comentarios : tiene
    tickets ||--o{ eventos : registra
    usuarios ||--o{ comentarios : escribe
    usuarios ||--o{ eventos : realiza
```

| Tabla | Qué guarda |
| --- | --- |
| `usuarios` | Nombre, correo, hash de la clave, rol y si la cuenta está activa |
| `categorias` | Tipos de caso: equipos, correo, impresoras y otros |
| `prioridades` | Nombre y horas de plazo. Cambiar un plazo no exige tocar el código |
| `tickets` | El caso, su estado, a quién está asignado y sus fechas |
| `comentarios` | Mensajes del caso. La columna `interno` marca las notas del equipo |
| `eventos` | Historial: quién cambió qué y cuándo |
| `intentos_login` | Intentos fallidos, para limitar el acceso |

---

# 4. Cómo funciona por dentro

## 4.1 El tamaño según la urgencia

```js
const NIVELES = [[0, 0], [3, 1], [6, 2], [24, 3]];
```

**Qué es:** una lista de pares con las horas que quedan y el nivel que corresponde. Está en `assets/js/tiempo.js`.

**Cómo se usa:** cada 30 segundos se calcula el tiempo restante de cada caso y se le asigna un nivel. El CSS le da un tamaño a cada uno: el nivel 0, que es un caso vencido, es el más grande.

## 4.2 La pausa del plazo

Si un caso depende de un tercero, como un repuesto o una licencia, no es justo que el plazo siga corriendo. Al pasar a "En espera" se guarda la hora en `espera_desde`. Al salir, se ejecuta esto:

```sql
UPDATE tickets
SET vence_en = vence_en + INTERVAL TIMESTAMPDIFF(SECOND, espera_desde, NOW()) SECOND
WHERE id = ? AND espera_desde IS NOT NULL
```

**Qué hace:** calcula cuánto duró la espera y corre el límite ese mismo tiempo.

**Ejemplo:** un caso vence a las 3:00 y estuvo en espera de 1:00 a 2:00. Al retomarlo, vence a las 4:00.

> **¿Y si cambia la prioridad?** Se suma o se resta la diferencia de horas al límite actual. Si se calculara otra vez desde la fecha de creación, se perdería el tiempo en pausa.

## 4.3 Mover un caso sin recargar la página

```mermaid
sequenceDiagram
    participant N as Navegador
    participant A as api/mover.php
    participant B as MySQL
    N->>N: Mueve la tarjeta de inmediato
    N->>A: POST con id, estado y token
    A->>A: Revisa sesión, rol y token
    A->>B: Cambia el estado y guarda el evento
    A-->>N: Confirma y devuelve el nuevo plazo
    Note over N: Si algo falla, la tarjeta vuelve a su columna
```

**Por qué se hace así:** la tarjeta responde al instante, sin esperar al servidor. Si el servidor rechaza el cambio o no hay conexión, la página lo deshace y muestra un aviso.

## 4.4 Cambios e historial juntos

Cada cambio de estado, prioridad o técnico se guarda con su registro en el historial dentro de una **transacción**.

**Para qué sirve:** si una de las dos operaciones falla, no se guarda ninguna. Así no queda un cambio sin explicación ni un registro de algo que no pasó.

---

# 5. Seguridad

| Riesgo | Cómo se controla | Dónde |
| --- | --- | --- |
| Inyección SQL | Consultas preparadas: los datos viajan aparte del SQL | `src/db.php` |
| Robo de claves | Se guarda un hash con `password_hash`, nunca la clave | `registro.php` |
| Código malicioso en un comentario (XSS) | Todo texto se escapa antes de mostrarlo | `src/vista.php` |
| Formularios enviados desde otro sitio (CSRF) | Token secreto en cada formulario | `src/auth.php` |
| Ver casos ajenos cambiando el número en la dirección | El servidor revisa de quién es el caso y responde 404 | `src/tickets.php` |
| Adivinar claves | Cinco intentos fallidos bloquean el acceso por 10 minutos | `src/auth.php` |
| Usuario desactivado con la sesión abierta | La cuenta se verifica en cada página | `src/auth.php` |
| Fórmulas ocultas en el CSV | Se neutralizan las celdas que empiezan por `=`, `+`, `-` o `@` | `exportar.php` |

> Las cuentas de prueba son públicas. Antes de usar la aplicación en un servidor real hay que eliminarlas.

---

# 6. Pruebas realizadas

Toda la lista se probó con PHP 8.3. Las funciones principales también se probaron con PHP 5.6 en XAMPP.

| Prueba | Resultado |
| --- | --- |
| Entrar con cada rol y llegar a su página | ✅ |
| Arrastrar un caso y confirmar que el estado queda guardado | ✅ |
| Poner un caso en espera cinco horas y retomarlo | ✅ El límite se corrió cinco horas |
| Cambiar la prioridad después de una pausa | ✅ Conserva el tiempo en pausa |
| Abrir como cliente un caso de otra persona | ✅ Responde 404 |
| Entrar como cliente al panel, al tablero y a la descarga | ✅ Responde 403 |
| Escribir código HTML en el título de un caso | ✅ Se muestra como texto |
| Enviar un cambio sin token | ✅ Se rechaza |
| Leer una nota interna como cliente | ✅ No aparece |
| Fallar la clave más de cinco veces | ✅ Se bloquea el acceso |
| Eliminar una categoría que tiene casos | ✅ La base de datos lo impide |
| Usar las páginas en un celular de 390 px | ✅ Sin desplazamiento horizontal |

---

# 7. Problemas resueltos

| Problema | Causa | Solución |
| --- | --- | --- |
| La aplicación no era compatible con XAMPP 5.6 | Usaba funciones de PHP 8, como `??` y `fn()` | Adaptar el código para que funcione desde PHP 5.6 |
| Al rechazar un formulario, el servidor respondía error 500 | Apache no reconoce el código 419 | Responder con el código 403 |
| Cambiar la prioridad borraba el tiempo en pausa | El límite se calculaba otra vez desde la fecha de creación | Sumar o restar solo la diferencia de horas |
| El tablero se desbordaba en el celular | Las etiquetas ocultas se ubicaban fuera de su columna | Ajustar la posición del contenedor |
| `random_bytes()` no existe en PHP 5.6 | Se agregó en PHP 7 | Usar `openssl_random_pseudo_bytes()` cuando no esté disponible |

---

## Estructura del proyecto

```
resuelve/
├── api/
│   ├── estadisticas.php    Datos del panel en JSON
│   └── mover.php           Cambia el estado desde el tablero
├── assets/
│   ├── css/estilos.css
│   ├── fonts/
│   └── js/
│       ├── panel.js        Fila de casos y gráficas
│       ├── tablero.js      Arrastrar y soltar
│       └── tiempo.js       Tiempo restante y niveles
├── database/
│   ├── esquema.sql         Tablas, categorías y prioridades
│   └── datos_ejemplo.sql   Usuarios y casos de prueba
├── docs/                   Capturas de este documento
├── src/
│   ├── auth.php            Sesión, roles y token
│   ├── db.php              Conexión y consultas
│   ├── tickets.php         Reglas de los casos
│   └── vista.php           Plantilla y funciones de presentación
├── config.php              Conexión por defecto de XAMPP
└── *.php                   Una página por archivo
```

---

## Créditos

- Proyecto personal de **Henver Baquero**.
- Tipografía [Schibsted Grotesk](https://github.com/schibsted/schibsted-grotesk), con licencia SIL Open Font License.

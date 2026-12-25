<?php
require_once __DIR__ . '/db.php';

const ESTADOS = [
    'abierto' => 'Abierto',
    'proceso' => 'En proceso',
    'espera' => 'En espera',
    'resuelto' => 'Resuelto',
];

const SQL_TICKET = 'SELECT t.*, c.nombre AS categoria, p.nombre AS prioridad, p.horas_limite,
        cl.nombre AS cliente, te.nombre AS tecnico
    FROM tickets t
    JOIN categorias c ON c.id = t.categoria_id
    JOIN prioridades p ON p.id = t.prioridad_id
    JOIN usuarios cl ON cl.id = t.cliente_id
    LEFT JOIN usuarios te ON te.id = t.tecnico_id';

function categorias()
{
    return consulta('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
}

function prioridades()
{
    return consulta('SELECT id, nombre, horas_limite FROM prioridades ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE);
}

function tecnicos()
{
    return consulta("SELECT id, nombre FROM usuarios WHERE rol IN ('tecnico', 'admin') AND activo = 1 ORDER BY nombre")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

function crear_ticket($cliente, $titulo, $descripcion, $categoria, $prioridad)
{
    db()->beginTransaction();
    consulta(
        'INSERT INTO tickets (titulo, descripcion, categoria_id, prioridad_id, cliente_id, vence_en)
         SELECT ?, ?, ?, id, ?, NOW() + INTERVAL horas_limite HOUR FROM prioridades WHERE id = ?',
        [$titulo, $descripcion, $categoria, $cliente, $prioridad]
    );
    $id = (int) db()->lastInsertId();
    registrar_evento($id, $cliente, 'Creó el ticket');
    db()->commit();
    return $id;
}

/** Un cliente solo puede ver sus propios tickets; el equipo los ve todos. */
function buscar_ticket($id, array $u)
{
    $t = consulta(SQL_TICKET . ' WHERE t.id = ?', [$id])->fetch();
    if (!$t || (!es_equipo($u) && (int) $t['cliente_id'] !== (int) $u['id'])) {
        return null;
    }
    return $t;
}

/**
 * Lista con filtros. Las condiciones se arman con textos fijos y los valores
 * viajan aparte, como parámetros.
 */
function listar_tickets(array $u, array $f, $limite, $desde = 0)
{
    $where = ['1 = 1'];
    $datos = [];
    if (!es_equipo($u)) {
        $where[] = 't.cliente_id = ?';
        $datos[] = $u['id'];
    }
    if (isset($f['estado']) && array_key_exists($f['estado'], ESTADOS)) {
        $where[] = 't.estado = ?';
        $datos[] = $f['estado'];
    }
    if (!empty($f['prioridad'])) {
        $where[] = 't.prioridad_id = ?';
        $datos[] = (int) $f['prioridad'];
    }
    if (!empty($f['mios'])) {
        $where[] = 't.tecnico_id = ?';
        $datos[] = $u['id'];
    }
    if (isset($f['q']) && $f['q'] !== '') {
        $where[] = '(t.titulo LIKE ? OR t.descripcion LIKE ? OR t.id = ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($datos, $like, $like, (int) ltrim($f['q'], '#'));
    }
    $w = ' WHERE ' . implode(' AND ', $where);
    $total = (int) consulta('SELECT COUNT(*) FROM tickets t' . $w, $datos)->fetchColumn();
    $filas = consulta(
        SQL_TICKET . $w . " ORDER BY t.estado = 'resuelto', t.estado = 'espera', IF(t.estado = 'resuelto', NULL, t.vence_en), t.resuelto_en DESC LIMIT $limite OFFSET $desde",
        $datos
    )->fetchAll();
    return [$filas, $total];
}

function cambiar_estado(array $t, $estado, $usuario)
{
    if (!array_key_exists($estado, ESTADOS) || $t['estado'] === $estado) {
        return;
    }
    db()->beginTransaction();
    if ($t['estado'] === 'espera') {
        // Sale de la espera: el límite se corre el mismo tiempo que estuvo en pausa.
        consulta(
            'UPDATE tickets SET vence_en = vence_en + INTERVAL TIMESTAMPDIFF(SECOND, espera_desde, NOW()) SECOND
             WHERE id = ? AND espera_desde IS NOT NULL',
            [$t['id']]
        );
    }
    consulta(
        "UPDATE tickets SET estado = ?, espera_desde = IF(? = 'espera', NOW(), NULL), resuelto_en = IF(? = 'resuelto', NOW(), NULL) WHERE id = ?",
        [$estado, $estado, $estado, $t['id']]
    );
    registrar_evento((int) $t['id'], $usuario, 'Cambió el estado a ' . ESTADOS[$estado]);
    db()->commit();
}

function asignar_tecnico(array $t, $tecnico, $usuario)
{
    $lista = tecnicos();
    if ((int) $t['tecnico_id'] === (int) $tecnico || ($tecnico && !isset($lista[$tecnico]))) {
        return;
    }
    db()->beginTransaction();
    consulta('UPDATE tickets SET tecnico_id = ? WHERE id = ?', [$tecnico, $t['id']]);
    registrar_evento((int) $t['id'], $usuario, $tecnico ? "Asignó el ticket a {$lista[$tecnico]}" : 'Dejó el ticket sin asignar');
    db()->commit();
}

/** Cambiar la prioridad mueve el límite la diferencia de horas, sin perder las pausas. */
function cambiar_prioridad(array $t, $prioridad, $usuario)
{
    $lista = prioridades();
    if (!isset($lista[$prioridad]) || (int) $t['prioridad_id'] === $prioridad) {
        return;
    }
    db()->beginTransaction();
    consulta(
        'UPDATE tickets SET prioridad_id = ?, vence_en = vence_en + INTERVAL ? HOUR WHERE id = ?',
        [$prioridad, $lista[$prioridad]['horas_limite'] - $t['horas_limite'], $t['id']]
    );
    registrar_evento((int) $t['id'], $usuario, "Cambió la prioridad a {$lista[$prioridad]['nombre']}");
    db()->commit();
}

function comentar($ticket, $usuario, $texto, $interno)
{
    consulta(
        'INSERT INTO comentarios (ticket_id, usuario_id, texto, interno) VALUES (?, ?, ?, ?)',
        [$ticket, $usuario, $texto, (int) $interno]
    );
}

function registrar_evento($ticket, $usuario, $detalle)
{
    consulta('INSERT INTO eventos (ticket_id, usuario_id, detalle) VALUES (?, ?, ?)', [$ticket, $usuario, $detalle]);
}

/** Une comentarios e historial en una sola línea de tiempo. */
function actividad($ticket, $verInternos)
{
    $soloPublicos = $verInternos ? '' : 'AND x.interno = 0';
    return consulta(
        "SELECT 'comentario' AS tipo, x.texto, x.interno, x.creado_en, u.nombre, u.rol
           FROM comentarios x JOIN usuarios u ON u.id = x.usuario_id WHERE x.ticket_id = ? $soloPublicos
         UNION ALL
         SELECT 'evento', e.detalle, 0, e.creado_en, u.nombre, u.rol
           FROM eventos e JOIN usuarios u ON u.id = e.usuario_id WHERE e.ticket_id = ?
         ORDER BY creado_en, tipo DESC",
        [$ticket, $ticket]
    )->fetchAll();
}

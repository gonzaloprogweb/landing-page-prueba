<?php
/**
 * Panel de administración de la landing.
 *
 * Rutas (por GET):
 *   ?                        → resumen
 *   ?section=hero            → editar textos de una sección (SECTIONS)
 *   ?list=projects           → listado de una lista (LISTS)
 *   ?list=projects&edit=3    → editar un elemento   (&edit=new para crear)
 *   ?page=messages           → mensajes del formulario
 *   ?page=account            → cambiar contraseña
 *
 * Todas las modificaciones llegan por POST con un campo "action" y,
 * tras guardarlas, redirigimos (patrón Post/Redirect/Get).
 */
require_once __DIR__ . '/../includes/content.php';
exigir_login();

/* =====================================================================
   Acciones (POST)
   ===================================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $volver = $_POST['return'] ?? './';
    if (!str_starts_with($volver, './')) {
        $volver = './';
    }

    try {
        switch ($_POST['action'] ?? '') {
            case 'save_section':
                guardar_seccion($_POST['key'] ?? '');
                flash('Cambios guardados.');
                break;

            case 'save_item':
                $id = guardar_elemento($_POST['key'] ?? '', $_POST['id'] ?? 'new');
                $volver = './?list=' . urlencode($_POST['key']);
                flash(ucfirst(LISTS[$_POST['key']]['singular']) . ' guardado/a.');
                break;

            case 'delete_item':
                borrar_elemento($_POST['key'] ?? '', (int) ($_POST['id'] ?? 0));
                flash('Elemento eliminado.');
                break;

            case 'move_item':
                mover_elemento($_POST['key'] ?? '', (int) ($_POST['id'] ?? 0), (int) ($_POST['dir'] ?? 0));
                break;

            case 'message_toggle':
                db()->prepare('UPDATE messages SET is_read = 1 - is_read WHERE id = ?')->execute([(int) $_POST['id']]);
                break;

            case 'message_delete':
                db()->prepare('DELETE FROM messages WHERE id = ?')->execute([(int) $_POST['id']]);
                flash('Mensaje eliminado.');
                break;

            case 'change_password':
                cambiar_clave();
                flash('Contraseña actualizada.');
                break;
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        $_SESSION['old'] = $_POST; // para no perder lo escrito
    }

    header('Location: ' . $volver);
    exit;
}

function guardar_seccion(string $key): void
{
    $seccion = SECTIONS[$key] ?? throw new RuntimeException('Sección desconocida.');
    $actual  = settings();
    $st = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?)
                         ON CONFLICT(key) DO UPDATE SET value = excluded.value');

    foreach ($seccion['fields'] as $campo => [$label, $tipo]) {
        $valor = match ($tipo) {
            'checkbox' => isset($_POST[$campo]) ? '1' : '0',
            'image'    => valor_imagen($campo, $actual[$campo] ?? ''),
            default    => trim($_POST[$campo] ?? ''),
        };
        if ($tipo === 'email' && $valor !== '' && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("«{$label}» no es un email válido.");
        }
        $st->execute([$campo, $valor]);
    }
}

/** Devuelve la ruta de imagen que hay que guardar: nueva, ninguna o la de antes. */
function valor_imagen(string $campo, string $anterior): string
{
    $nueva = guardar_imagen($campo);
    if ($nueva !== null) {
        borrar_imagen($anterior);
        return $nueva;
    }
    if (isset($_POST['remove_' . $campo])) {
        borrar_imagen($anterior);
        return '';
    }
    return $anterior;
}

function guardar_elemento(string $key, string $id): int
{
    $lista = LISTS[$key] ?? throw new RuntimeException('Lista desconocida.');
    $pdo   = db();

    $anterior = [];
    if ($id !== 'new') {
        $st = $pdo->prepare("SELECT * FROM $key WHERE id = ?");
        $st->execute([(int) $id]);
        $anterior = $st->fetch() ?: throw new RuntimeException('El elemento ya no existe.');
    } elseif (isset($lista['max']) && count(rows($key)) >= $lista['max']) {
        throw new RuntimeException("El diseño admite como máximo {$lista['max']} elementos en «{$lista['label']}».");
    }

    $datos = [];
    foreach ($lista['fields'] as $campo => $def) {
        [$label, $tipo, $obligatorio] = $def;
        $v = trim($_POST[$campo] ?? '');

        switch ($tipo) {
            case 'number':
                $v = max(0, min(100, (int) $v));
                break;
            case 'color':
                if (!preg_match('/^#[0-9a-f]{6}$/i', $v)) {
                    $v = '#1db954';
                }
                break;
            case 'select':
                if (!isset($def[3][$v])) {
                    $v = array_key_first($def[3]);
                }
                break;
            case 'url':
                if ($v !== '' && (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $v))) {
                    throw new RuntimeException("«{$label}» debe ser una dirección que empiece por http:// o https://");
                }
                break;
            case 'image':
                $v = valor_imagen($campo, $anterior[$campo] ?? '');
                break;
        }
        if ($obligatorio && $v === '') {
            throw new RuntimeException("El campo «{$label}» es obligatorio.");
        }
        $datos[$campo] = $v;
    }

    $cols = array_keys($datos);
    if ($id === 'new') {
        $datos['position'] = (int) $pdo->query("SELECT COALESCE(MAX(position), 0) + 1 FROM $key")->fetchColumn();
        $cols[] = 'position';
        $sql = "INSERT INTO $key (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $pdo->prepare($sql)->execute(array_values($datos));
        return (int) $pdo->lastInsertId();
    }

    $sql = "UPDATE $key SET " . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?';
    $pdo->prepare($sql)->execute([...array_values($datos), (int) $id]);
    return (int) $id;
}

function borrar_elemento(string $key, int $id): void
{
    $lista = LISTS[$key] ?? throw new RuntimeException('Lista desconocida.');
    foreach ($lista['fields'] as $campo => $def) {
        if ($def[1] === 'image') {
            $st = db()->prepare("SELECT $campo FROM $key WHERE id = ?");
            $st->execute([$id]);
            borrar_imagen($st->fetchColumn() ?: null);
        }
    }
    db()->prepare("DELETE FROM $key WHERE id = ?")->execute([$id]);
}

function mover_elemento(string $key, int $id, int $dir): void
{
    isset(LISTS[$key]) || throw new RuntimeException('Lista desconocida.');
    $ids = array_column(rows($key), 'id');
    $i = array_search($id, $ids);
    $j = $i + ($dir < 0 ? -1 : 1);
    if ($i === false || !isset($ids[$j])) {
        return;
    }
    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
    $st = db()->prepare("UPDATE $key SET position = ? WHERE id = ?");
    foreach ($ids as $pos => $elId) {
        $st->execute([$pos + 1, $elId]);
    }
}

function cambiar_clave(): void
{
    $st = db()->prepare('SELECT password_hash FROM users WHERE username = ?');
    $st->execute([usuario_actual()]);
    if (!password_verify($_POST['current'] ?? '', (string) $st->fetchColumn())) {
        throw new RuntimeException('La contraseña actual no es correcta.');
    }
    $nueva = $_POST['new'] ?? '';
    if (strlen($nueva) < 8) {
        throw new RuntimeException('La nueva contraseña debe tener al menos 8 caracteres.');
    }
    if ($nueva !== ($_POST['new2'] ?? '')) {
        throw new RuntimeException('Las contraseñas nuevas no coinciden.');
    }
    db()->prepare('UPDATE users SET password_hash = ? WHERE username = ?')
        ->execute([password_hash($nueva, PASSWORD_DEFAULT), usuario_actual()]);
}

/* =====================================================================
   Vistas (GET)
   ===================================================================== */

$old = $_SESSION['old'] ?? null;
unset($_SESSION['old']);

$sectionKey = $_GET['section'] ?? null;
$listKey    = $_GET['list'] ?? null;
$page       = $_GET['page'] ?? null;
$editId     = $_GET['edit'] ?? null;

if ($sectionKey && !isset(SECTIONS[$sectionKey])) $sectionKey = null;
if ($listKey && !isset(LISTS[$listKey]))          $listKey = null;

$sinLeer = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();

/** Pinta un campo de formulario según su tipo. */
function campo(string $nombre, string $label, string $tipo, string $valor, bool $obligatorio = false, array $opciones = []): string
{
    $id  = 'f_' . $nombre;
    $req = $obligatorio ? ' required' : '';
    $html = '<div class="field field-' . $tipo . '">';

    switch ($tipo) {
        case 'checkbox':
            return $html . '<label class="check"><input type="checkbox" name="' . e($nombre) . '" value="1"'
                . ($valor === '1' ? ' checked' : '') . '> ' . e($label) . '</label></div>';

        case 'textarea':
            $filas = max(3, min(8, (int) ceil(mb_strlen($valor) / 70)));
            $input = '<textarea id="' . $id . '" name="' . e($nombre) . '" rows="' . $filas . '"' . $req . '>' . e($valor) . '</textarea>';
            break;

        case 'select':
            $input = '<select id="' . $id . '" name="' . e($nombre) . '">';
            foreach ($opciones as $k => $txt) {
                $input .= '<option value="' . e($k) . '"' . ($k === $valor ? ' selected' : '') . '>' . e($txt) . '</option>';
            }
            $input .= '</select>';
            break;

        case 'number':
            $input = '<div class="range"><input id="' . $id . '" type="range" min="0" max="100" name="' . e($nombre) . '" value="' . e($valor ?: '50') . '"'
                . ' oninput="this.nextElementSibling.value=this.value"><output>' . e($valor ?: '50') . '</output></div>';
            break;

        case 'image':
            $input = '';
            if ($valor) {
                $input .= '<div class="preview"><img src="../' . e($valor) . '" alt="">'
                    . '<label class="check"><input type="checkbox" name="remove_' . e($nombre) . '"> Quitar imagen</label></div>';
            }
            $input .= '<input id="' . $id . '" type="file" name="' . e($nombre) . '" accept="image/jpeg,image/png,image/webp,image/gif">'
                . '<small>JPG, PNG, WebP o GIF. Máximo 3 MB.</small>';
            break;

        case 'color':
            $input = '<input id="' . $id . '" type="color" name="' . e($nombre) . '" value="' . e($valor ?: '#1db954') . '">';
            break;

        default: // text, email, url
            $input = '<input id="' . $id . '" type="' . $tipo . '" name="' . e($nombre) . '" value="' . e($valor) . '"' . $req . '>';
    }

    return $html . '<label for="' . $id . '">' . e($label) . ($obligatorio ? ' <span class="req">*</span>' : '') . '</label>' . $input . '</div>';
}

function boton_post(string $texto, array $datos, string $clase = '', string $confirmar = ''): string
{
    $html = '<form method="post" class="inline"' . ($confirmar ? ' onsubmit="return confirm(\'' . e($confirmar) . '\')"' : '') . '>' . csrf_campo();
    foreach ($datos as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e((string) $v) . '">';
    }
    return $html . '<button class="btn ' . $clase . '">' . $texto . '</button></form>';
}

$flash = flash();
$returnUrl = './?' . http_build_query($_GET);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Panel · <?= e(settings()['site_title']) ?></title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<aside class="side">
  <a class="brand" href="./">Mi panel</a>
  <nav>
    <a href="./" <?= !$sectionKey && !$listKey && !$page ? 'aria-current="page"' : '' ?>>Resumen</a>
    <p>Textos e imágenes</p>
    <?php foreach (SECTIONS as $k => $sec): ?>
      <a href="?section=<?= $k ?>" <?= $sectionKey === $k ? 'aria-current="page"' : '' ?>><?= e($sec['label']) ?></a>
    <?php endforeach ?>
    <p>Contenido</p>
    <?php foreach (LISTS as $k => $l): ?>
      <a href="?list=<?= $k ?>" <?= $listKey === $k ? 'aria-current="page"' : '' ?>><?= e($l['label']) ?></a>
    <?php endforeach ?>
    <p>Otros</p>
    <a href="?page=messages" <?= $page === 'messages' ? 'aria-current="page"' : '' ?>>
      Mensajes <?php if ($sinLeer): ?><b class="badge"><?= $sinLeer ?></b><?php endif ?>
    </a>
    <a href="?page=account" <?= $page === 'account' ? 'aria-current="page"' : '' ?>>Mi cuenta</a>
  </nav>
  <div class="side-foot">
    <a class="btn ghost" href="../" target="_blank">Ver la web ↗</a>
    <form method="post" action="logout.php"><?= csrf_campo() ?><button class="link">Cerrar sesión (<?= e(usuario_actual()) ?>)</button></form>
  </div>
</aside>

<main class="main">
  <?php if ($flash): ?>
    <p class="flash <?= $flash[0] ?>" role="status"><?= e($flash[1]) ?></p>
  <?php endif ?>

<?php if ($sectionKey):
  /* ---------------- Editar sección de textos ---------------- */
  $sec = SECTIONS[$sectionKey];
  $valores = array_merge(settings(), $old ?? []);
?>
  <h1><?= e($sec['label']) ?></h1>
  <form method="post" enctype="multipart/form-data" class="card form">
    <?= csrf_campo() ?>
    <input type="hidden" name="action" value="save_section">
    <input type="hidden" name="key" value="<?= e($sectionKey) ?>">
    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
    <?php foreach ($sec['fields'] as $nombre => [$label, $tipo]): ?>
      <?= campo($nombre, $label, $tipo, (string) ($valores[$nombre] ?? ($tipo === 'checkbox' ? '0' : ''))) ?>
    <?php endforeach ?>
    <div class="form-actions"><button class="btn primary">Guardar cambios</button></div>
  </form>

<?php elseif ($listKey && $editId !== null):
  /* ---------------- Crear / editar un elemento ---------------- */
  $lista = LISTS[$listKey];
  $item = [];
  if ($editId !== 'new') {
      $st = db()->prepare("SELECT * FROM $listKey WHERE id = ?");
      $st->execute([(int) $editId]);
      $item = $st->fetch() ?: [];
  }
  if ($old) $item = array_merge($item, $old);
?>
  <p class="crumbs"><a href="?list=<?= $listKey ?>">← <?= e($lista['label']) ?></a></p>
  <h1><?= $editId === 'new' ? 'Añadir ' . e($lista['singular']) : 'Editar ' . e($lista['singular']) ?></h1>
  <form method="post" enctype="multipart/form-data" class="card form">
    <?= csrf_campo() ?>
    <input type="hidden" name="action" value="save_item">
    <input type="hidden" name="key" value="<?= e($listKey) ?>">
    <input type="hidden" name="id" value="<?= e((string) $editId) ?>">
    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
    <?php foreach ($lista['fields'] as $nombre => $def): ?>
      <?= campo($nombre, $def[0], $def[1], (string) ($item[$nombre] ?? ''), $def[2], $def[3] ?? []) ?>
    <?php endforeach ?>
    <div class="form-actions">
      <button class="btn primary">Guardar</button>
      <a class="btn ghost" href="?list=<?= $listKey ?>">Cancelar</a>
    </div>
  </form>

<?php elseif ($listKey):
  /* ---------------- Listado ---------------- */
  $lista = LISTS[$listKey];
  $filas = rows($listKey);
  $lleno = isset($lista['max']) && count($filas) >= $lista['max'];
?>
  <div class="title-row">
    <h1><?= e($lista['label']) ?></h1>
    <?php if (!$lleno): ?>
      <a class="btn primary" href="?list=<?= $listKey ?>&edit=new">+ Añadir <?= e($lista['singular']) ?></a>
    <?php else: ?>
      <span class="hint">Máximo <?= $lista['max'] ?> elementos (límite del diseño).</span>
    <?php endif ?>
  </div>
  <?php if (!$filas): ?>
    <p class="card empty">Todavía no hay elementos. La sección no se mostrará hasta que añadas alguno.</p>
  <?php else: ?>
    <ul class="card items">
      <?php foreach ($filas as $i => $f): ?>
        <li>
          <span class="order">
            <?= boton_post('↑', ['action' => 'move_item', 'key' => $listKey, 'id' => $f['id'], 'dir' => -1, 'return' => $returnUrl], 'icon' . ($i === 0 ? ' disabled' : '')) ?>
            <?= boton_post('↓', ['action' => 'move_item', 'key' => $listKey, 'id' => $f['id'], 'dir' => 1, 'return' => $returnUrl], 'icon' . ($i === count($filas) - 1 ? ' disabled' : '')) ?>
          </span>
          <?php if (!empty($f['image'])): ?>
            <img class="mini" src="../<?= e($f['image']) ?>" alt="">
          <?php elseif (isset($f['color'])): ?>
            <span class="mini" style="background:<?= e($f['color']) ?>"></span>
          <?php endif ?>
          <a class="item-title" href="?list=<?= $listKey ?>&edit=<?= $f['id'] ?>">
            <strong><?= e($f[$lista['title']]) ?></strong>
            <small>
              <?= e(match ($listKey) {
                  'stats'    => $f['value'],
                  'skills'   => $f['level'] . ' % · ' . $f['note'],
                  'projects' => $f['category'],
                  'steps'    => $f['date'] . ' · ' . $f['place'],
              }) ?>
            </small>
          </a>
          <a class="btn ghost small" href="?list=<?= $listKey ?>&edit=<?= $f['id'] ?>">Editar</a>
          <?= boton_post('Borrar', ['action' => 'delete_item', 'key' => $listKey, 'id' => $f['id'], 'return' => $returnUrl], 'danger small', '¿Seguro que quieres borrar este elemento?') ?>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>

<?php elseif ($page === 'messages'):
  /* ---------------- Mensajes ---------------- */
  $mensajes = db()->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll();
?>
  <h1>Mensajes del formulario</h1>
  <?php if (!$mensajes): ?>
    <p class="card empty">Aún no ha llegado ningún mensaje.</p>
  <?php endif ?>
  <?php foreach ($mensajes as $m): ?>
    <article class="card msg<?= $m['is_read'] ? '' : ' unread' ?>">
      <header>
        <div>
          <strong><?= e($m['name']) ?></strong>
          <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
        </div>
        <small><?= e($m['type']) ?> · <?= e($m['created_at']) ?></small>
      </header>
      <p><?= nl2br(e($m['message'])) ?></p>
      <footer>
        <?= boton_post($m['is_read'] ? 'Marcar como no leído' : 'Marcar como leído', ['action' => 'message_toggle', 'id' => $m['id'], 'return' => $returnUrl], 'ghost small') ?>
        <?= boton_post('Borrar', ['action' => 'message_delete', 'id' => $m['id'], 'return' => $returnUrl], 'danger small', '¿Borrar este mensaje?') ?>
      </footer>
    </article>
  <?php endforeach ?>

<?php elseif ($page === 'account'): ?>
  <h1>Mi cuenta</h1>
  <form method="post" class="card form narrow">
    <?= csrf_campo() ?>
    <input type="hidden" name="action" value="change_password">
    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
    <div class="field"><label for="cur">Contraseña actual</label><input id="cur" type="password" name="current" required autocomplete="current-password"></div>
    <div class="field"><label for="n1">Nueva contraseña</label><input id="n1" type="password" name="new" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="n2">Repite la nueva contraseña</label><input id="n2" type="password" name="new2" required minlength="8" autocomplete="new-password"></div>
    <div class="form-actions"><button class="btn primary">Cambiar contraseña</button></div>
  </form>

<?php else:
  /* ---------------- Resumen ---------------- */
  $s = settings();
?>
  <h1>Hola, <?= e(usuario_actual()) ?></h1>
  <p class="hint">Desde aquí puedes cambiar los textos, imágenes y contenidos de la landing. Los cambios se ven al instante en la web.</p>
  <div class="grid">
    <?php foreach (SECTIONS as $k => $sec): ?>
      <a class="card tile" href="?section=<?= $k ?>">
        <small>Textos</small>
        <strong><?= e($sec['label']) ?></strong>
        <span><?= count($sec['fields']) ?> campos</span>
      </a>
    <?php endforeach ?>
    <?php foreach (LISTS as $k => $l): ?>
      <a class="card tile" href="?list=<?= $k ?>">
        <small>Contenido</small>
        <strong><?= e($l['label']) ?></strong>
        <span><?= count(rows($k)) ?> elementos</span>
      </a>
    <?php endforeach ?>
    <a class="card tile<?= $sinLeer ? ' hot' : '' ?>" href="?page=messages">
      <small>Formulario</small>
      <strong>Mensajes</strong>
      <span><?= $sinLeer ?> sin leer</span>
    </a>
  </div>
<?php endif ?>
</main>
</body>
</html>

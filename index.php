<?php
require_once __DIR__ . '/includes/helpers.php';

$s        = settings();
$stats    = rows('stats');
$skills   = rows('skills');
$projects = rows('projects');
$steps    = rows('steps');

$categorias = array_values(array_unique(array_column($projects, 'category')));
$tipos      = array_filter(array_map('trim', explode("\n", $s['contact_types'])));
$mostrar    = fn(string $seccion) => ($s[$seccion . '_show'] ?? '1') === '1';
?>
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e($s['site_title']) ?></title>
    <meta name="description" content="<?= e($s['meta_description']) ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="styles.css" />
  </head>
  <body>
    <header class="nav">
      <a class="logo" href="#inicio"><?= e($s['logo_main']) ?><span><?= e($s['logo_accent']) ?></span></a>
      <button class="menu" id="menu" aria-label="Abrir menú" aria-expanded="false">
        <span></span><span></span>
      </button>
      <nav id="links">
        <a href="#sobre-mi"><?= e($s['nav_about']) ?></a>
        <?php if ($mostrar('skills')): ?><a href="#habilidades"><?= e($s['nav_skills']) ?></a><?php endif ?>
        <?php if ($mostrar('projects')): ?><a href="#proyectos"><?= e($s['nav_projects']) ?></a><?php endif ?>
        <?php if ($mostrar('timeline')): ?><a href="#trayectoria"><?= e($s['nav_timeline']) ?></a><?php endif ?>
        <a class="cta" href="#contacto"><?= e($s['nav_cta']) ?></a>
      </nav>
    </header>

    <main>
      <section class="hero band" id="inicio">
        <div class="intro">
          <?php if ($s['hero_tag'] !== ''): ?>
            <p class="tag"><i></i> <?= e($s['hero_tag']) ?></p>
          <?php endif ?>
          <h1><?= e($s['hero_title']) ?></h1>
          <p class="lead"><?= e($s['hero_lead']) ?></p>
          <div class="actions">
            <a class="btn primary" href="#proyectos"><?= e($s['hero_btn_primary']) ?></a>
            <a class="btn ghost" href="#contacto"><?= e($s['hero_btn_ghost']) ?></a>
          </div>
          <?php if ($stats): ?>
            <dl class="stats">
              <?php foreach ($stats as $st): ?>
                <div>
                  <dt><?= e($st['label']) ?></dt>
                  <dd><?= e($st['value']) ?></dd>
                </div>
              <?php endforeach ?>
            </dl>
          <?php endif ?>
        </div>

        <?php if ($s['hero_image']): ?>
          <div class="scene scene-photo">
            <div class="blob b1"></div>
            <div class="blob b2"></div>
            <img src="<?= e($s['hero_image']) ?>" alt="" />
          </div>
        <?php else: ?>
          <div class="scene" aria-hidden="true">
            <div class="blob b1"></div>
            <div class="blob b2"></div>
            <div class="editor">
              <div class="bar"><b></b><b></b><b></b><span>portfolio.js</span></div>
              <pre id="code"></pre>
            </div>
            <div class="preview">
              <div class="pv-top"></div>
              <div class="pv-hero"></div>
              <div class="pv-row"><i></i><i></i><i></i></div>
            </div>
            <div class="chip c1">HTML</div>
            <div class="chip c2">CSS</div>
            <div class="chip c3">JS</div>
          </div>
        <?php endif ?>
      </section>

      <section class="band about<?= $s['about_image'] ? ' has-photo' : '' ?>" id="sobre-mi">
        <h2><?= e($s['about_title']) ?></h2>
        <div class="cols">
          <?php if ($s['about_image']): ?>
            <img class="about-photo" src="<?= e($s['about_image']) ?>" alt="" />
          <?php endif ?>
          <?php if ($s['about_p1'] !== ''): ?><p><?= e($s['about_p1']) ?></p><?php endif ?>
          <?php if ($s['about_p2'] !== ''): ?><p><?= e($s['about_p2']) ?></p><?php endif ?>
        </div>
      </section>

      <?php if ($mostrar('skills')): ?>
        <section class="band skills" id="habilidades">
          <h2><?= e($s['skills_title']) ?></h2>
          <div class="skill-grid">
            <?php foreach ($skills as $sk): ?>
              <div class="skill">
                <b><?= e($sk['name']) ?></b><span><?= e($sk['note']) ?></span>
                <div class="track" role="meter" aria-label="<?= e($sk['name']) ?>"
                     aria-valuenow="<?= (int) $sk['level'] ?>" aria-valuemin="0" aria-valuemax="100">
                  <i data-w="<?= (int) $sk['level'] ?>"></i>
                </div>
              </div>
            <?php endforeach ?>
          </div>
        </section>
      <?php endif ?>

      <?php if ($mostrar('projects')): ?>
        <section class="band projects" id="proyectos">
          <div class="head">
            <h2><?= e($s['projects_title']) ?></h2>
            <?php if (count($categorias) > 1): ?>
              <div class="filters" id="filters" role="tablist">
                <button type="button" role="tab" data-cat="" aria-selected="true">Todos</button>
                <?php foreach ($categorias as $c): ?>
                  <button type="button" role="tab" data-cat="<?= e($c) ?>" aria-selected="false"><?= e($c) ?></button>
                <?php endforeach ?>
              </div>
            <?php endif ?>
          </div>
          <div class="cards" id="cards">
            <?php foreach ($projects as $p): ?>
              <?php
                $color = preg_match('/^#[0-9a-f]{6}$/i', $p['color']) ? $p['color'] : '#1db954';
                $tags  = array_filter(array_map('trim', explode(',', $p['tags'])));
              ?>
              <article class="card" data-cat="<?= e($p['category']) ?>">
                <div class="thumb" style="background:<?= $color ?>">
                  <?php if ($p['image']): ?>
                    <img src="<?= e($p['image']) ?>" alt="" loading="lazy" />
                  <?php else: ?>
                    <svg viewBox="0 0 120 110" fill="#fff" color="<?= $color ?>" aria-hidden="true"><?= ICONS[$p['icon']] ?? ICONS['shop'] ?></svg>
                  <?php endif ?>
                </div>
                <div class="body">
                  <h3>
                    <?php if ($p['url']): ?>
                      <a href="<?= e($p['url']) ?>" target="_blank" rel="noopener"><?= e($p['title']) ?></a>
                    <?php else: ?>
                      <?= e($p['title']) ?>
                    <?php endif ?>
                  </h3>
                  <p><?= e($p['text']) ?></p>
                  <?php if ($tags): ?>
                    <div class="tags"><?php foreach ($tags as $t): ?><span><?= e($t) ?></span><?php endforeach ?></div>
                  <?php endif ?>
                </div>
              </article>
            <?php endforeach ?>
          </div>
        </section>
      <?php endif ?>

      <?php if ($mostrar('timeline')): ?>
        <section class="band timeline" id="trayectoria">
          <h2><?= e($s['timeline_title']) ?></h2>
          <ol class="steps">
            <?php foreach ($steps as $st): ?>
              <li>
                <time><?= e($st['date']) ?></time>
                <div>
                  <h3><?= e($st['role']) ?></h3>
                  <?php if ($st['place'] !== ''): ?><small><?= e($st['place']) ?></small><?php endif ?>
                  <?php if ($st['text'] !== ''): ?><p><?= e($st['text']) ?></p><?php endif ?>
                </div>
              </li>
            <?php endforeach ?>
          </ol>
        </section>
      <?php endif ?>

      <section class="band contact" id="contacto">
        <div class="contact-text">
          <h2><?= e($s['contact_title']) ?></h2>
          <p><?= e($s['contact_text']) ?></p>
          <?php if ($s['contact_email'] !== ''): ?>
            <p class="mail"><a href="mailto:<?= e($s['contact_email']) ?>"><?= e($s['contact_email']) ?></a></p>
          <?php endif ?>
        </div>
        <form id="form" action="contact.php" method="post" novalidate>
          <label for="nombre">Nombre</label>
          <input id="nombre" name="nombre" required autocomplete="name" maxlength="120" />
          <label for="email">Email</label>
          <input id="email" name="email" type="email" required autocomplete="email" maxlength="200" />
          <?php if ($tipos): ?>
            <label for="tipo">Tipo de proyecto</label>
            <select id="tipo" name="tipo">
              <?php foreach ($tipos as $t): ?><option><?= e($t) ?></option><?php endforeach ?>
            </select>
          <?php endif ?>
          <label for="mensaje">Mensaje</label>
          <textarea id="mensaje" name="mensaje" rows="4" required maxlength="5000"></textarea>
          <!-- Campo trampa para bots: las personas no lo ven -->
          <input class="hp" name="web" tabindex="-1" autocomplete="off" aria-hidden="true" />
          <button class="btn primary" type="submit"><?= e($s['contact_button']) ?></button>
          <p class="status" id="status" role="status"></p>
        </form>
      </section>
    </main>

    <footer class="band foot">
      <p>© <?= date('Y') ?> <?= e($s['footer_text']) ?></p>
      <?php if ($s['footer_note'] !== ''): ?><p class="note"><?= e($s['footer_note']) ?></p><?php endif ?>
    </footer>

    <script src="script.js"></script>
  </body>
</html>

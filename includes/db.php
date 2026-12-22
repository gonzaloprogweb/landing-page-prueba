<?php
/**
 * Conexión a SQLite. La primera vez crea las tablas y carga el contenido
 * original de la landing, así la web se ve igual que la versión estática.
 */

const DB_PATH = __DIR__ . '/../data/landing.sqlite';

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $nueva = !file_exists(DB_PATH);
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($nueva) {
        crear_esquema($pdo);
        cargar_contenido_inicial($pdo);
    }
    return $pdo;
}

function crear_esquema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE settings (
            key   TEXT PRIMARY KEY,
            value TEXT NOT NULL DEFAULT ''
        );
        CREATE TABLE stats (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            label TEXT NOT NULL,
            value TEXT NOT NULL,
            position INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE skills (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            note TEXT NOT NULL DEFAULT '',
            level INTEGER NOT NULL DEFAULT 50 CHECK (level BETWEEN 0 AND 100),
            position INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            category TEXT NOT NULL,
            text TEXT NOT NULL DEFAULT '',
            tags TEXT NOT NULL DEFAULT '',
            color TEXT NOT NULL DEFAULT '#1db954',
            icon TEXT NOT NULL DEFAULT 'shop',
            image TEXT NOT NULL DEFAULT '',
            url TEXT NOT NULL DEFAULT '',
            position INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE steps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            date TEXT NOT NULL,
            role TEXT NOT NULL,
            place TEXT NOT NULL DEFAULT '',
            text TEXT NOT NULL DEFAULT '',
            position INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            type TEXT NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL
        );
    SQL);
}

function cargar_contenido_inicial(PDO $pdo): void
{
    $settings = [
        'site_title'       => 'Portfolio Gonzalo Mosquera',
        'meta_description' => 'Desarrollador front-end: webs rápidas, accesibles y bonitas.',
        'logo_main'        => 'gonzalo',
        'logo_accent'      => '.dev',
        'nav_about'        => 'Sobre mí',
        'nav_skills'       => 'Habilidades',
        'nav_projects'     => 'Proyectos',
        'nav_timeline'     => 'Trayectoria',
        'nav_cta'          => 'Hablemos',
        'hero_tag'         => 'Disponible para proyectos freelance',
        'hero_title'       => 'Gonzalo Mosquera construye webs super rápidas, accesibles y bonitas.',
        'hero_lead'        => 'Desarrollador front-end con 7 años de experiencia convirtiendo diseños en interfaces que cargan en menos de un segundo y funcionan para todo el mundo.',
        'hero_btn_primary' => 'Ver proyectos',
        'hero_btn_ghost'   => 'Contactar',
        'hero_image'       => '',
        'about_title'      => 'Diseño con código, no solo código.',
        'about_p1'         => 'Empecé maquetando plantillas para pequeños comercios y hoy lidero el front-end de productos con miles de usuarios diarios. Me muevo con soltura entre el diseño y la ingeniería: hablo con diseñadores en Figma y con el equipo de back-end en APIs.',
        'about_p2'         => 'Me obsesionan tres cosas: que la web sea rápida, que cualquiera pueda usarla con teclado o lector de pantalla, y que el código lo pueda mantener la persona que venga después.',
        'about_image'      => '',
        'skills_title'     => 'Habilidades',
        'skills_show'      => '1',
        'projects_title'   => 'Proyectos seleccionados',
        'projects_show'    => '1',
        'timeline_title'   => 'Trayectoria',
        'timeline_show'    => '1',
        'contact_title'    => '¿Tienes un proyecto en mente?',
        'contact_text'     => 'Cuéntame qué necesitas y te respondo en menos de 48 horas.',
        'contact_email'    => 'hola@gonzalomosquera.dev',
        'contact_types'    => "Landing page\nWeb corporativa\nTienda online\nAplicación web",
        'contact_button'   => 'Enviar mensaje',
        'contact_thanks'   => 'Gracias, te responderé lo antes posible.',
        'footer_text'      => 'Gonzalo Mosquera · Hecho con HTML, CSS, JavaScript y PHP',
        'footer_note'      => 'Proyectos, cifras, trayectoria y email de ejemplo.',
    ];
    $st = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $st->execute([$k, $v]);
    }

    $insertar = function (string $tabla, array $filas) use ($pdo) {
        foreach ($filas as $i => $fila) {
            $fila['position'] = $i + 1;
            $cols = array_keys($fila);
            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                $tabla,
                implode(', ', $cols),
                implode(', ', array_fill(0, count($cols), '?'))
            );
            $pdo->prepare($sql)->execute(array_values($fila));
        }
    };

    $insertar('stats', [
        ['label' => 'Años de experiencia', 'value' => '7'],
        ['label' => 'Proyectos entregados', 'value' => '48'],
        ['label' => 'Lighthouse medio', 'value' => '98'],
    ]);

    $insertar('skills', [
        ['name' => 'HTML semántico y accesibilidad', 'level' => 95, 'note' => 'WCAG 2.2'],
        ['name' => 'CSS moderno', 'level' => 92, 'note' => 'Grid, container queries'],
        ['name' => 'JavaScript', 'level' => 90, 'note' => 'ES2024, DOM, async'],
        ['name' => 'TypeScript', 'level' => 82, 'note' => 'Tipado estricto'],
        ['name' => 'React y Next.js', 'level' => 85, 'note' => 'SSR, server components'],
        ['name' => 'Rendimiento web', 'level' => 88, 'note' => 'Core Web Vitals'],
        ['name' => 'Node.js y APIs', 'level' => 70, 'note' => 'Express, REST'],
        ['name' => 'Testing', 'level' => 75, 'note' => 'Vitest, Playwright'],
    ]);

    $insertar('projects', [
        ['title' => 'Tienda de cerámica artesanal', 'category' => 'E-commerce', 'text' => 'Catálogo con filtros instantáneos y pago en un solo paso. Conversión +32 % tras el rediseño.', 'tags' => 'Next.js, Stripe, CSS', 'color' => '#1db954', 'icon' => 'shop'],
        ['title' => 'Panel de reservas para clínicas', 'category' => 'Aplicación', 'text' => 'Agenda en tiempo real para 14 centros, usable solo con teclado y lector de pantalla.', 'tags' => 'React, TypeScript, a11y', 'color' => '#ff5a36', 'icon' => 'calendar'],
        ['title' => 'Landing de festival de música', 'category' => 'Landing', 'text' => 'Página de lanzamiento con animaciones ligeras y 100 en Lighthouse en móvil.', 'tags' => 'HTML, CSS, JS', 'color' => '#0b0b10', 'icon' => 'music'],
        ['title' => 'Web de estudio de arquitectura', 'category' => 'Landing', 'text' => 'Portfolio visual con galería deslizable y carga diferida de imágenes.', 'tags' => 'Astro, CSS', 'color' => '#117a37', 'icon' => 'building'],
        ['title' => 'App de finanzas personales', 'category' => 'Aplicación', 'text' => 'Gráficos de gastos, presupuestos mensuales y modo sin conexión.', 'tags' => 'React, PWA, Charts', 'color' => '#18b26b', 'icon' => 'chart'],
        ['title' => 'Marketplace de bicicletas', 'category' => 'E-commerce', 'text' => 'Buscador con mapa, chat entre usuarios y panel de vendedor.', 'tags' => 'Vue, Node.js, API', 'color' => '#c43d1f', 'icon' => 'bike'],
    ]);

    $insertar('steps', [
        ['date' => '2023 – hoy', 'role' => 'Lead front-end', 'place' => 'Estudio de producto digital', 'text' => 'Dirijo un equipo de 4 personas y el sistema de diseño compartido por 6 productos.'],
        ['date' => '2020 – 2023', 'role' => 'Desarrollador front-end sénior', 'place' => 'Startup de salud', 'text' => 'Construí la plataforma de reservas y reduje el tiempo de carga a la mitad.'],
        ['date' => '2018 – 2020', 'role' => 'Desarrollador web', 'place' => 'Agencia creativa', 'text' => 'Más de 30 webs para marcas, de la maqueta a producción.'],
        ['date' => '2017', 'role' => 'Grado en Ingeniería Informática', 'place' => 'Universidad', 'text' => 'Trabajo final sobre accesibilidad en aplicaciones web.'],
    ]);
}

/** Todos los ajustes como array clave => valor. */
function settings(): array
{
    return db()->query('SELECT key, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Filas de una tabla de listas, ordenadas. */
function rows(string $tabla): array
{
    return db()->query("SELECT * FROM $tabla ORDER BY position, id")->fetchAll();
}

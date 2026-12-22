<?php
require_once __DIR__ . '/helpers.php';
/**
 * Qué se puede editar desde el panel.
 *
 * Esto es lo que diferencia este panel de un CMS genérico: solo existen los
 * campos que el diseño de la landing sabe mostrar. Para añadir un campo nuevo
 * hay que añadirlo aquí, en la semilla de db.php y en index.php.
 *
 * Tipos de campo: text, textarea, email, number, color, checkbox, image, select
 */

/** Secciones de textos sueltos (tabla settings). */
const SECTIONS = [
    'general' => [
        'label'  => 'General y menú',
        'fields' => [
            'site_title'       => ['Título de la pestaña del navegador', 'text'],
            'meta_description' => ['Descripción para buscadores', 'textarea'],
            'logo_main'        => ['Logo: texto principal', 'text'],
            'logo_accent'      => ['Logo: texto en color coral', 'text'],
            'nav_about'        => ['Menú: enlace a "Sobre mí"', 'text'],
            'nav_skills'       => ['Menú: enlace a "Habilidades"', 'text'],
            'nav_projects'     => ['Menú: enlace a "Proyectos"', 'text'],
            'nav_timeline'     => ['Menú: enlace a "Trayectoria"', 'text'],
            'nav_cta'          => ['Menú: botón destacado', 'text'],
        ],
    ],
    'hero' => [
        'label'  => 'Portada',
        'fields' => [
            'hero_tag'         => ['Etiqueta superior', 'text'],
            'hero_title'       => ['Titular', 'textarea'],
            'hero_lead'        => ['Entradilla', 'textarea'],
            'hero_btn_primary' => ['Botón principal', 'text'],
            'hero_btn_ghost'   => ['Botón secundario', 'text'],
            'hero_image'       => ['Imagen (opcional: sustituye a la animación del editor de código)', 'image'],
        ],
    ],
    'about' => [
        'label'  => 'Sobre mí',
        'fields' => [
            'about_title' => ['Título', 'text'],
            'about_p1'    => ['Primer párrafo', 'textarea'],
            'about_p2'    => ['Segundo párrafo', 'textarea'],
            'about_image' => ['Foto (opcional)', 'image'],
        ],
    ],
    'blocks' => [
        'label'  => 'Títulos y visibilidad',
        'fields' => [
            'skills_title'   => ['Título de Habilidades', 'text'],
            'skills_show'    => ['Mostrar la sección Habilidades', 'checkbox'],
            'projects_title' => ['Título de Proyectos', 'text'],
            'projects_show'  => ['Mostrar la sección Proyectos', 'checkbox'],
            'timeline_title' => ['Título de Trayectoria', 'text'],
            'timeline_show'  => ['Mostrar la sección Trayectoria', 'checkbox'],
        ],
    ],
    'contact' => [
        'label'  => 'Contacto y pie',
        'fields' => [
            'contact_title'  => ['Título', 'text'],
            'contact_text'   => ['Texto', 'textarea'],
            'contact_email'  => ['Email visible', 'email'],
            'contact_types'  => ['Opciones de "Tipo de proyecto" (una por línea)', 'textarea'],
            'contact_button' => ['Texto del botón', 'text'],
            'contact_thanks' => ['Mensaje tras enviar', 'text'],
            'footer_text'    => ['Texto del pie (tras el ©año)', 'text'],
            'footer_note'    => ['Nota pequeña del pie', 'text'],
        ],
    ],
];

/** Listas con elementos que se pueden añadir, editar, borrar y reordenar. */
const LISTS = [
    'stats' => [
        'label'    => 'Cifras de portada',
        'singular' => 'cifra',
        'title'    => 'label',
        'max'      => 4,
        'fields'   => [
            'value' => ['Valor (ej. 48, +30, 98 %)', 'text', true],
            'label' => ['Etiqueta', 'text', true],
        ],
    ],
    'skills' => [
        'label'    => 'Habilidades',
        'singular' => 'habilidad',
        'title'    => 'name',
        'fields'   => [
            'name'  => ['Nombre', 'text', true],
            'note'  => ['Nota (texto pequeño a la derecha)', 'text', false],
            'level' => ['Nivel (0 a 100)', 'number', true],
        ],
    ],
    'projects' => [
        'label'    => 'Proyectos',
        'singular' => 'proyecto',
        'title'    => 'title',
        'fields'   => [
            'title'    => ['Título', 'text', true],
            'category' => ['Categoría (crea el filtro automáticamente)', 'text', true],
            'text'     => ['Descripción', 'textarea', true],
            'tags'     => ['Etiquetas separadas por comas', 'text', false],
            'url'      => ['Enlace (opcional)', 'url', false],
            'color'    => ['Color de fondo de la miniatura', 'color', true],
            'icon'     => ['Icono (si no hay imagen)', 'select', true, ICON_LABELS],
            'image'    => ['Imagen (opcional, sustituye al icono)', 'image', false],
        ],
    ],
    'steps' => [
        'label'    => 'Trayectoria',
        'singular' => 'etapa',
        'title'    => 'role',
        'fields'   => [
            'date'  => ['Fecha (ej. 2020 – 2023)', 'text', true],
            'role'  => ['Puesto o título', 'text', true],
            'place' => ['Lugar', 'text', false],
            'text'  => ['Descripción', 'textarea', false],
        ],
    ],
];

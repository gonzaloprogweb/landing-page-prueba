{
  const $ = (id) => document.getElementById(id);

  // ---------- Datos ----------
  const skills = [
    { name: 'HTML semántico y accesibilidad', level: 95, note: 'WCAG 2.2' },
    { name: 'CSS moderno', level: 92, note: 'Grid, container queries' },
    { name: 'JavaScript', level: 90, note: 'ES2024, DOM, async' },
    { name: 'TypeScript', level: 82, note: 'Tipado estricto' },
    { name: 'React y Next.js', level: 85, note: 'SSR, server components' },
    { name: 'Rendimiento web', level: 88, note: 'Core Web Vitals' },
    { name: 'Node.js y APIs', level: 70, note: 'Express, REST' },
    { name: 'Testing', level: 75, note: 'Vitest, Playwright' },
  ];

  const projects = [
    { title: 'Tienda de cerámica artesanal', cat: 'E-commerce', text: 'Catálogo con filtros instantáneos y pago en un solo paso. Conversión +32 % tras el rediseño.', tags: ['Next.js', 'Stripe', 'CSS'], color: '#1240e0', icon: 'shop' },
    { title: 'Panel de reservas para clínicas', cat: 'Aplicación', text: 'Agenda en tiempo real para 14 centros, usable solo con teclado y lector de pantalla.', tags: ['React', 'TypeScript', 'a11y'], color: '#ff5a36', icon: 'calendar' },
    { title: 'Landing de festival de música', cat: 'Landing', text: 'Página de lanzamiento con animaciones ligeras y 100 en Lighthouse en móvil.', tags: ['HTML', 'CSS', 'JS'], color: '#0b0b10', icon: 'music' },
    { title: 'Web de estudio de arquitectura', cat: 'Landing', text: 'Portfolio visual con galería deslizable y carga diferida de imágenes.', tags: ['Astro', 'CSS'], color: '#3d63ff', icon: 'building' },
    { title: 'App de finanzas personales', cat: 'Aplicación', text: 'Gráficos de gastos, presupuestos mensuales y modo sin conexión.', tags: ['React', 'PWA', 'Charts'], color: '#18b26b', icon: 'chart' },
    { title: 'Marketplace de bicicletas', cat: 'E-commerce', text: 'Buscador con mapa, chat entre usuarios y panel de vendedor.', tags: ['Vue', 'Node.js', 'API'], color: '#c43d1f', icon: 'bike' },
  ];

  const steps = [
    { date: '2023 – hoy', role: 'Lead front-end', place: 'Estudio de producto digital', text: 'Dirijo un equipo de 4 personas y el sistema de diseño compartido por 6 productos.' },
    { date: '2020 – 2023', role: 'Desarrollador front-end sénior', place: 'Startup de salud', text: 'Construí la plataforma de reservas y reduje el tiempo de carga a la mitad.' },
    { date: '2018 – 2020', role: 'Desarrollador web', place: 'Agencia creativa', text: 'Más de 30 webs para marcas, de la maqueta a producción.' },
    { date: '2017', role: 'Grado en Ingeniería Informática', place: 'Universidad', text: 'Trabajo final sobre accesibilidad en aplicaciones web.' },
  ];

  const icons = {
    shop: '<path d="M20 40h80l-8 50H28z" /><path d="M40 40a20 20 0 0 1 40 0" fill="none" stroke="#fff" stroke-width="7"/>',
    calendar: '<rect x="18" y="26" width="84" height="66" rx="10"/><rect x="18" y="26" width="84" height="18" rx="6" opacity=".6"/><g fill="currentColor"><rect x="32" y="54" width="14" height="12" rx="3"/><rect x="54" y="54" width="14" height="12" rx="3"/><rect x="76" y="54" width="14" height="12" rx="3"/><rect x="32" y="72" width="14" height="12" rx="3"/></g>',
    music: '<path d="M48 30l46-10v52" fill="none" stroke="#fff" stroke-width="7"/><path d="M48 30v54" fill="none" stroke="#fff" stroke-width="7"/><circle cx="38" cy="84" r="12"/><circle cx="84" cy="72" r="12"/>',
    building: '<rect x="24" y="30" width="40" height="64" rx="4"/><rect x="64" y="50" width="32" height="44" rx="4" opacity=".7"/><g fill="currentColor"><rect x="32" y="40" width="9" height="9"/><rect x="47" y="40" width="9" height="9"/><rect x="32" y="56" width="9" height="9"/><rect x="47" y="56" width="9" height="9"/><rect x="32" y="72" width="9" height="9"/><rect x="47" y="72" width="9" height="9"/></g>',
    chart: '<rect x="22" y="60" width="16" height="32" rx="3"/><rect x="46" y="44" width="16" height="48" rx="3"/><rect x="70" y="28" width="16" height="64" rx="3"/><path d="M20 46l26-16 22 10 32-20" fill="none" stroke="#fff" stroke-width="5" opacity=".8"/>',
    bike: '<circle cx="34" cy="72" r="18" fill="none" stroke="#fff" stroke-width="6"/><circle cx="88" cy="72" r="18" fill="none" stroke="#fff" stroke-width="6"/><path d="M34 72l18-30h26l10 30M52 42l14 30h-32" fill="none" stroke="#fff" stroke-width="6" stroke-linejoin="round"/>',
  };

  // ---------- Menú móvil ----------
  const menu = $('menu');
  const links = $('links');
  menu.addEventListener('click', () => {
    const open = links.classList.toggle('open');
    menu.setAttribute('aria-expanded', open);
  });
  links.addEventListener('click', (e) => {
    if (e.target.tagName === 'A') {
      links.classList.remove('open');
      menu.setAttribute('aria-expanded', 'false');
    }
  });

  // ---------- Habilidades ----------
  $('skills').innerHTML = skills.map((s) => `
    <div class="skill">
      <b>${s.name}</b><span>${s.note}</span>
      <div class="track" role="meter" aria-label="${s.name}" aria-valuenow="${s.level}" aria-valuemin="0" aria-valuemax="100"><i data-w="${s.level}"></i></div>
    </div>`).join('');
  requestAnimationFrame(() => requestAnimationFrame(() => {
    document.querySelectorAll('.track i').forEach((i) => { i.style.width = i.dataset.w + '%'; });
  }));

  // ---------- Proyectos con filtro ----------
  const cats = ['Todos', ...new Set(projects.map((p) => p.cat))];
  const filters = $('filters');
  const cards = $('cards');

  const renderCards = (cat) => {
    const list = cat === 'Todos' ? projects : projects.filter((p) => p.cat === cat);
    cards.innerHTML = list.map((p) => `
      <article class="card">
        <div class="thumb" style="background:${p.color}">
          <svg viewBox="0 0 120 110" fill="#fff" color="${p.color}" aria-hidden="true">${icons[p.icon]}</svg>
        </div>
        <div class="body">
          <h3>${p.title}</h3>
          <p>${p.text}</p>
          <div class="tags">${p.tags.map((t) => `<span>${t}</span>`).join('')}</div>
        </div>
      </article>`).join('');
    filters.querySelectorAll('button').forEach((b) => b.setAttribute('aria-selected', b.dataset.cat === cat));
  };

  filters.innerHTML = cats.map((c) => `<button type="button" role="tab" data-cat="${c}">${c}</button>`).join('');
  filters.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (b) renderCards(b.dataset.cat);
  });
  renderCards('Todos');

  // ---------- Trayectoria ----------
  $('steps').innerHTML = steps.map((s) => `
    <li>
      <time>${s.date}</time>
      <div>
        <h3>${s.role}</h3>
        <small>${s.place}</small>
        <p>${s.text}</p>
      </div>
    </li>`).join('');

  // ---------- Editor con código que se escribe solo ----------
  const lines = [
    ['c', '// Hola, soy Gonzalo'],
    ['k', 'const '], ['', 'dev = {\n'],
    ['', '  rol: '], ['s', "'Front-end developer'"], ['', ',\n'],
    ['', '  stack: ['], ['s', "'HTML'"], ['', ', '], ['s', "'CSS'"], ['', ', '], ['s', "'JS'"], ['', '],\n'],
    ['', '  café: '], ['k', 'true'], ['', ',\n'],
    ['', '};\n\n'],
    ['k', 'function '], ['f', 'crearWeb'], ['', '(idea) {\n'],
    ['k', '  return '], ['f', 'diseñar'], ['', '(idea)\n'],
    ['', '    .'], ['f', 'then'], ['', '(programar)\n'],
    ['', '    .'], ['f', 'then'], ['', '(lanzar);\n'],
    ['', '}'],
  ];
  lines[0][1] += '\n';

  const code = $('code');
  const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const total = lines.reduce((n, [, t]) => n + t.length, 0);

  const draw = (count) => {
    let left = count;
    let html = '';
    for (const [cls, text] of lines) {
      if (left <= 0) break;
      const part = esc(text.slice(0, left));
      html += cls ? `<span class="${cls}">${part}</span>` : part;
      left -= text.length;
    }
    code.innerHTML = html + '<span class="cur"></span>';
  };

  if (reduce) {
    draw(total);
  } else {
    let n = 0;
    const tick = () => {
      n += 2;
      draw(n);
      if (n < total) setTimeout(tick, 28);
      else setTimeout(() => { n = 0; tick(); }, 4000);
    };
    tick();
  }

  // ---------- Formulario ----------
  const form = $('form');
  const status = $('status');
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    let ok = true;
    for (const el of form.querySelectorAll('[required]')) {
      const bad = !el.value.trim() || (el.type === 'email' && !/^\S+@\S+\.\S+$/.test(el.value));
      el.classList.toggle('invalid', bad);
      if (bad) ok = false;
    }
    if (!ok) {
      status.className = 'status err';
      status.textContent = 'Revisa los campos marcados.';
      return;
    }
    status.className = 'status';
    status.textContent = `Gracias, ${form.nombre.value.trim()}. Esta es una página de ejemplo: el mensaje no se ha enviado.`;
    form.reset();
  });

  $('year').textContent = new Date().getFullYear();
}

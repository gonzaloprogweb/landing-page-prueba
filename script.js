{
  const $ = (id) => document.getElementById(id);

  // El contenido (habilidades, proyectos, trayectoria...) lo pinta PHP desde
  // la base de datos. Aquí solo queda el comportamiento de la página.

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

  // ---------- Barras de habilidades ----------
  requestAnimationFrame(() => requestAnimationFrame(() => {
    document.querySelectorAll('.track i').forEach((i) => { i.style.width = i.dataset.w + '%'; });
  }));

  // ---------- Filtro de proyectos ----------
  const filters = $('filters');
  if (filters) {
    filters.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      const cat = b.dataset.cat;
      document.querySelectorAll('#cards .card').forEach((card) => {
        card.hidden = cat !== '' && card.dataset.cat !== cat;
      });
      filters.querySelectorAll('button').forEach((x) => x.setAttribute('aria-selected', x === b));
    });
  }

  // ---------- Editor con código que se escribe solo ----------
  const code = $('code');
  if (code) {
    const lines = [
      ['c', '// Hola, soy Gonzalo\n'],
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
  }

  // ---------- Formulario: se guarda en la base de datos ----------
  const form = $('form');
  const status = $('status');
  form.addEventListener('submit', async (e) => {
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

    const button = form.querySelector('button[type=submit]');
    button.disabled = true;
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      status.className = data.ok ? 'status' : 'status err';
      status.textContent = data.message;
      if (data.ok) form.reset();
    } catch {
      status.className = 'status err';
      status.textContent = 'No se pudo enviar. Inténtalo de nuevo en unos minutos.';
    } finally {
      button.disabled = false;
    }
  });
}

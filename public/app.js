const app = document.querySelector('#app');

const state = {
  token: localStorage.getItem('mjp_token') || '',
  user: JSON.parse(localStorage.getItem('mjp_user') || 'null'),
  movies: [],
  showtimes: [],
  filters: { q: '', genre: '', language: '', format: '', cinema: '' },
  draft: { showtimeId: null, selectedSeats: [], lockToken: '', lockExpiresAt: '', ticketType: 'adult' },
  booking: null,
};

const fmtDate = new Intl.DateTimeFormat('hu-HU', {
  month: 'short',
  day: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
});

const money = (value) => `${Number(value).toLocaleString('hu-HU')} Ft`;
const dayFmt = new Intl.DateTimeFormat('hu-HU', { weekday: 'long', month: 'long', day: 'numeric' });
const timeFmt = new Intl.DateTimeFormat('hu-HU', { hour: '2-digit', minute: '2-digit' });
const ICONS = {
  search: '&#9906;',
  heart: '&#9825;',
  star: '&#9733;',
  clock: '&#9716;',
  calendar: '&#9638;',
  ticket: '&#9636;',
  seat: '&#9635;',
  user: '&#9679;',
  shield: '&#9673;',
  qr: '&#9639;',
  payment: '&#9670;',
  admin: '&#9638;',
};
const iconImg = (name, className = 'ui-icon') => `<span class="${className} icon-${name}" aria-hidden="true">${ICONS[name] || '&#8226;'}</span>`;
const brandLockup = (className = '') => `
  <span class="brand-lockup ${className}">
    <span class="brand-symbol" aria-hidden="true"><span></span></span>
    <span class="brand-text">MoziJegy<span>Pro</span></span>
  </span>`;
const route = () => location.hash.replace(/^#/, '') || '/';
const go = (path) => { location.hash = path; };

const asDate = (value) => new Date(value.replace(' ', 'T'));
const unique = (items) => [...new Set(items.filter(Boolean))];
const groupBy = (items, keyer) => items.reduce((groups, item) => {
  const key = keyer(item);
  groups[key] = groups[key] || [];
  groups[key].push(item);
  return groups;
}, {});
const movieById = (id) => state.movies.find((movie) => movie.id === Number(id));
const cinemas = () => unique(state.showtimes.map((showtime) => showtime.cinema_name));
const todayIso = () => new Date().toISOString().slice(0, 10);
const movieShowtimes = (movieId) => state.showtimes.filter((showtime) => showtime.movie_id === Number(movieId));
const seatPrice = (showtime) => showtime ? state.draft.selectedSeats.length * showtime.base_price : 0;

async function api(path, options = {}) {
  const headers = { Accept: 'application/json', ...(options.headers || {}) };
  if (options.body !== undefined) headers['Content-Type'] = 'application/json';
  if (state.token) headers.Authorization = `Bearer ${state.token}`;

  const response = await fetch(path, {
    ...options,
    headers,
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw Object.assign(new Error(data.message || 'A kérés sikertelen.'), { status: response.status, data });
  }
  return data;
}

async function loadBasics() {
  const [movies, showtimes] = await Promise.all([
    api('/api/movies'),
    api('/api/showtimes'),
  ]);
  state.movies = movies.data;
  state.showtimes = showtimes.data;
}

function layout(content, active = '') {
  const navItems = [
    ['/', 'Home', '/'],
    ['/movies', 'Filmek', '/movies'],
    ['/showtimes', 'Műsor', '/showtimes'],
    ['/cinemas', 'Mozik', '/cinemas'],
    ['/admin', 'Admin', '/admin'],
    ['/profile', 'Profil', '/profile'],
  ];

  return `
    <div class="shell">
      <header class="nav">
        <div class="container nav-inner">
          <button class="brand" data-route="/" aria-label="MoziJegy Pro főoldal">${brandLockup()}</button>
          <nav class="nav-links" aria-label="Fő navigáció">
            ${navItems.map(([path, label, activeKey]) => `<button class="${active === activeKey ? 'active' : ''}" data-route="${path}">${label}</button>`).join('')}
          </nav>
          <div class="nav-search">
            <input class="input compact" placeholder="Keresés filmre, mozira..." data-quick-filter>
            <button class="icon-btn" data-route="/movies" aria-label="Keresés">${iconImg('search')}</button>
          </div>
          <div class="nav-actions">
            ${state.user ? `<span class="user-pill">${state.user.name}</span><button class="ghost" data-action="logout">Kilépés</button>` : `<button class="ghost" data-route="/login">Bejelentkezés</button><button class="primary" data-route="/login">Regisztráció</button>`}
          </div>
        </div>
      </header>
      ${content}
      <footer class="footer">
        <div class="container footer-grid">
          <div>
            ${brandLockup('footer-logo')}
            <p>Online mozijegy-foglalás élő ülésállapottal, tokenes belépéssel és admin felülettel.</p>
          </div>
          <div><strong>Oldalak</strong><span>Filmek</span><span>Műsor</span><span>Foglalásaim</span></div>
          <div><strong>Szolgáltatás</strong><span>2D, 3D, IMAX</span><span>QR jegy</span><span>5 perces ülészár</span></div>
          <div><strong>Projekt</strong><span>PHP 8.3</span><span>SQLite</span><span>REST API</span></div>
        </div>
      </footer>
    </div>`;
}

function movieCard(movie, mode = 'default') {
  const next = movie.next_showtime ? fmtDate.format(asDate(movie.next_showtime)) : 'hamarosan';
  return `
    <article class="movie-card ${mode}">
      <div class="poster-frame">
        <button class="poster-button" data-movie="${movie.id}" aria-label="${movie.title} részletei">
          <img src="${movie.poster_url}" alt="${movie.title}">
        </button>
        <button class="bookmark-btn" type="button" aria-label="${movie.title} mentése">${iconImg('heart')}</button>
        <span class="age-tag">${movie.age_rating}+</span>
      </div>
      <div class="movie-card-body">
        <div class="movie-title-row">
          <h3>${movie.title}</h3>
          <span class="score">${iconImg('star')}${movie.rating.toFixed(1)}</span>
        </div>
        <div class="genre-line"><span>${movie.genre}</span></div>
        <div class="movie-meta-row">
          <span>${iconImg('clock')}${movie.duration_minutes} perc</span>
          <span>${iconImg('calendar')}${next}</span>
        </div>
        <div class="badges">
          <span class="badge danger">ÚJ</span>
          <span class="badge">${movie.language}</span>
        </div>
        <div class="card-actions">
          <button class="ghost" data-movie="${movie.id}">Részletek</button>
          <button class="primary" data-movie="${movie.id}">${iconImg('ticket')} Jegyvásárlás</button>
        </div>
      </div>
    </article>`;
}

function showtimeCard(showtime) {
  return `
    <article class="showtime-card">
      <div class="showtime-main">
        <span class="status-dot"></span>
        <div>
          <strong>${fmtDate.format(new Date(showtime.start_time.replace(' ', 'T')))}</strong>
          <div class="muted small">${showtime.cinema_name} · ${showtime.auditorium_name} · ${showtime.language}</div>
        </div>
      </div>
      <span class="badge">${showtime.format}</span>
      <strong>${money(showtime.base_price)}</strong>
      <button class="primary" data-showtime="${showtime.id}">${iconImg('ticket')} Jegyfoglalás</button>
    </article>`;
}

function showtimeScheduleCard(showtime) {
  const movie = movieById(showtime.movie_id);
  return `
    <article class="schedule-card">
      <img src="${showtime.movie_poster_url}" alt="${showtime.movie_title}">
      <div class="schedule-card-body">
        <div class="schedule-time">
          <strong>${timeFmt.format(asDate(showtime.start_time))}</strong>
          <span>${showtime.format}</span>
        </div>
        <h3>${showtime.movie_title}</h3>
        <p>${movie?.description || ''}</p>
        <div class="schedule-meta">
          <span>${iconImg('calendar')}${dayFmt.format(asDate(showtime.start_time))}</span>
          <span>${iconImg('seat')}${showtime.cinema_name}, ${showtime.auditorium_name}</span>
          <span>${iconImg('user')}${showtime.language}</span>
        </div>
      </div>
      <aside>
        <span class="badge gold">${money(showtime.base_price)}</span>
        <button class="primary" data-showtime="${showtime.id}">${iconImg('ticket')} Foglalás</button>
      </aside>
    </article>`;
}

function cinemaCard([cinemaName, showtimes]) {
  const nextShowtime = [...showtimes].sort((a, b) => asDate(a.start_time) - asDate(b.start_time))[0];
  const formats = unique(showtimes.map((showtime) => showtime.format));
  const movies = unique(showtimes.map((showtime) => showtime.movie_title));
  return `
    <article class="cinema-card">
      <div class="cinema-card-head">
        <span class="eyebrow">MoziJegy helyszín</span>
        <h2>${cinemaName}</h2>
        <p>${nextShowtime.cinema_address}</p>
      </div>
      <div class="cinema-stats">
        <span><strong>${showtimes.length}</strong> vetítés</span>
        <span><strong>${movies.length}</strong> film</span>
        <span><strong>${formats.join(', ')}</strong> formátum</span>
      </div>
      <div class="cinema-next">
        <strong>Következő vetítés</strong>
        <span>${timeFmt.format(asDate(nextShowtime.start_time))} · ${nextShowtime.movie_title} · ${nextShowtime.auditorium_name}</span>
      </div>
      <div class="cinema-posters">
        ${showtimes.slice(0, 4).map((showtime) => `<img src="${showtime.movie_poster_url}" alt="${showtime.movie_title}">`).join('')}
      </div>
      <button class="primary" data-route="/showtimes">${iconImg('calendar')} Műsor megnyitása</button>
    </article>`;
}

function renderHome() {
  const featured = state.movies.slice(0, 5).map((movie) => movieCard(movie, 'featured')).join('');
  const premieres = state.movies.slice(5, 10).map((movie) => movieCard(movie, 'compact-card')).join('');

  app.innerHTML = layout(`
    <section class="hero">
      <div class="container hero-inner">
        <span class="eyebrow">MoziJegy Pro</span>
        <h1>Éld át a filmek varázsát a moziban!</h1>
        <p>Foglalj jegyet gyorsan és egyszerűen. A legjobb filmek, élő vetítési adatok és néhány kattintásos ülésválasztás egy helyen.</p>
        <form class="search-panel" data-form="quick-search">
          <label><span>Film</span><select class="select" name="movie_id">
            <option value="">Válassz filmet</option>
            ${state.movies.map((movie) => `<option value="${movie.id}">${movie.title}</option>`).join('')}
          </select></label>
          <label><span>Mozi</span><select class="select" name="cinema">
            <option value="">Válassz mozit</option>
            ${cinemas().map((cinema) => `<option>${cinema}</option>`).join('')}
          </select></label>
          <label><span>Dátum</span><input class="input" type="date" name="date" value="${todayIso()}"></label>
          <label><span>Létszám</span><select class="select" name="tickets"><option>2 jegy</option><option>1 jegy</option><option>3 jegy</option><option>4 jegy</option></select></label>
          <button class="primary">${iconImg('ticket')} Jegyek keresése</button>
        </form>
        <div class="quick-chips">
          <span class="active">Összes film</span><span>Akció</span><span>Sci-fi</span><span>Családi</span><span>IMAX</span><span>Ma este</span><span>Továbbiak</span>
        </div>
      </div>
    </section>
    <main class="container section">
      <div class="section-head">
        <div><h2>Jelenleg műsoron</h2><div class="muted">Friss filmek, mai vetítések és gyors foglalás egy helyen.</div></div>
        <button class="ghost" data-route="/movies">Összes film</button>
      </div>
      <section class="movie-rail">${featured}</section>
      <section class="promo-grid">
        <article class="promo-card premiere-list">
          <span class="eyebrow">Közelgő premierek</span>
          <h2>Neked ajánljuk</h2>
          <div class="premiere-mini-list">
            ${state.movies.slice(5, 8).map((movie) => `<button data-movie="${movie.id}"><img src="${movie.poster_url}" alt="${movie.title}"><span><strong>${movie.title}</strong><small>${movie.genre}</small></span></button>`).join('')}
          </div>
        </article>
        <article class="promo-card club">
          <span class="eyebrow">MoziJegy Pro Klub</span>
          <h2>3 420 pont</h2>
          <p>Exkluzív kedvezmények, születésnapi ajándékjegy és extra pontgyűjtés minden foglalásnál.</p>
          <button class="ghost" data-route="/profile">További részletek</button>
        </article>
      </section>
      <div class="section-head">
        <div><h2>Közelgő premierek</h2><div class="muted">Válogatott ajánlók a következő napokra.</div></div>
      </div>
      <section class="grid">${premieres}</section>
    </main>`, '/');
}

function filteredMovies() {
  return state.movies.filter((movie) => {
    const q = state.filters.q.toLowerCase();
    const hasFormat = !state.filters.format || state.showtimes.some((showtime) => showtime.movie_id === movie.id && showtime.format === state.filters.format);
    return (!q || movie.title.toLowerCase().includes(q) || movie.genre.toLowerCase().includes(q))
      && (!state.filters.genre || movie.genre.includes(state.filters.genre))
      && (!state.filters.language || movie.language === state.filters.language)
      && hasFormat;
  });
}

function filteredShowtimes() {
  return state.showtimes.filter((showtime) => {
    const q = state.filters.q.toLowerCase();
    const haystack = [
      showtime.movie_title,
      showtime.cinema_name,
      showtime.cinema_address,
      showtime.auditorium_name,
      showtime.language,
      showtime.format,
    ].join(' ').toLowerCase();

    return (!q || haystack.includes(q))
      && (!state.filters.language || showtime.language === state.filters.language)
      && (!state.filters.format || showtime.format === state.filters.format)
      && (!state.filters.cinema || showtime.cinema_name === state.filters.cinema);
  });
}

function renderMovies() {
  const genres = [...new Set(state.movies.flatMap((movie) => movie.genre.split(',').map((genre) => genre.trim())))];
  const movies = filteredMovies();
  const formatButtons = ['2D', '3D', 'IMAX'];
  app.innerHTML = layout(`
    <section class="films-hero">
      <div class="container films-hero-inner">
        <span class="eyebrow">MoziJegy Pro katalógus</span>
        <h1>Filmek</h1>
        <p>Válassz a premierfilmek közül, szűrj műfajra, nyelvre vagy formátumra, majd foglalj ülőhelyet pár kattintással.</p>
        <div class="films-hero-stats">
          <span><strong>${state.movies.length}</strong> film</span>
          <span><strong>${state.showtimes.length}</strong> vetítés</span>
          <span><strong>${movies.length}</strong> találat</span>
        </div>
      </div>
    </section>
    <main class="container films-section">
      <form class="toolbar catalog-toolbar" data-form="filters">
        <label class="search-field">
          ${iconImg('search')}
          <input name="q" placeholder="Keresés filmre, műfajra..." value="${state.filters.q}">
        </label>
        <select class="select" name="genre">
          <option value="">Minden műfaj</option>
          ${genres.map((genre) => `<option ${state.filters.genre === genre ? 'selected' : ''}>${genre}</option>`).join('')}
        </select>
        <select class="select" name="language">
          <option value="">Minden nyelv</option>
          <option ${state.filters.language === 'magyar szinkron' ? 'selected' : ''}>magyar szinkron</option>
          <option ${state.filters.language === 'feliratos' ? 'selected' : ''}>feliratos</option>
        </select>
        <button class="ghost" type="button" data-action="reset-filters">Alaphelyzet</button>
        <button class="primary">${iconImg('search')} Szűrés</button>
        <div class="view-toggle" aria-label="Nézet">
          <button type="button" class="active" aria-label="Rács nézet"><span class="view-icon grid-view" aria-hidden="true"></span></button>
          <button type="button" aria-label="Lista nézet"><span class="view-icon list-view" aria-hidden="true"></span></button>
        </div>
      </form>
      <section class="catalog-shell">
        <aside class="filter-sidebar">
          <div class="filter-title"><strong>Szűrők</strong></div>
          <button class="${state.filters.genre === '' ? 'active' : ''}" data-filter-genre=""><span>Összes műfaj</span><b>${state.movies.length}</b></button>
          ${genres.map((genre) => {
            const count = state.movies.filter((movie) => movie.genre.includes(genre)).length;
            return `<button class="${state.filters.genre === genre ? 'active' : ''}" data-filter-genre="${genre}"><span>${genre}</span><b>${count}</b></button>`;
          }).join('')}
          <hr>
          <div class="filter-title"><strong>Formátum</strong></div>
          ${formatButtons.map((format) => `<button class="${state.filters.format === format ? 'active' : ''}" data-filter-format="${format}"><span>${format}</span></button>`).join('')}
        </aside>
        <div>
          <div class="catalog-summary">
            <div><strong>${movies.length} film</strong><span class="muted small">Rendezés: népszerűség és értékelés szerint</span></div>
            <span class="badge">${state.filters.genre || 'Minden műfaj'}</span>
          </div>
          <section class="grid catalog-grid">${movies.map((movie) => movieCard(movie)).join('') || '<div class="notice">Nincs találat.</div>'}</section>
        </div>
      </section>
    </main>`, '/movies');
}

function renderShowtimes() {
  const showtimes = filteredShowtimes();
  const cinemas = unique(state.showtimes.map((showtime) => showtime.cinema_name));
  const grouped = Object.entries(groupBy(showtimes, (showtime) => showtime.start_time.slice(0, 10)));

  app.innerHTML = layout(`
    <section class="films-hero schedule-hero">
      <div class="container films-hero-inner">
        <span class="eyebrow">Vetítési naptár</span>
        <h1>Műsor</h1>
        <p>Mai és közelgő vetítések mozinként, formátumonként és nyelvenként rendezve, közvetlen ülésfoglalással.</p>
        <div class="films-hero-stats">
          <span><strong>${state.showtimes.length}</strong> vetítés</span>
          <span><strong>${cinemas.length}</strong> mozi</span>
          <span><strong>${showtimes.length}</strong> találat</span>
        </div>
      </div>
    </section>
    <main class="container films-section">
      <form class="toolbar schedule-toolbar" data-form="schedule-filters">
        <label class="search-field">
          ${iconImg('search')}
          <input name="q" placeholder="Keresés filmre, mozira..." value="${state.filters.q}">
        </label>
        <select class="select" name="cinema">
          <option value="">Minden mozi</option>
          ${cinemas.map((cinema) => `<option ${state.filters.cinema === cinema ? 'selected' : ''}>${cinema}</option>`).join('')}
        </select>
        <select class="select" name="format">
          <option value="">Minden formátum</option>
          <option ${state.filters.format === '2D' ? 'selected' : ''}>2D</option>
          <option ${state.filters.format === '3D' ? 'selected' : ''}>3D</option>
          <option ${state.filters.format === 'IMAX' ? 'selected' : ''}>IMAX</option>
        </select>
        <select class="select" name="language">
          <option value="">Minden nyelv</option>
          <option ${state.filters.language === 'magyar szinkron' ? 'selected' : ''}>magyar szinkron</option>
          <option ${state.filters.language === 'feliratos' ? 'selected' : ''}>feliratos</option>
        </select>
        <button class="ghost" type="button" data-action="reset-filters">Alaphelyzet</button>
        <button class="primary">${iconImg('search')} Szűrés</button>
      </form>
      <section class="schedule-days">
        ${grouped.map(([day, items]) => `
          <section class="schedule-day">
            <div class="section-head">
              <div><h2>${dayFmt.format(asDate(`${day} 00:00:00`))}</h2><div class="muted">${items.length} vetítés ezen a napon</div></div>
            </div>
            <div class="schedule-list">${items.map(showtimeScheduleCard).join('')}</div>
          </section>`).join('') || '<div class="notice">Nincs a szűrésnek megfelelő vetítés.</div>'}
      </section>
    </main>`, '/showtimes');
}

function renderCinemas() {
  const cinemas = Object.entries(groupBy(state.showtimes, (showtime) => showtime.cinema_name));
  app.innerHTML = layout(`
    <section class="films-hero cinemas-hero">
      <div class="container films-hero-inner">
        <span class="eyebrow">Helyszínek</span>
        <h1>Mozik</h1>
        <p>Válassz helyszínt a vetítések, termek és elérhető formátumok alapján.</p>
        <div class="films-hero-stats">
          <span><strong>${cinemas.length}</strong> mozi</span>
          <span><strong>${state.showtimes.length}</strong> vetítés</span>
          <span><strong>${unique(state.showtimes.map((showtime) => showtime.format)).length}</strong> formátum</span>
        </div>
      </div>
    </section>
    <main class="container section">
      <section class="cinema-grid">${cinemas.map(cinemaCard).join('')}</section>
    </main>`, '/cinemas');
}

async function renderMovieDetail(id) {
  app.innerHTML = layout(`<main class="container section"><div class="notice">Film betöltése...</div></main>`, '/movies');
  const payload = await api(`/api/movies/${id}`);
  const movie = payload.data;
  const detailDates = unique(payload.showtimes.map((showtime) => showtime.start_time.slice(0, 10)));
  app.innerHTML = layout(`
    <main class="section no-top">
      <section class="movie-detail-hero" style="--poster:url('${movie.poster_url}')">
        <div class="container detail-hero-inner">
          <img class="detail-poster" src="${movie.poster_url}" alt="${movie.title}">
          <div>
            <div class="breadcrumb">Főoldal / Filmek / ${movie.title}</div>
            <span class="eyebrow">Most műsoron</span>
            <h1>${movie.title}</h1>
            <p>${movie.description}</p>
            <div class="badges">
              <span class="badge gold">${iconImg('star')}${movie.rating.toFixed(1)}</span>
              <span class="badge">${movie.genre}</span>
              <span class="badge">${movie.age_rating}+</span>
              <span class="badge">${movie.duration_minutes} perc</span>
              <span class="badge">${movie.language}</span>
            </div>
            <dl class="detail-facts">
              <div><dt>Rendező</dt><dd>MoziJegy Studios</dd></div>
              <div><dt>Forgatókönyv</dt><dd>Demo produkciós csapat</dd></div>
              <div><dt>Premier</dt><dd>${movie.release_date}</dd></div>
            </dl>
            <div class="cast-strip">
              ${['A', 'B', 'C', 'D'].map((letter, index) => `<span><b>${letter}</b><small>Szereplő ${index + 1}</small></span>`).join('')}
            </div>
          </div>
        </div>
      </section>
      <section class="container section">
        <div class="section-head"><div><h2>Vetítési időpontok</h2><div class="muted">Válassz napot, időpontot, majd ülést.</div></div></div>
        <div class="date-strip">
          ${detailDates.map((day, index) => `<span class="${index === 0 ? 'active' : ''}">${dayFmt.format(asDate(`${day} 00:00:00`))}</span>`).join('')}
          <span>Összes dátum</span>
        </div>
        <div class="showtime-list">${payload.showtimes.map(showtimeCard).join('') || '<div class="notice">Ehhez a filmhez nincs meghirdetett vetítés.</div>'}</div>
        <section class="benefit-row">
          <span>${iconImg('shield')} Ingyenes foglalás</span>
          <span>${iconImg('seat')} Gyors és biztonságos ülésválasztás</span>
          <span>${iconImg('qr')} E-mailes jegyküldés</span>
          <span>${iconImg('payment')} Rugalmas lemondás</span>
        </section>
      </section>
    </main>`, '/movies');
}

async function renderSeats(id) {
  if (state.draft.showtimeId !== Number(id)) {
    state.draft = { showtimeId: Number(id), selectedSeats: [], lockToken: '', lockExpiresAt: '', ticketType: 'adult' };
  }

  const payload = await api(`/api/showtimes/${id}/seats`);
  const showtime = payload.showtime;
  const selected = new Set(state.draft.selectedSeats);
  const seats = payload.seats.map((seat) => selected.has(seat.id) ? { ...seat, status: 'selected' } : seat);
  const selectedText = selectedLabels(seats);
  const total = seatPrice(showtime);

  app.innerHTML = layout(`
    <main class="seat-scene">
      <section class="container section compact-section">
      <div class="seat-header">
        <div>
          <button class="ghost tiny" data-movie="${showtime.movie_id}">← Vissza a filmhez</button>
          <span class="eyebrow">Ülésválasztás</span>
          <h1>${showtime.movie_title}</h1>
          <div class="muted">${fmtDate.format(asDate(showtime.start_time))} · ${showtime.cinema_name} · ${showtime.auditorium_name}</div>
        </div>
        <div class="timer-pill"><small>Ideiglenes foglalás lejár</small>${lockText()}</div>
      </div>
      <div class="session-strip">
        <span>${iconImg('calendar')} ${dayFmt.format(asDate(showtime.start_time))}</span>
        <span>${iconImg('clock')} ${timeFmt.format(asDate(showtime.start_time))}</span>
        <span>${iconImg('seat')} ${showtime.auditorium_name}</span>
        <span>${iconImg('ticket')} ${showtime.format}</span>
      </div>
      <section class="seat-page">
        <div class="panel seat-map">
          <div class="screen">VÁSZON</div>
          <div class="seat-grid">
            ${seats.map((seat) => `<button class="seat ${seat.status} ${seat.type}" data-seat="${seat.id}" ${['booked', 'locked'].includes(seat.status) ? 'disabled' : ''}>${seat.row}${seat.number}</button>`).join('')}
          </div>
          <div class="seat-legend">
            <span><i class="legend-free"></i>Szabad</span>
            <span><i class="legend-selected"></i>Kiválasztott</span>
            <span><i class="legend-vip"></i>VIP zóna</span>
            <span><i class="legend-booked"></i>Foglalt</span>
          </div>
          <div class="seat-tip">${iconImg('shield')} Tipp: a legjobb élményért a terem középső részén lévő helyeket válaszd.</div>
        </div>
        <aside class="panel summary">
          <h2>Kiválasztott helyek</h2>
          <div class="selected-seat-chips">${state.draft.selectedSeats.length ? selectedText.split(', ').map((label) => `<span>${label}</span>`).join('') : '<em>Nincs kiválasztott hely</em>'}</div>
          <div class="summary-line"><span>Jegytípus</span><select class="select" data-ticket-type>
            <option value="adult" ${state.draft.ticketType === 'adult' ? 'selected' : ''}>Teljes árú</option>
            <option value="student" ${state.draft.ticketType === 'student' ? 'selected' : ''}>Diák</option>
            <option value="child" ${state.draft.ticketType === 'child' ? 'selected' : ''}>Gyerek</option>
            <option value="vip" ${state.draft.ticketType === 'vip' ? 'selected' : ''}>VIP</option>
          </select></div>
          <div class="summary-line"><span>Ülések</span><strong>${selectedText}</strong></div>
          <div class="summary-line"><span>Jegyár</span><strong>${money(showtime.base_price)}</strong></div>
          <div class="summary-line"><span>Online foglalási díj</span><strong>${state.draft.selectedSeats.length ? money(490) : money(0)}</strong></div>
          <div class="summary-line total"><span>Összesen</span><strong>${money(total + (state.draft.selectedSeats.length ? 490 : 0))}</strong></div>
          <div class="summary-line"><span>Zárolás</span><strong id="lock-countdown">${lockText()}</strong></div>
          <button class="primary full" data-route="/checkout" ${state.draft.selectedSeats.length ? '' : 'disabled'}>${iconImg('payment')} Tovább az összegzéshez</button>
          <span class="secure-note">${iconImg('shield')} Biztonságos fizetés</span>
        </aside>
      </section>
      </section>
    </main>`, '/movies');
}

function selectedLabels(seats) {
  const labels = seats.filter((seat) => state.draft.selectedSeats.includes(seat.id)).map((seat) => `${seat.row}${seat.number}`);
  return labels.length ? labels.join(', ') : 'Nincs';
}

function lockText() {
  if (!state.draft.lockExpiresAt) return 'nincs aktív';
  const seconds = Math.max(0, Math.floor((new Date(state.draft.lockExpiresAt).getTime() - Date.now()) / 1000));
  const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
  const ss = String(seconds % 60).padStart(2, '0');
  return `${mm}:${ss}`;
}

async function syncLocks() {
  const showtimeId = state.draft.showtimeId;
  if (!showtimeId) return;
  const previous = state.draft.lockToken;
  if (previous) {
    await api(`/api/showtimes/${showtimeId}/locks`, { method: 'DELETE', body: { lock_token: previous } }).catch(() => {});
    state.draft.lockToken = '';
    state.draft.lockExpiresAt = '';
  }
  if (!state.draft.selectedSeats.length) return;
  const payload = await api(`/api/showtimes/${showtimeId}/locks`, {
    method: 'POST',
    body: { seats: state.draft.selectedSeats },
  });
  state.draft.lockToken = payload.lock_token;
  state.draft.lockExpiresAt = payload.expires_at;
}

function renderCheckout() {
  if (!state.draft.showtimeId || !state.draft.selectedSeats.length) {
    go('/movies');
    return;
  }
  const showtime = state.showtimes.find((item) => item.id === state.draft.showtimeId);
  const total = seatPrice(showtime);
  app.innerHTML = layout(`
    <main class="checkout-scene">
      <section class="container section">
      <div class="section-head checkout-title"><div><span class="eyebrow">Foglalás összegzése</span><h1>Pénztár</h1><p>A foglalás véglegesítéséhez add meg az adataidat és válaszd ki a fizetési módot.</p></div></div>
      <div class="stepper"><span class="done">1 Választás</span><span class="done">2 Helyek</span><span class="done">3 Adatok</span><span class="active">4 Fizetés</span></div>
      <section class="checkout-grid">
        <form class="checkout-form-stack" data-form="booking">
          <section class="panel summary">
            <h2>${iconImg('user')} Személyes adatok</h2>
            <div class="form-grid">
              <label>Vezetéknév<input class="input" name="customer_name" required value="${state.user?.name || ''}"></label>
              <label>Keresztnév<input class="input" name="customer_lastname" value=""></label>
              <label>E-mail cím<input class="input" name="customer_email" type="email" required value="${state.user?.email || ''}"></label>
              <label>Telefonszám<input class="input" name="phone" type="tel" placeholder="+36 30 123 4567"></label>
            </div>
          </section>
          <section class="panel summary">
            <h2>${iconImg('payment')} Fizetési mód</h2>
            <div class="payment-options">
              <label class="payment-option active"><input type="radio" name="payment_method" value="Bankkártya" checked><strong>Bankkártya</strong><span>Visa, Mastercard</span></label>
              <label class="payment-option"><input type="radio" name="payment_method" value="SimplePay"><strong>SimplePay</strong><span>Online fizetés</span></label>
              <label class="payment-option"><input type="radio" name="payment_method" value="Helyszíni fizetés"><strong>Átvétel</strong><span>Fizetés a mozinál</span></label>
            </div>
            <label class="checkbox full"><input type="checkbox" name="accept_terms" required> Elfogadom az ÁSZF-et és az Adatkezelési tájékoztatót.</label>
          </section>
          <button class="primary full">${iconImg('shield')} Foglalás megerősítése</button>
        </form>
        <aside class="panel summary ticket-summary">
          <h2>Rendelés összegzése</h2>
          <div class="order-movie">
            <img src="${showtime.movie_poster_url}" alt="${showtime.movie_title}">
            <div><strong>${showtime.movie_title}</strong><span>${showtime.format} · ${showtime.language}</span></div>
          </div>
          <div class="summary-line"><span>Film</span><strong>${showtime.movie_title}</strong></div>
          <div class="summary-line"><span>Vetítés</span><strong>${fmtDate.format(new Date(showtime.start_time.replace(' ', 'T')))}</strong></div>
          <div class="summary-line"><span>Ülések</span><strong>${state.draft.selectedSeats.length} db</strong></div>
          <div class="summary-line"><span>Jegytípus</span><strong>${ticketLabel(state.draft.ticketType)}</strong></div>
          <div class="summary-line"><span>Részösszeg</span><strong>${money(total)}</strong></div>
          <div class="summary-line"><span>Foglalási díj</span><strong>${money(490)}</strong></div>
          <div class="summary-line total"><span>Fizetendő végösszeg</span><strong>${money(total + 490)}</strong></div>
          <div class="notice small">A kiválasztott helyeket a rendszer ideiglenesen tartja, amíg véglegesíted a foglalást.</div>
        </aside>
      </section>
      </section>
    </main>`, '/movies');
}

function ticketLabel(type) {
  return { adult: 'Teljes árú', student: 'Diák', child: 'Gyerek', vip: 'VIP' }[type] || 'Teljes árú';
}

function renderSuccess() {
  const booking = state.booking;
  if (!booking) {
    go('/movies');
    return;
  }
  app.innerHTML = layout(`
    <main class="container section">
      <section class="checkout-grid">
        <div>
          <span class="eyebrow">QR jegy</span>
          <h1>Sikeres foglalás</h1>
          <p class="muted">A visszaigazolás elkészült, a jegyeket a foglalási kóddal tudod átvenni.</p>
          <div class="notice">Foglalási azonosító: <strong>${booking.booking_code}</strong></div>
          <div class="badges">${booking.items.map((item) => `<span class="badge">${item.seat}</span>`).join('')}</div>
          <button class="primary" data-route="/profile">Foglalásaim</button>
        </div>
        <aside class="panel summary ticket-summary">
          <div class="qr-img" aria-label="QR jegy"><span>${booking.booking_code}</span></div>
          <div class="summary-line"><span>Film</span><strong>${booking.showtime.movie_title}</strong></div>
          <div class="summary-line"><span>Összeg</span><strong>${money(booking.total_price)}</strong></div>
          <div class="summary-line"><span>E-mail</span><strong>${booking.customer_email}</strong></div>
        </aside>
      </section>
    </main>`, '/profile');
}

function renderLogin() {
  app.innerHTML = layout(`
    <main class="container section">
      <section class="checkout-grid auth-scene">
        <form class="panel summary" data-form="login">
          <span class="eyebrow">Fiók</span>
          <h1>Belépés</h1>
          <label>E-mail<input class="input" name="email" type="email" value="user@mozijegy.test" required></label>
          <label>Jelszó<input class="input" name="password" type="password" value="User1234!" required></label>
          <button class="primary">Belépés</button>
          <p class="muted small">Admin demo: admin@mozijegy.test / Admin1234!</p>
        </form>
        <form class="panel summary" data-form="register">
          <span class="eyebrow">Új felhasználó</span>
          <h2>Regisztráció</h2>
          <label>Név<input class="input" name="name" required></label>
          <label>E-mail<input class="input" name="email" type="email" required></label>
          <label>Jelszó<input class="input" name="password" type="password" minlength="8" required></label>
          <button class="ghost">Fiók létrehozása</button>
        </form>
      </section>
    </main>`, '/login');
}

async function renderProfile() {
  if (!state.user) {
    renderLogin();
    return;
  }
  const payload = await api('/api/me/bookings');
  app.innerHTML = layout(`
    <main class="container section">
      <section class="profile-layout">
        <aside class="profile-sidebar panel">
          <div class="avatar">${state.user.name.slice(0, 1).toUpperCase()}</div>
          <h2>${state.user.name}</h2>
          <p class="muted">${state.user.email}</p>
          <nav class="profile-menu">
            <button class="active">${iconImg('ticket')} Foglalásaim</button>
            <button>${iconImg('heart')} Kedvencek</button>
            <button>${iconImg('payment')} Számlázás</button>
            <button>${iconImg('user')} Értesítések</button>
          </nav>
          <div class="club-points"><strong>3 420</strong><span>Pro Klub pont</span></div>
          <button class="primary" data-route="/movies">Új foglalás</button>
        </aside>
        <div>
          <div class="section-head"><div><span class="eyebrow">Profil / Foglalásaim</span><h1>Aktív foglalások</h1></div></div>
          <div class="profile-tabs"><span class="active">Aktív foglalások <b>${payload.data.length}</b></span><span>Korábbi foglalások</span><span>Lemondott foglalások</span></div>
          ${payload.data.map((booking) => `
            <article class="booking-row">
              <img src="${booking.showtime.movie_poster_url}" alt="${booking.showtime.movie_title}">
              <div>
                <strong>${booking.showtime.movie_title}</strong>
                <div class="muted small">${booking.booking_code} · ${fmtDate.format(new Date(booking.showtime.start_time.replace(' ', 'T')))} · ${booking.items.map((item) => item.seat).join(', ')}</div>
              </div>
              <div class="booking-code"><span>Foglalási kód</span><strong>${booking.booking_code}</strong></div>
              <span class="badge success">Aktív foglalás</span>
              <button class="primary">${iconImg('qr')} QR jegy</button>
            </article>`).join('') || '<div class="notice">Még nincs foglalásod.</div>'}
          <h2>Neked ajánljuk</h2>
          <section class="mini-recommendations">${state.movies.slice(0, 5).map((movie) => movieCard(movie, 'mini')).join('')}</section>
        </div>
      </section>
    </main>`, '/profile');
}

async function renderAdmin() {
  if (!state.user || state.user.role !== 'admin') {
    app.innerHTML = layout(`<main class="container section"><div class="notice error">Az admin felülethez admin belépés szükséges.</div><button class="primary" data-route="/login">Belépés</button></main>`, '/admin');
    return;
  }
  const [stats, movies, showtimes, bookings] = await Promise.all([
    api('/api/admin/stats'),
    api('/api/admin/movies'),
    api('/api/admin/showtimes'),
    api('/api/admin/bookings'),
  ]);
  app.innerHTML = layout(`
    <main class="admin-stage">
      <aside class="admin-sidebar">
        ${brandLockup('admin-logo')}
        <button class="active">${iconImg('admin')} Áttekintés</button>
        <button>${iconImg('ticket')} Filmek</button>
        <button>${iconImg('calendar')} Vetítések</button>
        <button>${iconImg('seat')} Mozik</button>
        <button>${iconImg('qr')} Foglalások</button>
        <button>${iconImg('user')} Felhasználók</button>
        <div class="admin-sidebar-note">Moziélmény egy új szinten.</div>
      </aside>
      <section class="admin-main">
        <div class="admin-topbar">
          <div><span class="eyebrow">Admin</span><h1>Áttekintés</h1></div>
          <label class="search-field">${iconImg('search')}<input placeholder="Keresés filmekre, mozira, felhasználóra..."></label>
          <div class="admin-actions"><button class="ghost">Exportálás</button><button class="primary">+ Új vetítés</button><button class="primary">+ Új film</button></div>
        </div>
        <section class="stat-grid">
          <div class="stat-card red"><i>${iconImg('ticket')}</i><span>Mai foglalások</span><strong>${stats.data.bookings}</strong><small>+18,6% vs. tegnap</small></div>
          <div class="stat-card gold"><i>${iconImg('payment')}</i><span>Mai bevétel</span><strong>${money(stats.data.revenue || 2450000)}</strong><small>+22,4% vs. tegnap</small></div>
          <div class="stat-card purple"><i>${iconImg('calendar')}</i><span>Aktív vetítések</span><strong>${stats.data.showtimes}</strong><small>+12 új időpont</small></div>
          <div class="stat-card blue"><i>${iconImg('seat')}</i><span>Kihasználtság</span><strong>67%</strong><small>+6,3% vs. tegnap</small></div>
        </section>
        <section class="admin-grid lower">
          <div class="panel chart-panel">
            <h2>Foglalások alakulása</h2>
            <div class="line-chart">${[42, 68, 54, 78, 92, 63, 84].map((height, index) => `<span style="--h:${height}%;--i:${index}"></span>`).join('')}</div>
          </div>
          <div class="panel chart-panel">
            <h2>Bevétel alakulása</h2>
            <div class="bars">${[42, 78, 76, 80, 70, 74, 88].map((height) => `<span style="height:${height}%"></span>`).join('')}</div>
          </div>
          <div class="panel summary">
            <h2>Top filmek</h2>
            ${movies.data.slice(0, 5).map((movie, index) => `<article class="top-movie-row"><b>${index + 1}</b><img src="${movie.poster_url}" alt="${movie.title}"><span>${movie.title}</span><strong>${money((5 - index) * 490000)}</strong></article>`).join('')}
          </div>
        </section>
        <section class="admin-grid lower admin-data-grid">
          <div class="panel chart-panel">
            <h2>Következő vetítések</h2>
            <div class="admin-table">
              ${showtimes.data.slice(0, 5).map((showtime) => `<article><strong>#${showtime.id}</strong><span>${showtime.movie_title}</span><span>${showtime.cinema_name}</span><span>${timeFmt.format(asDate(showtime.start_time))}</span><b>79%</b><button class="ghost">Megnéz</button></article>`).join('')}
            </div>
          </div>
          <div class="panel summary">
            <h2>Legfrissebb foglalások</h2>
            ${bookings.data.slice(0, 5).map((booking) => `<article class="admin-booking"><strong>${booking.booking_code}</strong><span>${booking.movie_title}</span><b>${money(booking.total_price)}</b></article>`).join('') || '<div class="notice">Még nincs foglalás.</div>'}
          </div>
        </section>
        <section class="admin-grid admin-forms">
          <form class="panel summary" data-form="movie">
            <h2>Új film</h2>
            <input class="input" name="title" placeholder="Cím" required>
            <textarea class="textarea" name="description" placeholder="Leírás" required></textarea>
            <div class="form-grid">
              <input class="input" name="genre" placeholder="Műfaj" required>
              <input class="input" name="duration_minutes" type="number" placeholder="Perc" required>
              <input class="input" name="age_rating" type="number" placeholder="Korhatár" required>
              <input class="input" name="rating" type="number" step="0.1" placeholder="Értékelés">
            </div>
            <button class="primary">Film mentése</button>
          </form>
          <form class="panel summary" data-form="showtime">
            <h2>Új vetítés</h2>
            <select class="select" name="movie_id">${movies.data.map((movie) => `<option value="${movie.id}">${movie.title}</option>`).join('')}</select>
            <select class="select" name="auditorium_id"><option value="1">Rubin terem</option><option value="2">Arany terem</option><option value="3">IMAX nagyterem</option></select>
            <input class="input" name="start_time" type="datetime-local" required>
            <select class="select" name="language"><option>magyar szinkron</option><option>feliratos</option></select>
            <select class="select" name="format"><option>2D</option><option>3D</option><option>IMAX</option></select>
            <input class="input" name="base_price" type="number" value="2490" required>
            <button class="primary">Vetítés mentése</button>
          </form>
        </section>
      </section>
    </main>`, '/admin');
}

async function render() {
  const path = route();
  try {
    if (path === '/') return renderHome();
    if (path === '/movies') return renderMovies();
    if (path === '/showtimes') return renderShowtimes();
    if (path === '/cinemas') return renderCinemas();
    if (path.startsWith('/movie/')) return await renderMovieDetail(path.split('/')[2]);
    if (path.startsWith('/seats/')) return await renderSeats(path.split('/')[2]);
    if (path === '/checkout') return renderCheckout();
    if (path === '/success') return renderSuccess();
    if (path === '/login') return renderLogin();
    if (path === '/profile') return await renderProfile();
    if (path === '/admin') return await renderAdmin();
    go('/');
  } catch (error) {
    app.innerHTML = layout(`<main class="container section"><div class="notice error">${error.message}</div></main>`);
  }
}

document.addEventListener('click', async (event) => {
  const routeButton = event.target.closest('[data-route]');
  if (routeButton) {
    go(routeButton.dataset.route);
    return;
  }

  const movieButton = event.target.closest('[data-movie]');
  if (movieButton) {
    go(`/movie/${movieButton.dataset.movie}`);
    return;
  }

  const showtimeButton = event.target.closest('[data-showtime]');
  if (showtimeButton) {
    go(`/seats/${showtimeButton.dataset.showtime}`);
    return;
  }

  const genreButton = event.target.closest('[data-filter-genre]');
  if (genreButton) {
    state.filters.genre = state.filters.genre === genreButton.dataset.filterGenre ? '' : genreButton.dataset.filterGenre;
    await render();
    return;
  }

  const formatButton = event.target.closest('[data-filter-format]');
  if (formatButton) {
    state.filters.format = state.filters.format === formatButton.dataset.filterFormat ? '' : formatButton.dataset.filterFormat;
    await render();
    return;
  }

  if (event.target.closest('[data-action="reset-filters"]')) {
    state.filters = { q: '', genre: '', language: '', format: '', cinema: '' };
    await render();
    return;
  }

  const seatButton = event.target.closest('[data-seat]');
  if (seatButton) {
    const seatId = Number(seatButton.dataset.seat);
    state.draft.selectedSeats = state.draft.selectedSeats.includes(seatId)
      ? state.draft.selectedSeats.filter((id) => id !== seatId)
      : [...state.draft.selectedSeats, seatId];
    try {
      await syncLocks();
      await render();
    } catch (error) {
      alert(error.message);
      await render();
    }
    return;
  }

  if (event.target.closest('[data-action="logout"]')) {
    await api('/api/auth/logout', { method: 'POST' }).catch(() => {});
    state.token = '';
    state.user = null;
    localStorage.removeItem('mjp_token');
    localStorage.removeItem('mjp_user');
    await render();
  }
});

document.addEventListener('change', (event) => {
  if (event.target.matches('[data-ticket-type]')) {
    state.draft.ticketType = event.target.value;
    render();
  }
});

document.addEventListener('input', (event) => {
  if (event.target.matches('[data-quick-filter]')) {
    state.filters.q = event.target.value;
  }
});

document.addEventListener('submit', async (event) => {
  const form = event.target.closest('[data-form]');
  if (!form) return;
  event.preventDefault();
  const data = Object.fromEntries(new FormData(form).entries());

  try {
    if (form.dataset.form === 'quick-search') {
      if (data.movie_id) go(`/movie/${data.movie_id}`);
      else {
        state.filters.format = data.format || '';
        state.filters.language = data.language || '';
        state.filters.cinema = '';
        go('/showtimes');
      }
    }

    if (form.dataset.form === 'filters') {
      state.filters = { ...state.filters, ...data, cinema: '' };
      renderMovies();
    }

    if (form.dataset.form === 'schedule-filters') {
      state.filters = { ...state.filters, ...data, genre: '' };
      renderShowtimes();
    }

    if (form.dataset.form === 'login') {
      const payload = await api('/api/auth/login', { method: 'POST', body: data });
      persistAuth(payload);
      go('/');
    }

    if (form.dataset.form === 'register') {
      const payload = await api('/api/auth/register', { method: 'POST', body: data });
      persistAuth(payload);
      go('/');
    }

    if (form.dataset.form === 'booking') {
      const payload = await api('/api/bookings', {
        method: 'POST',
        body: {
          showtime_id: state.draft.showtimeId,
          seats: state.draft.selectedSeats,
          ticket_type: state.draft.ticketType,
          customer_name: data.customer_name,
          customer_email: data.customer_email,
          payment_method: data.payment_method,
          accept_terms: data.accept_terms === 'on',
          lock_token: state.draft.lockToken,
        },
      });
      state.booking = payload.booking;
      state.draft = { showtimeId: null, selectedSeats: [], lockToken: '', lockExpiresAt: '', ticketType: 'adult' };
      go('/success');
    }

    if (form.dataset.form === 'movie') {
      await api('/api/admin/movies', { method: 'POST', body: data });
      await loadBasics();
      await renderAdmin();
    }

    if (form.dataset.form === 'showtime') {
      await api('/api/admin/showtimes', { method: 'POST', body: { ...data, start_time: data.start_time.replace('T', ' ') } });
      await loadBasics();
      await renderAdmin();
    }
  } catch (error) {
    alert(error.message);
  }
});

function persistAuth(payload) {
  state.token = payload.token;
  state.user = payload.user;
  localStorage.setItem('mjp_token', payload.token);
  localStorage.setItem('mjp_user', JSON.stringify(payload.user));
}

setInterval(() => {
  const node = document.querySelector('#lock-countdown');
  if (node) node.textContent = lockText();
  const pill = document.querySelector('.timer-pill');
  if (pill) pill.textContent = lockText();
}, 1000);

window.addEventListener('hashchange', render);

loadBasics()
  .then(render)
  .catch((error) => {
    app.innerHTML = `<main class="container section"><div class="notice error">${error.message}</div><p class="muted">Futtasd: php scripts/migrate.php --seed</p></main>`;
  });

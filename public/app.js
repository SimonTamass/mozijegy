const app = document.querySelector('#app');

const state = {
  token: localStorage.getItem('mjp_token') || '',
  user: JSON.parse(localStorage.getItem('mjp_user') || 'null'),
  movies: [],
  showtimes: [],
  filters: { q: '', genre: '', language: '', format: '' },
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
const FILM_ASSET_BASE = '/assets/production/filmek-page';
const filmAsset = (path) => `${FILM_ASSET_BASE}/${path}`;
const uiIcon = (name) => filmAsset(`icons/ui/${name}.svg`);
const iconImg = (src, className = 'ui-icon') => `<img class="${className}" src="${src}" alt="" aria-hidden="true">`;
const route = () => location.hash.replace(/^#/, '') || '/';
const go = (path) => { location.hash = path; };

function genreIconFor(genre) {
  const normalized = genre.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const iconMap = {
    akcio: 'action',
    kaland: 'adventure',
    animacio: 'animation',
    vigjatek: 'comedy',
    drama: 'drama',
    csaladi: 'family',
    horror: 'horror',
    thriller: 'thriller',
    romantikus: 'romance',
    dokumentum: 'documentary',
    'sci-fi': 'scifi',
    scifi: 'scifi',
  };
  return filmAsset(`icons/genre/${iconMap[normalized] || 'action'}.svg`);
}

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
    ['/movies', 'Műsor', '/showtimes'],
    ['/movies', 'Mozik', '/cinemas'],
    ['/admin', 'Akciók', '/admin'],
    ['/profile', 'Profil', '/profile'],
  ];

  return `
    <div class="shell">
      <header class="nav">
        <div class="container nav-inner">
          <button class="brand" data-route="/" aria-label="MoziJegy Pro főoldal">
            <img src="${filmAsset('logos/mozijegy-pro-logo.webp')}" alt="MoziJegy Pro">
          </button>
          <nav class="nav-links" aria-label="Fő navigáció">
            ${navItems.map(([path, label, activeKey]) => `<button class="${active === activeKey ? 'active' : ''}" data-route="${path}">${label}</button>`).join('')}
          </nav>
          <div class="nav-search">
            <input class="input compact" placeholder="Keresés filmre, mozira..." data-quick-filter>
            <button class="icon-btn" data-route="/movies" aria-label="Keresés">${iconImg(uiIcon('search'))}</button>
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
            <img class="footer-logo" src="${filmAsset('logos/mozijegy-pro-logo.webp')}" alt="MoziJegy Pro">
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
  const primaryGenre = movie.genre.split(',')[0].trim();
  return `
    <article class="movie-card ${mode}">
      <div class="poster-frame">
        <button class="poster-button" data-movie="${movie.id}" aria-label="${movie.title} részletei">
          <img src="${movie.poster_url}" alt="${movie.title}">
        </button>
        <button class="bookmark-btn" type="button" aria-label="${movie.title} mentése">${iconImg(uiIcon('bookmark'))}</button>
        <span class="age-tag">${movie.age_rating}+</span>
      </div>
      <div class="movie-card-body">
        <div class="movie-title-row">
          <h3>${movie.title}</h3>
          <span class="score">${iconImg(uiIcon('star'))}${movie.rating.toFixed(1)}</span>
        </div>
        <div class="genre-line">${iconImg(genreIconFor(primaryGenre), 'genre-mini')}<span>${movie.genre}</span></div>
        <div class="movie-meta-row">
          <span>${iconImg(uiIcon('clock'))}${movie.duration_minutes} perc</span>
          <span>${iconImg(uiIcon('ticket'))}${movie.showtime_count ?? 0} vetítés</span>
        </div>
        <div class="badges">
          <span class="badge danger">ÚJ</span>
          <span class="badge">${movie.language}</span>
        </div>
        <div class="card-actions">
          <button class="ghost" data-movie="${movie.id}">Részletek</button>
          <button class="primary" data-movie="${movie.id}">${iconImg(uiIcon('ticket'))} Jegyvásárlás</button>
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
      <button class="primary" data-showtime="${showtime.id}">Jegyfoglalás</button>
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
        <p>Foglalj jegyet gyorsan és egyszerűen. Válassz filmet, vetítést, ülést, majd kapj azonnali foglalási kódot.</p>
        <form class="search-panel" data-form="quick-search">
          <select class="select" name="movie_id">
            <option value="">Válassz filmet</option>
            ${state.movies.map((movie) => `<option value="${movie.id}">${movie.title}</option>`).join('')}
          </select>
          <select class="select" name="format">
            <option value="">Formátum</option>
            <option>2D</option>
            <option>3D</option>
            <option>IMAX</option>
          </select>
          <select class="select" name="language">
            <option value="">Nyelv</option>
            <option>magyar szinkron</option>
            <option>feliratos</option>
          </select>
          <button class="primary">Jegyek keresése</button>
        </form>
        <div class="quick-chips">
          <span>Akció</span><span>Sci-fi</span><span>Családi</span><span>IMAX</span><span>Ma este</span>
        </div>
      </div>
    </section>
    <main class="container section">
      <div class="section-head">
        <div><h2>Jelenleg műsoron</h2><div class="muted">Production-view stílusú filmkártyák a kivágott poszterekkel.</div></div>
        <button class="ghost" data-route="/movies">Összes film</button>
      </div>
      <section class="movie-rail">${featured}</section>
      <section class="promo-grid">
        <article class="promo-card club">
          <span class="eyebrow">MoziJegy Pro Klub</span>
          <h2>3 420 pont</h2>
          <p>Exkluzív kedvezmények, születésnapi ajándékjegy és extra pontgyűjtés minden foglalásnál.</p>
          <button class="ghost" data-route="/profile">További részletek</button>
        </article>
        <article class="promo-card">
          <span class="eyebrow">Közelgő premierek</span>
          <h2>Neked ajánljuk</h2>
          <div class="mini-poster-row">${state.movies.slice(6, 10).map((movie) => `<img src="${movie.poster_url}" alt="${movie.title}">`).join('')}</div>
        </article>
      </section>
      <div class="section-head">
        <div><h2>Közelgő premierek</h2><div class="muted">Kisebb ajánló kártyák, mint a referencia alsó szekcióiban.</div></div>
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
          ${iconImg(uiIcon('search'))}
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
        <button class="ghost" type="button" data-action="reset-filters">${iconImg(uiIcon('reset'))} Alaphelyzet</button>
        <button class="primary">${iconImg(uiIcon('filter'))} Szűrés</button>
        <div class="view-toggle" aria-label="Nézet">
          <button type="button" class="active" aria-label="Rács nézet">${iconImg(uiIcon('grid'))}</button>
          <button type="button" aria-label="Lista nézet">${iconImg(uiIcon('list'))}</button>
        </div>
      </form>
      <section class="catalog-shell">
        <aside class="filter-sidebar">
          <div class="filter-title">${iconImg(uiIcon('filter'))}<strong>Szűrők</strong></div>
          <button class="${state.filters.genre === '' ? 'active' : ''}" data-filter-genre="">${iconImg(uiIcon('plus'))}<span>Összes műfaj</span><b>${state.movies.length}</b></button>
          ${genres.map((genre) => {
            const count = state.movies.filter((movie) => movie.genre.includes(genre)).length;
            return `<button class="${state.filters.genre === genre ? 'active' : ''}" data-filter-genre="${genre}">${iconImg(genreIconFor(genre), 'genre-mini')}<span>${genre}</span><b>${count}</b></button>`;
          }).join('')}
          <hr>
          <div class="filter-title">${iconImg(uiIcon('ticket'))}<strong>Formátum</strong></div>
          ${formatButtons.map((format) => `<button class="${state.filters.format === format ? 'active' : ''}" data-filter-format="${format}">${iconImg(uiIcon('chevron-right'))}<span>${format}</span></button>`).join('')}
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

async function renderMovieDetail(id) {
  app.innerHTML = layout(`<main class="container section"><div class="notice">Film betöltése...</div></main>`, '/movies');
  const payload = await api(`/api/movies/${id}`);
  const movie = payload.data;
  app.innerHTML = layout(`
    <main class="section no-top">
      <section class="movie-detail-hero" style="--poster:url('${movie.poster_url}')">
        <div class="container detail-hero-inner">
          <img class="detail-poster" src="${movie.poster_url}" alt="${movie.title}">
          <div>
            <span class="eyebrow">Most műsoron</span>
            <h1>${movie.title}</h1>
            <p>${movie.description}</p>
            <div class="badges">
              <span class="badge gold">★ ${movie.rating.toFixed(1)}</span>
              <span class="badge">${movie.genre}</span>
              <span class="badge">${movie.age_rating}+</span>
              <span class="badge">${movie.duration_minutes} perc</span>
              <span class="badge">${movie.language}</span>
            </div>
          </div>
        </div>
      </section>
      <section class="container section">
        <div class="section-head"><div><h2>Vetítési időpontok</h2><div class="muted">Válassz időpontot, majd ülést.</div></div></div>
        <div class="showtime-list">${payload.showtimes.map(showtimeCard).join('') || '<div class="notice">Ehhez a filmhez nincs meghirdetett vetítés.</div>'}</div>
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

  app.innerHTML = layout(`
    <main class="container section">
      <div class="section-head">
        <div><span class="eyebrow">Ülésválasztás</span><h1>${showtime.movie_title}</h1><div class="muted">${fmtDate.format(new Date(showtime.start_time.replace(' ', 'T')))} · ${showtime.cinema_name} · ${showtime.auditorium_name}</div></div>
        <div class="timer-pill">${lockText()}</div>
      </div>
      <section class="seat-page">
        <div class="panel seat-map">
          <div class="screen">VÁSZON</div>
          <div class="seat-grid">
            ${seats.map((seat) => `<button class="seat ${seat.status} ${seat.type}" data-seat="${seat.id}" ${['booked', 'locked'].includes(seat.status) ? 'disabled' : ''}>${seat.row}${seat.number}</button>`).join('')}
          </div>
          <div class="badges">
            <span class="badge">szabad</span>
            <span class="badge selected-demo">kiválasztott</span>
            <span class="badge warning">zárolt</span>
            <span class="badge danger">foglalt</span>
          </div>
        </div>
        <aside class="panel summary">
          <h2>Kiválasztott helyek</h2>
          <div class="summary-line"><span>Jegytípus</span><select class="select" data-ticket-type>
            <option value="adult" ${state.draft.ticketType === 'adult' ? 'selected' : ''}>Teljes árú</option>
            <option value="student" ${state.draft.ticketType === 'student' ? 'selected' : ''}>Diák</option>
            <option value="child" ${state.draft.ticketType === 'child' ? 'selected' : ''}>Gyerek</option>
            <option value="vip" ${state.draft.ticketType === 'vip' ? 'selected' : ''}>VIP</option>
          </select></div>
          <div class="summary-line"><span>Ülések</span><strong>${selectedLabels(seats)}</strong></div>
          <div class="summary-line"><span>Ár</span><strong>${money(state.draft.selectedSeats.length * showtime.base_price)}</strong></div>
          <div class="summary-line"><span>Zárolás</span><strong id="lock-countdown">${lockText()}</strong></div>
          <button class="primary full" data-route="/checkout" ${state.draft.selectedSeats.length ? '' : 'disabled'}>Tovább a pénztárhoz</button>
        </aside>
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
  app.innerHTML = layout(`
    <main class="container section checkout-scene">
      <div class="section-head"><div><span class="eyebrow">Foglalás összegzése</span><h1>Pénztár</h1></div></div>
      <div class="stepper"><span class="done">1 Film</span><span class="done">2 Ülés</span><span class="active">3 Fizetés</span></div>
      <section class="checkout-grid">
        <form class="panel summary" data-form="booking">
          <h2>Személyes adatok</h2>
          <div class="form-grid">
            <label>Név<input class="input" name="customer_name" required value="${state.user?.name || ''}"></label>
            <label>E-mail<input class="input" name="customer_email" type="email" required value="${state.user?.email || ''}"></label>
            <label class="full">Fizetési mód<select class="select" name="payment_method"><option>Helyszíni fizetés</option><option>Bankkártya placeholder</option></select></label>
            <label class="checkbox full"><input type="checkbox" name="accept_terms" required> Elfogadom a foglalási feltételeket</label>
          </div>
          <button class="primary">Foglalás megerősítése</button>
        </form>
        <aside class="panel summary ticket-summary">
          <h2>Rendelés összegzése</h2>
          <div class="summary-line"><span>Film</span><strong>${showtime.movie_title}</strong></div>
          <div class="summary-line"><span>Vetítés</span><strong>${fmtDate.format(new Date(showtime.start_time.replace(' ', 'T')))}</strong></div>
          <div class="summary-line"><span>Ülések</span><strong>${state.draft.selectedSeats.length} db</strong></div>
          <div class="summary-line"><span>Jegytípus</span><strong>${ticketLabel(state.draft.ticketType)}</strong></div>
          <div class="summary-line total"><span>Végösszeg</span><strong>${money(state.draft.selectedSeats.length * showtime.base_price)}</strong></div>
          <div class="notice small">A kiválasztott helyeket a rendszer ideiglenesen tartja, amíg véglegesíted a foglalást.</div>
        </aside>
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
          <img src="${booking.qr_placeholder_url}" alt="QR jegy" class="qr-img">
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
          <div class="club-points"><strong>3 420</strong><span>Pro Klub pont</span></div>
          <button class="primary" data-route="/movies">Új foglalás</button>
        </aside>
        <div>
          <div class="section-head"><div><span class="eyebrow">Profil / Foglalásaim</span><h1>Aktív foglalások</h1></div></div>
          ${payload.data.map((booking) => `
            <article class="booking-row">
              <img src="${booking.showtime.movie_poster_url}" alt="${booking.showtime.movie_title}">
              <div>
                <strong>${booking.showtime.movie_title}</strong>
                <div class="muted small">${booking.booking_code} · ${fmtDate.format(new Date(booking.showtime.start_time.replace(' ', 'T')))} · ${booking.items.map((item) => item.seat).join(', ')}</div>
              </div>
              <span class="badge success">Aktív foglalás</span>
              <strong>${money(booking.total_price)}</strong>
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
        <img src="${filmAsset('logos/mozijegy-pro-logo.webp')}" alt="MoziJegy Pro">
        <button class="active">Dashboard</button>
        <button>Filmek</button>
        <button>Vetítések</button>
        <button>Foglalások</button>
        <button>Statisztikák</button>
      </aside>
      <section class="admin-main">
        <div class="section-head"><div><span class="eyebrow">Admin</span><h1>Dashboard</h1></div><button class="ghost" data-route="/movies">Publikus oldal</button></div>
        <section class="stat-grid">
          <div class="stat-card red"><span>Foglalások</span><strong>${stats.data.bookings}</strong></div>
          <div class="stat-card gold"><span>Bevétel</span><strong>${money(stats.data.revenue)}</strong></div>
          <div class="stat-card purple"><span>Filmek</span><strong>${stats.data.movies}</strong></div>
          <div class="stat-card blue"><span>Vetítések</span><strong>${stats.data.showtimes}</strong></div>
        </section>
        <section class="admin-grid">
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
        <section class="admin-grid lower">
          <div class="panel chart-panel">
            <h2>Bevétel alakulása</h2>
            <div class="bars">${[42, 68, 54, 78, 92, 63, 84].map((height) => `<span style="height:${height}%"></span>`).join('')}</div>
          </div>
          <div class="panel summary">
            <h2>Legutóbbi foglalások</h2>
            ${bookings.data.slice(0, 6).map((booking) => `<article class="admin-booking"><strong>${booking.booking_code}</strong><span>${booking.movie_title}</span><b>${money(booking.total_price)}</b></article>`).join('') || '<div class="notice">Még nincs foglalás.</div>'}
          </div>
        </section>
        <section class="section compact-section">
          <h2>Vetítések</h2>
          <div class="showtime-list">${showtimes.data.slice(0, 8).map(showtimeCard).join('')}</div>
        </section>
      </section>
    </main>`, '/admin');
}

async function render() {
  const path = route();
  try {
    if (path === '/') return renderHome();
    if (path === '/movies') return renderMovies();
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
    renderMovies();
    return;
  }

  const formatButton = event.target.closest('[data-filter-format]');
  if (formatButton) {
    state.filters.format = state.filters.format === formatButton.dataset.filterFormat ? '' : formatButton.dataset.filterFormat;
    renderMovies();
    return;
  }

  if (event.target.closest('[data-action="reset-filters"]')) {
    state.filters = { q: '', genre: '', language: '', format: '' };
    renderMovies();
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
        go('/movies');
      }
    }

    if (form.dataset.form === 'filters') {
      state.filters = { ...state.filters, ...data };
      renderMovies();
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

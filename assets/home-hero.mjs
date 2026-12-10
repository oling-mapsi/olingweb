// Round-robin without repeating a topic before the complete editorial cycle ends.
export function heroSlides(items) {
  const groups = items.filter(item => item && typeof item.image === 'string').map(item => ({
    ...item, topics: Array.isArray(item.topics) && item.topics.length ? item.topics : [{title: item.text1 || item.designation || '', text: item.text2 || item.intro || ''}]
  }));
  const slides = [];
  const rounds = Math.max(0, ...groups.map(item => item.topics.length));
  for (let round = 0; round < rounds; round++) {
    for (const item of groups) {
      if (item.topics[round]) slides.push({...item, topic: item.topics[round]});
    }
  }
  return slides;
}

export function initHomeHero(root) {
  const region = root.querySelector('[data-home-hero-region]');
  const rotator = region?.querySelector('[data-home-hero-rotator]');
  if (!rotator || region.dataset.initialized) return;
  let data;
  try { data = JSON.parse(rotator.dataset.homeHeroMetiers || '[]'); } catch { return; }
  if (!Array.isArray(data)) return;
  const slides = heroSlides(data);
  const image = region.querySelector('[data-home-hero-image]');
  const controls = region.querySelector('[data-home-hero-controls]');
  if (!image || !controls || slides.length < 2) return;
  region.dataset.initialized = 'true';
  controls.hidden = false;
  const pause = controls.querySelector('[data-home-hero-pause]');
  const status = region.querySelector('[data-home-hero-status]');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let index = 0, paused = motion.matches, hovered = false, focused = false, busy = false, timer;
  const schedule = () => {
    clearTimeout(timer);
    if (!paused && !hovered && !focused && !root.hidden && !busy) timer = setTimeout(() => move(1, false), 7000);
  };
  const syncPause = () => {
    const label = paused ? pause.dataset.playLabel : pause.dataset.pauseLabel;
    pause.setAttribute('aria-label', label);
    pause.setAttribute('title', label);
    pause.setAttribute('aria-pressed', String(paused));
    pause.querySelector('path').setAttribute('d', paused ? 'M8 5v14l11-7z' : 'M6 5h4v14H6zM14 5h4v14h-4z');
    schedule();
  };
  const apply = (slide, manual) => {
    // All elements change together only once the associated image is ready.
    image.src = slide.image;
    image.alt = slide.designation || '';
    region.querySelector('[data-home-hero-text1]').textContent = slide.text1 || slide.designation || '';
    region.querySelector('[data-home-hero-text2]').textContent = slide.text2 || '';
    region.querySelector('[data-home-hero-topic-title]').textContent = slide.topic.title || '';
    region.querySelector('[data-home-hero-topic-text]').textContent = slide.topic.text || '';
    if (manual) status.textContent = `${slide.designation} : ${slide.topic.title}. ${slide.topic.text}`;
  };
  const move = (direction, manual = true) => {
    if (busy) return;
    clearTimeout(timer);
    if (manual) { paused = true; syncPause(); }
    const next = (index + direction + slides.length) % slides.length;
    const slide = slides[next];
    busy = true;
    const preload = new Image();
    let settled = false;
    const finish = (loaded) => {
      if (settled) return;
      settled = true;
      clearTimeout(timeout);
      preload.onload = preload.onerror = null;
      busy = false;
      // A broken image never leaves a new subject paired with the previous sector.
      index = next;
      if (loaded) apply(slide, manual);
      schedule();
    };
    const timeout = setTimeout(() => finish(false), 5000);
    preload.onload = () => finish(true);
    preload.onerror = () => finish(false);
    preload.src = slide.image;
  };
  controls.querySelector('[data-home-hero-prev]').addEventListener('click', () => move(-1));
  controls.querySelector('[data-home-hero-next]').addEventListener('click', () => move(1));
  pause.addEventListener('click', () => { paused = !paused; syncPause(); });
  region.addEventListener('mouseenter', () => { hovered = true; schedule(); });
  region.addEventListener('mouseleave', () => { hovered = false; schedule(); });
  region.addEventListener('focusin', () => { focused = true; schedule(); });
  region.addEventListener('focusout', event => { focused = region.contains(event.relatedTarget); schedule(); });
  region.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault(); move(event.key === 'ArrowLeft' ? -1 : 1);
    }
  });
  root.addEventListener('visibilitychange', schedule);
  motion.addEventListener('change', () => { if (motion.matches) { paused = true; syncPause(); } });
  syncPause();
}

export function initHeroTopicEditor(root) {
  const collection = root.querySelector('[data-hero-topic-collection]');
  const add = root.querySelector('[data-hero-topic-add]');
  if (!collection || !add || collection.dataset.initialized) return;
  collection.dataset.initialized = 'true';
  let index = Number(collection.dataset.index || 0);
  add.addEventListener('click', () => {
    const template = document.createElement('template');
    template.innerHTML = collection.dataset.prototype.replace(/__name__/g, String(index++));
    collection.append(template.content);
    collection.lastElementChild.querySelector('input')?.focus();
  });
  collection.addEventListener('click', event => {
    const button = event.target.closest('[data-hero-topic-remove]');
    if (button) { button.closest('[data-hero-topic-row]').remove(); add.focus(); }
  });
}

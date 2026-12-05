const KEY = 'donoraArticles';
const FALLBACK = '../../images/article-image.jpg';

function load() {
  try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; }
}

function el(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text) node.textContent = text;
  return node;
}

function card(a) {
  const box = el('div', 'article-card');
  const pic = el('div', 'article-image');
  const img = el('img');
  img.src = a.image || FALLBACK;
  img.alt = a.title;
  pic.append(img);
  const content = el('div', 'article-content');
  const info = el('div', 'article-info');
  info.append(el('span', 'article-date', a.date), el('span', 'article-author', a.author));
  const link = el('a', 'read-btn', 'Read Article');
  link.href = 'article-details.html?id=' + a.id;
  const remove = el('button', 'read-more', 'Delete');
  remove.type = 'button';
  remove.onclick = () => {
    if (!confirm('Delete this article?')) return;
    localStorage.setItem(KEY, JSON.stringify(load().filter(x => x.id !== a.id)));
    box.remove();
  };
  content.append(el('h2', '', a.title), info,
    el('p', 'article-description', a.body.slice(0, 150) + (a.body.length > 150 ? '...' : '')), link, ' ', remove);
  box.append(pic, content);
  return box;
}

const list = document.getElementById('article-list');
if (list) {
  const form = document.getElementById('article-form');
  document.getElementById('add-btn').onclick = () => { form.hidden = !form.hidden; };
  load().forEach(a => list.prepend(card(a)));

  form.onsubmit = async event => {
    event.preventDefault();
    const data = new FormData(form);
    const file = data.get('image');
    if (file.size > 1024 * 1024) return alert('Image is larger than 1 MB.');
    const image = file.size ? await new Promise(done => {
      const reader = new FileReader();
      reader.onload = () => done(reader.result);
      reader.readAsDataURL(file);
    }) : '';
    const article = {
      id: String(Date.now()),
      title: data.get('title').trim(),
      author: data.get('author').trim(),
      body: data.get('body').trim(),
      date: new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }),
      image
    };
    if (!article.title || !article.author || !article.body) return alert('Please fill in all fields.');
    try { localStorage.setItem(KEY, JSON.stringify([...load(), article])); }
    catch { return alert('Could not save. Try a smaller image.'); }
    list.prepend(card(article));
    form.reset();
    form.hidden = true;
  };
}

const id = new URLSearchParams(location.search).get('id');
const details = document.querySelector('.article-details .article-container');
if (id && details) {
  const a = load().find(x => x.id === id);
  const back = details.querySelector('.back-btn');
  details.replaceChildren(back);
  if (!a) details.append(el('h1', '', 'Article not found'));
  else {
    document.title = a.title + ' | Donora';
    const img = el('img', 'article-main-image');
    img.src = a.image || FALLBACK;
    img.alt = a.title;
    const body = el('div', 'article-body');
    const text = el('p', '', a.body);
    text.style.whiteSpace = 'pre-line';
    body.append(el('h2', '', a.title), el('p', '', a.author + ' - ' + a.date), text);
    details.append(img, body);
  }
}

/* ============================================================
   PÁGINA SOLUÇÕES
   Todo o texto vem de dados.js (TEXTOS.solucoes). Este arquivo só monta a
   página, no mesmo formato das outras abas: cabeçalho + coluna de leitura.
   Partes interativas: exemplo "reagir ou responder" e simulador de cenários.
   ============================================================ */
(() => {
'use strict';
const D = window.DADOS || {};
const S = (D.TEXTOS || {}).solucoes;
const box = document.getElementById('sol-conteudo');
if (!S || !box) return;

const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const num = i => String(i + 1).padStart(2, '0');
const cada = (arr, fn) => (arr || []).map(fn).join('');
const intro = d => `<h2>${esc(d.titulo)}</h2>${d.texto ? `<p>${esc(d.texto)}</p>` : ''}`;

/* ---------- 1. Educação digital ---------- */
function educacao(d) {
  const ex = d.exemplos || [];
  return intro(d) + `
    <ul class="sol-topicos">${cada(d.cards, c => `
      <li><strong>${esc(c.titulo)}</strong><ul>${cada(c.itens, t => `<li>${esc(t)}</li>`)}</ul></li>`)}</ul>
    <h3>${esc(d.exemplosTitulo)}</h3>
    ${d.exemplosTexto ? `<p>${esc(d.exemplosTexto)}</p>` : ''}
    <div class="sol-exemplo" id="exemplo">
      ${ex.length > 1 ? `<div class="filtros" role="group" aria-label="Escolher situação" id="ex-sit">${cada(ex, (x, i) => `<button type="button" class="chip" data-i="${i}" aria-pressed="${i === 0}">${esc(x.titulo)}</button>`)}</div>` : ''}
      <p class="sol-situacao" id="ex-situacao"></p>
      <div class="filtros" role="group" aria-label="Escolher a reação">
        <button type="button" class="chip" data-k="impulsiva" aria-pressed="false">Reagir sem pensar</button>
        <button type="button" class="chip" data-k="construtiva" aria-pressed="false">Responder com calma</button>
      </div>
      <div class="sol-resp" id="ex-resposta" aria-live="polite"></div>
    </div>`;
}
function ligarEducacao(d) {
  const ex = (d && d.exemplos) || [];
  const el = $('#exemplo');
  if (!ex.length || !el) return;
  let atual = 0;
  const resp = $('#ex-resposta', el);
  const mostrar = k => {
    $$('[data-k]', el).forEach(b => b.setAttribute('aria-pressed', b.dataset.k === k));
    if (!k) { resp.className = 'sol-resp'; resp.innerHTML = '<p class="peq">Escolha uma das duas atitudes para ver o que tende a acontecer.</p>'; return; }
    const o = ex[atual][k];
    resp.className = 'sol-resp ' + (k === 'impulsiva' ? 'imp' : 'con');
    resp.innerHTML = `<p><strong>${esc(o.fala)}</strong></p><p>${esc(o.efeito)}</p>`;
  };
  const situacao = () => { $('#ex-situacao', el).textContent = ex[atual].situacao; mostrar(null); };
  $$('#ex-sit .chip', el).forEach(b => b.addEventListener('click', () => {
    atual = Number(b.dataset.i);
    $$('#ex-sit .chip', el).forEach(x => x.setAttribute('aria-pressed', x === b));
    situacao();
  }));
  $$('[data-k]', el).forEach(b => b.addEventListener('click', () => mostrar(b.dataset.k)));
  situacao();
}

/* ---------- 2. Etapas (lista que abre e fecha) ---------- */
function etapas(d) {
  return intro(d) + `
    <ol class="caminhos sol-lista">${cada(d.lista, (e, i) => `
      <li><span class="n">${num(i)}</span>
        <details${i === 0 ? ' open' : ''}>
          <summary>${esc(e.titulo)}</summary>
          <p>${esc(e.explicacao)}</p>
          ${(e.guia || []).length ? `<ul class="sol-guia">${cada(e.guia, q => `<li>${esc(q)}</li>`)}</ul>` : ''}
          ${e.exemplo ? `<p><span class="rot">Exemplo prático</span>${esc(e.exemplo)}</p>` : ''}
          ${e.pergunta ? `<p><span class="rot">Para refletir</span>${esc(e.pergunta)}</p>` : ''}
          ${e.acao ? `<p><span class="rot">Aplique na vida real</span>${esc(e.acao)}</p>` : ''}
        </details>
      </li>`)}</ol>
    ${d.aviso ? `<p class="sol-nota"><strong>${esc(d.avisoTitulo || 'Atenção')}:</strong> ${esc(d.aviso)}</p>` : ''}`;
}

/* ---------- 3. Métodos ---------- */
function metodos(d) {
  return intro(d) + `
    <ol class="caminhos sol-lista">${cada(d.lista, (m, i) => `
      <li><span class="n">${num(i)}</span><div><strong>${esc(m.titulo)}</strong>
        <span class="t">${esc(m.texto)}</span>
        ${m.quando ? `<span class="t"><b>Quando usar:</b> ${esc(m.quando)}</span>` : ''}</div></li>`)}</ol>
    ${d.nota ? `<p class="sol-nota">${esc(d.nota)}</p>` : ''}`;
}

/* ---------- 4. Simulador ---------- */
const CENARIOS = (S.simulador || {}).cenarios || [];
const ROT = { constroi: 'Tende a construir', seguranca: 'Prioriza a segurança', adia: 'Adia, mas não resolve', agrava: 'Tende a agravar', risco: 'Aumenta o risco' };
function simulador(d) {
  return intro(d) + cada(CENARIOS, (c, i) => `
    <details class="sol-cen"${i === 0 ? ' open' : ''}>
      <summary>Cenário ${esc(c.id)} · ${esc(c.titulo)}</summary>
      <p>${esc(c.situacao)}</p>
      ${c.alerta ? `<p class="sol-nota">${esc(c.alerta)}</p>` : ''}
      <span class="rot" style="margin-top:14px">O que você faria?</span>
      <ul class="sol-opcoes">${cada(c.opcoes, (o, k) => `<li><button type="button" data-c="${i}" data-k="${k}" aria-pressed="false">${esc(o.texto)}</button></li>`)}</ul>
      <div class="sol-ret" aria-live="polite"></div>
    </details>`);
}
function ligarSimulador() {
  box.addEventListener('click', ev => {
    const b = ev.target.closest('.sol-opcoes button');
    if (!b) return;
    const c = CENARIOS[Number(b.dataset.c)], o = c.opcoes[Number(b.dataset.k)];
    const det = b.closest('details');
    $$('.sol-opcoes button', det).forEach(x => x.setAttribute('aria-pressed', x === b));
    const r = $('.sol-ret', det);
    r.className = 'sol-ret t-' + o.tendencia;
    r.innerHTML = `<p><strong>${esc(ROT[o.tendencia] || '')}</strong></p><p>${esc(o.feedback)}</p>${c.aprendizado ? `<p><b>Para levar:</b> ${esc(c.aprendizado)}</p>` : ''}`;
  });
}

/* ---------- 5. Caso ---------- */
function caso(d) {
  return intro(d) + `
    <ol class="caminhos sol-lista">${cada(d.pontos, (p, i) => `
      <li><span class="n">${num(i)}</span><div><strong>${esc(p.titulo)}</strong>${p.texto ? `<span class="t">${esc(p.texto)}</span>` : ''}</div></li>`)}</ol>
    ${d.reflexao ? `<blockquote class="sol-frase"><p>${esc(d.reflexao)}</p></blockquote>` : ''}
    <p class="sol-nota">${esc(d.aviso)}${d.fonte ? `<br><span class="peq"><b>Fonte:</b> ${esc(d.fonte)}</span>` : ''}</p>`;
}

/* ---------- 6. Mundo ---------- */
function mundo(d) {
  const nomes = {};
  (D.ACERVO || []).forEach(a => { nomes[a.id] = a.titulo; });
  return intro(d) + `
    ${(d.estrategias || []).length ? `<h3>${esc(d.estrategiasTitulo)}</h3><p>${d.estrategias.map(t => esc(t)).join(' · ')}</p>` : ''}
    ${d.exemplosTitulo ? `<h3>${esc(d.exemplosTitulo)}</h3>` : ''}
    <ol class="caminhos sol-lista">${cada(S.caminhos, (c, i) => {
      const ids = (c.acervo || []).filter(id => nomes[id]);
      return `<li><span class="n">${num(i)}</span><div><strong>${esc(c.titulo)}</strong><span class="t">${esc(c.texto)}</span>
        ${ids.length ? `<span class="t sol-links"><span class="rot">Veja também</span>${ids.map(id => `<a class="chip" href="conteudo.html?id=${esc(id)}">${esc(nomes[id])} →</a>`).join(' ')}</span>` : ''}</div></li>`;
    })}</ol>
    ${d.limites ? `<p class="sol-nota"><strong>${esc(d.limitesTitulo)}:</strong> ${esc(d.limites)}</p>` : ''}`;
}

/* ---------- 7. Cultura de paz ---------- */
function paz(d) {
  return intro(d) + `
    <ol class="caminhos sol-lista">${cada(d.pilares, (p, i) => `
      <li><span class="n">${num(i)}</span><div><strong>${esc(p.titulo)}</strong><span class="t">${esc(p.texto)}</span></div></li>`)}</ol>
    ${d.frase ? `<blockquote class="sol-frase"><p>${esc(d.frase)}</p></blockquote>` : ''}`;
}

/* ---------- montagem ---------- */
const ORDEM = [['educacao', educacao], ['etapas', etapas], ['metodos', metodos], ['simulador', simulador], ['mundo', mundo], ['paz', paz]];
box.classList.add('solucoes-layout');
const disponiveis = ORDEM.filter(([k]) => S[k]);
const indice = `<nav class="sol-indice" aria-label="Nesta página">${disponiveis.map(([k], i) => `<a href="#${k}"><span>${num(i)}</span>${esc(S[k].menu || S[k].titulo)}</a>`).join('')}</nav>`;
box.innerHTML = indice + disponiveis.map(([k, fn], i) =>
  `<section class="sol-bloco sol-${k}" id="${k}">
    <div class="sol-bloco-cab"><span class="sol-bloco-num">${num(i)}</span><span class="rot-sec">${esc(S[k].rotulo || S[k].menu || '')}</span></div>
    <div class="sol-bloco-conteudo">${fn(S[k])}</div>
  </section>`).join('');
ligarEducacao(S.educacao);
ligarSimulador();

// link com #seção (ex.: solucoes.html#simulador): rola até ela depois de montar
if (location.hash) {
  const alvo = document.getElementById(decodeURIComponent(location.hash.slice(1)));
  if (alvo) alvo.scrollIntoView();
}
})();

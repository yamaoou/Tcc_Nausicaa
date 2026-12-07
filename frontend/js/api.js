/* ============================================================
   LIGAÇÃO ENTRE O SITE E O BACK-END

   1) Pede ao back-end (api/dados.php) o conteúdo que está no banco de dados
      e troca, em memória, os dados do js/dados.js por ele.
   2) Só depois inicia o site (script.js e, na aba Soluções, solucoes.js).
   3) Se o PHP/MySQL não responderem (ou o site for aberto direto do arquivo),
      o site funciona normalmente com o js/dados.js.
   4) Quando o quiz termina, guarda o resultado de quem estiver logado.

   ÚNICA configuração: BACKEND = caminho da pasta backend/ a partir das páginas.
  Publicando só o front-end (ex.: Vercel, sem PHP)? Deixe  var BACKEND = '';  e o site
  usa só o js/dados.js (sem painel e sem salvar resultados).
   ============================================================ */
(function () {
  'use strict';

  var BACKEND = window.NAUSICAA_BACKEND || ((location.hostname === 'localhost' || location.hostname === '127.0.0.1') ? '../backend/' : '');
  var API = BACKEND + 'api/';
  var TEMPO = 4000;   // ms de espera antes de usar o dados.js

  var D = window.DADOS = window.DADOS || {};

  // PWA: manifesto e cache offline. O service worker guarda apenas arquivos estáticos.
  (function prepararPWA() {
    var manifest = document.createElement('link');
    manifest.rel = 'manifest';
    manifest.href = 'manifest.webmanifest';
    document.head.appendChild(manifest);
    var tema = document.createElement('meta');
    tema.name = 'theme-color';
    tema.content = '#172B35';
    document.head.appendChild(tema);
    if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
      window.addEventListener('load', function () {
        navigator.serviceWorker.register('sw.js').catch(function (e) {
          if (window.console && console.warn) console.warn('[Nausicaä] cache offline indisponível', e);
        });
      });
    }
  })();
  var pagina = (document.body && document.body.dataset.pagina) || '';

  function carregar(src) {
    return new Promise(function (pronto) {
      var s = document.createElement('script');
      s.src = src;
      s.async = false;
      s.onload = s.onerror = function () { pronto(); };
      document.body.appendChild(s);
    });
  }

  // Cada item precisa de um id único (os favoritos usam o id). Avisa no console se houver repetido.
  function avisarIdsRepetidos() {
    ['ACERVO', 'OBRAS'].forEach(function (k) {
      var vistos = {}, repetidos = [];
      (D[k] || []).forEach(function (x) {
        if (vistos[x.id]) repetidos.push(x.id);
        vistos[x.id] = true;
      });
      if (repetidos.length && window.console && console.warn) {
        console.warn('[Nausicaä] ids repetidos em ' + k + ': ' + repetidos.join(', ') + ' (os favoritos vão se misturar)');
      }
    });
  }

  function iniciar() {
    avisarIdsRepetidos();
    var p = carregar('js/script.js');
    if (pagina === 'solucoes') p = p.then(function () { return carregar('js/solucoes.js'); });
    return p;
  }

  function aplicar(j) {
    if (!j || typeof j !== 'object' || Array.isArray(j)) return false;
    var usou = false;
    ['ACERVO', 'OBRAS', 'QUIZ', 'CATEGORIAS'].forEach(function (k) {
      if (Array.isArray(j[k]) && j[k].length) { D[k] = j[k]; usou = true; }
    });
    if (j.VIDEO && j.VIDEO.src) { D.VIDEO = j.VIDEO; usou = true; }
    if (j.QUIZ_ID) window.DADOS_QUIZ_ID = j.QUIZ_ID;
    return usou;
  }

  function buscar() {
    if (!BACKEND || !window.fetch) return Promise.resolve(false);
    var ctl = window.AbortController ? new AbortController() : null;
    var espera = setTimeout(function () { if (ctl) ctl.abort(); }, TEMPO);
    return fetch(API + 'dados.php', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
      signal: ctl ? ctl.signal : undefined
    })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(aplicar)
      .catch(function () { return false; })
      .then(function (ok) { clearTimeout(espera); return ok; });
  }

  /* ---------- resultado do quiz (só quando o quiz veio do banco) ---------- */
  document.addEventListener('nausicaa:quiz-fim', function (ev) {
    if (!window.DADOS_QUIZ_ID) return;
    var area = document.querySelector('.quiz-fim');
    if (!area) return;

    var det = ev.detail || {};
    var nota = document.createElement('p');
    nota.className = 'peq';
    area.appendChild(nota);

    fetch(API + 'sessao.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (s) {
        if (!s.logado) {
          nota.innerHTML = 'Para guardar o seu resultado, <a href="' + BACKEND + 'acesso/login.php?voltar=site">entre na sua conta</a>.';
          return;
        }
        return fetch(API + 'resultado.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id_quiz: window.DADOS_QUIZ_ID, pontuacao: det.pontos, total: det.total })
        })
          .then(function (r) { return r.json(); })
          .then(function (j) { nota.textContent = j.sucesso ? 'Resultado salvo na sua conta.' : 'Não foi possível salvar o resultado.'; });
      })
      .catch(function () { nota.remove(); });
  });

  buscar().then(function (doBanco) {
    window.DADOS_ORIGEM = doBanco ? 'banco' : 'arquivo';
    if (window.console && console.info) {
      console.info('[Nausicaä] conteúdo carregado de: ' + (doBanco ? 'banco de dados' : 'js/dados.js'));
    }
    return iniciar();
  });
})();

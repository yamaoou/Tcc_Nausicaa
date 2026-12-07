/* Perfil local demonstrativo do Nausicaä.
   Os dados ficam apenas neste navegador. Isto NÃO é autenticação segura de servidor. */
(function () {
  'use strict';
  var KEY_USERS = 'nausicaa:usuarios-locais:v1';
  var KEY_SESSION = 'nausicaa:sessao-local:v1';
  var box = document.getElementById('conta-app');
  if (!box) return;
  function lerUsuarios() {
    try { var d=JSON.parse(localStorage.getItem(KEY_USERS)||'[]'); return Array.isArray(d)?d:[]; }
    catch(e){return [];}
  }
  function emailOk(v){return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);}
  function escapar(v){return String(v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function avisar(msg,erro){
    var el=box.querySelector('[data-aviso]');
    if(!el){el=document.createElement('p');el.setAttribute('data-aviso','');box.insertBefore(el,box.querySelector('form')||null);}
    el.className='conta-aviso'+(erro?' conta-erro':'');el.textContent=msg;
  }
  function base(modo){
    box.innerHTML='<h1>'+(modo==='cadastro'?'Criar perfil':'Entrar')+'</h1>'+
      '<p class="conta-intro">Use um perfil local para identificar sua conta neste navegador.</p>'+
      '<form id="conta-form" novalidate>'+
      (modo==='cadastro'?'<label>Nome<input name="nome" maxlength="80" autocomplete="name" required></label>':'')+
      '<label>E-mail<input name="email" type="email" maxlength="150" autocomplete="email" required></label>'+
      '<label>Senha<input name="senha" type="password" minlength="8" autocomplete="'+(modo==='cadastro'?'new-password':'current-password')+'" required></label>'+
      (modo==='cadastro'?'<label>Confirmar senha<input name="confirmar" type="password" minlength="8" autocomplete="new-password" required></label>':'')+
      '<button type="submit">'+(modo==='cadastro'?'Criar perfil neste navegador':'Entrar')+'</button></form>'+
      '<div class="conta-links">'+(modo==='cadastro'?'<a href="conta.html?modo=entrar">Já tenho perfil</a>':'<a href="conta.html?modo=cadastro">Criar perfil</a>')+'<a href="index.html">Voltar ao site</a></div>'+
      '<p class="conta-seguranca">Aviso: este perfil é demonstrativo e fica somente neste navegador. Não sincroniza entre dispositivos nem protege dados privados. Para autenticação real, é necessário um servidor com banco de dados.</p>';
    box.querySelector('form').addEventListener('submit',function(ev){ev.preventDefault();processar(modo,ev.currentTarget);});
  }
  function bytesHex(hex){var a=new Uint8Array(hex.length/2);for(var i=0;i<a.length;i++)a[i]=parseInt(hex.substr(i*2,2),16);return a;}
  function novoSalt(){var a=new Uint8Array(16);crypto.getRandomValues(a);return Array.from(a).map(function(b){return b.toString(16).padStart(2,'0');}).join('');}
  function derivar(senha,salt){
    if(!window.crypto||!crypto.subtle||!crypto.getRandomValues)return Promise.reject(new Error('Abra o site em HTTPS ou localhost para usar o perfil local.'));
    return crypto.subtle.importKey('raw',new TextEncoder().encode(senha),'PBKDF2',false,['deriveBits'])
      .then(function(k){return crypto.subtle.deriveBits({name:'PBKDF2',salt:salt,iterations:120000,hash:'SHA-256'},k,256);})
      .then(function(bits){return Array.from(new Uint8Array(bits)).map(function(b){return b.toString(16).padStart(2,'0');}).join('');});
  }
  function processar(modo,form){
    var fd=new FormData(form),nome=String(fd.get('nome')||'').trim(),email=String(fd.get('email')||'').trim().toLowerCase(),senha=String(fd.get('senha')||''),confirmar=String(fd.get('confirmar')||'');
    if(!emailOk(email))return avisar('Informe um e-mail válido.',true);
    if(senha.length<8)return avisar('A senha precisa ter pelo menos 8 caracteres.',true);
    var users=lerUsuarios();
    if(modo==='cadastro'){
      if(!nome||nome.length>80)return avisar('Informe um nome de até 80 caracteres.',true);
      if(senha!==confirmar)return avisar('As senhas não conferem.',true);
      if(users.some(function(u){return u.email===email;}))return avisar('Já existe um perfil com esse e-mail neste navegador.',true);
      var salt=novoSalt();
      derivar(senha,bytesHex(salt)).then(function(hash){
        users.push({nome:nome,email:email,salt:salt,hash:hash});localStorage.setItem(KEY_USERS,JSON.stringify(users));localStorage.setItem(KEY_SESSION,email);render();
      }).catch(function(e){avisar(e.message||'Não foi possível criar o perfil.',true);});
      return;
    }
    var user=users.find(function(u){return u.email===email;});
    if(!user)return avisar('Perfil não encontrado neste navegador. Crie um perfil primeiro.',true);
    derivar(senha,bytesHex(user.salt)).then(function(hash){
      if(hash!==user.hash)return avisar('E-mail ou senha incorretos.',true);
      localStorage.setItem(KEY_SESSION,email);render();
    }).catch(function(e){avisar(e.message||'Não foi possível entrar.',true);});
  }
  function render(){
    if(new URLSearchParams(location.search).get('sair')==='1'){localStorage.removeItem(KEY_SESSION);history.replaceState(null,'','conta.html?modo=entrar');}
    var email=localStorage.getItem(KEY_SESSION),user=lerUsuarios().find(function(u){return u.email===email;});
    if(user){
      box.innerHTML='<h1>Olá, '+escapar(user.nome)+'</h1><p class="conta-intro">Seu perfil local está ativo neste navegador.</p>'+
        '<p class="conta-aviso">Este perfil não sincroniza com outros aparelhos. Seus favoritos continuam salvos neste navegador.</p>'+
        '<div class="conta-links"><a href="index.html">Ir para a biblioteca</a><a href="conta.html?sair=1">Sair da conta</a></div>'+
        '<p class="conta-seguranca">Perfil demonstrativo local. Não use a mesma senha de serviços importantes.</p>';return;
    }
    var modo=new URLSearchParams(location.search).get('modo')==='cadastro'?'cadastro':'entrar';base(modo);
  }
  render();
})();

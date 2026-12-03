document.querySelectorAll('img').forEach(img=>{function fail(){img.style.display='none';if(img.hasAttribute('data-logo'))img.nextElementSibling.style.display='inline-block'}img.addEventListener('error',fail);if(img.complete&&!img.naturalWidth&&img.getAttribute('src'))fail()});
const menu=document.querySelector('.menu'),nav=document.querySelector('.links');menu.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open))});nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');menu.setAttribute('aria-expanded','false')}));
const filters=[...document.querySelectorAll('.filter')], cards=[...document.querySelectorAll('[data-category]')];filters.forEach(b=>b.addEventListener('click',()=>{filters.forEach(x=>x.setAttribute('aria-pressed',String(x===b)));let n=0;cards.forEach(c=>{c.hidden=b.dataset.filter!=='all'&&c.dataset.category!==b.dataset.filter;if(!c.hidden)n++});const count=document.querySelector('#project-count');if(count)count.textContent=n+' service'+(n>1?'s':'')+' affiché'+(n>1?'s':'');}));
const select=document.querySelector('#service-select');if(select){const value=new URLSearchParams(location.search).get('service');if(value&&[...select.options].some(o=>o.value===value))select.value=value;}

if (document.querySelector('#quote')) {
  const form = document.querySelector('#quote');
  const status = document.querySelector('#status');
  const button = form.querySelector('button[type="submit"]');
  let busy = false;
  function show(message, type) { status.hidden = false; status.textContent = message; status.dataset.state = type; }
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (busy) return;
    if (location.protocol === 'file:') { show('Le formulaire doit être ouvert depuis un serveur web pour envoyer votre demande.', 'error'); return; }
    busy = true; button.disabled = true; button.textContent = 'Envoi en cours…';
    show('Transmission de votre demande…', 'pending');
    try {
      const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}, credentials:'same-origin'});
      let data; try { data = await response.json(); } catch { throw new Error('Le service de messagerie est indisponible. Veuillez réessayer ou nous appeler.'); }
      if (!response.ok || data.ok !== true) throw new Error(data.message || 'Impossible de transmettre la demande.');
      form.reset(); show(data.message, 'success');
    } catch (error) { show(error.message === 'Failed to fetch' ? 'Connexion impossible. Réessayez ou contactez-nous par téléphone.' : error.message, 'error'); }
    finally { busy = false; button.disabled = false; button.textContent = 'Envoyer ma demande →'; }
  });
}

/* Petits confort d'usage. L'interface reste utilisable sans JavaScript. */
document.addEventListener('DOMContentLoaded', () => {
  // Œil du mot de passe : afficher / masquer ce qui est tapé
  document.querySelectorAll('[data-voir-mdp]').forEach((bouton) => {
    const champ = bouton.closest('.champ-mdp').querySelector('input');
    bouton.addEventListener('click', () => {
      const visible = champ.type === 'password';
      champ.type = visible ? 'text' : 'password';
      bouton.setAttribute('aria-pressed', String(visible));
      const libelle = visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
      bouton.setAttribute('aria-label', libelle);
      bouton.title = libelle;
      champ.focus();
    });
  });

  // Confirmation avant une action grave (suspendre, clôturer, bloquer…)
  document.querySelectorAll('[data-confirmer]').forEach((el) => {
    el.addEventListener('click', (e) => {
      if (!window.confirm(el.dataset.confirmer)) e.preventDefault();
    });
  });

  // Âge affiché en direct dans le formulaire client
  const naissance = document.getElementById('naissance');
  const aide = document.getElementById('aide-age');
  if (naissance && aide) {
    const maj = () => {
      aide.className = 'aide';
      if (!naissance.value) { aide.textContent = 'Le client doit avoir 18 ans révolus.'; return; }
      const n = new Date(naissance.value), t = new Date();
      let age = t.getFullYear() - n.getFullYear();
      if (t < new Date(t.getFullYear(), n.getMonth(), n.getDate())) age--;
      if (age >= 18) { aide.textContent = age + ' ans : client majeur.'; aide.classList.add('ok'); }
      else { aide.textContent = age + ' ans : trop jeune pour ouvrir un compte.'; aide.classList.add('bad'); }
    };
    naissance.addEventListener('input', maj); maj();
  }

  // Solde du compte choisi dans l'écran dépôt / retrait
  const choix = document.getElementById('choix-compte');
  const resume = document.getElementById('resume-compte');
  if (choix && resume) {
    const maj = () => {
      const o = choix.selectedOptions[0];
      const ok = o && o.dataset.solde !== undefined;
      resume.querySelector('[data-vide]').hidden = ok;
      resume.querySelector('[data-resume]').hidden = !ok;
      if (!ok) return;
      resume.querySelector('[data-solde]').textContent =
        Number(o.dataset.solde).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' FCFA';
      resume.querySelector('[data-client]').textContent = o.dataset.client;
      resume.querySelector('[data-type]').textContent = 'Compte ' + o.dataset.type.toLowerCase();
    };
    choix.addEventListener('change', maj); maj();
  }
});

// Filtres, lignes cliquables et saisie du numéro de carte
document.addEventListener('DOMContentLoaded', () => {
  // Une liste déroulante de filtre applique le filtre tout de suite (le bouton Filtrer reste là sans JavaScript)
  document.querySelectorAll('form.filtres select').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  // Cliquer sur une ligne ouvre la fiche du compte (sauf sur un lien ou un bouton)
  document.querySelectorAll('tr[data-href]').forEach((tr) => {
    tr.addEventListener('click', (e) => {
      if (!e.target.closest('a, button, form, input, select')) window.location.href = tr.dataset.href;
    });
  });
});

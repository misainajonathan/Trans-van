/* Trans-van — comportements partagés (aucun script inline nécessaire)
 *
 * Confirmation (sur un <form> ou un <button type="submit">) :
 *   data-confirm="Question ?"            titre de la fenêtre
 *   data-confirm-text="Précision"        (optionnel) texte sous le titre
 *   data-confirm-label="Supprimer"       (optionnel) libellé du bouton de confirmation
 *
 * Verrouillage à l'envoi (sur un <form>) :
 *   data-loading                         désactive le bouton d'envoi
 *   data-loading="Enregistrement…"       idem + remplace son texte
 */
(function () {
    'use strict';

    var dialog = null;

    function getDialog() {
        if (dialog) { return dialog; }
        dialog = document.createElement('dialog');
        dialog.className = 'tv-dialog';
        dialog.setAttribute('aria-labelledby', 'tv-dialog-title');
        dialog.innerHTML =
            '<h2 id="tv-dialog-title"></h2>' +
            '<p id="tv-dialog-text"></p>' +
            '<div class="tv-actions tv-actions-end">' +
            '<button type="button" class="tv-btn tv-btn-secondary" data-cancel>Annuler</button>' +
            '<button type="button" class="tv-btn tv-btn-danger" data-ok>Confirmer</button>' +
            '</div>';
        document.body.appendChild(dialog);
        dialog.querySelector('[data-cancel]').addEventListener('click', function () { dialog.close(); });
        return dialog;
    }

    function ask(source, onConfirm) {
        var title = source.getAttribute('data-confirm') || 'Confirmer cette action ?';
        var text = source.getAttribute('data-confirm-text') || '';
        var label = source.getAttribute('data-confirm-label') || 'Confirmer';

        if (typeof HTMLDialogElement === 'undefined') {
            if (window.confirm(title)) { onConfirm(); }
            return;
        }

        var dlg = getDialog();
        dlg.querySelector('#tv-dialog-title').textContent = title;
        var p = dlg.querySelector('#tv-dialog-text');
        p.textContent = text;
        p.hidden = text === '';

        var ok = dlg.querySelector('[data-ok]');
        var fresh = ok.cloneNode(true);          // retire les anciens écouteurs
        fresh.textContent = label;
        ok.parentNode.replaceChild(fresh, ok);
        fresh.addEventListener('click', function () { dlg.close(); onConfirm(); });

        dlg.showModal();
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) { return; }
        var submitter = event.submitter || null;

        // 1. Confirmation
        var source = null;
        if (submitter && submitter.hasAttribute('data-confirm')) { source = submitter; }
        else if (form.hasAttribute('data-confirm')) { source = form; }

        if (source && !form.__tvConfirmed) {
            event.preventDefault();
            ask(source, function () {
                form.__tvConfirmed = true;
                if (typeof form.requestSubmit === 'function') { form.requestSubmit(submitter || undefined); }
                else { form.submit(); }
            });
            return;
        }

        // 2. Verrouillage du bouton d'envoi
        if (form.hasAttribute('data-loading')) {
            var btn = submitter || form.querySelector('button[type="submit"], button:not([type])');
            var text = form.getAttribute('data-loading');
            if (btn) {
                setTimeout(function () {
                    if (text) { btn.setAttribute('data-original-text', btn.textContent); btn.textContent = text; }
                    btn.setAttribute('data-loading-active', '');
                    btn.disabled = true;
                }, 0);
            }
        }
    });

    // Retour arrière (cache du navigateur) : réactive les boutons verrouillés
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        document.querySelectorAll('button[data-loading-active]').forEach(function (btn) {
            btn.disabled = false;
            btn.removeAttribute('data-loading-active');
            if (btn.hasAttribute('data-original-text')) { btn.textContent = btn.getAttribute('data-original-text'); }
        });
    });
})();

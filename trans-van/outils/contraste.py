#!/usr/bin/env python3
"""Mesure des contrastes de texte de transvan.css (WCAG 2.1).

Seuils : texte normal >= 4.5 (AA) ; texte >= 18.66px gras / 24px, et composants d'interface >= 3.
Usage : python3 outils/contraste.py
"""

def hexrgb(h):
    h = h.lstrip('#')
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))

def over(fg_rgba, bg_hex):
    """Compose une couleur rgba(r,g,b,a) sur un fond opaque."""
    r, g, b, a = fg_rgba
    br, bg_, bb = hexrgb(bg_hex)
    return tuple(round(c * a + d * (1 - a)) for c, d in zip((r, g, b), (br, bg_, bb)))

def lum(rgb):
    def ch(c):
        c /= 255
        return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = rgb
    return 0.2126 * ch(r) + 0.7152 * ch(g) + 0.0722 * ch(b)

def ratio(a, b):
    la, lb = lum(a), lum(b)
    hi, lo = max(la, lb), min(la, lb)
    return (hi + 0.05) / (lo + 0.05)

# --- Jetons de transvan.css ---
BG, ELEV, PRIMARY, PANEL, HOVER = '#0b111b', '#101826', '#162234', '#131d2d', '#19263b'
GRAD = '#132036'                                    # point le plus clair du dégradé du <body>
TEXT, TEXT2, MUTED = '#f1f5f9', '#cbd5e1', '#94a3b8'
ACCENT, ACCENT_H = '#38bdf8', '#7dd3fc'
SUCC, WARN, DANG = '#6ee7b7', '#fcd34d', '#fca5a5'
DARK_ON_ACCENT = '#06121e'

SUCC_BG = (16, 185, 129, 0.14); WARN_BG = (245, 158, 11, 0.14); DANG_BG = (239, 68, 68, 0.14)
DANG_HOVER = (239, 68, 68, 0.25); ACTIVE_BG = (56, 189, 248, 0.14)

rgb = hexrgb
cases = [
    # (libellé, texte, fond, seuil)
    ('Texte principal sur fond de page',                 rgb(TEXT),  rgb(BG), 4.5),
    ('Texte principal sur fond de page (zone claire du dégradé)', rgb(TEXT), rgb(GRAD), 4.5),
    ('Texte principal sur carte',                        rgb(TEXT),  rgb(PANEL), 4.5),
    ('Texte secondaire (labels) sur carte',              rgb(TEXT2), rgb(PANEL), 4.5),
    ('Texte atténué .tv-muted sur carte',                rgb(MUTED), rgb(PANEL), 4.5),
    ('Texte atténué sur fond de page (fil d’Ariane, pied de page)', rgb(MUTED), rgb(BG), 4.5),
    ('Texte atténué sur zone claire du dégradé',         rgb(MUTED), rgb(GRAD), 4.5),
    ('Texte atténué sur ligne de tableau survolée',      rgb(MUTED), rgb(HOVER), 4.5),
    ('Slogan du logo sur menu latéral',                  rgb(MUTED), rgb(PRIMARY), 4.5),
    ('Placeholder des champs',                           rgb(MUTED), rgb(ELEV), 4.5),
    ('Texte saisi dans un champ',                        rgb(TEXT),  rgb(ELEV), 4.5),
    ('Lien (accent) sur carte',                          rgb(ACCENT), rgb(PANEL), 4.5),
    ('Lien (accent) sur fond de page',                   rgb(ACCENT), rgb(BG), 4.5),
    ('Lien (accent) sur ligne de tableau survolée',      rgb(ACCENT), rgb(HOVER), 4.5),
    ('Lien survolé (accent-hover) sur carte',            rgb(ACCENT_H), rgb(PANEL), 4.5),
    ('En-tête de tableau sur son fond',                  rgb(TEXT),  rgb(PRIMARY), 4.5),
    ('Lien du menu latéral',                             rgb(TEXT2), rgb(PRIMARY), 4.5),
    ('Lien du menu latéral survolé',                     rgb(TEXT),  rgb(HOVER), 4.5),
    ('Lien actif du menu latéral',                       rgb(ACCENT_H), over(ACTIVE_BG, PRIMARY), 4.5),
    ('Bouton primaire',                                  rgb(DARK_ON_ACCENT), rgb(ACCENT), 4.5),
    ('Bouton primaire survolé',                          rgb(DARK_ON_ACCENT), rgb(ACCENT_H), 4.5),
    ('Bouton secondaire',                                rgb(TEXT),  rgb(ELEV), 4.5),
    ('Bouton secondaire survolé',                        rgb(TEXT),  rgb(HOVER), 4.5),
    ('Bouton danger (sur carte)',                        rgb(DANG),  over(DANG_BG, PANEL), 4.5),
    ('Bouton danger survolé',                            rgb('#ffffff'), over(DANG_HOVER, PANEL), 4.5),
    ('Erreur de champ sur carte',                        rgb(DANG),  rgb(PANEL), 4.5),
    ('Alerte succès (sur fond de page)',                 rgb(SUCC),  over(SUCC_BG, BG), 4.5),
    ('Alerte succès (zone claire du dégradé)',           rgb(SUCC),  over(SUCC_BG, GRAD), 4.5),
    ('Alerte erreur (sur fond de page)',                 rgb(DANG),  over(DANG_BG, BG), 4.5),
    ('Alerte erreur (zone claire du dégradé)',           rgb(DANG),  over(DANG_BG, GRAD), 4.5),
    ('Badge succès sur ligne de tableau',                rgb(SUCC),  over(SUCC_BG, PANEL), 4.5),
    ('Badge succès sur ligne survolée',                  rgb(SUCC),  over(SUCC_BG, HOVER), 4.5),
    ('Badge « En attente » sur ligne de tableau',        rgb(WARN),  over(WARN_BG, PANEL), 4.5),
    ('Badge « En attente » sur ligne survolée',          rgb(WARN),  over(WARN_BG, HOVER), 4.5),
    ('Badge danger sur ligne de tableau',                rgb(DANG),  over(DANG_BG, PANEL), 4.5),
    ('Badge danger sur ligne survolée',                  rgb(DANG),  over(DANG_BG, HOVER), 4.5),
    ('Badge neutre sur ligne de tableau',                rgb(TEXT2), rgb(ELEV), 4.5),
    ('Graphique : axes / légende (#94a3b8) sur carte',   rgb(MUTED), rgb(PANEL), 4.5),
    ('Graphique : légende (#cbd5e1) sur carte',          rgb(TEXT2), rgb(PANEL), 4.5),
    # Composants d'interface (WCAG 1.4.11, seuil 3)
    ('[UI] Bordure de champ sur carte',                  rgb('#334663'), rgb(PANEL), 3.0),
    ('[UI] Bordure de champ sur fond de champ',          rgb('#334663'), rgb(ELEV), 3.0),
    ('[UI] Contour de focus sur carte',                  rgb(ACCENT), rgb(PANEL), 3.0),
]

print(f"{'Combinaison':<64} {'Mesure':>7}  Seuil  Résultat")
print('-' * 95)
echecs = 0
for nom, fg, bg, seuil in cases:
    r = ratio(fg, bg)
    ok = r >= seuil
    echecs += not ok
    print(f"{nom:<64} {r:6.2f}:1  {seuil:>4}   {'OK' if ok else 'ÉCHEC'}")
print('-' * 95)
print(f"{len(cases)} combinaisons testées, {echecs} échec(s).")
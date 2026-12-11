# AGENTS — Views (Twig and PHP)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) only. Twig is the default under `app/views/`. The renderer uses a matching `.php` template when present and otherwise renders Twig; PHP templates are used for the client, authentication, and reservation pages.

## Nuances (easy to get wrong)

1. **Engine:** Controllers call `$app->render('name', $data)`. A matching PHP template takes precedence; otherwise the name maps to Twig (`.twig` optional in the name).
2. **Layout:** extend `layout.twig` for full pages:

   ```twig
   {% extends 'layout.twig' %}
   {% block title %}…{% endblock %}
   {% block body %}…{% endblock %}
   ```

3. **Globals available:** `csp_nonce`, `app_env`, `base_url` (from services). Prefer these over hardcoding hosts.
4. **Escaping:** Twig escapes by default. **Do not** use `|raw` unless content is trusted and you accept XSS risk (see SECURITY.md).
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** `{{ base_url }}posts` — Twig global is always normalized with a trailing slash (`Config::baseUrl()`), so `/` or `/myapp` both join correctly.
7. **CSP:** if you add inline `<script>` or `<style>`, attach `nonce="{{ csp_nonce }}"` and keep `SecurityHeadersMiddleware` in mind.
8. **Cache:** production uses `app/cache/twig`; debug disables cache. Do not commit compiled cache artifacts.
9. **Partials:** use `{% include %}` / `{% embed %}`; keep names clear (`posts/_row.twig`).
10. **JSON APIs** do not use Twig — controllers return `$app->json(...)`.
11. **PHP templates:** receive data from the controller as local variables, include the PHP layout where needed, and escape every dynamic HTML value with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

## Do not

- Do not add Latte, Blade, or another view engine. Keep PHP templates limited to pages with an explicit migration requirement.
- Put secrets or env dumps in templates for “debugging” on shared environments.
- Disable autoescape globally.

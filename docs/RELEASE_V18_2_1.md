# ATACJL V18.2.1 — release notes

## Fixed
- **Gallery uploads (single and multiple) returned HTTP 404.**
  Cause: the upload form has a hidden field named `action`, so `form.action` in JavaScript
  returned that `<input>` element instead of the form URL. The browser posted to
  `/admin/[object HTMLInputElement]`. The script now reads `form.getAttribute('action')`.
  File: `admin/gallery.php`.
- ImgBB failures now show the real reason (HTTP status / ImgBB message) and are written to the
  PHP error log. File: `includes/functions.php`.

## Unchanged
Database, ImgBB configuration, featured image logic, likes, comments and registrations.

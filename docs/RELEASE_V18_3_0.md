# ATACJL V18.3.0 — Gallery management

Only `admin/gallery.php` (rewritten) plus the V18.2.1 upload fixes in `includes/functions.php`
changed. **No database changes. No migration to run.** Existing ImgBB URLs, likes, comments and
the public gallery page are untouched.

## Admin gallery (admin/gallery.php)
Summary cards (Albums / Images / Unassigned / Assigned) and four sections:
- **All images** – paged (48 per page), filter by album.
- **Albums** – create, open, edit, delete.
- **Unassigned** – images without an album.
- **Upload images** – 1–20 images, one request per image, per-file status list, progress that
  separates "sending" from "storing on ImgBB".

### Albums
- Create / read / update with title, description, category.
- **Visual cover picker**: click a photograph (highlighted border + checkmark), then Save.
  "Use automatic cover" clears it.
- Delete offers two choices: keep photos as unassigned (default) or delete the album and all its
  image records (needs a ticked confirmation).

### Images
- Preview in a large modal (file name, caption, album, category, upload date, likes).
- Edit caption, category and album; optionally replace the file. The image keeps its ID, so
  likes/comments stay attached. Moving an image never touches its likes.
- Delete with confirmation.
- Bulk actions: select images, then move to an existing album, unassign, **create a new album and
  move them into it**, or delete.

### Safety rules
- Cover references are cleared automatically when the cover image is deleted or moved out of its
  album.
- Deleting an image removes it from ATACJL only; the file on ImgBB is not deleted. Its likes and
  comments (which have no foreign key) are removed so no orphan rows remain.
- A failed upload never deletes images that were already saved.
- All actions are CSRF-protected and use prepared statements; redirects are whitelisted.

## Upload fix carried from V18.2.1
`form.action` returned the hidden `action` input, producing `/admin/[object HTMLInputElement]`.
Now uses `form.getAttribute('action')`. ImgBB errors now include the real reason.

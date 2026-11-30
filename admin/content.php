<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

$type = (string)($_GET['type'] ?? 'projects');
if (!in_array($type, ['projects', 'news', 'events'], true)) $type = 'projects';
$id = max(0, (int)($_GET['id'] ?? 0));
$error = '';
$bodyKey = $type === 'news' ? 'body' : 'description';
$typeLabel = ['projects' => 'Projects', 'news' => 'News', 'events' => 'Events'][$type];
$legacyLanguages = ['fr', 'ar', 'de', 'it', 'es'];

if (post()) {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'delete') {
            $deleteId = (int)($_POST['id'] ?? 0);
            if ($deleteId < 1) throw new RuntimeException('Choose a valid item to delete.');
            $verify = db()->prepare("SELECT COUNT(*) FROM {$type} WHERE id = ?");
            $verify->execute([$deleteId]);
            if ((int)$verify->fetchColumn() !== 1) throw new RuntimeException('This ID is missing or duplicated in the database. Deletion is blocked to protect your content until the ID repair is completed.');
            db()->prepare("DELETE FROM {$type} WHERE id = ?")->execute([$deleteId]);
            adminAudit('delete', $type, $deleteId);
            flash('success', 'Content deleted.');
            redirect('content.php?type=' . $type);
        }
        if ($action !== 'save') throw new RuntimeException('Unsupported content action.');

        $title = clean('title', 255);
        $content = clean('content', 100000);
        if ($title === '') throw new RuntimeException('Please provide a title.');

        // New and edited content is always saved in English. Existing legacy
        // language columns are left untouched to preserve historical content.
        $data = ['title_en' => $title, $bodyKey . '_en' => $content];

        if ($type === 'projects') {
            $data['category'] = clean('category', 80) ?: 'General';
            $data['status'] = in_array($_POST['status'] ?? 'active', ['active', 'completed'], true) ? (string)$_POST['status'] : 'active';
            $data['start_date'] = clean('start_date', 20) ?: null;
            $data['end_date'] = clean('end_date', 20) ?: null;
        } elseif ($type === 'news') {
            $data['category'] = clean('category', 80) ?: 'General';
            $data['is_published'] = isset($_POST['is_published']) ? 1 : 0;
            $published = clean('published_at', 30);
            $data['published_at'] = $published ? str_replace('T', ' ', $published) . (strlen($published) === 16 ? ':00' : '') : date('Y-m-d H:i:s');
            if ($id < 1) $data['author_id'] = (int)$admin['id'];
        } else {
            $data['location'] = clean('location', 255);
            $data['event_date'] = clean('event_date', 20);
            $data['event_time'] = clean('event_time', 20);
            $data['capacity'] = ($_POST['capacity'] ?? '') !== '' ? max(1, (int)$_POST['capacity']) : null;
            $data['is_published'] = isset($_POST['is_published']) ? 1 : 0;
        }

        if (contentToolsReady()) {
            $data['summary'] = clean('summary', 400) ?: null;
            $data['meta_description'] = clean('meta_description', 160) ?: null;
            if ($type === 'projects') {
                $data['is_published'] = isset($_POST['is_published']) ? 1 : 0;
                $when = clean('published_at', 30);
                $data['published_at'] = $when ? str_replace('T', ' ', $when) . (strlen($when) === 16 ? ':00' : '') : null;
            }
        }

        $image = safeFileUpload('featured_image');
        if ($image) $data['featured_image'] = $image;

        if ($id > 0) {
            $verify = db()->prepare("SELECT COUNT(*) FROM {$type} WHERE id = ?");
            $verify->execute([$id]);
            if ((int)$verify->fetchColumn() !== 1) throw new RuntimeException('This ID is missing or duplicated in the database. Editing is blocked to protect your content until the ID repair is completed.');
            $fields = array_keys($data);
            $assignments = implode(',', array_map(static fn(string $field): string => $field . '=?', $fields));
            db()->prepare("UPDATE {$type} SET {$assignments} WHERE id=?")->execute([...array_values($data), $id]);
        } else {
            // Legacy schema columns remain NOT NULL. Fill those unused columns
            // with empty values for new records; do not drop or alter them.
            foreach ($legacyLanguages as $language) {
                $data['title_' . $language] = '';
                $data[$bodyKey . '_' . $language] = '';
            }
            if (!array_key_exists('featured_image', $data)) $data['featured_image'] = null;
            $fields = array_keys($data);
            $sql = "INSERT INTO {$type} (" . implode(',', $fields) . ') VALUES(' . implode(',', array_fill(0, count($fields), '?')) . ')';
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare($sql)->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
                if ($id < 1) {
                    throw new RuntimeException('The database did not generate a valid content ID. The content table needs its ID/auto-increment structure repaired before new content can be published.');
                }
                $check = $pdo->prepare("SELECT COUNT(*) FROM {$type} WHERE id = ?");
                $check->execute([$id]);
                if ((int)$check->fetchColumn() !== 1) {
                    throw new RuntimeException('The new content record could not be verified. Please contact the administrator before retrying.');
                }
                $pdo->commit();
            } catch (Throwable $insertError) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $insertError;
            }
        }

        adminAudit(isset($_GET['id']) ? 'update' : 'save', $type, $id);
        flash('success', 'Content saved in English.');
        redirect('content.php?type=' . $type);
    } catch (Throwable $exception) {
        error_log('ATACJL ' . $type . ' save failed: ' . $exception->getMessage());
        $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'The content could not be saved. Check the form fields and try again.';
    }
}

$edit = null;
if ($id > 0) {
    $statement = db()->prepare("SELECT * FROM {$type} WHERE id = ?");
    $statement->execute([$id]);
    $edit = $statement->fetch() ?: null;
}
$rows = db()->query("SELECT * FROM {$type} ORDER BY id DESC LIMIT 100")->fetchAll();
$editTitle = $edit ? firstLocalizedValue($edit, 'title') : '';
$editContent = $edit ? firstLocalizedValue($edit, $bodyKey) : '';
$pageTitle = $typeLabel . ' admin';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="container">
 <div class="section-head"><div><p class="eyebrow">CONTENT MANAGEMENT</p><h1 class="section-title"><?=e($typeLabel)?></h1><p class="copy">Create and manage ATACJL content in English. Existing historical text is preserved when you edit a record.</p></div><div class="admin-actions"><a href="content.php?type=projects" class="btn ghost">Projects</a><a href="content.php?type=news" class="btn ghost">News</a><a href="content.php?type=events" class="btn ghost">Events</a></div></div>
 <?php if ($error): ?><div role="alert" aria-live="assertive" class="inline-flash error"><?=e($error)?></div><?php endif; ?>
 <details class="workspace-editor-disclosure"<?=($edit || $error !== '') ? ' open' : ''?>>
  <summary class="workspace-editor-summary">
   <span class="workspace-editor-summary-icon" aria-hidden="true"><?= $edit ? '✎' : '+' ?></span>
   <span class="workspace-editor-summary-copy"><strong><?= $edit ? 'Editing existing content' : 'Create new ' . e(match($type) {'projects' => 'project', 'news' => 'news post', 'events' => 'event', default => 'content'}) ?></strong><small><?= $edit ? 'Update the fields below, then save your changes.' : 'Open the editor only when you are ready to add something.' ?></small></span>
   <span class="workspace-editor-summary-action"><?= $edit ? 'Editor open' : 'Open editor' ?> <span aria-hidden="true">⌄</span></span>
  </summary>
  <div class="workspace-editor-body"><div class="form-shell atacjl-style-49"><form method="post" enctype="multipart/form-data" data-disable-on-submit>
  <?=csrfField()?>
  <input type="hidden" name="action" value="save">
  <h2><?=$edit ? 'Edit' : 'Create'?> <?=e(match($type) {'projects' => 'project', 'news' => 'news post', 'events' => 'event', default => 'content'})?></h2>
  <div class="field"><label for="content-title">Title (English)</label><input id="content-title" name="title" value="<?=e($editTitle)?>" maxlength="255" required></div>
  <div class="field"><label for="content-body"><?=e(ucfirst($bodyKey))?> (English)</label>
   <div role="toolbar" aria-label="Formatting" data-rt-toolbar class="rt-toolbar">
    <button type="button" data-rt="bold" title="Bold (**text**)"><strong>B</strong></button>
    <button type="button" data-rt="italic" title="Italic (*text*)"><em>I</em></button>
    <button type="button" data-rt="heading" title="Heading (## text)">H</button>
    <button type="button" data-rt="list" title="Bullet list">• List</button>
    <button type="button" data-rt="link" title="Link">🔗 Link</button>
    <button type="button" data-rt="image" title="Upload and insert an image">🖼 Image</button>
    <button type="button" data-rt="preview" aria-pressed="false" title="Show how it will look">👁 Preview</button>
    <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" hidden data-rt-file aria-label="Choose an image to insert">
   </div>
   <textarea id="content-body" name="content" rows="12" maxlength="100000" data-richtext><?=e($editContent)?></textarea>
   <div data-rt-preview hidden aria-live="polite" class="rt-preview"></div>
   <p class="help">Formatting: <code>**bold**</code> · <code>*italic*</code> · <code>## Heading</code> · lines starting with <code>-</code> (dash) for bullets · <code>[text](https://…)</code> for links. Use the 🖼 button to place a photo inside the text. No HTML is needed or allowed.</p></div>
  <?php if (contentToolsReady()): ?>
  <div class="field"><label for="content-summary">Short summary <span data-count-for="content-summary" class="help"></span></label><textarea id="content-summary" name="summary" rows="2" maxlength="400" data-counter><?=e((string)($edit['summary'] ?? ''))?></textarea><p class="help">Shown on cards and lists. Leave empty to use the beginning of the text.</p></div>
  <div class="field"><label for="content-meta">Search-engine description <span data-count-for="content-meta" class="help"></span></label><input id="content-meta" name="meta_description" maxlength="160" value="<?=e((string)($edit['meta_description'] ?? ''))?>" data-counter><p class="help">What Google shows under the page title — about 155 characters. Leave empty to use the summary.</p></div>
  <?php else: ?>
  <div role="status" class="inline-flash notice"><strong>More editing tools are ready to switch on.</strong> Summary, search description, drafts and scheduling need a one-time, safe database update: <a href="<?=APP_URL?>/admin/system.php">open System health → Repair database</a>.</div>
  <?php endif; ?>
  <div class="grid-3">
   <div class="field"><label>Category</label><input name="category" value="<?=e($edit['category'] ?? 'General')?>" required aria-label="Category"></div>
   <?php if ($type === 'projects'): ?>
    <?php if (contentToolsReady()): ?>
    <div class="field"><label for="proj-pub-at">Publication date (optional)</label><input id="proj-pub-at" type="datetime-local" name="published_at" value="<?=e(!empty($edit['published_at']) ? date('Y-m-d\TH:i', strtotime((string)$edit['published_at'])) : '')?>"><p class="help">Empty = visible immediately. A future date schedules it.</p></div>
    <div class="field"><label><input type="checkbox" name="is_published" <?=(!isset($edit) || ($edit['is_published'] ?? 1)) ? 'checked' : ''?>> Published (untick to keep as a draft)</label></div>
    <?php endif; ?>
    <div class="field"><label>Status</label><select name="status" aria-label="Status"><option value="active" <?=($edit['status'] ?? 'active') === 'active' ? 'selected' : ''?>>Active</option><option value="completed" <?=($edit['status'] ?? '') === 'completed' ? 'selected' : ''?>>Completed</option></select></div>
    <div class="field"><label>Start date</label><input type="date" name="start_date" value="<?=e($edit['start_date'] ?? '')?>" aria-label="Start date"></div>
    <div class="field"><label>End date</label><input type="date" name="end_date" value="<?=e($edit['end_date'] ?? '')?>" aria-label="End date"></div>
   <?php elseif ($type === 'news'): ?>
    <div class="field"><label for="news-pub-at">Publication date (a future date schedules the post)</label><input id="news-pub-at" type="datetime-local" name="published_at" value="<?=e(isset($edit['published_at']) ? date('Y-m-d\\TH:i', strtotime($edit['published_at'])) : date('Y-m-d\\TH:i'))?>"></div>
    <div class="field"><label><input type="checkbox" name="is_published" <?=(!isset($edit) || $edit['is_published']) ? 'checked' : ''?>> Published (untick to keep as a draft)</label></div>
   <?php else: ?>
    <div class="field"><label>Location</label><input name="location" value="<?=e($edit['location'] ?? '')?>" required></div>
    <div class="field"><label>Date</label><input type="date" name="event_date" value="<?=e($edit['event_date'] ?? '')?>" required></div>
    <div class="field"><label>Time</label><input type="time" name="event_time" value="<?=e($edit['event_time'] ?? '')?>" required></div>
    <div class="field"><label>Capacity (optional)</label><input type="number" min="1" name="capacity" value="<?=e((string)($edit['capacity'] ?? ''))?>"></div>
    <div class="field"><label><input type="checkbox" name="is_published" <?=(!isset($edit) || $edit['is_published']) ? 'checked' : ''?>> Published</label></div>
   <?php endif; ?>
  </div>
  <div class="field"><label for="content-image">Featured image</label><?php if (!empty($edit['featured_image'])): ?><div class="current-image"><img src="<?=e((string)$edit['featured_image'])?>" alt="Current featured image" width="160" height="110" loading="lazy"><span class="help">Current image — choose a file only to replace it.</span></div><?php endif; ?><input id="content-image" type="file" name="featured_image" accept="image/jpeg,image/png,image/gif,image/webp"></div>
  <button type="submit" class="btn primary">Save content</button>
  <?php if ($edit): ?><a class="btn ghost" href="content.php?type=<?=$type?>">Cancel</a><?php endif; ?>
  <p class="help">New and updated content is saved to the English fields. Legacy database columns are retained for data preservation; the website uses English content only.</p>
 </form></div></div>
 </details>
 <div class="workspace-list-heading"><div><p class="eyebrow">LIBRARY</p><h2>Existing <?=e(strtolower($typeLabel))?></h2><p class="copy">Browse, review or edit the items already saved on your website.</p></div><span class="workspace-list-count"><?=count($rows)?> <small>items</small></span></div>
 <div class="table-wrap"><table><thead><tr><th>ID</th><th>Title</th><th>Status</th><th>Action</th></tr></thead><tbody>
 <?php foreach ($rows as $row): ?><tr><td><?=(int)$row['id']?></td><td><?=e(firstLocalizedValue($row, 'title'))?></td><td><?php [$badge, $badgeClass] = publicationBadge($type, $row); ?><span class="<?=e($badgeClass)?>"><?=e($badge)?></span><?=isset($row['status']) ? ' <small>· ' . e((string)$row['status']) . '</small>' : ''?></td><td><div class="admin-actions"><a class="btn ghost" href="<?=e(APP_URL . ['projects' => '/project?id=', 'news' => '/story?id=', 'events' => '/event?id='][$type] . (int)$row['id'])?>" target="_blank" rel="noopener">View</a><a class="btn ghost" href="content.php?type=<?=$type?>&id=<?=(int)$row['id']?>">Edit</a><form method="post"><?=csrfField()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button data-confirm="Delete this item?" class="btn coral">Delete</button></form></div></td></tr><?php endforeach; ?>
 </tbody></table></div>
</div></section>
<script nonce="<?=e(CSP_NONCE)?>">
(()=>{
 const csrf=<?=json_encode(csrf())?>;
 const ta=document.querySelector('[data-richtext]'),bar=document.querySelector('[data-rt-toolbar]');
 document.querySelectorAll('[data-counter]').forEach(el=>{
  const out=document.querySelector('[data-count-for="'+el.id+'"]'),max=el.getAttribute('maxlength');
  const upd=()=>{if(out)out.textContent='('+el.value.length+' / '+max+')';};el.addEventListener('input',upd);upd();
 });
 if(!ta||!bar)return;
 const file=bar.querySelector('[data-rt-file]'),prev=document.querySelector('[data-rt-preview]');
 const post=async(fields,filePart)=>{const fd=new FormData();fd.append('csrf',csrf);Object.entries(fields).forEach(([k,v])=>fd.append(k,v));if(filePart)fd.append('image',filePart);
  const r=await fetch('content-tools.php',{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
  let j=null;try{j=await r.json();}catch(_e){}if(!r.ok||!j||!j.success)throw new Error((j&&j.error)||('The server returned HTTP '+r.status));return j;};
 const wrap=(before,after,placeholder)=>{const s=ta.selectionStart,e=ta.selectionEnd,sel=ta.value.slice(s,e)||placeholder;
  ta.setRangeText(before+sel+after,s,e,'end');ta.focus();ta.setSelectionRange(s+before.length,s+before.length+sel.length);};
 const linePrefix=(prefix)=>{const s=ta.selectionStart,e=ta.selectionEnd,v=ta.value,a=v.lastIndexOf('\n',s-1)+1;let b=v.indexOf('\n',e);if(b<0)b=v.length;
  const block=v.slice(a,b).split('\n').map(l=>l.startsWith(prefix)?l:prefix+l).join('\n');ta.setRangeText(block,a,b,'end');ta.focus();};
 const say=(m)=>{bar.setAttribute('data-status',m);};
 bar.addEventListener('click',async(ev)=>{
  const b=ev.target.closest('[data-rt]');if(!b)return;const k=b.dataset.rt;
  if(k==='bold')wrap('**','**','bold text');
  else if(k==='italic')wrap('*','*','italic text');
  else if(k==='heading')linePrefix('## ');
  else if(k==='list')linePrefix('- ');
  else if(k==='link'){const url=window.prompt('Web address (https://…)','https://');if(url&&/^(https?:\/\/|mailto:)/i.test(url))wrap('[','](' +url+ ')','link text');}
  else if(k==='image')file.click();
  else if(k==='preview'){
   const on=prev.hidden;b.setAttribute('aria-pressed',on?'true':'false');
   if(!on){prev.hidden=true;ta.hidden=false;return;}
   try{prev.textContent='Loading preview…';prev.hidden=false;const j=await post({action:'preview',text:ta.value});prev.innerHTML=j.html||'<p><em>Nothing to preview yet.</em></p>';ta.hidden=true;}
   catch(err){prev.textContent=err.message;}
  }
 });
 file.addEventListener('change',async()=>{
  const f=file.files&&file.files[0];if(!f)return;
  const btn=bar.querySelector('[data-rt="image"]'),old=btn.textContent;btn.disabled=true;btn.textContent='Uploading…';
  try{const j=await post({action:'upload'},f);const alt=(window.prompt('Describe the image in a few words (helps screen-reader users)',f.name.replace(/\.[^.]+$/,'').replace(/[-_]+/g,' '))||'').replace(/[\[\]\n]/g,' ');
   const s=ta.selectionStart;ta.setRangeText('\n\n![' +alt+ '](' +j.url+ ')\n\n',s,ta.selectionEnd,'end');ta.focus();}
  catch(err){window.alert('Image upload failed: '+err.message);}
  finally{btn.disabled=false;btn.textContent=old;file.value='';}
 });
})();
</script>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

<?php
// file: local/fanavar_bridge/index.php
// All-in-one AJAX UI for bulk/custom SMS inside Moodle (no PII leaves Moodle).

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/enrollib.php');
require_once(__DIR__ . '/classes/lib.php');

use local_fanavar_bridge\lib;

require_login();
$context = context_system::instance();
require_capability('local/fanavar_bridge:use', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/fanavar_bridge/index.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_fanavar_bridge'));
$PAGE->set_heading(get_string('pluginname', 'local_fanavar_bridge'));

/* -------------------- helpers (server-side) -------------------- */
function fb_build_userfieldlist($DB) {
    $usercolumns = $DB->get_columns('user');
    $base = ['id','username','firstname','lastname'];
    $maybe = ['phone1','phone2','deleted','suspended','confirmed'];
    $fields = $base; foreach ($maybe as $f) if (array_key_exists($f, $usercolumns)) $fields[] = $f;
    return [$fields, implode(', ', array_map(fn($f)=>'u.'.$f, $fields)), $usercolumns];
}
function fb_collect_users($DB, $selectedCourseIds, $fieldlist, $usercolumns) {
    if (!empty($selectedCourseIds)) {
        $users = []; $seen = [];
        foreach ($selectedCourseIds as $cid) {
            $course = $DB->get_record('course', ['id'=>$cid], '*', IGNORE_MISSING);
            if (!$course) continue;
            $ctx = context_course::instance($course->id);
            $u = get_enrolled_users($ctx, '', 0, $fieldlist);
            foreach ($u as $uu) { if(!isset($seen[$uu->id])) { $users[$uu->id]=$uu; $seen[$uu->id]=1; } }
        }
        return $users;
    }
    $conds=['u.id <> 1'];
    if(array_key_exists('deleted',$usercolumns))   $conds[]='u.deleted=0';
    if(array_key_exists('suspended',$usercolumns)) $conds[]='u.suspended=0';
    if(array_key_exists('confirmed',$usercolumns)) $conds[]='u.confirmed=1';
    $where=implode(' AND ', $conds);
    return $DB->get_records_sql("SELECT $fieldlist FROM {user} u WHERE $where ORDER BY u.id ASC");
}
function fb_candidates($users, $usercolumns, $limit) {
    $candidates=[]; $seenM=[];
    foreach ($users as $u) {
        $m = lib::pick_user_mobile($u, $usercolumns);
        if (!$m) continue;
        if (isset($seenM[$m])) continue;
        $seenM[$m]=1; $candidates[]=['user'=>$u,'mobile'=>$m];
    }
    $total = count($candidates);
    if ($limit>0 && $limit<$total) $candidates = array_slice($candidates, 0, $limit);
    return [$candidates, $total];
}
function fb_selected_courses_from_str($s){
    $ids=[]; if($s!==''){ foreach(explode(',',$s) as $x){ $x=trim($x); if($x!=='' && ctype_digit($x)) $ids[]=(int)$x; } }
    return array_values(array_unique($ids));
}

/* -------------------- AJAX endpoints -------------------- */
$ajax = optional_param('ajax', '', PARAM_ALPHA);
if ($ajax) {
    require_sesskey();
    header('Content-Type: application/json; charset=utf-8');

    // 1) search courses
    if ($ajax === 'courses') {
        $q = trim(optional_param('q', '', PARAM_RAW_TRIMMED));
        $params = []; $where = '1=1';
        if ($q !== '') {
            if (ctype_digit($q)) {
                $where = '(c.id = :id OR ' . $DB->sql_like('c.fullname', ':q', false) .
                         ' OR ' . $DB->sql_like('c.shortname', ':q2', false) . ')';
                $params = ['id' => (int)$q, 'q' => "%$q%", 'q2' => "%$q%"];
            } else {
                $where = '(' . $DB->sql_like('c.fullname', ':q', false) .
                         ' OR ' . $DB->sql_like('c.shortname', ':q2', false) . ')';
                $params = ['q' => "%$q%", 'q2' => "%$q%"];
            }
        }
        $rows = $DB->get_records_sql("SELECT c.id, c.fullname, c.shortname
                                      FROM {course} c
                                      WHERE $where
                                      ORDER BY c.id DESC", $params, 0, 60);
        $out=[]; foreach($rows as $r){
            $out[]=['id'=>(int)$r->id,'fullname'=>format_string($r->fullname),'shortname'=>format_string($r->shortname)];
        }
        echo json_encode(['ok'=>true,'items'=>$out], JSON_UNESCAPED_UNICODE); exit;
    }

    // read shared inputs common in ajax ops
    $customtext = optional_param('customtext', '', PARAM_RAW_TRIMMED);
    $courseidsS = optional_param('courseids', '', PARAM_RAW_TRIMMED);
    $limitper   = optional_param('limitper', 0, PARAM_INT);
    $selectedCourseIds = fb_selected_courses_from_str($courseidsS);
    [$fields, $fieldlist, $usercolumns] = fb_build_userfieldlist($DB);

    // 2) count recipients (unique mobiles)
    if ($ajax === 'count') {
        $users = fb_collect_users($DB, $selectedCourseIds, $fieldlist, $usercolumns);
        [, $uniqueCount] = fb_candidates($users, $usercolumns, 0);
        echo json_encode(['ok'=>true,'total'=>$uniqueCount], JSON_UNESCAPED_UNICODE); exit;
    }

    // 3) preview messages (first 20)
    if ($ajax === 'preview') {
        if (trim($customtext)==='') { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'empty_message']); exit; }
        $users = fb_collect_users($DB, $selectedCourseIds, $fieldlist, $usercolumns);
        [$candidates, $totalBeforeLimit] = fb_candidates($users, $usercolumns, $limitper);
        $firstCourse = !empty($selectedCourseIds) ? $DB->get_record('course',['id'=>$selectedCourseIds[0]],'id,fullname', IGNORE_MISSING) : null;
        $preview=[];
        foreach(array_slice($candidates,0,20) as $row){
            $msg = lib::fill_template($customtext, $row['user'], $firstCourse, $CFG->wwwroot);
            $preview[]=['mobile'=>$row['mobile'],'text'=>$msg];
        }
        echo json_encode(['ok'=>true,'total_unique'=>$totalBeforeLimit,'preview'=>$preview], JSON_UNESCAPED_UNICODE); exit;
    }

    // 4) test send
    if ($ajax === 'test') {
        $testmobile_r = optional_param('testmobile', '', PARAM_RAW_TRIMMED);
        $testmobile   = lib::normalize_mobile($testmobile_r);
        $testname     = optional_param('testname', 'کاربر تست', PARAM_TEXT);
        $borka_url    = (string)(get_config('auth_mobile','borka_url') ?? '');
        $borka_key    = (string)(get_config('auth_mobile','borka_api_key') ?? '');
        if (empty($borka_url) || empty($borka_key)) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'auth_mobile_not_configured']); exit; }
        if (trim($customtext)==='') { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'empty_message']); exit; }
        if (!$testmobile) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'invalid_mobile']); exit; }

        $firstCourse = !empty($selectedCourseIds) ? $DB->get_record('course',['id'=>$selectedCourseIds[0]],'id,fullname', IGNORE_MISSING) : null;
        $u = (object)['id'=>0,'firstname'=>$testname,'lastname'=>'','username'=>$testmobile];
        $msg = lib::fill_template($customtext, $u, $firstCourse, $CFG->wwwroot);
        $resp = lib::send_borka_sms($testmobile, $msg);
        $ok = ($resp['http_code']>=200 && $resp['http_code']<300);
        echo json_encode(['ok'=>$ok,'http'=>$resp['http_code'],'resp'=>mb_strimwidth((string)$resp['response'],0,600,'…','UTF-8')], JSON_UNESCAPED_UNICODE); exit;
    }

    // 5) apply (send to all)
    if ($ajax === 'apply') {
        $borka_url = (string)(get_config('auth_mobile','borka_url') ?? '');
        $borka_key = (string)(get_config('auth_mobile','borka_api_key') ?? '');
        if (empty($borka_url) || empty($borka_key)) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'auth_mobile_not_configured']); exit; }
        if (trim($customtext)==='') { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'empty_message']); exit; }

        $users = fb_collect_users($DB, $selectedCourseIds, $fieldlist, $usercolumns);
        [$candidates, $totalBeforeLimit] = fb_candidates($users, $usercolumns, $limitper);
        $firstCourse = !empty($selectedCourseIds) ? $DB->get_record('course',['id'=>$selectedCourseIds[0]],'id,fullname', IGNORE_MISSING) : null;

        $ok=0; $fail=0; $examples=[];
        foreach($candidates as $row){
            $msg = lib::fill_template($customtext, $row['user'], $firstCourse, $CFG->wwwroot);
            $resp = lib::send_borka_sms($row['mobile'], $msg);
            $isok = ($resp['http_code']>=200 && $resp['http_code']<300);
            $isok ? $ok++ : $fail++;
            if (count($examples)<30) $examples[]=['http'=>(int)$resp['http_code'],'resp'=>mb_strimwidth((string)$resp['response'],0,360,'…','UTF-8')];
        }
        echo json_encode(['ok'=>true,'total_unique'=>$totalBeforeLimit,'sent_ok'=>$ok,'sent_fail'=>$fail,'examples'=>$examples], JSON_UNESCAPED_UNICODE); exit;
    }

    // unknown ajax
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'unknown_ajax']); exit;
}

/* -------------------- page render (no heavy work) -------------------- */
echo $OUTPUT->header();
?>
<style>
.localfb *{box-sizing:border-box}
.localfb label{display:block;margin:.35rem 0 .25rem}
.localfb input[type=text], .localfb select, .localfb textarea, .localfb input[type=number]{
  width:100%;padding:.6rem .75rem;border:1px solid #dcdfe4;border-radius:.55rem;background:#fff
}
.localfb textarea{min-height:380px}
.localfb .row{display:flex;gap:1rem;flex-wrap:wrap}
.localfb .col{flex:1 1 420px}
.localfb .box{border:1px solid #e6e9ef;border-radius:.7rem;padding:1rem;background:#fff}
.localfb .muted{color:#6b7280;font-size:.9rem}
.localfb .chips{margin-top:.4rem}
.localfb .chips button{display:inline-block;margin:.2rem .25rem .2rem 0;padding:.35rem .6rem;border:1px solid #e5e7eb;border-radius:999px;background:#f8fafc;cursor:pointer}
#searchResults{display:none;border:1px solid #e6e9ef;border-radius:.55rem;margin-top:.4rem;max-height:260px;overflow:auto;background:#fff}
#searchResults .item{padding:.55rem .7rem;border-bottom:1px solid #f1f3f7;cursor:pointer}
#searchResults .item:hover{background:#f8fafc}
.preview{min-height:160px;white-space:pre-wrap;background:#fafafa;border:1px dashed #e2e8f0;border-radius:.55rem;padding:.75rem}
.tags span{display:inline-block;padding:.3rem .65rem;margin:.2rem;background:#eef2ff;border:1px solid #c7d2fe;border-radius:999px}
.notice{border-left:4px solid #10b981;background:#ecfdf5;padding:.6rem .8rem;border-radius:.4rem;margin:.6rem 0}
.errorbox{border-left:4px solid #ef4444;background:#fff1f2;padding:.6rem .8rem;border-radius:.4rem;margin:.6rem 0}
.btnrow{display:flex;gap:.5rem;flex-wrap:wrap}
.badge{display:inline-block;background:#eef2ff;border:1px solid #c7d2fe;border-radius:999px;padding:.2rem .55rem;margin-left:.4rem}
</style>

<div class="localfb">
  <h3><?php echo get_string('pluginname','local_fanavar_bridge'); ?></h3>

  <div id="flash"></div>

  <form id="smsForm" onsubmit="return false;">
    <?php echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]); ?>

    <div class="row">
      <div class="col">
        <div class="box">
          <label><b>پیام دلخواه</b></label>
          <textarea name="customtext" id="customtext" placeholder="{fullname} عزیز\nجلسه «{coursename}» آغاز شد.\n{wwwroot}"></textarea>

          <div class="muted">متغیرها (برای درج کلیک کنید):</div>
          <div class="chips" id="varChips">
            <button type="button" data-token="{fullname}">{fullname}</button>
            <button type="button" data-token="{firstname}">{firstname}</button>
            <button type="button" data-token="{lastname}">{lastname}</button>
            <button type="button" data-token="{coursename}">{coursename}</button>
            <button type="button" data-token="{wwwroot}">{wwwroot}</button>
          </div>
        </div>
      </div>

      <div class="col" style="max-width:420px">
        <div class="box">
          <label><b>پیش‌نمایش زنده</b> <span id="selectedCount" class="badge" title="تعداد دوره‌های انتخاب‌شده">0 دوره</span></label>
          <div id="livePreview" class="preview">—</div>

          <div style="margin-top:.9rem">
            <label>ارسال تست</label>
            <input type="text" id="testmobile" placeholder="09xxxxxxxxx / +989xxxxxxxxx">
            <input type="text" id="testname" placeholder="نام نمایشی" value="کاربر تست" style="margin-top:.45rem">
            <div class="btnrow" style="margin-top:.55rem">
              <button class="btn btn-secondary" id="btnTest">ارسال تست</button>
              <button class="btn" id="btnPreview">پیش‌نمایش (۲۰ نمونه)</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="box" style="margin-top:1rem">
      <label><b>انتخاب درس‌ها (اختیاری)</b></label>
      <input type="text" id="courseSearch" placeholder="جستجو با نام / shortname / ID">
      <div id="searchResults"></div>
      <div id="selectedTags" class="tags" style="margin-top:.4rem"></div>
      <input type="hidden" id="courseids" value="">
    </div>

    <div class="row" style="margin-top:.6rem">
      <div class="col" style="max-width:280px">
        <label>حداکثر تعداد برای ارسال (اختیاری)</label>
        <input type="number" id="limitper" min="0" step="1" value="0">
      </div>
    </div>

    <div class="btnrow" style="margin-top:1rem">
      <button class="btn btn-primary" id="btnCount">شمارش گیرندگان</button>
      <button class="btn btn-primary" id="btnApply">ارسال گروهی</button>
    </div>
  </form>

  <div id="resultsBox" class="box" style="margin-top:1rem;display:none">
    <h4>نتیجه</h4>
    <div id="resultSummary"></div>
    <div id="previewList" style="display:none;margin-top:.6rem">
      <h5>نمونه پیام‌ها (تا ۲۰ مورد)</h5>
      <ol id="previewItems" style="max-height:260px;overflow:auto"></ol>
    </div>
    <div id="examplesList" style="display:none;margin-top:.6rem">
      <h5>نمونه پاسخ‌ها (تا ۳۰ ردیف)</h5>
      <pre id="examplesPre"></pre>
    </div>
  </div>
</div>

<script>
(function(){
  // ---------- helpers ----------
  function q(sel){return document.querySelector(sel)}
  function qa(sel){return Array.prototype.slice.call(document.querySelectorAll(sel))}
  function flash(msg, isErr){
    var box = q('#flash');
    box.innerHTML = '<div class="'+(isErr?'errorbox':'notice')+'">'+ msg +'</div>';
    setTimeout(function(){ box.innerHTML=''; }, 5000);
  }
  function replaceTokenAll(src, token, value){
    var esc = token.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return src.replace(new RegExp(esc, 'g'), value);
  }
  function samplePreview(text, selectedMeta){
    var course = (selectedMeta[0] && selectedMeta[0].fullname) ? selectedMeta[0].fullname : 'عنوان درس';
    var out = text || '';
    out = replaceTokenAll(out, '{fullname}',   'کاربر نمونه');
    out = replaceTokenAll(out, '{firstname}',  'نام');
    out = replaceTokenAll(out, '{lastname}',   'خانوادگی');
    out = replaceTokenAll(out, '{coursename}', course);
    out = replaceTokenAll(out, '{wwwroot}',    '<?php echo addslashes($CFG->wwwroot); ?>');
    return out.trim() ? out : '—';
  }
  function insertAtCursor(textarea, text){
    var start = textarea.selectionStart || 0, end = textarea.selectionEnd || 0;
    var val = textarea.value;
    textarea.value = val.substring(0,start) + text + val.substring(end);
    textarea.selectionStart = textarea.selectionEnd = start + text.length;
    textarea.dispatchEvent(new Event('input'));
    textarea.focus();
  }
  function getSesskey(){ return <?php echo json_encode(sesskey()); ?>; }

  // ---------- state ----------
  var selectedIds=[];      // array of course IDs
  var selectedMeta=[];     // [{id, shortname, fullname}...]
  var counting=false, applying=false;

  // ---------- elements ----------
  var txt          = q('#customtext');
  var live         = q('#livePreview');
  var chips        = q('#varChips');
  var courseidsH   = q('#courseids');
  var courseSearch = q('#courseSearch');
  var results      = q('#searchResults');
  var tags         = q('#selectedTags');
  var selectedCount= q('#selectedCount');
  var limitperI    = q('#limitper');

  var btnPreview   = q('#btnPreview');
  var btnCount     = q('#btnCount');
  var btnApply     = q('#btnApply');
  var btnTest      = q('#btnTest');
  var testmobileI  = q('#testmobile');
  var testnameI    = q('#testname');

  var resultsBox   = q('#resultsBox');
  var resultSummary= q('#resultSummary');
  var previewList  = q('#previewList');
  var previewItems = q('#previewItems');
  var examplesList = q('#examplesList');
  var examplesPre  = q('#examplesPre');

  // ---------- UI functions ----------
  function updateSelectedBadges(){
    selectedCount.textContent = (selectedIds.length || 0) + ' دوره';
  }
  function renderPreviewBox(){
    live.textContent = samplePreview(txt ? txt.value : '', selectedMeta);
  }
  function renderTags(){
    tags.innerHTML = '';
    selectedMeta.forEach(function(it){
      var chip = document.createElement('span');
      chip.innerHTML = '<button type="button" class="rem" data-id="'+it.id+'" style="margin-left:.45rem">×</button>#'+it.id+' — '+(it.shortname||'');
      tags.appendChild(chip);
    });
    updateSelectedBadges();
    courseidsH.value = selectedIds.join(',');
    renderPreviewBox();
  }

  // ---------- events ----------
  // tokens insert
  chips.addEventListener('click', function(e){
    var t=e.target; if(t && t.dataset && t.dataset.token && txt){ insertAtCursor(txt, t.dataset.token); }
  });

  // live preview
  ['input','keyup','change'].forEach(function(ev){ txt && txt.addEventListener(ev, renderPreviewBox); });
  setTimeout(renderPreviewBox, 0);

  // remove tag (event delegation)
  tags.addEventListener('click', function(e){
    if(e.target && e.target.classList.contains('rem')){
      var id = parseInt(e.target.getAttribute('data-id'), 10);
      selectedIds = selectedIds.filter(function(x){return x!==id});
      selectedMeta = selectedMeta.filter(function(x){return x.id!==id});
      renderTags();
    }
  });

  // search course (debounced)
  var t=null;
  courseSearch.addEventListener('input', function(){
    clearTimeout(t);
    var qv = courseSearch.value.trim();
    if(!qv){ results.style.display='none'; results.innerHTML=''; return; }
    t=setTimeout(function(){
      var url = new URL(window.location.href);
      url.searchParams.set('ajax','courses');
      url.searchParams.set('q', qv);
      url.searchParams.set('sesskey', getSesskey());
      fetch(url.toString(), {credentials:'same-origin'})
        .then(function(r){ return r.ok?r.json():{items:[]}; })
        .then(function(js){
          results.innerHTML='';
          (js.items||[]).forEach(function(it){
            var row=document.createElement('div');
            row.className='item';
            row.dataset.id = it.id;
            row.dataset.shortname = it.shortname || '';
            row.dataset.fullname  = it.fullname || '';
            row.innerHTML='<b>#'+it.id+'</b> — '+(it.shortname?('<b>'+it.shortname+'</b> — '):'')+it.fullname;
            results.appendChild(row);
          });
          results.style.display = results.children.length ? 'block' : 'none';
        })
        .catch(function(){ results.style.display='none'; results.innerHTML=''; });
    }, 220);
  });

  // select course (event delegation) — FIXED
  results.addEventListener('click', function(e){
    var item = e.target.closest('.item');
    if(!item) return;
    var id = parseInt(item.dataset.id, 10);
    if(!selectedIds.includes(id)){
      selectedIds.push(id);
      selectedMeta.push({
        id: id,
        shortname: item.dataset.shortname || '',
        fullname:  item.dataset.fullname  || ''
      });
      renderTags();
      flash('✅ درس #'+id+' اضافه شد.', false);
    }
    results.style.display='none';
    results.innerHTML='';
    courseSearch.value='';
  });

  // ajax helpers (POST)
  function ajaxPost(action, bodyObj){
    var url = new URL(window.location.href);
    url.searchParams.set('ajax', action);
    url.searchParams.set('sesskey', getSesskey());
    var form = new URLSearchParams();
    Object.keys(bodyObj||{}).forEach(function(k){ form.append(k, bodyObj[k]); });
    return fetch(url.toString(), { method:'POST', credentials:'same-origin', body:form });
  }

  // preview (show 20 items)
  btnPreview.addEventListener('click', function(){
    var custom = txt.value||'';
    ajaxPost('preview', {
      customtext: custom,
      courseids:  courseidsH.value||'',
      limitper:   limitperI.value||'0'
    }).then(r=>r.json()).then(function(js){
      if(!js.ok){ flash('❌ خطا در پیش‌نمایش', true); return; }
      resultsBox.style.display='block';
      resultSummary.textContent = 'مخاطبان یکتا: '+ (js.total_unique||0);
      previewList.style.display='block';
      examplesList.style.display='none';
      previewItems.innerHTML='';
      (js.preview||[]).forEach(function(pm){
        var li=document.createElement('li');
        li.innerHTML='<b>'+ pm.mobile +'</b><pre style="background:#f6f6f6;padding:.6rem;border-radius:.4rem">'+
                      (pm.text||'') +'</pre>';
        previewItems.appendChild(li);
      });
    }).catch(function(){ flash('❌ خطا در پیش‌نمایش', true); });
  });

  // count recipients
  btnCount.addEventListener('click', function(){
    ajaxPost('count', {
      courseids: courseidsH.value||'',
      limitper:  limitperI.value||'0'
    }).then(r=>r.json()).then(function(js){
      if(!js.ok){ flash('❌ خطا در شمارش', true); return; }
      resultsBox.style.display='block';
      previewList.style.display='none';
      examplesList.style.display='none';
      resultSummary.textContent = 'مخاطبان یکتا: ' + (js.total||0);
      flash('ℹ️ '+(js.total||0)+' گیرنده یکتا یافت شد.', false);
    }).catch(function(){ flash('❌ خطا در شمارش', true); });
  });

  // apply (confirm with count → then send)
  btnApply.addEventListener('click', function(){
    if(applying) return;
    applying=true;
    ajaxPost('count', {
      courseids: courseidsH.value||'',
      limitper:  limitperI.value||'0'
    }).then(r=>r.json()).then(function(js){
      var total = (js && js.total) ? js.total : 0;
      if(!confirm('قرار است برای '+ total +' شماره یکتا پیام ارسال شود. ادامه می‌دهید؟')){
        applying=false; return;
      }
      // real apply
      ajaxPost('apply', {
        customtext: txt.value||'',
        courseids:  courseidsH.value||'',
        limitper:   limitperI.value||'0'
      }).then(r=>r.json()).then(function(res){
        applying=false;
        if(!res.ok){ flash('❌ خطا در ارسال گروهی', true); return; }
        resultsBox.style.display='block';
        previewList.style.display='none';
        examplesList.style.display='block';
        resultSummary.textContent = 'ارسال شد: موفق '+ (res.sent_ok||0) +' / ناموفق '+ (res.sent_fail||0) + ' — از '+ (res.total_unique||0)+' یکتا';
        examplesPre.textContent = JSON.stringify(res.examples||[], null, 2);
        flash('✅ ارسال گروهی انجام شد.', false);
      }).catch(function(){ applying=false; flash('❌ خطا در ارسال گروهی', true); });
    }).catch(function(){ applying=false; flash('❌ خطا در شمارش اولیه', true); });
  });

  // test send
  btnTest.addEventListener('click', function(){
    ajaxPost('test', {
      customtext: txt.value||'',
      courseids:  courseidsH.value||'',
      testmobile: testmobileI.value||'',
      testname:   testnameI.value||'کاربر تست'
    }).then(r=>r.json()).then(function(js){
      if(js.ok){
        flash('✅ پیامک تست با موفقیت ارسال شد (HTTP '+ js.http +')', false);
      }else{
        flash('❌ ارسال تست ناموفق: ' + (js.error || ('HTTP '+js.http)), true);
      }
    }).catch(function(){ flash('❌ خطای شبکه در ارسال تست', true); });
  });

})();
</script>
<?php
echo $OUTPUT->footer();

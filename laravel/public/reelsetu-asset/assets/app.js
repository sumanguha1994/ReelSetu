const $ = (s, root=document) => root.querySelector(s);
const $$ = (s, root=document) => [...root.querySelectorAll(s)];
let deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
  event.preventDefault();
  deferredInstallPrompt = event;
  $('#installBtn').hidden = false;
});
$('#installBtn').addEventListener('click', async () => {
  if (!deferredInstallPrompt) {
    alert('To install ReelSetu, open your browser menu and choose “Install app” or “Add to Home screen”.');
    return;
  }
  deferredInstallPrompt.prompt();
  await deferredInstallPrompt.userChoice;
  deferredInstallPrompt = null;
  $('#installBtn').hidden = true;
});
window.addEventListener('appinstalled', () => { $('#installBtn').hidden = true; });

const videoInput = $('#videoInput'), preview = $('#videoPreview'), video = $('#previewVideo');
function loadVideo(file) {
  if (!file) return;
  if (!/video\/(mp4|quicktime)/.test(file.type) && !/\.(mp4|mov)$/i.test(file.name)) {
    alert('Please choose an MP4 or MOV video.'); return;
  }
  if (video.dataset.url) URL.revokeObjectURL(video.dataset.url);
  const url = URL.createObjectURL(file);
  video.src = url; video.dataset.url = url;
  preview.classList.add('visible');
  $('#fileHint').textContent = file.name;
  $('#uploadTitle').textContent = 'Video ready to preview';
}
videoInput.addEventListener('change', e => loadVideo(e.target.files[0]));
const dropzone = $('#dropzone');
['dragenter','dragover'].forEach(type => dropzone.addEventListener(type, e => {e.preventDefault();dropzone.classList.add('dragging')}));
['dragleave','drop'].forEach(type => dropzone.addEventListener(type, e => {e.preventDefault();dropzone.classList.remove('dragging')}));
dropzone.addEventListener('drop', e => loadVideo(e.dataTransfer.files[0]));
$('#clearVideo').addEventListener('click', () => {
  video.pause(); video.removeAttribute('src'); video.load();
  if (video.dataset.url) URL.revokeObjectURL(video.dataset.url);
  video.dataset.url = ''; preview.classList.remove('visible'); videoInput.value='';
  $('#fileHint').textContent='MP4, MOV · Vertical video'; $('#uploadTitle').textContent='Tap to Upload Video';
});

$$('.platform').forEach(label => {
  const input = $('input', label);
  input.addEventListener('change', () => label.classList.toggle('selected', input.checked));
});
$$('.tag').forEach(tag => tag.addEventListener('click', () => tag.classList.toggle('active')));
$('#addTag').addEventListener('click', () => {
  const value = prompt('Add a hashtag (without #):');
  if (!value) return;
  const clean = value.trim().replace(/^#+/,'').replace(/[^\w]/g,'');
  if (!clean) return;
  const tag = document.createElement('button'); tag.type='button'; tag.className='tag active'; tag.textContent='#'+clean;
  tag.addEventListener('click', () => tag.classList.toggle('active'));
  $('#tagLine').insertBefore(tag, $('#addTag'));
});
$('#scheduleToggle').addEventListener('change', e => {
  $('#scheduleDate').hidden = !e.target.checked;
  $('#publishBtn span').textContent = e.target.checked ? 'Schedule Video' : 'Publish Now';
});
$('#publishBtn').addEventListener('click', () => {
  const selected = $$('.platform input:checked').map(x => x.value);
  const caption = $('#caption').value.trim();
  if (!selected.length) { $('#publishStatus').textContent='Choose at least one platform first.'; return; }
  if ($('#scheduleToggle').checked && !$('#scheduleDate').value) { $('#publishStatus').textContent='Choose a date and time to schedule your video.'; return; }
  const btn=$('#publishBtn'), status=$('#publishStatus');
  btn.disabled=true; status.textContent='Preparing your video…';
  let progress=0;
  const timer=setInterval(()=>{
    progress+=25; status.textContent=progress<100 ? `Preparing demo publish… ${progress}%` : '';
    if(progress>=100){
      clearInterval(timer); btn.disabled=false;
      status.textContent=$('#scheduleToggle').checked
        ? `✓ Demo scheduled for ${new Date($('#scheduleDate').value).toLocaleString()}. Platforms: ${selected.join(', ')}.`
        : `✓ Demo publish complete! Selected: ${selected.join(', ')}. Connect platform APIs for real publishing.`;
    }
  },350);
});
$('#viewFilter').addEventListener('change', e => {
  const range=e.target.value;
  const values=range==='30'?[30,65,54,83,73,91,100]:range==='14'?[25,50,45,70,62,84,96]:[45,68,78,60,75,90,100];
  const points=values.map((v,i)=>`${i*116.66} ${150-v*1.35}`).join(' L');
  const path=$('#viewsChart .chart-line'), area=$('#viewsChart .chart-area');
  const d='M'+points;
  path.setAttribute('d',d); area.setAttribute('d',d+' L700 150 L0 150Z');
  $('#viewsChart .chart-dots').innerHTML=values.map((v,i)=>`<circle cx="${i*116.66}" cy="${150-v*1.35}" r="${i===6?6:4}"/>`).join('');
  const labels=range==='30'?['1','5','10','15','20','25','30']:range==='14'?['Mon','Tue','Wed','Thu','Fri','Sat','Sun']:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
  $$('.x-labels span').forEach((el,i)=>el.textContent=labels[i]);
});
$('#commentList').addEventListener('click', e => {
  if (!e.target.matches('.reply-btn')) return;
  const area=e.target.closest('.reply-area'), input=$('input',area), text=input.value.trim();
  if (!text) { input.focus(); return; }
  const sent=document.createElement('div'); sent.className='sent-reply'; sent.textContent='You replied: '+text;
  area.replaceWith(sent);
});

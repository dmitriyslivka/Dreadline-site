import { get, post, patch } from './api.js';
import { escapeHtml as e, pageHeader, panel, emptyState, dialog, formObject, showToast, setInlineErrors, formatDate } from './ui.js';

const labels = {draft:'Чернетка',open:'Відкрита',closed:'Закрита',new:'Нова',reviewing:'На розгляді',contacted:'Зв’язалися',accepted:'Схвалено',declined:'Відхилено',archived:'Архів'};
const options = (items, selected='') => items.map(([value,label]) => `<option value="${e(value)}"${value===selected?' selected':''}>${e(label)}</option>`).join('');
const field = (name,label,value='',type='text',required=false) => `<label class="admin-field${type==='textarea'?' admin-field--full':''}"><span>${e(label)}</span>${type==='textarea'?`<textarea name="${name}" rows="4"${required?' required':''}>${e(value??'')}</textarea>`:`<input name="${name}" type="${type}" value="${e(value??'')}"${required?' required':''}>`}</label>`;
const select = (name,label,items,value='') => `<label class="admin-field"><span>${e(label)}</span><select name="${name}">${options(items,value)}</select></label>`;
const status = (value) => `<span class="admin-status">${e(labels[value]||value)}</span>`;
const rowsOf = result => Array.isArray(result.data) ? result.data : result.data?.rows || [];
const button = (label,attributes,primary=false) => `<button type="button" class="admin-button ${primary?'admin-button--primary':'admin-button--ghost'}" ${attributes}>${e(label)}</button>`;
function paginate(root,meta,refresh) {
    const page=Number(meta?.page)||1,pages=Number(meta?.pages)||1;
    root.insertAdjacentHTML('beforeend',`<nav class="admin-list-pagination" aria-label="Сторінки списку"><span>${e(meta?.total??0)} записів · ${page} / ${pages}</span>${button('Попередня',`data-career-page="${page-1}" ${page<=1?'disabled':''}`)}${button('Наступна',`data-career-page="${page+1}" ${page>=pages?'disabled':''}`)}</nav>`);
    root.querySelectorAll('[data-career-page]').forEach(item=>item.addEventListener('click',()=>{const url=new URL(location.href);url.searchParams.set('page',item.dataset.careerPage);history.pushState({},'',url);refresh();}));
}

export async function renderVacancies(root,state,refresh) {
    const result = await get('vacancies',{q:state.q||'',status:state.status||'',page:state.page||1,limit:25});
    const rows = rowsOf(result);
    root.innerHTML = pageHeader({title:'Вакансії',description:'Створюй чернетки, публікуй відкриті позиції та закривай набір. Відкрита вакансія має повний опис українською й англійською.',actions:button('Створити вакансію','data-create-vacancy',true)})
      +panel('Позиції команди',rows.length?`<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Назва</th><th>Стан</th><th>Гра / напрям</th><th>Оновлено</th><th>Дії</th></tr></thead><tbody>${rows.map(row=>`<tr><td><strong>${e(row.title_uk)}</strong><small>${e(row.slug)}</small></td><td>${status(row.effective_status||row.status)}</td><td>${e(row.game||row.department||'—')}</td><td>${e(formatDate(row.updated_at))}</td><td>${button('Редагувати',`data-edit-vacancy="${row.id}"`)}</td></tr>`).join('')}</tbody></table></div>`:emptyState('Вакансій поки немає','Створи чернетку. На сайті з’являться лише опубліковані відкриті позиції.','users-three'));
    root.querySelector('[data-create-vacancy]')?.addEventListener('click',()=>editVacancy(null,refresh));
    paginate(root,result.meta,refresh);
    root.querySelectorAll('[data-edit-vacancy]').forEach(item=>item.addEventListener('click',()=>editVacancy(Number(item.dataset.editVacancy),refresh)));
}

async function editVacancy(id,refresh) {
    try {
        const row = id ? (await get(`vacancies/${id}`)).data : {};
        const body = `<form data-vacancy-form><div class="admin-form-grid">`
          +field('title_uk','Назва українською',row.title_uk,'text',true)+field('title_en','Назва англійською',row.title_en)
          +field('slug','Адреса (slug)',row.slug)+select('status','Публікація',[['draft','Чернетка'],['open','Відкрита'],['closed','Закрита']],row.status||'draft')
          +select('department','Напрям',[['development','Розробка'],['art','Дизайн і творчість'],['testing','Тестування'],['community','Спільнота'],['operations','Операційна робота'],['other','Інше']],row.department||'other')+field('game','Гра або проєкт',row.game)
          +select('engagement','Формат співпраці',[['unspecified','Уточнюється'],['paid','Оплачувана'],['contract','Контракт'],['volunteer','Волонтерська']],row.engagement||'unspecified')
          +select('work_format','Місце роботи',[['unspecified','Уточнюється'],['remote','Віддалено'],['hybrid','Гібридно'],['onsite','На місці']],row.work_format||'unspecified')
          +field('closes_at','Набір до (необов’язково)',row.closes_at?.replace(' ','T').slice(0,16),'datetime-local')
          +[['summary','Коротко'],['responsibilities','Що потрібно робити'],['requirements','Вимоги'],['offer','Що пропонуємо'],['reward','Винагорода'],['time','Зайнятість'],['location','Локація'],['application_note','Що додати до заявки']].map(([key,label])=>field(`${key}_uk`,`${label} · UK`,row[`${key}_uk`],'textarea')+field(`${key}_en`,`${label} · EN`,row[`${key}_en`],'textarea')).join('')
          +`</div><p class="admin-form-note">Чернетка не публікується. Для відкриття заповни назви, короткий опис, обов’язки й вимоги обома мовами.</p><button class="admin-button admin-button--primary" type="submit">Зберегти вакансію</button><span role="status" data-save-status></span></form>`;
        const modal = dialog({title:id?'Редагувати вакансію':'Нова вакансія',body,wide:true});
        const form = modal.querySelector('form');
        if (row.published_at) { form.elements.slug.readOnly = true; form.elements.slug.title = 'Адреса вже опублікованої вакансії зберігається.'; }
        form.addEventListener('submit',async event=>{
            event.preventDefault(); const save=form.querySelector('[type=submit]');save.disabled=true;
            try { const data=formObject(form); if(!data.closes_at)data.closes_at=null; await (id?patch(`vacancies/${id}`,data):post('vacancies',data)); modal.close();showToast('Вакансію збережено','success');await refresh(); }
            catch(error) {setInlineErrors(form,error.fields?.length?error.fields:[error.message]);}
            finally {save.disabled=false;}
        });
    } catch(error) {showToast(error.message,'error');}
}

export async function renderCandidates(root,state,refresh) {
    const result=await get('candidates',{q:state.q||'',status:state.status||'',page:state.page||1,limit:25});const rows=rowsOf(result);
    root.innerHTML=pageHeader({title:'Заявки до команди',description:'Вхідні звернення з вакансій, загальної форми, франшизи та спонсорства. Дані й внутрішні нотатки доступні лише уповноваженим адміністраторам.'})
      +panel('Вхідні заявки',rows.length?`<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Звернення</th><th>Ім’я</th><th>Напрям</th><th>Стан</th><th>Надійшло</th><th></th></tr></thead><tbody>${rows.map(row=>`<tr><td><code>${e(row.reference)}</code></td><td>${e(row.name)}</td><td>${e(row.vacancy_title||row.kind)}</td><td>${status(row.status)}</td><td>${e(formatDate(row.created_at))}</td><td>${button('Розглянути',`data-review-candidate="${row.id}"`)}</td></tr>`).join('')}</tbody></table></div>`:emptyState('Нових заявок поки немає','Звернення з форм співпраці та відкритих вакансій з’являться тут.','users-three'));
    root.querySelectorAll('[data-review-candidate]').forEach(item=>item.addEventListener('click',()=>reviewCandidate(Number(item.dataset.reviewCandidate),refresh)));
    paginate(root,result.meta,refresh);
}

async function reviewCandidate(id,refresh) {
    try {
        const row=(await get(`candidates/${id}`)).data;
        const details=[['Звернення',row.reference],['Ім’я',row.name],['Зв’язок',row.contact],['Проєкт',row.project_name],['Портфоліо',row.portfolio_url],['Досвід',row.experience],['Зайнятість',row.availability],['Повідомлення',row.message]];
        const body=`<dl class="admin-review-details">${details.filter(([,value])=>value).map(([label,value])=>`<div><dt>${e(label)}</dt><dd>${e(value)}</dd></div>`).join('')}</dl><form data-candidate-form><div class="admin-form-grid">`
          +select('status','Стан розгляду',Object.entries(labels).filter(([key])=>!['draft','open','closed'].includes(key)),row.status)
          +field('assigned_admin_id','ID відповідального (необов’язково)',row.assigned_admin_id,'number')
          +field('internal_note','Внутрішня нотатка',row.internal_note,'textarea')
          +`</div><p class="admin-form-note">Збереження не надсилає повідомлення заявнику. Для відповіді використай вказаний ним спосіб зв’язку.</p><button class="admin-button admin-button--primary" type="submit">Зберегти розгляд</button></form>`;
        const modal=dialog({title:'Розгляд заявки',body,wide:true});const form=modal.querySelector('form');
        form.addEventListener('submit',async event=>{event.preventDefault();const save=form.querySelector('[type=submit]');save.disabled=true;try{const data=formObject(form);data.assigned_admin_id=data.assigned_admin_id?Number(data.assigned_admin_id):null;await patch(`candidates/${id}`,data);modal.close();showToast('Заявку оновлено','success');await refresh();}catch(error){setInlineErrors(form,error.fields?.length?error.fields:[error.message]);}finally{save.disabled=false;}});
    }catch(error){showToast(error.message,'error');}
}

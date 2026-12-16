'use strict';
window.CRM = (() => {
    const base = document.querySelector('meta[name=app-base]')?.content || '/';
    const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = value => { const [whole, fraction='00'] = String(value ?? '0').split('.'); return whole.replace(/\B(?=(\d{3})+(?!\d))/g,'.') + (fraction.padEnd(2,'0') !== '00' ? ',' + fraction.padEnd(2,'0') : '') + ' đ'; };
    const statuses = {cho_xac_nhan:'Chờ xử lý',dang_xu_ly:'Đang giao',hoan_thanh:'Hoàn thành',da_huy:'Hủy'};
    const badge = value => `<span class="badge text-bg-${({cho_xac_nhan:'warning',dang_xu_ly:'primary',hoan_thanh:'success',da_huy:'secondary'})[value] || 'secondary'}">${escape(statuses[value] || value)}</span>`;
    const notify = (message, error=false) => {
        if (error) { document.getElementById('pageAlert').innerHTML = `<div class="alert alert-danger alert-dismissible" role="alert">${escape(message)}<button class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button></div>`; }
        else { document.getElementById('toastMessage').textContent = message; bootstrap.Toast.getOrCreateInstance(document.getElementById('appToast')).show(); }
    };
    async function api(scope, action, parameters={}, data=null, signal=null) {
        const url = base + `api/${scope}/index.php?` + new URLSearchParams({action,...parameters});
        const controller = new AbortController(); const timeout = setTimeout(() => controller.abort(), 20000);
        const abort = () => controller.abort(); signal?.addEventListener('abort',abort,{once:true});
        try {
            const options = {credentials:'same-origin',signal:controller.signal,headers:{Accept:'application/json'}};
            if(data !== null) { options.method='POST'; if(data instanceof FormData){data.set('csrf_token',csrf);options.body=data;}else{options.headers['Content-Type']='application/json';options.body=JSON.stringify({...data,csrf_token:csrf});} }
            const response = await fetch(url,options); let body;
            try { body=await response.json(); } catch { throw new Error('Máy chủ trả dữ liệu không hợp lệ. Hãy thử lại.'); }
            if(!response.ok || !body.success){const error=new Error(body.message || `HTTP ${response.status}`);error.status=response.status;error.data=body.data;throw error;}
            return body.data;
        } catch(error) {
            if(error.name==='AbortError' && !signal?.aborted) throw new Error('Kết nối quá thời gian chờ. Bạn có thể thử lại.');
            if(error instanceof TypeError) throw new Error('Không kết nối được máy chủ. Hãy kiểm tra mạng.');
            throw error;
        } finally {clearTimeout(timeout);signal?.removeEventListener('abort',abort);}
    }
    async function download(action,parameters,data={}) {
        const response=await fetch(base+'api/admin/index.php?'+new URLSearchParams({action,...parameters}),{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({...data,csrf_token:csrf})});
        if(!response.ok){let error;try{error=await response.json();}catch{} throw new Error(error?.message || 'Không tải được tệp.');}
        const blob=await response.blob();const link=document.createElement('a');const href=URL.createObjectURL(blob);link.href=href;link.download=response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'download';link.click();setTimeout(()=>URL.revokeObjectURL(href),1000);
    }
    const debounce=(fn,delay=300)=>{let timer;return(...args)=>{clearTimeout(timer);timer=setTimeout(()=>fn(...args),delay);};};
    const formData=form=>Object.fromEntries(new FormData(form));
    function validation(form,errors={}) {
        form.querySelectorAll('.is-invalid').forEach(el=>el.classList.remove('is-invalid'));
        for(const [name,message] of Object.entries(errors)){const field=form.elements.namedItem(name);if(field instanceof HTMLElement){field.classList.add('is-invalid');let feedback=field.parentElement.querySelector('.invalid-feedback');if(!feedback){feedback=document.createElement('div');feedback.className='invalid-feedback';field.after(feedback);}feedback.textContent=message;}}
    }
    document.addEventListener('input',event=>event.target.classList?.remove('is-invalid'));
    document.addEventListener('change',event=>event.target.classList?.remove('is-invalid'));
    document.getElementById('themeToggle')?.addEventListener('click',()=>{const theme=document.documentElement.dataset.bsTheme==='dark'?'light':'dark';document.documentElement.dataset.bsTheme=theme;try{localStorage.setItem('crm-theme',theme);}catch{}document.dispatchEvent(new Event('themechange'));});
    return {base,csrf,escape,money,statuses,badge,notify,api,download,debounce,formData,validation};
})();

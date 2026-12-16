'use strict';
(async()=>{
const {api,base,escape:e,money,badge,notify,debounce,formData,validation}=CRM;
const app=document.getElementById('publicApp');const page=app.dataset.page;let cart=null,loadController=null;
const cartStorageKey='kh360-cart-v1:'+base;

function readDraft(){try{const value=JSON.parse(localStorage.getItem(cartStorageKey)||'null');return value?.version===1&&Array.isArray(value.items)&&value.items.length<=30?value.items.filter(item=>Number.isSafeInteger(Number(item.id))&&Number(item.id)>0&&Number.isSafeInteger(Number(item.quantity))&&Number(item.quantity)>0&&Number(item.quantity)<=100000):[];}catch{return [];}}
function saveDraft(value){try{localStorage.setItem(cartStorageKey,JSON.stringify({version:1,items:value.items.map(item=>({id:item.id,quantity:item.so_luong,price:item.gia}))}));}catch{/* Giỏ session vẫn dùng được khi browser chặn storage. */}}
async function syncCart(){let value;try{value=await api('public','cart-sync',{}, {items:readDraft()});}catch(error){if(error.status!==422)throw error;value=await api('public','cart-sync',{}, {items:[]});}saveDraft(value);const messages=value.messages||[];if(value.restored)messages.unshift('Đã khôi phục giỏ hàng và kiểm tra lại giá trên máy chủ.');if(messages.length){let notice=document.getElementById('cartNotice');if(!notice){notice=document.createElement('div');notice.id='cartNotice';notice.className='alert alert-warning';notice.setAttribute('role','status');app.prepend(notice);}notice.textContent=messages.join(' ');}return value;}
await syncCart();

const spinner='<div class="spinner-row"><span class="spinner-border" role="status" aria-label="Đang tải"></span></div>';
const image=p=>p.hinh_anh?`<img class="product-image" src="${e(base+p.hinh_anh)}" alt="${e(p.ten_san_pham)}">`:'<div class="product-placeholder"><i class="bi bi-box-seam" aria-hidden="true"></i></div>';
const card=p=>`<div class="col-sm-6 col-lg-4 col-xl-3"><article class="card product-card">${image(p)}<div class="card-body d-flex flex-column"><h3 class="card-title"><a class="text-body text-decoration-none" href="${e(base+'index.php?page=product&id='+p.id)}">${e(p.ten_san_pham)}</a></h3><p class="price mt-auto">${money(p.gia)}</p><button class="btn btn-outline-primary" data-add="${p.id}"><i class="bi bi-cart-plus me-2"></i>Thêm vào giỏ</button></div></article></div>`;

async function products(p=1){loadController?.abort();loadController=new AbortController();const grid=document.getElementById('productGrid');grid.innerHTML=spinner;try{const data=await api('public','products',{...formData(document.getElementById('productFilters')||document.createElement('form')),p:String(p)},null,loadController.signal);grid.innerHTML=data.items.length?data.items.map(card).join(''):'<div class="empty-state">Không có sản phẩm phù hợp.</div>';const pager=document.getElementById('catalogPager');if(pager){pager.innerHTML=`<span class="align-self-center me-2">${data.total} sản phẩm · Trang ${data.page}/${data.pages}</span>`+[...new Set([1,data.page-1,data.page,data.page+1,data.pages])].filter(n=>n>=1&&n<=data.pages).map(n=>`<button class="btn btn-sm ${n===data.page?'btn-primary':'btn-outline-secondary'}" data-page="${n}">${n}</button>`).join('');}}catch(error){if(error.name!=='AbortError'){grid.innerHTML='<div class="empty-state">Chưa tải được sản phẩm. Hãy thử lại.</div>';notify(error.message,true);}}}

async function renderCart(){
    const container=document.getElementById('cartContent');
    container.innerHTML=spinner;
    cart=await syncCart();

    let summaryHtml = '';
    if (cart.discount_percent > 0) {
        summaryHtml = `<div class="text-end">
            <div class="small text-secondary">Tạm tính: <span>${money(cart.subtotal)}</span></div>
            <div class="small text-success fw-semibold"><i class="bi bi-award-fill me-1"></i>Ưu đãi hạng ${e(cart.tier_info?.label||'Thành viên')} (-${cart.discount_percent}%): -${money(cart.discount_amount)}</div>
            <div class="fs-5 fw-bold text-primary mt-1">Tổng thanh toán: ${money(cart.total)}</div>
        </div>`;
    } else {
        summaryHtml = `<strong class="fs-5">Tổng ${money(cart.total)}</strong>`;
    }

    container.innerHTML=cart.items.length?`<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th></th></tr></thead><tbody>${cart.items.map(item=>`<tr><td>${e(item.ten_san_pham)}</td><td class="text-nowrap">${money(item.gia)}</td><td><input class="form-control" style="min-width:95px" type="number" min="1" max="100000" value="${item.so_luong}" data-qty="${item.id}" aria-label="Số lượng ${e(item.ten_san_pham)}"></td><td class="text-nowrap">${money(item.tong_tien)}</td><td><button class="btn btn-sm btn-outline-danger" data-remove="${item.id}">Xóa</button></td></tr>`).join('')}</tbody></table></div><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><button class="btn btn-outline-secondary" id="clearCart">Xóa giỏ</button>${summaryHtml}</div><p class="small-note mt-3 mb-0">Mỗi sản phẩm tạo một đơn riêng, cùng mã đợt đặt. Giá và chiết khấu được kiểm tra lại trên máy chủ khi xác nhận.</p>`:'<div class="empty-state"><i class="bi bi-cart fs-1"></i><p>Giỏ hàng đang trống.</p><a class="btn btn-primary" href="'+base+'index.php?page=products">Chọn sản phẩm</a></div>';

    // Tự động điền trước thông tin khách hàng nếu đã đăng nhập thành viên (1-Click Checkout)
    try {
        const cartData = await api('public', 'cart');
        if (cartData.customer) {
            const form = document.getElementById('customerForm');
            if (form) {
                if (!form.elements.ho_ten.value) form.elements.ho_ten.value = cartData.customer.ho_ten || '';
                if (!form.elements.email.value) form.elements.email.value = cartData.customer.email || '';
                if (!form.elements.so_dien_thoai.value) form.elements.so_dien_thoai.value = cartData.customer.so_dien_thoai || '';
                if (!form.elements.dia_chi.value) form.elements.dia_chi.value = cartData.customer.dia_chi || '';
                if (cartData.customer.ngay_sinh && !form.elements.ngay_sinh.value) form.elements.ngay_sinh.value = cartData.customer.ngay_sinh;
                if (cartData.customer.gioi_tinh) form.elements.gioi_tinh.value = cartData.customer.gioi_tinh;
            }

            // Tải sổ địa chỉ nhận hàng của khách
            const addrList = document.getElementById('savedAddressesList');
            if (addrList) {
                try {
                    const addrData = await api('public', 'customer-addresses');
                    const addresses = addrData.addresses || [];
                    if (addresses.length) {
                        addrList.innerHTML = addresses.map(a => `
                            <button type="button" class="btn btn-sm ${a.is_default ? 'btn-outline-primary active' : 'btn-outline-secondary'} text-start d-flex flex-column p-2 address-quick-pick" data-pick-name="${e(a.ten_nguoi_nhan)}" data-pick-phone="${e(a.so_dien_thoai)}" data-pick-address="${e(a.dia_chi)}" style="min-width: 220px; max-width: 320px;">
                                <div class="d-flex justify-content-between align-items-center w-100 mb-1">
                                    <strong class="small"><i class="bi ${a.nhan_dia_chi==='Công ty'?'bi-building':'bi-house-door'} me-1"></i>${e(a.nhan_dia_chi)}</strong>
                                    ${a.is_default ? '<span class="badge bg-primary ms-1" style="font-size:0.65rem;">Mặc định</span>' : ''}
                                </div>
                                <div class="small fw-semibold text-truncate w-100">${e(a.ten_nguoi_nhan)} · ${e(a.so_dien_thoai)}</div>
                                <div class="small text-secondary text-truncate w-100">${e(a.dia_chi)}</div>
                            </button>
                        `).join('');
                    } else {
                        addrList.innerHTML = '<span class="small text-secondary">Chưa có địa chỉ nào trong sổ. Đánh dấu checkbox bên dưới để lưu địa chỉ này.</span>';
                    }
                } catch {
                    addrList.innerHTML = '';
                }
            }
        }
    } catch {}

    const submitBtn = document.querySelector('#customerForm button[type=submit]');
    if (submitBtn) submitBtn.disabled = !cart.items.length;
}

app.addEventListener('click',async event=>{
    const pickBtn = event.target.closest('.address-quick-pick');
    if (pickBtn) {
        document.querySelectorAll('.address-quick-pick').forEach(b => b.classList.remove('active', 'btn-outline-primary'));
        document.querySelectorAll('.address-quick-pick').forEach(b => b.classList.add('btn-outline-secondary'));
        pickBtn.classList.remove('btn-outline-secondary');
        pickBtn.classList.add('btn-outline-primary', 'active');
        const form = document.getElementById('customerForm');
        if (form) {
            form.elements.ho_ten.value = pickBtn.dataset.pickName || '';
            form.elements.so_dien_thoai.value = pickBtn.dataset.pickPhone || '';
            form.elements.dia_chi.value = pickBtn.dataset.pickAddress || '';
            notify('Đã chọn địa chỉ: ' + (pickBtn.dataset.pickName || ''));
        }
        return;
    }
    const button=event.target.closest('button');
    if(!button)return;
    try{
        if(button.dataset.add){
            button.disabled=true;
            saveDraft(await api('public','cart-update',{}, {operation:'add',id:button.dataset.add,quantity:'1'}));
            notify('Đã thêm sản phẩm vào giỏ.');
        }else if(button.dataset.page){
            await products(Number(button.dataset.page));
        }else if(button.dataset.remove){
            saveDraft(await api('public','cart-update',{}, {operation:'remove',id:button.dataset.remove}));
            await renderCart();
        }else if(button.id==='clearCart'){
            saveDraft(await api('public','cart-update',{}, {operation:'clear'}));
            await renderCart();
        }
    }catch(error){
        notify(error.message,true);
    }finally{
        button.disabled=false;
    }
});

app.addEventListener('change',async event=>{
    if(event.target.dataset.qty){
        try{
            saveDraft(await api('public','cart-update',{}, {operation:'update',id:event.target.dataset.qty,quantity:event.target.value}));
            await renderCart();
        }catch(error){
            notify(error.message,true);
        }
    }
});

// Đăng xuất khách hàng
document.getElementById('customerLogoutBtn')?.addEventListener('click', async () => {
    try {
        await api('public', 'customer-logout', {}, {});
        notify('Đã đăng xuất tài khoản thành công.');
        setTimeout(() => { window.location.href = base; }, 600);
    } catch (error) {
        notify(error.message, true);
    }
});

if(page==='home'||page==='products'){
    await products();
    document.getElementById('productFilters')?.addEventListener('submit',event=>{
        event.preventDefault();
        document.getElementById('suggestions').innerHTML='';
        products();
    });
    let suggestionController;
    document.getElementById('searchProducts')?.addEventListener('input',debounce(async event=>{
        suggestionController?.abort();
        suggestionController=new AbortController();
        const box=document.getElementById('suggestions');
        const q=event.target.value;
        if(!q.trim()){box.innerHTML='';products();return;}
        try{
            const result=await api('public','products',{q,suggest:'1'},null,suggestionController.signal);
            box.innerHTML=result.items.map(item=>`<a class="list-group-item list-group-item-action" href="${e(base+'index.php?page=product&id='+item.id)}">${e(item.ten_san_pham)} <small>${money(item.gia)}</small></a>`).join('');
            products();
        }catch(error){
            if(error.name!=='AbortError')notify(error.message,true);
        }
    }));
}

if(page==='product'){
    const {product}=await api('public','product',{id:app.dataset.id});
    document.title=product.ten_san_pham+' · Khách Hàng 360';
    document.getElementById('productDetail').innerHTML=`<div class="row g-4"><div class="col-md-5">${image(product)}</div><div class="col-md-7"><h1 class="h3">${e(product.ten_san_pham)}</h1><p class="fs-4 price">${money(product.gia)}</p><p style="white-space:pre-line">${e(product.mo_ta)}</p><button class="btn btn-primary" data-add="${product.id}"><i class="bi bi-cart-plus me-1"></i>Thêm vào giỏ</button></div></div>`;
}

if(page==='cart') await renderCart();

// Đặt hàng tại trang Cart
const customerForm=document.getElementById('customerForm');
if(customerForm){
    const check=debounce(async()=>{
        try{
            const data=formData(customerForm);
            if(!data.email&&!data.so_dien_thoai)return;
            const result=await api('public','duplicate',{},data);
            document.getElementById('duplicateNotice').textContent=result.exists?'Thông tin liên hệ đã có trong hệ thống. Nếu bạn đã có tài khoản, hãy đăng nhập để được đồng bộ đơn vào hồ sơ.':'Thông tin người nhận mới.';
        }catch(error){
            document.getElementById('duplicateNotice').textContent=error.message;
        }
    });
    ['email','so_dien_thoai'].forEach(key=>customerForm.elements[key].addEventListener('input',check));
    customerForm.addEventListener('submit',async event=>{
        event.preventDefault();
        customerForm.classList.add('was-validated');
        if(!customerForm.checkValidity())return;
        const button=customerForm.querySelector('button[type=submit]');
        button.disabled=true;
        try{
            const data=formData(customerForm);
            const result=await api('public','checkout',{}, {...data,quote:cart.quote,checkout_key:cart.checkout_key});
            saveDraft({items:[]});
            document.getElementById('checkoutResult').innerHTML=`<div class="alert alert-success"><h2 class="h5 fw-bold"><i class="bi bi-check-circle-fill text-success me-2"></i>Đặt hàng thành công!</h2><p>Lưu lại mã đợt đặt để tra cứu tiến độ đơn hàng:</p><p class="order-code fw-bold fs-5">${e(result.batch_code)}</p><p class="mb-2">${result.order_codes.length} đơn hàng · Tổng cộng: <strong>${money(result.total)}</strong></p><div class="d-flex gap-2 mt-3"><a class="btn btn-outline-success btn-sm" href="${base}index.php?page=lookup">Tra cứu đơn ngay</a><a class="btn btn-primary btn-sm" href="${base}index.php?page=account">Xem trong tài khoản</a></div></div>`;
            await renderCart();
        }catch(error){
            validation(customerForm,error.data?.errors);
            notify(error.message,true);
            if(error.status===409&&page==='cart')await renderCart();
        }finally{
            button.disabled=page==='cart'&&!cart?.items.length;
        }
    });
}

// Đăng nhập khách hàng
const customerLoginForm = document.getElementById('customerLoginForm');
if (customerLoginForm) {
    customerLoginForm.addEventListener('submit', async event => {
        event.preventDefault();
        customerLoginForm.classList.add('was-validated');
        if (!customerLoginForm.checkValidity()) return;
        const btn = customerLoginForm.querySelector('button[type=submit]');
        btn.disabled = true;
        try {
            const res = await api('public', 'customer-login', {}, formData(customerLoginForm));
            notify('Đăng nhập thành công! Chào mừng ' + res.customer.ho_ten);
            setTimeout(() => { window.location.href = base + 'index.php?page=account'; }, 700);
        } catch (error) {
            document.getElementById('customerLoginAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
            btn.disabled = false;
        }
    });
}

// Đăng ký thành viên
const customerRegisterForm = document.getElementById('customerRegisterForm');
if (customerRegisterForm) {
    customerRegisterForm.addEventListener('submit', async event => {
        event.preventDefault();
        customerRegisterForm.classList.add('was-validated');
        if (!customerRegisterForm.checkValidity()) return;
        const btn = customerRegisterForm.querySelector('button[type=submit]');
        btn.disabled = true;
        try {
            const res = await api('public', 'register', {}, formData(customerRegisterForm));
            if (res.requires_verification) {
                let html = `<div class="alert alert-info"><h3 class="h6 fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>Yêu cầu xác thực Email</h3><p class="mb-0">${e(res.message || 'Email này đã có đơn hàng trước đây. Vui lòng xác thực email để hoàn tất nâng cấp.')}</p></div>`;
                if (res.verify_link) {
                    html += `<div class="card p-3 border-info bg-info-subtle mb-3 mt-2"><strong>Liên kết xác thực tài khoản (Demo):</strong><br><a class="mt-1 d-inline-block text-break fw-semibold" href="${e(res.verify_link)}">${e(res.verify_link)}</a></div>`;
                }
                document.getElementById('customerRegisterAlert').innerHTML = html;
                customerRegisterForm.reset();
                customerRegisterForm.classList.remove('was-validated');
            } else {
                notify('Đăng ký tài khoản thành công!');
                setTimeout(() => { window.location.href = base + 'index.php?page=account'; }, 700);
            }
        } catch (error) {
            validation(customerRegisterForm, error.data?.errors);
            document.getElementById('customerRegisterAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
        } finally {
            btn.disabled = false;
        }
    });
}

// Xác thực Email (Nâng cấp tài khoản ẩn danh)
const verifyEmailForm = document.getElementById('verifyEmailForm');
if (verifyEmailForm) {
    verifyEmailForm.addEventListener('submit', async event => {
        event.preventDefault();
        verifyEmailForm.classList.add('was-validated');
        if (!verifyEmailForm.checkValidity()) return;
        const btn = verifyEmailForm.querySelector('button[type=submit]');
        btn.disabled = true;
        try {
            const res = await api('public', 'verify-email', {}, formData(verifyEmailForm));
            notify('Xác thực thành công!');
            document.getElementById('verifyAlert').innerHTML = `<div class="alert alert-success"><strong>Thành công!</strong> ${e(res.message || 'Tài khoản của bạn đã được kích hoạt.')} Đang chuyển hướng đến tài khoản…</div>`;
            setTimeout(() => { window.location.href = base + 'index.php?page=account'; }, 900);
        } catch (error) {
            document.getElementById('verifyAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
            btn.disabled = false;
        }
    });
}

// Trang Quản lý tài khoản & Lịch sử đơn hàng
if (page === 'account') {
    async function loadCustomerOrders() {
        const box = document.getElementById('customerOrdersContainer');
        if (!box) return;
        box.innerHTML = spinner;
        try {
            const data = await api('public', 'customer-orders');
            const orders = data.orders || [];
            if (!orders.length) {
                box.innerHTML = '<div class="empty-state py-4"><i class="bi bi-bag-x fs-1 text-secondary"></i><p class="mt-2 mb-3">Bạn chưa có đơn hàng nào.</p><a class="btn btn-primary btn-sm" href="' + base + 'index.php?page=products">Mua sắm ngay</a></div>';
                return;
            }
            box.innerHTML = `<div class="table-responsive"><table class="table align-middle table-hover"><thead><tr><th>Mã đơn</th><th>Sản phẩm</th><th>SL</th><th>Tổng tiền</th><th>Ngày đặt</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>${orders.map(o => `<tr><td><code class="small fw-bold">${e(o.ma_don.slice(0, 10))}…</code></td><td>${e(o.ten_san_pham_snapshot)}</td><td>${o.so_luong}</td><td class="text-nowrap fw-semibold">${money(o.tong_tien)}</td><td class="small">${e(o.dat_luc || o.ngay_dat)}</td><td>${badge(o.trang_thai)}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="${base}print.php?id=${o.id}" title="In phiếu đơn"><i class="bi bi-printer"></i></a> ${o.trang_thai === 'cho_xac_nhan' ? `<button class="btn btn-sm btn-outline-danger ms-1" data-cancel-order="${o.id}">Hủy đơn</button>` : ''}</td></tr>`).join('')}</tbody></table></div>`;
        } catch (error) {
            box.innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
        }
    }
    await loadCustomerOrders();
    document.getElementById('refreshCustomerOrders')?.addEventListener('click', loadCustomerOrders);

    // Hủy đơn hàng từ phía khách
    document.getElementById('customerOrdersContainer')?.addEventListener('click', async event => {
        const btn = event.target.closest('[data-cancel-order]');
        if (!btn) return;
        const orderId = btn.dataset.cancelOrder;
        if (!confirm('Bạn có chắc chắn muốn hủy đơn hàng này không? Thao tác này không thể hoàn tác.')) return;
        btn.disabled = true;
        try {
            await api('public', 'customer-cancel-order', {}, {order_id: orderId});
            notify('Đã hủy đơn hàng thành công.');
            await loadCustomerOrders();
        } catch (error) {
            notify(error.message, true);
            btn.disabled = false;
        }
    });

    // Quản lý Sổ địa chỉ nhận hàng
    let customerAddresses = [];
    const addressModalEl = document.getElementById('addressModal');
    const addressModal = addressModalEl ? bootstrap.Modal.getOrCreateInstance(addressModalEl) : null;
    const addressForm = document.getElementById('addressForm');

    async function loadCustomerAddresses() {
        const box = document.getElementById('customerAddressesContainer');
        if (!box) return;
        box.innerHTML = spinner;
        try {
            const data = await api('public', 'customer-addresses');
            customerAddresses = data.addresses || [];
            if (!customerAddresses.length) {
                box.innerHTML = '<div class="empty-state py-4"><i class="bi bi-geo-alt fs-1 text-secondary"></i><p class="mt-2 mb-3">Bạn chưa có địa chỉ nhận hàng nào trong sổ.</p><button class="btn btn-primary btn-sm" id="emptyAddAddrBtn"><i class="bi bi-plus-lg me-1"></i>Thêm địa chỉ đầu tiên</button></div>';
                document.getElementById('emptyAddAddrBtn')?.addEventListener('click', openAddAddressModal);
                return;
            }
            box.innerHTML = `<div class="row g-3">${customerAddresses.map(a => `
                <div class="col-md-6">
                    <div class="card h-100 p-3 border ${a.is_default ? 'border-primary bg-primary-subtle bg-opacity-10' : ''} shadow-sm position-relative">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge ${a.is_default ? 'text-bg-primary' : 'text-bg-secondary'}"><i class="bi ${a.nhan_dia_chi==='Công ty'?'bi-building':'bi-house-door'} me-1"></i>${e(a.nhan_dia_chi)}</span>
                            ${a.is_default ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Mặc định</span>' : ''}
                        </div>
                        <h3 class="h6 fw-bold mb-1">${e(a.ten_nguoi_nhan)}</h3>
                        <p class="small text-secondary mb-1"><i class="bi bi-telephone me-1"></i>${e(a.so_dien_thoai)}</p>
                        <p class="small mb-3 text-break flex-grow-1"><i class="bi bi-geo-alt me-1 text-danger"></i>${e(a.dia_chi)}</p>
                        <div class="d-flex gap-2 border-top pt-2 mt-auto">
                            ${!a.is_default ? `<button class="btn btn-sm btn-outline-secondary py-0 px-2" data-set-default="${a.id}" title="Đặt làm địa chỉ nhận hàng mặc định">Mặc định</button>` : ''}
                            <button class="btn btn-sm btn-outline-primary py-0 px-2 ms-auto" data-edit-address="${a.id}"><i class="bi bi-pencil me-1"></i>Sửa</button>
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" data-delete-address="${a.id}"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                </div>
            `).join('')}</div>`;
        } catch (error) {
            box.innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
        }
    }
    await loadCustomerAddresses();

    function openAddAddressModal() {
        if (!addressForm || !addressModal) return;
        addressForm.reset();
        addressForm.classList.remove('was-validated');
        document.getElementById('addrId').value = '';
        document.getElementById('addressAlert').innerHTML = '';
        document.getElementById('addressModalTitle').textContent = 'Thêm địa chỉ nhận hàng';
        document.getElementById('addrDefault').checked = customerAddresses.length === 0;
        addressModal.show();
    }

    document.getElementById('addNewAddressBtn')?.addEventListener('click', openAddAddressModal);

    // Xử lý click Sửa, Xóa, Đặt mặc định địa chỉ
    document.getElementById('customerAddressesContainer')?.addEventListener('click', async event => {
        const btn = event.target.closest('button');
        if (!btn) return;
        if (btn.dataset.setDefault) {
            btn.disabled = true;
            try {
                await api('public', 'customer-address-default', {}, {id: btn.dataset.setDefault});
                notify('Đã đặt làm địa chỉ mặc định.');
                await loadCustomerAddresses();
            } catch (err) {
                notify(err.message, true);
                btn.disabled = false;
            }
        } else if (btn.dataset.editAddress) {
            const addr = customerAddresses.find(a => String(a.id) === btn.dataset.editAddress);
            if (!addr || !addressForm || !addressModal) return;
            addressForm.reset();
            addressForm.classList.remove('was-validated');
            document.getElementById('addrId').value = addr.id;
            document.getElementById('addrName').value = addr.ten_nguoi_nhan;
            document.getElementById('addrPhone').value = addr.so_dien_thoai;
            document.getElementById('addrDetail').value = addr.dia_chi;
            document.getElementById('addrLabel').value = addr.nhan_dia_chi || 'Nhà riêng';
            document.getElementById('addrDefault').checked = Boolean(Number(addr.is_default));
            document.getElementById('addressAlert').innerHTML = '';
            document.getElementById('addressModalTitle').textContent = 'Chỉnh sửa địa chỉ nhận hàng';
            addressModal.show();
        } else if (btn.dataset.deleteAddress) {
            if (!confirm('Bạn có chắc chắn muốn xóa địa chỉ này khỏi sổ địa chỉ không?')) return;
            btn.disabled = true;
            try {
                await api('public', 'customer-address-delete', {}, {id: btn.dataset.deleteAddress});
                notify('Đã xóa địa chỉ thành công.');
                await loadCustomerAddresses();
            } catch (err) {
                notify(err.message, true);
                btn.disabled = false;
            }
        }
    });

    // Submit form thêm/sửa địa chỉ
    if (addressForm) {
        addressForm.addEventListener('submit', async event => {
            event.preventDefault();
            addressForm.classList.add('was-validated');
            if (!addressForm.checkValidity()) return;
            const btn = document.getElementById('saveAddressBtn');
            btn.disabled = true;
            try {
                const res = await api('public', 'customer-address-save', {}, formData(addressForm));
                notify(res.message || 'Đã lưu địa chỉ thành công.');
                addressModal.hide();
                await loadCustomerAddresses();
            } catch (err) {
                validation(addressForm, err.data?.errors);
                document.getElementById('addressAlert').innerHTML = `<div class="alert alert-danger">${e(err.message)}</div>`;
            } finally {
                btn.disabled = false;
            }
        });
    }

    // Tự động chuyển tab nếu có hash trên URL
    if (window.location.hash === '#tabAddresses' || window.location.hash === '#addressesSection') {
        const trigger = document.querySelector('button[data-bs-target="#tabAddresses"]');
        if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
    }

    // Cập nhật thông tin hồ sơ
    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', async event => {
            event.preventDefault();
            profileForm.classList.add('was-validated');
            if (!profileForm.checkValidity()) return;
            const btn = profileForm.querySelector('button[type=submit]');
            btn.disabled = true;
            try {
                await api('public', 'customer-profile', {}, formData(profileForm));
                notify('Cập nhật thông tin thành công!');
                document.getElementById('profileAlert').innerHTML = '<div class="alert alert-success">Đã lưu thông tin mới.</div>';
                setTimeout(() => location.reload(), 900);
            } catch (error) {
                validation(profileForm, error.data?.errors);
                document.getElementById('profileAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
                btn.disabled = false;
            }
        });
    }

    // Đổi mật khẩu khách hàng
    const pwForm = document.getElementById('customerPasswordForm');
    if (pwForm) {
        pwForm.addEventListener('submit', async event => {
            event.preventDefault();
            pwForm.classList.add('was-validated');
            if (!pwForm.checkValidity()) return;
            const btn = pwForm.querySelector('button[type=submit]');
            btn.disabled = true;
            try {
                await api('public', 'customer-password', {}, formData(pwForm));
                notify('Đổi mật khẩu thành công!');
                pwForm.reset();
                pwForm.classList.remove('was-validated');
                document.getElementById('passwordAlert').innerHTML = '<div class="alert alert-success">Đã đổi mật khẩu thành công!</div>';
            } catch (error) {
                validation(pwForm, error.data?.errors);
                document.getElementById('passwordAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
            } finally {
                btn.disabled = false;
            }
        });
    }
}

// Quên mật khẩu
const forgotPasswordForm = document.getElementById('forgotPasswordForm');
if (forgotPasswordForm) {
    forgotPasswordForm.addEventListener('submit', async event => {
        event.preventDefault();
        forgotPasswordForm.classList.add('was-validated');
        if (!forgotPasswordForm.checkValidity()) return;
        const btn = forgotPasswordForm.querySelector('button[type=submit]');
        btn.disabled = true;
        try {
            const res = await api('public', 'forgot-password', {}, formData(forgotPasswordForm));
            let html = `<div class="alert alert-success">${e(res.message || 'Yêu cầu đặt lại mật khẩu đã được xử lý.')}</div>`;
            if (res.reset_link) {
                html += `<div class="card p-3 border-success bg-success-subtle mb-3"><strong>Liên kết đặt lại mật khẩu (Demo):</strong><br><a class="mt-1 d-inline-block text-break fw-semibold" href="${e(res.reset_link)}">${e(res.reset_link)}</a></div>`;
            }
            document.getElementById('forgotAlert').innerHTML = html;
        } catch (error) {
            document.getElementById('forgotAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
        } finally {
            btn.disabled = false;
        }
    });
}

// Đặt lại mật khẩu
const resetPasswordForm = document.getElementById('resetPasswordForm');
if (resetPasswordForm) {
    resetPasswordForm.addEventListener('submit', async event => {
        event.preventDefault();
        resetPasswordForm.classList.add('was-validated');
        if (!resetPasswordForm.checkValidity()) return;
        const btn = resetPasswordForm.querySelector('button[type=submit]');
        btn.disabled = true;
        try {
            await api('public', 'reset-password', {}, formData(resetPasswordForm));
            notify('Đặt lại mật khẩu thành công!');
            document.getElementById('resetAlert').innerHTML = `<div class="alert alert-success"><strong>Thành công!</strong> Mật khẩu mới đã được lưu. <a href="${base}index.php?page=login" class="fw-bold alert-link">Đăng nhập ngay</a></div>`;
            resetPasswordForm.classList.add('d-none');
        } catch (error) {
            document.getElementById('resetAlert').innerHTML = `<div class="alert alert-danger">${e(error.message)}</div>`;
            btn.disabled = false;
        }
    });
}

// Tra cứu đơn hàng công khai
const lookup=document.getElementById('lookupForm');
lookup?.addEventListener('submit',async event=>{
    event.preventDefault();
    const container=document.getElementById('lookupResults');
    container.innerHTML=spinner;
    try{
        const result=await api('public','lookup',{},formData(lookup));
        container.innerHTML=`<a class="btn btn-outline-primary mb-3" target="_blank" rel="noopener" href="${base}print.php"><i class="bi bi-printer me-1"></i>In phiếu lần tra cứu này</a>`+result.items.map(order=>`<article class="card card-body mb-3"><div class="d-flex justify-content-between flex-wrap gap-2"><h2 class="h5">${e(order.ten_san_pham_snapshot)}</h2>${badge(order.trang_thai)}</div><p class="order-code">Mã đơn: ${e(order.ma_don)}</p><p>${order.so_luong} sản phẩm · Tổng ${money(order.tong_tien)}</p><ol class="timeline">${[['Chờ xử lý',order.dat_luc],['Đang giao',order.giao_luc],['Hoàn thành',order.hoan_thanh_luc]].map(([label,date])=>`<li class="${date?'done':''}"><strong>${label}</strong><div class="small mt-1">${date?e(date):'Chưa có mốc thời gian'}</div></li>`).join('')}${order.trang_thai==='da_huy'?`<li class="done"><strong>Hủy</strong><div>${e(order.huy_luc || 'Chưa có mốc thời gian')}</div></li>`:''}</ol></article>`).join('');
    }catch(error){
        container.innerHTML='';
        notify(error.message,true);
    }
});

async function captcha(){
    const data=await api('public','captcha');
    document.getElementById('captchaQuestion').textContent=data.question;
}

if(page==='contact'){
    await captcha();
    document.getElementById('refreshCaptcha').addEventListener('click',()=>captcha().catch(error=>notify(error.message,true)));
    document.getElementById('contactForm').addEventListener('submit',async event=>{
        event.preventDefault();
        const form=event.target,button=form.querySelector('button:not([type=button])');
        button.disabled=true;
        try{
            await api('public','contact',{},formData(form));
            notify('Đã lưu góp ý, cảm ơn bạn.');
            form.reset();
        }catch(error){
            notify(error.message,true);
        }finally{
            button.disabled=false;
            await captcha();
        }
    });
}
})().catch(error=>CRM.notify(error.message,true));

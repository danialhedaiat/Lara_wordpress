import{r as l,j as o,p as ee,c4 as te,x as K}from"./vendor-CNz4l10e.js";import{u as J,b as T,s as V,a as G,f as ie,B as O,N as Y,g as ae}from"./preload-helper-B0_tA2tc.js";const Z={invoice:"فاکتور فروش",proforma:"پیش فاکتور",warehouse:"حواله انبار"},oe={invoice:"enable_invoice",proforma:"enable_proforma",warehouse:"enable_warehouse",address:"enable_address_label"},Q=e=>"data:image/svg+xml;charset=utf-8,"+encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100" rx="12" fill="${e}"/><path d="M24 70l18-22 12 14 8-10 14 18z" fill="#fff" opacity=".85"/><circle cx="66" cy="34" r="8" fill="#fff" opacity=".85"/></svg>`);function se(e){return{id:1024,date:e,customer:{name:"سارا محمدی",address:"خیابان ولیعصر، کوچه‌ی بهار، پلاک ۱۲، واحد ۳",state:"تهران",city:"تهران",postcode:"1416753955",phone:"09120000000"},items:[{name:"تی‌شرت نخی یقه‌گرد",qty:2,subtotal:9e5,total:8e5,sku:"TS-100",productId:41,image:Q("#94a3b8")},{name:"کوله‌پشتی روزانه",qty:1,subtotal:125e4,total:125e4,sku:"",productId:57,image:Q("#a8a29e")}],subtotal:215e4,shipping:5e4,shipMethod:"پست پیشتاز",total:21e5,note:"لطفاً بسته کادوپیچ شود و فاکتور داخل بسته نباشد."}}function ne(){const e=new Date,i=d=>String(d).padStart(2,"0");return`${e.getFullYear()}/${i(e.getMonth()+1)}/${i(e.getDate())}`}const t=e=>String(e??"").replace(/[&<>"']/g,i=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[i]),H=e=>{const i=String(e??"").trim();return/^(https?:\/\/|\/(?!\/)|data:image\/)/i.test(i)?i:""},x=e=>Math.round(Number(e)||0).toLocaleString("en-US"),E=(e,i)=>(e??i)==="yes";function de(e,i,d,a,s,h){const r=String(e.company_name??d.siteName??""),y=String(e.company_address??""),v=String(e.company_phone??""),c=String(e.company_email??""),M=String(e.company_postcode??""),B=H(e.company_logo),w=E(i.show_barcode,"yes"),$=E(i.show_product_image,"yes"),A=String(i.footer_text??"از خرید شما متشکریم"),m=E(i.show_stamp,"no"),z=H(i.stamp_image),C=E(i.show_signature,"yes"),D=E(i.show_company_name,"yes"),L=E(i.show_customer_note,"no");let j=parseInt(String(i.logo_size??70),10)||0;j<20&&(j=70);const _=h==="a5",q=D&&r.trim()!=="";let S=q?j:Math.round(j*1.6);_&&(S=Math.round(S*.7));const U=Z[s],u=a.customer;let k=0;const P=a.items.map((n,f)=>{const p=n.qty||1,g=n.subtotal-n.total,b=n.sku||`P-${n.productId}`;k+=n.total;const F=H(n.image);return`<tr>
        <td class="row-number-cell">${f+1}</td>
        ${w?`<td class="barcode-cell"><svg class="jsbc product-barcode" data-bc="${t(b)}" data-h="30" data-w="1.2"></svg><div style="font-size:10px;margin-top:2px;">${t(b)}</div></td>`:""}
        ${$?`<td class="product-image-cell">${F?`<img src="${t(F)}" alt="تصویر محصول" class="product-image">`:""}</td>`:""}
        <td class="product-name-cell">${t(n.name)}${n.fields&&n.fields.length?`<div class="item-fields">${n.fields.map(I=>`<span>${t(I.label)}: ${t(I.value).replace(/\n/g,"<br>")}</span>`).join("")}</div>`:""}</td>
        <td>${x(n.subtotal/p)} تومان</td>
        <td>${p}</td>
        <td>${x(n.total/p)} تومان</td>
        <td>${g>0?`${x(g)} تومان`:"-"}</td>
        <td>${x(n.total)} تومان</td>
      </tr>`}).join(""),R=1+(w?1:0)+($?1:0)+5,W=a.shipping>0?`${x(a.shipping)} تومان`:"-";return`<div class="invoice-container ${_?"invoice-a5":"invoice-a4"}">
  <div class="invoice-top-row">
    <div class="top-buyer">
      <div class="sender-header-row">
        <div class="sender-logo-name">
          ${B?`<img src="${t(B)}" alt="${t(r||"لوگو")}" style="height:${S}px;">`:""}
          ${q?`<span class="company-name-text">${t(r)}</span>`:""}
        </div>
        <div class="invoice-meta">
          <div class="meta-row">${U} شماره <strong>${a.id}</strong></div>
          <div class="meta-row">تاریخ: <strong>${t(a.date)}</strong></div>
          ${w?`<div class="barcode-inline"><svg class="jsbc" data-bc="${a.id}" data-h="35" data-w="1.2"></svg></div>`:""}
        </div>
      </div>
      <div class="party-label">گیرنده</div>
      <div class="party-info">
        <div><strong>نام:</strong> ${t(u.name)} | <strong>آدرس:</strong> ${t(u.address)}</div>
        <div><strong>استان:</strong> ${t(u.state)}, <strong>شهر:</strong> ${t(u.city)}
          ${u.postcode?`| <strong>کد پستی:</strong> ${t(u.postcode)}`:""}
          | <strong>تلفن:</strong> ${t(u.phone)}</div>
      </div>
    </div>
    <div class="top-sender">
      <div class="party-label">فرستنده</div>
      <div class="party-info">
        <div><strong>نام:</strong> ${t(r)}
          ${y?`| <strong>آدرس:</strong> ${t(y)}`:""}
          ${M?`| <strong>کد پستی:</strong> ${t(M)}`:""}
        </div>
        ${v||c?`<div>${v?`<strong>تلفن:</strong> ${t(v)}`:""} ${c?`| <strong>ایمیل:</strong> ${t(c)}`:""}</div>`:""}
      </div>
    </div>
  </div>
  <div class="products-table-wrapper">
    <table class="products-table">
      <thead><tr>
        <th class="row-number-cell">ردیف</th>
        ${w?"<th>شناسه محصول</th>":""}
        ${$?'<th class="product-image-cell">تصویر</th>':""}
        <th class="product-name-cell">نام کالا</th>
        <th>قیمت</th><th>تعداد</th><th>قیمت نهایی</th><th>تخفیف</th><th>مجموع</th>
      </tr></thead>
      <tbody>
        ${P}
        <tr class="total-row"><td colspan="${R}" style="text-align:center;">مجموع</td><td>${x(k)} تومان</td></tr>
      </tbody>
    </table>
  </div>
  <div class="buyer-financial">
    <div class="buyer-financial-item"><span class="bf-label">مجموع محصولات:</span><span class="bf-value">${x(a.subtotal)} تومان</span></div>
    <div class="buyer-financial-item"><span class="bf-label">هزینه ارسال:</span><span class="bf-value">${W}${a.shipping>0&&a.shipMethod?` (${t(a.shipMethod)})`:""}</span></div>
    <div class="buyer-financial-item"><span class="bf-label">جمع کل:</span><span class="bf-value">${x(a.total)} تومان</span></div>
  </div>
  <div class="summary-section">
    <div class="summary-box"><div class="summary-label">مجموع محصولات</div><div class="summary-value">${x(a.subtotal)} تومان</div></div>
    <div class="summary-box"><div class="summary-label">هزینه ارسال</div><div class="summary-value">${W}${a.shipping>0&&a.shipMethod?`<div style="font-size:11px;color:#666;margin-top:2px;">[${t(a.shipMethod)}]</div>`:""}</div></div>
    <div class="summary-box"><div class="summary-label">مجموع سفارش</div><div class="summary-value">${x(a.total)} تومان</div></div>
  </div>
  ${L?`<div class="order-note"><strong>توضیحات سفارش:</strong>${a.note?.trim()?t(a.note.trim()).replace(/\n/g,"<br>"):'<span style="color:#888">این سفارش توضیحی ندارد؛ توضیح مشتری این‌جا چاپ می‌شود.</span>'}</div>`:""}
  ${C?`<div class="signature-section">
    <div class="signature-box"><div class="signature-label">مهر و امضای فروشنده:</div>${m&&z?`<img src="${t(z)}" alt="مهر فروشنده" class="signature-image">`:""}</div>
    <div class="signature-box"><div class="signature-label">امضای مشتری:</div></div>
  </div>`:""}
  <div class="invoice-footer">${t(A)}</div>
</div>`}function le(e,i,d){const a=String(e.company_name??i.siteName??""),s=String(e.company_address??""),h=String(e.company_phone??""),r=String(e.company_email??""),y=String(e.company_website??i.siteUrl??""),v=String(e.company_postcode??""),c=d.customer;return`<div class="shipping-label">
  <div class="label-row">
    <div class="left-column"><div class="contact-info">
      ${y?`<div>${t(y.replace(/^https?:\/\//,""))}</div>`:""}
      ${r?`<div>${t(r)}</div>`:""}
      ${h?`<div>${t(h)}</div>`:""}
    </div></div>
    <div class="middle-column"><div class="address-text">
      <strong>نام:</strong> ${t(a)}
      ${s?`<strong>آدرس:</strong> ${t(s)}`:""}
      ${v?`<strong>کد پستی:</strong> ${t(v)}`:""}
    </div></div>
    <div class="right-column"><div class="label-title">فرستنده</div></div>
  </div>
  <div class="label-row">
    <div class="left-column"><div class="barcode-info">
      <div class="barcode-number">${d.id}</div>
      <svg class="jsbc barcode-image" data-bc="${d.id}" data-h="60" data-w="1.5"></svg>
      <div class="barcode-date">${t(d.date)}</div>
    </div></div>
    <div class="middle-column"><div class="address-text">
      <strong>نام:</strong> ${t(c.name)}
      <strong>آدرس:</strong> ${t(c.address)}, ${t(c.state)}, ${t(c.city)}
      ${c.postcode?`<strong>کد پستی:</strong> ${t(c.postcode)}`:""}
      <strong>تلفن:</strong> ${t(c.phone)}
    </div></div>
    <div class="right-column"><div class="label-title">گیرنده</div></div>
  </div>
</div>`}function re(e){const i=e.replace(/\/$/,"");return`<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><style>
@font-face{font-family:'YekanBakh';src:url('${t(i)}/fonts/YekanBakh-Regular.ttf') format('truetype');font-weight:400;font-style:normal;font-display:swap}
*{margin:0;padding:0;box-sizing:border-box;font-family:'YekanBakh',sans-serif}
html,body{overflow:hidden}
body{direction:rtl}
body.doc-invoice{background:#f5f5f5;padding:10px}
body.doc-label{background:#f0f0f0;padding:20px}
/* فاکتور */
.invoice-container{max-width:1200px;margin:0 auto;background:#fff;border:2px solid #000}
.invoice-top-row{display:grid;grid-template-columns:1fr 1fr;border-bottom:2px solid #000}
.top-buyer{padding:8px 15px;border-left:2px solid #000}
.top-sender{padding:8px 15px}
.sender-header-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;padding-bottom:6px;border-bottom:1px solid #ddd}
.sender-logo-name{display:flex;align-items:center;gap:8px}
.sender-logo-name img{width:auto;max-width:260px;height:auto;object-fit:contain;display:block}
.sender-logo-name .company-name-text{font-size:15px;font-weight:bold}
.invoice-meta{text-align:left;display:flex;flex-direction:column;align-items:flex-end;gap:2px}
.invoice-meta .meta-row{font-size:11px;color:#555}
.invoice-meta .meta-row strong{color:#000;font-size:13px}
.invoice-meta .barcode-inline svg{width:120px;height:35px}
.party-label{font-size:13px;font-weight:bold;background:#d9d9d9;padding:2px 8px;text-align:center;margin-bottom:5px}
.party-info{font-size:11px;line-height:1.7}
.buyer-financial{display:none}
.products-table-wrapper{overflow-x:auto}
.products-table{width:100%;border-collapse:collapse}
.products-table th{background-color:#d9d9d9;padding:5px;text-align:center;font-weight:bold;border:1px solid #000;font-size:12px}
.products-table td{padding:4px 5px;text-align:center;border:1px solid #000;font-size:12px;vertical-align:middle}
.product-image-cell{width:80px}
.product-image{width:50px;height:50px;object-fit:contain}
.barcode-cell{width:120px;padding:4px 5px}
.product-barcode{width:100px;height:35px}
.product-name-cell{text-align:right;padding-right:10px;min-width:160px}
.row-number-cell{width:50px;font-weight:bold}
.total-row{background-color:#f5f5f5}
.total-row td{font-weight:bold;padding:5px}
.summary-section{display:grid;grid-template-columns:repeat(3,1fr);border-top:2px solid #000}
.summary-box{padding:10px;text-align:center;border-left:2px solid #000}
.summary-box:last-child{border-left:none}
.summary-label{font-size:12px;margin-bottom:5px;font-weight:normal}
.summary-value{font-size:14px;font-weight:bold}
.signature-section{display:grid;grid-template-columns:1fr 1fr;border-top:2px solid #000;min-height:80px}
.signature-box{padding:10px 20px;border-left:2px solid #000}
.signature-box:last-child{border-left:none}
.signature-label{font-size:12px;font-weight:bold;margin-bottom:10px}
.signature-image{max-width:150px;height:auto}
.order-note{border-top:2px solid #000;padding:8px 12px;font-size:12px;line-height:1.8}
.order-note strong{margin-left:4px}
.item-fields{margin-top:3px;font-size:11px;line-height:1.6;color:#333}
.item-fields span{display:block}
.invoice-footer{text-align:center;padding:8px;border-top:2px solid #000;font-size:11px;color:#666}
.invoice-a5{max-width:800px}
.invoice-a5 .top-sender,.invoice-a5 .top-buyer{padding:5px 10px}
.invoice-a5 .sender-header-row{margin-bottom:4px;padding-bottom:4px}
.invoice-a5 .sender-logo-name img{max-width:180px}
.invoice-a5 .sender-logo-name .company-name-text{font-size:12px}
.invoice-a5 .invoice-meta .meta-row{font-size:10px}
.invoice-a5 .invoice-meta .meta-row strong{font-size:11px}
.invoice-a5 .invoice-meta .barcode-inline svg{width:90px;height:25px}
.invoice-a5 .party-label{font-size:11px;padding:1px 6px;margin-bottom:3px}
.invoice-a5 .party-info{font-size:10px;line-height:1.5}
.invoice-a5 .buyer-financial{display:flex;justify-content:space-around;align-items:center;padding:5px 10px;border-bottom:2px solid #000;font-size:10px;gap:6px;flex-wrap:nowrap}
.buyer-financial-item{display:flex;align-items:center;gap:3px}
.buyer-financial-item .bf-label{font-weight:normal;color:#555}
.buyer-financial-item .bf-value{font-weight:bold}
.invoice-a5 .summary-section{display:none}
.invoice-a5 .products-table th{padding:3px 2px;font-size:10px}
.invoice-a5 .products-table td{padding:2px;font-size:10px}
.invoice-a5 .product-image{width:30px;height:30px}
.invoice-a5 .product-image-cell{width:40px}
.invoice-a5 .barcode-cell{width:80px}
.invoice-a5 .product-barcode{width:65px!important;height:22px!important}
.invoice-a5 .product-name-cell{min-width:auto;padding-right:5px}
.invoice-a5 .row-number-cell{width:30px}
.invoice-a5 .signature-section{min-height:50px}
.invoice-a5 .signature-box{padding:6px 10px}
.invoice-a5 .signature-label{font-size:10px;margin-bottom:5px}
.invoice-a5 .signature-image{max-width:80px}
.invoice-a5 .invoice-footer{padding:4px;font-size:10px}
.invoice-a5 .order-note{border-top:none;padding:4px 10px;font-size:10px;line-height:1.6}
.invoice-a5 .item-fields{font-size:9px}
/* برچسب ارسال */
.shipping-label{max-width:1400px;margin:0 auto;background:#fff;border:2px solid #000;display:flex;flex-direction:column}
.label-row{display:grid;grid-template-columns:200px 1fr 80px;border-bottom:2px solid #000;min-height:120px}
.label-row:last-child{border-bottom:none}
.left-column{border-left:2px solid #000;padding:15px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.contact-info{font-size:11px;line-height:2;color:#000}
.barcode-info{display:flex;flex-direction:column;align-items:center;justify-content:center}
.barcode-number{font-size:18px;font-weight:bold;margin-bottom:8px}
.barcode-image{width:160px;height:60px;margin-bottom:5px}
.barcode-date{font-size:11px;color:#000}
.middle-column{padding:20px 25px;display:flex;align-items:center;justify-content:flex-start}
.address-text{font-size:13px;line-height:2;color:#000;text-align:right}
.right-column{border-right:2px solid #000;padding:15px 10px;display:flex;align-items:center;justify-content:center}
.label-title{font-size:16px;font-weight:bold;writing-mode:vertical-rl;transform:rotate(180deg);letter-spacing:3px;color:#000}
strong{font-weight:bold}
@media print{html,body{overflow:visible}body.doc-invoice,body.doc-label{background:#fff;padding:0;margin:0}.invoice-container{max-width:100%}.shipping-label{max-width:100%}}
@page{margin:5mm}
</style><script src="${t(i)}/assets/js/JsBarcode.all.min.js"><\/script></head><body></body></html>`}function X(e){const i=J(a=>a.server[e]),d=J(a=>a.draft[e]);return l.useMemo(()=>({...i??{},...d??{}}),[i,d])}function ce(){const[e,i]=l.useState(null),[d,a]=l.useState(0);return l.useEffect(()=>{if(!e)return;const s=()=>a(e.clientWidth);s();const h=new ResizeObserver(s);return h.observe(e),window.addEventListener("resize",s),()=>{h.disconnect(),window.removeEventListener("resize",s)}},[e]),[i,d]}function ge(e){const i=X("invoice_config"),d=X("invoice_design"),a=J(f=>!!f.draft.invoice_config||!!f.draft.invoice_design),[s,h]=l.useState("invoice"),[r,y]=l.useState("a4"),[v,c]=l.useState(null),[M,B]=l.useState(!0),[w,$]=l.useState(!1),A=()=>{B(!0),ae("panel/source/invoice_preview").then(f=>{c(f),$(!1)}).catch(()=>$(!0)).finally(()=>B(!1))};l.useEffect(A,[]);const m=v??{today:ne(),siteName:T.site.name,siteUrl:T.site.url,order:null,urls:{}},z=m.order??se(m.today),C=!m.order,D=l.useMemo(()=>s==="address"?le(i,m,z):de(i,d,m,z,s,r),[i,d,v,s,r]),L=l.useRef(null),j=l.useMemo(()=>re(T.site.theme),[]),[_,q]=l.useState(!1),[S,U]=l.useState(600),[u,k]=ce(),P=s==="address"?1e3:r==="a5"?820:1e3,R=k?Math.min(1,k/P):1;l.useEffect(()=>{const f=L.current,p=f?.contentDocument,g=f?.contentWindow;if(!_||!p||!g||!p.body)return;p.body.className=s==="address"?"doc-label":"doc-invoice",p.body.innerHTML=D,g.JsBarcode&&p.querySelectorAll("svg.jsbc").forEach(N=>{try{g.JsBarcode(N,N.dataset.bc,{format:"CODE128",width:parseFloat(N.dataset.w||"1.2"),height:parseInt(N.dataset.h||"35",10),displayValue:!1,margin:0,background:"#ffffff",lineColor:"#000000"})}catch{}});const b=()=>U(Math.max(200,Math.ceil(p.body.getBoundingClientRect().height)));b();const F=g.requestAnimationFrame(b);p.fonts?.ready.then(b).catch(()=>{}),p.querySelectorAll("img").forEach(N=>N.addEventListener("load",b,{once:!0}));const I=g.ResizeObserver?new g.ResizeObserver(b):null;return I?.observe(p.body),()=>{g.cancelAnimationFrame(F),I?.disconnect()}},[D,_,s]);const W=(i[oe[s]]??"yes")==="yes",n=s==="address"?m.urls.address_label:m.urls[s]?`${m.urls[s]}${r==="a5"?"&size=a5":""}`:void 0;return o.jsxs("div",{className:"flex flex-col gap-4",children:[o.jsxs("section",{className:"rounded-2xl bg-surface p-4 shadow-card",children:[o.jsxs("div",{className:"flex flex-wrap items-center gap-2.5",children:[o.jsx(V,{value:s,onChange:h,options:[{value:"invoice",label:"فاکتور فروش"},{value:"proforma",label:"پیش‌فاکتور"},{value:"warehouse",label:"حواله انبار"},{value:"address",label:"برچسب ارسال"}]}),s!=="address"&&o.jsx(V,{value:r,onChange:y,options:[{value:"a4",label:"A4"},{value:"a5",label:"A5"}]}),o.jsxs("div",{className:"ms-auto flex flex-wrap items-center gap-2",children:[C?o.jsx(G,{children:"داده‌ی نمونه"}):o.jsxs(G,{tone:"info",children:["سفارش #",ie(z.id)]}),o.jsx(O,{size:"sm",variant:"ghost",icon:o.jsx(ee,{className:"size-3.5"}),onClick:A,loading:M,title:"خواندن دوباره‌ی آخرین سفارش",children:"به‌روزرسانی"}),o.jsx(O,{size:"sm",icon:o.jsx(te,{className:"size-3.5"}),onClick:()=>L.current?.contentWindow?.print(),disabled:!_,children:"چاپ نمونه"})]})]}),o.jsxs("div",{className:"mt-3 flex flex-col gap-2",children:[!W&&o.jsx(Y,{tone:"warning",children:"دکمه‌ی این سند در «فروشنده و دکمه‌ها» خاموش است و در فهرست سفارش‌ها نمایش داده نمی‌شود."}),w&&o.jsx(Y,{tone:"danger",children:"آخرین سفارش خوانده نشد؛ پیش‌نمایش با داده‌ی نمونه است."}),!w&&C&&!M&&o.jsx(Y,{children:"هنوز سفارشی ثبت نشده؛ پیش‌نمایش با یک سفارش نمونه ساخته شده است."})]})]}),o.jsx("div",{ref:u,className:"relative overflow-hidden rounded-2xl border border-line bg-[#f5f5f5] shadow-card",style:{height:Math.ceil(S*R)},children:o.jsx("iframe",{ref:L,title:"پیش‌نمایش فاکتور",srcDoc:j,onLoad:()=>q(!0),className:"absolute top-0 border-0",style:{width:P,height:S,right:Math.max(0,(k-P*R)/2),transform:`scale(${R})`,transformOrigin:"top right"}})}),!C&&n&&o.jsxs("section",{className:"flex flex-wrap items-center gap-3 rounded-2xl bg-surface p-4 shadow-card",children:[o.jsxs("div",{className:"min-w-0 flex-1",children:[o.jsx("div",{className:"text-[13px] font-semibold text-ink",children:"چاپ واقعی آخرین سفارش"}),o.jsxs("p",{className:"mt-0.5 text-xs leading-6 text-ink-3",children:[a?"صفحه‌ی چاپ با تنظیمات ذخیره‌شده ساخته می‌شود؛ برای دیدن تغییرهای تازه اول ذخیره کنید.":"همان صفحه‌ای که دکمه‌های فهرست سفارش‌ها باز می‌کنند.",s==="address"&&" برچسب هنگام باز شدن پنجره‌ی چاپ را باز می‌کند."]})]}),o.jsx(O,{size:"sm",variant:"secondary",icon:o.jsx(K,{className:"size-3.5"}),onClick:()=>window.open(n,"_blank","noopener"),children:s==="address"?"برچسب ارسال":Z[s]}),m.urls.product_label&&o.jsx(O,{size:"sm",variant:"ghost",icon:o.jsx(K,{className:"size-3.5"}),onClick:()=>window.open(m.urls.product_label,"_blank","noopener"),children:"برچسب محصولات سفارش"})]})]})}export{ge as default};

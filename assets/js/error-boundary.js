(()=>{
  const send=(payload)=>{try{const body=JSON.stringify(payload);if(navigator.sendBeacon){navigator.sendBeacon((window.ERP_BASE_URL||'')+'/api/client-error.php',new Blob([body],{type:'application/json'}));}else{fetch((window.ERP_BASE_URL||'')+'/api/client-error.php',{method:'POST',headers:{'Content-Type':'application/json'},body,keepalive:true,credentials:'same-origin'}).catch(()=>{});}}catch(_){}};
  addEventListener('error',e=>send({kind:'window.error',message:String(e.message||'Erro JavaScript'),source:String(e.filename||''),line:e.lineno||0,column:e.colno||0}));
  addEventListener('unhandledrejection',e=>send({kind:'unhandledrejection',message:String(e.reason?.message||e.reason||'Promise rejeitada')}));
})();

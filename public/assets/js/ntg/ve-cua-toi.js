document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('[data-qr]').forEach(node=>{
    const value=node.dataset.qr;
    if(!value || typeof QRCode==='undefined'){
      node.textContent=value||'Không thể tạo mã QR';
      return;
    }
    new QRCode(node,{text:value,width:190,height:190,colorDark:'#16213e',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});
  });
});
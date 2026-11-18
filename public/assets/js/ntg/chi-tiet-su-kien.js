(() => {
 const form=document.getElementById('ntg-ticket-form');
 if(!form)return;
 const rows=[...form.querySelectorAll('.ntg-counter')];
 const label=document.getElementById('ntg-selection-summary');
 const subtotal=document.getElementById('ntg-ticket-subtotal');
 const currency=new Intl.NumberFormat('vi-VN',{maximumFractionDigits:0});
 function update(){
   const count=rows.reduce((n,row)=>n+Number(row.querySelector('input').value||0),0);
   const total=rows.reduce((sum,row)=>{
     const price=Number(row.closest('.ntg-ticket-row')?.dataset.price||0);
     return sum+Number(row.querySelector('input').value||0)*price;
   },0);
   label.textContent=count?('Đã chọn '+count+' vé'):'Chưa chọn vé';
   if(subtotal)subtotal.textContent=currency.format(total)+'đ';
 }
 for(const row of rows){
   const input=row.querySelector('input'),max=Number(row.dataset.max||0);
   row.addEventListener('click',e=>{
      const button=e.target.closest('button[data-change]');
      if(!button || input.disabled)return;
      input.value=String(Math.min(max,Math.max(0,Number(input.value||0)+Number(button.dataset.change))));
      update();
   });
   input.addEventListener('change',()=>{
     input.value=String(Math.min(max,Math.max(0,Math.round(Number(input.value)||0))));
     update();
   });
 }
 form.addEventListener('submit',e=>{
   const count=rows.reduce((n,row)=>n+Number(row.querySelector('input').value||0),0);
   if(count<1||count>10){e.preventDefault();alert('Vui lòng chọn từ 1 đến 10 vé.');}
 });
 update();
})();

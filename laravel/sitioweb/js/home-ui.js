'use strict';
function toggleSidebarMenu(){
  const sidebar=document.getElementById('sidebarMenu');
  if(sidebar)bootstrap.Collapse.getOrCreateInstance(sidebar).show();
}
function closeSidebarMenu(){
  const sidebar=document.getElementById('sidebarMenu');
  if(sidebar)bootstrap.Collapse.getOrCreateInstance(sidebar).hide();
}
document.addEventListener('keydown',event=>{if(event.key==='Escape')closeSidebarMenu();});
document.addEventListener('DOMContentLoaded',()=>{
  const top=document.querySelector('.pp-back-to-top');
  if(top){
    const update=()=>{top.style.display=window.scrollY>300?'flex':'none';};
    window.addEventListener('scroll',update,{passive:true});update();
    top.addEventListener('click',event=>{event.preventDefault();window.scrollTo({top:0,behavior:'smooth'});});
  }
});

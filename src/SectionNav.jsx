import React,{forwardRef,useEffect,useRef} from 'react';
import './section-nav.css';

// These controls switch views, rather than execute business actions.
// Native buttons retain Tab/Enter/Space behavior and existing disabled states.
export function SectionNav({label,children}){
 const navRef=useRef(null), lastCurrent=useRef(null);
 useEffect(()=>{
  const nav=navRef.current, current=nav?.querySelector('[aria-current="page"]');
  if(current===lastCurrent.current)return;
  lastCurrent.current=current;
  if(!current)return;
  const bounds=nav.getBoundingClientRect(), selected=current.getBoundingClientRect();
  if(selected.left<bounds.left)nav.scrollLeft+=selected.left-bounds.left;
  else if(selected.right>bounds.right)nav.scrollLeft+=selected.right-bounds.right;
 });
 return <nav ref={navRef} className="section-nav" aria-label={label}>{children}</nav>;
}
export const SectionNavItem=forwardRef(function SectionNavItem({active=false,children,...props},ref){
 return <button {...props} ref={ref} type="button" className="section-nav-item" aria-current={active?'page':undefined}>{children}</button>;
});

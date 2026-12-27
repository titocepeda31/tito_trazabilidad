import React,{useEffect,useRef,useState} from 'react';

export default function DbManagerPanel({request}){
  const element=useRef(null),requestRef=useRef(request);requestRef.current=request;
  const [error,setError]=useState('');
  useEffect(()=>{
    let active=true,dispose=null;
    Promise.all([import('@titolabs/db-manager/web/db-manager.js'),import('@titolabs/db-manager/web/db-manager.css')]).then(([module])=>{
      if(active)dispose=module.mountDbManager(element.current,{request:(path,options)=>requestRef.current(path,options)});
    }).catch(()=>{if(active)setError('No se pudo cargar la herramienta de base de datos.');});
    return()=>{active=false;dispose?.();};
  },[]);
  return <div>{error&&<p role="alert">{error}</p>}<div ref={element}/></div>;
}

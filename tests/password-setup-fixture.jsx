import React,{useState} from 'react';
import {createRoot} from 'react-dom/client';
import AccountPanel from '../src/AccountPanel.jsx';
import PasswordRecoveryHelp from '../src/PasswordRecoveryHelp.jsx';
import '../src/styles.css';
function Fixture(){
 const [message,setMessage]=useState(''),[calls,setCalls]=useState([]),[changed,setChanged]=useState(false);
 return <main><PasswordRecoveryHelp/><AccountPanel user={{email:'qa@example.invalid',role:'cashier'}} notify={setMessage} request={async(path,options)=>{setCalls(old=>[...old,{path,...options}]);return {ok:true};}} onPasswordChanged={()=>setChanged(true)}/><output data-testid="message">{message}</output><output data-testid="changed">{String(changed)}</output><output data-testid="calls">{JSON.stringify(calls)}</output></main>;
}
createRoot(document.getElementById('root')).render(<Fixture/>);

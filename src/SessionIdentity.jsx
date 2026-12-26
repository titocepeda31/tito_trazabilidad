import React from 'react';
import {userDisplayName,userRoleLabel} from './userIdentity.js';
import './session-identity.css';
export default function SessionIdentity({user}){
 return <div className="session-identity" role="group" aria-label="Usuario conectado"><strong>{userDisplayName(user)}</strong><span>{userRoleLabel(user)}</span></div>;
}

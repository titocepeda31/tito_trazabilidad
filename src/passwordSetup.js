// Match the existing PHP byte limit without trimming or changing the secret.
export function passwordSetupError(value){
 if(typeof value!=='string')return 'Ingresa una contraseña.';
 const bytes=new TextEncoder().encode(value).length;
 return bytes<12||bytes>72?'Usa entre 12 y 72 bytes (las tildes y otros símbolos ocupan más de uno).':'';
}
export function generatePassword(random=globalThis.crypto){
 if(!random?.getRandomValues)throw new Error('No se pudo generar una contraseña en este navegador. Escríbela o usa tu gestor de contraseñas.');
 // Exactly 64 ASCII symbols: each random byte selects a symbol uniformly.
 const alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
 if(alphabet.length!==64)throw new Error('Alfabeto inválido.');
 return Array.from(random.getRandomValues(new Uint8Array(20)),b=>alphabet[b&63]).join('');
}

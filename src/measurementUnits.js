/** Base measures only. No implicit conversion of grams, packages or currency. */
export const measurementUnits=Object.freeze([
  Object.freeze({code:'unidad',label:'Unidad',symbol:'un',document:'UN',fraction:false}),
  Object.freeze({code:'kg',label:'Kilogramo',symbol:'kg',document:'KG',fraction:true}),
  Object.freeze({code:'litro',label:'Litro',symbol:'l',document:'LT',fraction:true}),
  Object.freeze({code:'metro',label:'Metro',symbol:'m',document:'MT',fraction:true}),
]);
const aliases={unidad:'unidad',unidades:'unidad',un:'unidad',und:'unidad',u:'unidad',kg:'kg',kilo:'kg',kilos:'kg',kilogramo:'kg',kilogramos:'kg',litro:'litro',litros:'litro',l:'litro',lt:'litro',metro:'metro',metros:'metro',m:'metro',mt:'metro',mtr:'metro'};
export function normalizeMeasurement(value){return typeof value==='string'?(Object.hasOwn(aliases,value.trim().toLowerCase())?aliases[value.trim().toLowerCase()]:null):null;}
export function measurementFraction(unit){const item=measurementUnits.find(x=>x.code===unit);if(!item)throw new Error('Unidad de medida no reconocida.');return item.fraction;}
export const legacyMeasurementUnits=measurementUnits.filter(x=>x.code!=='metro');

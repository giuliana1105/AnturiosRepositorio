const fs = require('fs');
const path = require('path');
const {randomUUID} = require('crypto');
const base = 'C:/BonitaStudioCommunity-2025.2-u0/workspace/sportwearpro';
const root = path.join(__dirname, 'package');
const read = p => fs.readFileSync(path.join(base,p),'utf8');
function write(p, data) {
  const dest = path.join(root,p);
  fs.mkdirSync(path.dirname(dest),{recursive:true});
  fs.writeFileSync(dest,data);
}
const json = (p,o) => write(p,JSON.stringify(o,null,2));
const xml = (p,s) => write(p,'<?xml version="1.0" encoding="UTF-8"?>\n'+s+'\n');
const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;').replace(/\n/g,'&#10;');
const attrs = a => Object.entries(a).map(([k,v])=>' '+k+'="'+esc(v)+'"').join('');
let id = 0;
const next = () => '_techstore'+(++id).toString(36).padStart(6,'0');
const tag = (n,a={},body) => '<'+n+attrs(a)+(body ? '>'+body+'</'+n+'>' : '/>');
const x = (n,t,a={},body) => tag(n,{'xmi:type':t,'xmi:id':next(),...a},body);
const expr = (n,a={},b) => x(n,'expression:Expression',a,b);
const className = 'com.techstorepro.model.Pedido';
const types = {TEXT:'java.lang.String',INTEGER:'java.lang.Integer',BOOLEAN:'java.lang.Boolean',DOUBLE:'java.lang.Double'};
const field = (name,label,type='TEXT',rule,options) => ({name,label,type,rule,options});
const filled = n => n+' != null && '+n+'.trim().size() > 0 && '+n+'.size() <= 255';
const text = (n,l) => field(n,l,'TEXT',filled(n));
const select = (n,l,o) => field(n,l,'TEXT','['+o.map(a=>"'"+a[0]+"'").join(',')+'].contains('+n+')',o);
const sku = select('sku','Producto',[['LAP-14','Portátil 14 pulgadas · USD 799,00'],['MON-27','Monitor 27 pulgadas · USD 259,90'],['SSD-1T','SSD 1 TB · USD 89,50']]);
const quantity = field('cantidad','Cantidad','INTEGER','cantidad != null && cantidad >= 1 && cantidad <= 100');
const order = [sku,quantity,text('direccion','Dirección de entrega')];
const startFields = [...order,field('correo','Correo de contacto','TEXT',"correo != null && correo.size() <= 255 && correo ==~ /[^ @]+@[^ @]+[.][^ @]+/")];
const bool = (n,l) => field(n,l,'BOOLEAN',n+' != null');
const steps = {
 revisar:['Revisar pedido','comercial',[select('decision','Decisión',[['APROBAR','Aprobar revisión'],['CORREGIR','Pedir corrección'],['RECHAZAR','Rechazar']]),text('nota','Motivo o nota de revisión')],'Registre el motivo de la decisión. El cliente verá la nota si debe corregir el pedido.'],
 corregir:['Corregir pedido','cliente',order,'Revise la nota del comercial o el resultado de stock y vuelva a ingresar los datos del pedido.'],
 stock:['Verificar inventario','bodega',[bool('disponible','Hay unidades suficientes')],'Compruebe la disponibilidad para el producto y la cantidad solicitada. Desmarcado devuelve el pedido al cliente.'],
 cotizar:['Emitir cotización','comercial',[field('descuento','Descuento (%)','INTEGER','descuento != null && descuento >= 0 && descuento <= 30')],'Ingrese un descuento de 0 a 30 %. El sistema recalcula subtotal, impuesto y total.'],
 confirmar:['Responder cotización','cliente',[select('respuesta','Respuesta',[['ACEPTAR','Aceptar cotización'],['RECHAZAR','Rechazar cotización']])],'Revise el total en USD antes de responder.'],
 preparar:['Preparar pedido','bodega',[text('referencia','Referencia de embalaje')],'Registre la referencia del paquete preparado.'],
 despachar:['Registrar despacho','bodega',[text('guia','Número de guía')],'Registre la guía de transporte.'],
 recibir:['Confirmar recepción','cliente',[select('recepcion','Recepción',[['RECIBIDO','Confirmo que recibí el pedido']])],'Confirme la recepción física del pedido.']
};
const users = ['cliente','comercial','bodega'];
const lanes = Object.fromEntries(users.map(u=>[u,next()]));
const actors = Object.fromEntries(users.map(u=>[u,next()]));
const role = u => u[0].toUpperCase()+u.slice(1);
const actor = u => role(u);
const fields = {sku:'TEXT',cantidad:'INTEGER',direccion:'TEXT',correo:'TEXT',estado:'TEXT',nota:'TEXT',disponible:'BOOLEAN',precioUnitario:'DOUBLE',descuento:'INTEGER',subtotal:'DOUBLE',impuesto:'DOUBLE',total:'DOUBLE',referencia:'TEXT',guia:'TEXT',recepcion:'TEXT'};
const productPrices = "['LAP-14': 799.00G, 'MON-27': 259.90G, 'SSD-1T': 89.50G]";
const prices = (sku, qty, disc) => [
  'def unitario = '+productPrices+'['+sku+']',
  'def base = (unitario * '+qty+' * (100 - '+disc+') / 100).setScale(2, java.math.RoundingMode.HALF_UP)',
  'def tasa = (base * 0.15G).setScale(2, java.math.RoundingMode.HALF_UP)'
].join('\n');
const money = {
 precioUnitario:'unitario.doubleValue()',subtotal:'base.doubleValue()',impuesto:'tasa.doubleValue()',total:'(base + tasa).doubleValue()'
};
const rootId=next(),pool=next(),dataType=next();
const refInput = f => x('referencedElements','process:ContractInput',{name:f.name,...(f.type==='TEXT'?{}:{type:f.type})});
const refData = () => x('referencedElements','process:BusinessObjectData',{name:'pedido',className,dataType});
function script(n,label,content,returnType,dependencies=''){
 return expr(n,{name:label,content,type:'TYPE_READ_ONLY_SCRIPT',interpreter:'GROOVY',returnType,returnTypeFixed:'true'},dependencies);
}
function operation(name, code, dependencies=''){
 const type=types[fields[name]];
 return x('operations','expression:Operation',{},
   expr('leftOperand',{name:'pedido',content:'pedido',type:'TYPE_BUSINESS_DATA',returnType:className},refData())+
   script('rightOperand','Actualizar '+name,code,type,dependencies)+
   x('operator','expression:Operator',{type:'JAVA_METHOD',expression:'set'+name[0].toUpperCase()+name.slice(1)},tag('inputTypes',{},type)));
}
const inputOp = f => operation(f.name,'return '+f.name,refInput(f));
const status = value => operation('estado',"return '"+value+"'");
const ops = {
 revisar:()=>[inputOp(steps.revisar[2][1]),operation('estado',"return ['APROBAR':'VALIDADO','CORREGIR':'REQUIERE_CORRECCION','RECHAZAR':'RECHAZADO_COMERCIAL'][decision]",refInput(steps.revisar[2][0]))],
 corregir:()=>[...order.map(inputOp),operation('descuento','return 0'),operation('disponible','return false'),...Object.entries(money).map(([n,v])=>operation(n,prices('sku','cantidad','0')+'\nreturn '+v,refInput(sku)+refInput(quantity))),status('CORREGIDO')],
 stock:()=>[inputOp(steps.stock[2][0]),operation('estado',"return disponible ? 'STOCK_CONFIRMADO' : 'SIN_STOCK'",refInput(steps.stock[2][0])),operation('nota',"return disponible ? 'Inventario confirmado' : 'Sin stock para la cantidad solicitada. Cambie el producto o la cantidad.'",refInput(steps.stock[2][0]))],
 cotizar:()=>[inputOp(steps.cotizar[2][0]),...Object.entries(money).map(([n,v])=>operation(n,prices('pedido.sku','pedido.cantidad','descuento')+'\nreturn '+v,refData()+refInput(steps.cotizar[2][0]))),status('COTIZADO')],
 confirmar:()=>[operation('estado',"return respuesta == 'ACEPTAR' ? 'ACEPTADO' : 'RECHAZADO_CLIENTE'",refInput(steps.confirmar[2][0]))],
 preparar:()=>[inputOp(steps.preparar[2][0]),status('PREPARADO')],
 despachar:()=>[inputOp(steps.despachar[2][0]),status('DESPACHADO')],
 recibir:()=>[inputOp(steps.recibir[2][0]),status('ENTREGADO')]
};
const nodes = {
 inicio:['StartEvent','Inicio','cliente',35,78],
 revisar:['Task',...steps.revisar.slice(0,2),123,78],
 revision:['XORGateway','Revisión comercial','comercial',312,95],
 corregir:['Task',...steps.corregir.slice(0,2),380,22],
 stock:['Task',...steps.stock.slice(0,2),495,78],
 inventario:['XORGateway','¿Hay stock?','bodega',682,95],
 cotizar:['Task',...steps.cotizar.slice(0,2),755,78],
 confirmar:['Task',...steps.confirmar.slice(0,2),945,78],
 respuesta:['XORGateway','¿Acepta la cotización?','cliente',1140,95],
 preparar:['Task',...steps.preparar.slice(0,2),1230,78],
 despachar:['Task',...steps.despachar.slice(0,2),1420,78],
 recibir:['Task',...steps.recibir.slice(0,2),1610,78],
 entregado:['EndEvent','Entregado','cliente',1810,95],
 rechazado:['EndEvent','Rechazado por comercial','comercial',488,157],
 cancelado:['EndEvent','Rechazado por cliente','cliente',1320,157]
};
const links = [
 ['inicio','revisar'],['revisar','revision'],
 ['revision','stock','Aprobado',"pedido.estado == 'VALIDADO'"],
 ['revision','corregir','Corregir',"pedido.estado == 'REQUIERE_CORRECCION'"],
 ['revision','rechazado','Rechazar',true],
 ['corregir','revisar'],['stock','inventario'],
 ['inventario','cotizar','Disponible','pedido.disponible == true'],
 ['inventario','corregir','Sin stock',true],
 ['cotizar','confirmar'],['confirmar','respuesta'],
 ['respuesta','preparar','Aceptado',"pedido.estado == 'ACEPTADO'"],
 ['respuesta','cancelado','Rechazar',true],
 ['preparar','despachar'],['despachar','recibir'],['recibir','entregado']
].map(([from,to,label,predicate])=>({from,to,label,predicate,id:next()}));
const nodeIds = Object.fromEntries(Object.keys(nodes).map(k=>[k,next()]));
const shapes = Object.fromEntries(Object.keys(nodes).map(k=>[k,next()]));
const forms = Object.fromEntries(['inicio',...Object.keys(steps)].map(k=>[k,{name:'tsp'+role(k),uuid:randomUUID()}]));
const mapping = (k,key='formMapping') => x(key,'process:FormMapping',k?{}:{type:'NONE'},
  expr('targetForm',{name:k?forms[k].name:'',content:k?forms[k].uuid:'',type:'FORM_REFERENCE_TYPE',returnTypeFixed:'true'}));
function contract(fields) {
  return x('contract','process:Contract',{}, fields.map(f=>x('inputs','process:ContractInput',{name:f.name,...(f.type==='TEXT'?{}:{type:f.type})})).join('')+
    fields.map(f=>x('constraints','process:ContractConstraint',{name:'validar_'+f.name,expression:f.rule,errorMessage:'Revise el valor de '+f.label+'.'},tag('inputNames',{},f.name))).join(''));
}
const optionalExpressions = () => ['dynamicLabel','dynamicDescription','stepSummary'].map(n=>expr(n,{name:'',content:'',returnTypeFixed:'true'})).join('');
function semantic(k,[t,label]) {
 const incoming=links.filter(e=>e.to===k).map(e=>e.id).join(' ');
 const outgoing=links.filter(e=>e.from===k).map(e=>e.id).join(' ');
 const a={'xmi:type':'process:'+t,'xmi:id':nodeIds[k],name:label,...(incoming?{incoming}:{}),...(outgoing?{outgoing}:{})};
 let b=optionalExpressions();
 if(t==='Task'){
   a.overrideActorsOfTheLane='false';
   const [,,fields,description]=steps[k];
   a.documentation=description;
   b+=ops[k]().join('')+mapping(k)+contract(fields)+expr('expectedDuration',{name:'',content:'',returnType:'java.lang.Long',returnTypeFixed:'true'});
 }
 return tag('elements',a,b);
}
const data=x('data','process:BusinessObjectData',{name:'pedido',dataType,className},
 script('defaultValue','Crear pedido',[
 'def pedidoNuevo = new '+className+'()',prices('sku','cantidad','0'),
 ...startFields.map(f=>'pedidoNuevo.'+f.name+' = '+f.name),
 "pedidoNuevo.estado = 'REGISTRADO'","pedidoNuevo.nota = ''",'pedidoNuevo.disponible = false','pedidoNuevo.descuento = 0',
 ...Object.entries(money).map(([n,v])=>'pedidoNuevo.'+n+' = '+v),'return pedidoNuevo'
 ].join('\n'),className,startFields.map(refInput).join('')));
const flows=links.map(e=>tag('connections',{'xmi:type':'process:SequenceFlow','xmi:id':e.id,source:nodeIds[e.from],target:nodeIds[e.to],...(e.label?{name:e.label}:{}),...(e.predicate===true?{isDefault:'true'}:{})},
 x('decisionTable','decision:DecisionTable')+(typeof e.predicate==='string'?script('condition',e.label,'return '+e.predicate,'java.lang.Boolean',refData()):expr('condition',{name:'',content:'',returnType:'java.lang.Boolean',returnTypeFixed:'true'})))).join('');
const poolModel=tag('elements',{'xmi:type':'process:Pool','xmi:id':pool,name:'GestionPedidosTechStorePro'},users.map(u=>tag('elements',{'xmi:type':'process:Lane','xmi:id':lanes[u],name:role(u),actor:actors[u]},Object.entries(nodes).filter(([,v])=>v[2]===u).map(([k,v])=>semantic(k,v)).join(''))).join('')+data+mapping('inicio')+mapping(null,'overviewFormMapping')+flows+
 users.map(u=>tag('actors',{'xmi:type':'process:Actor','xmi:id':actors[u],name:actor(u),...(u==='cliente'?{initiator:'true'}:{})})).join('')+contract(startFields));
const bounds = (x0,y,width,height) => x('layoutConstraint','notation:Bounds',{x:x0,y,width,height});
const dec=(type,body)=>x('children','notation:DecorationNode',{type},body);
const laneWidth=1910,laneHeight=220;
function render(k,[t,,,x0,y]){
 const [type,label,width,height]=({Task:[3005,5005,145,60],StartEvent:[3002,5024,30,30],EndEvent:[3003,5025,30,30],XORGateway:[3008,5026,42,42]})[t];
 return tag('children',{'xmi:type':'notation:Shape','xmi:id':shapes[k],type,element:nodeIds[k],fontName:'Segoe UI',...(t==='Task'?{fillColor:14334392,lineColor:10710316}:{})},dec(label,t==='Task'?null:x('layoutConstraint','notation:Location',{y:5}))+bounds(x0,y,width,height));
}
const laneViews = users.map((u,i)=>x('children','notation:Node',{type:3007,element:lanes[u]},dec(5007)+dec(7002,Object.entries(nodes).filter(([,v])=>v[2]===u).map(([k,v])=>render(k,v)).join(''))+x('styles','notation:DescriptionStyle')+x('styles','notation:FontStyle',{fontName:'Segoe UI'})+x('styles','notation:LineStyle')+x('styles','notation:FillStyle')+bounds(30,i*laneHeight,laneWidth,laneHeight))).join('');
const edges = links.map(e=>x('edges','notation:Connector',{type:4001,element:e.id,source:shapes[e.from],target:shapes[e.to],roundedBendpointsRadius:10,routing:'Rectilinear'},dec(6001,x('layoutConstraint','notation:Location',{y:-12}))+x('styles','notation:FontStyle',{fontName:'Segoe UI'})+x('bendpoints','notation:RelativeBendpoints',{points:'[0, 0, 0, 0]$[0, 0, 0, 0]'}))).join('');
const ns = 'http://www.bonitasoft.org/ns/bpm/';
const diagram=tag('notation:Diagram',{'xmi:id':next(),type:'Process',element:rootId,name:'TechStorePro',measurementUnit:'Pixel'},x('children','notation:Node',{type:2007,element:pool},dec(5008)+dec(7001,laneViews)+x('styles','notation:DescriptionStyle')+x('styles','notation:FontStyle',{fontName:'Segoe UI'})+x('styles','notation:LineStyle')+x('styles','notation:FillStyle')+bounds(25,25,laneWidth+35,laneHeight*3))+x('styles','notation:DiagramStyle')+edges);
xml('app/diagrams/TechStorePro-1.0.proc',tag('xmi:XMI',{'xmi:version':'2.0','xmlns:xmi':'http://www.omg.org/XMI','xmlns:process':ns+'process','xmlns:expression':ns+'expression','xmlns:decision':ns+'process/decision','xmlns:notation':'http://www.eclipse.org/gmf/runtime/1.0.3/notation'},tag('process:MainProcess',{'xmi:id':rootId,name:'TechStorePro',bonitaModelVersion:'9'},poolModel+[['Boolean','Boolean'],['Date','Date'],['Integer','Integer'],['Long','Long'],['Double','Double'],['String','Text'],['Java','Java_object'],['XML','XML']].map(([n,l])=>x('datatypes','process:'+n+'Type',{name:l})).join('')+tag('datatypes',{'xmi:type':'process:BusinessObjectType','xmi:id':dataType,name:'Business_Object'}))+diagram));
xml('bdm/bom.xml',tag('businessObjectModel',{xmlns:'http://documentation.bonitasoft.com/bdm-xml-schema/1.0',modelVersion:'1.0'},tag('businessObjects',{},tag('businessObject',{qualifiedName:className},tag('description',{},'Pedido de una referencia tecnológica')+tag('fields',{},Object.entries(fields).map(([name,t])=>tag('field',{name,type:t==='TEXT'?'STRING':t,length:255,nullable:['referencia','guia','recepcion'].includes(name),collection:false})).join(''))+'<uniqueConstraints/><queries/><indexes/>'))));
const pw='TechDemo-1040!';
xml('app/organizations/TechStorePro.xml',tag('organization:Organization',{'xmlns:organization':'http://documentation.bonitasoft.com/organization-xml-schema/1.1'},'<customUserInfoDefinitions/>'+tag('users',{},users.map(u=>tag('user',{userName:u},tag('firstName',{},role(u))+tag('lastName',{},'TechStorePro')+'<enabled>true</enabled>'+tag('password',{encrypted:false},pw))).join(''))+tag('roles',{},users.map(u=>tag('role',{name:u},tag('displayName',{},role(u)))).join(''))+tag('groups',{},tag('group',{name:'techstorepro'},tag('displayName',{},'TechStorePro'))+users.map(u=>tag('group',{name:u,parentPath:'/techstorepro'},tag('displayName',{},role(u)))).join(''))+tag('memberships',{},users.map(u=>tag('membership',{},tag('userName',{},u)+tag('roleName',{},u)+tag('groupName',{},u)+tag('groupParentPath',{},'/techstorepro'))).join(''))));
xml('app/process_configurations/'+pool+'.conf',tag('configuration:Configuration',{'xmlns:configuration':ns+'configuration',name:'Local',version:'9',username:'cliente'},tag('actorMappings',{},users.map(u=>tag('actorMapping',{name:actor(u)},'<groups/><memberships/><roles/>'+tag('users',{},tag('user',{},u)))).join(''))+['CONNECTOR','ACTOR_FILTER','OTHER'].map(id=>tag('processDependencies',{id})).join('')));
for (const p of ['pom.xml','app/pom.xml','bdm/pom.xml','bdm/model/pom.xml','bdm/dao-client/pom.xml','.project','app/.project','bdm/.project','bdm/model/.project','bdm/dao-client/.project','app/.classpath','bdm/model/.classpath','bdm/dao-client/.classpath','app/environements/Production.xml','app/environements/Qualification.xml']){
 write(p,read(p).replaceAll('sportwearpro','techstorepro').replaceAll('SportWearPro','TechStorePro').replaceAll('com.company','com.techstorepro').replace(/<description>Sistema de gestión[^<]+<\/description>/,'<description>Gestión de pedidos tecnológicos</description>'));
}
const sample=JSON.parse(read('app/web_page/frmRegistrarPedido/frmRegistrarPedido.json'));
const original=sample.rows[0][0];
const widgets=original.container.rows.flat();
const baseInput=widgets.find(c=>c.id==='pbContainer').rows.flat().find(c=>c.id==='pbInput');
const baseCheck=widgets.find(c=>c.id==='pbContainer').rows.flat().find(c=>c.id==='pbCheckbox');
const baseTitle=widgets.find(c=>c.id==='pbTitle');
const baseButton=widgets.find(c=>c.id==='pbButton');
const baseText=widgets.find(c=>c.id==='pbText')||baseTitle;
const dim={md:12,sm:12,xs:12,lg:12};
const C=(value)=>({type:'constant',value}),I=(value)=>({type:'interpolation',value}),V=(value)=>({type:'variable',value}),E=(value)=>({type:'expression',value});
function widget(base,p){return {...structuredClone(base),reference:randomUUID(),propertyValues:{...structuredClone(base.propertyValues),...p}};}
const metadata={};
for(const [k,{name,uuid}] of Object.entries(forms)){
 const initial=k==='inicio';
 const [title,,inputs,description]=initial?['Registrar pedido','cliente',startFields,'Seleccione una referencia del catálogo de demostración y los datos de entrega.']:steps[k];
 const initialData=Object.fromEntries(inputs.map(f=>[f.name,f.type==='BOOLEAN'?false:f.type==='INTEGER'?(f.name==='cantidad'?1:0):null]));
 const variable=(type,...value)=>({type,value,exposed:false});
 const vars={
  formInput:variable('json',JSON.stringify(initialData)),
  formOutput:variable('expression','return $data.formInput;')
 };
 if(!initial){
   vars.taskId=variable('urlparameter','id');
   vars.context=variable('url','../API/bpm/userTask/{{taskId}}/context');
   vars.pedido=variable('url','../{{context.pedido_ref.link}}');
 }
 const rows=[[widget(baseTitle,{text:I(title),level:C('Level 2')})],[widget(baseText,{text:I(description),allowHTML:C(false),allowHtml:C(false)})]];
 if(!initial){
  rows.push([widget(baseText,{text:I('Pedido {{pedido.persistenceId}} · {{pedido.sku}} × {{pedido.cantidad}} | Estado: {{pedido.estado}}\nDirección: {{pedido.direccion}} | Total: {{pedido.total | currency:"USD "}} | Nota: {{pedido.nota}} | Guía: {{pedido.guia}}'),allowHTML:C(false),allowHtml:C(false)})]);
 }
 for(const f of inputs){
  let component;
  if(f.options){
    const list=f.options.map(([value,label])=>({value,label}));
    vars[f.name+'Opciones']=variable('json',JSON.stringify(list));
    component={id:'pbSelect',type:'component',dimension:dim,reference:randomUUID(),hasValidationError:false,propertyValues:{label:I(f.label),labelHidden:C(false),labelPosition:C('top'),labelWidth:C(1),required:C(true),availableValues:V(f.name+'Opciones'),displayedKey:C('label'),returnedKey:C('value'),value:V('formInput.'+f.name),placeholder:I('Seleccione una opción')}};
  }else if(f.type==='BOOLEAN'){
    component=widget(baseCheck,{label:I(f.label),value:V('formInput.'+f.name),required:C(false)});
  }else{
    component=widget(baseInput,{label:I(f.label),value:V('formInput.'+f.name),type:C(f.type==='INTEGER'?'number':f.name==='correo'?'email':'text'),required:C(true),maxLength:C(f.type==='TEXT'?255:''),min:C(f.type==='INTEGER'?(f.name==='cantidad'?1:0):undefined),max:C(f.type==='INTEGER'?(f.name==='cantidad'?100:30):undefined)});
  }
  rows.push([component]);
 }
 rows.push([widget(baseButton,{label:I(initial?'Registrar pedido':'Completar tarea'),action:C(initial?'Start process':'Submit task'),assign:C(!initial),dataFromError:V('submitError'),targetUrlOnSuccess:I('/bonita/apps/user-app/')})]);
 vars.submitError=variable('json','null');
 rows.push([widget(baseText,{text:I('{{submitError.message}} {{submitError.explanations.join(" ")}}'),hidden:E('!submitError'),allowHTML:C(false),allowHtml:C(false)})]);
 const form={...sample,id:name,name,uuid,description,assets:[],inactiveAssets:[],webResources:[],variables:vars,lastUpdate:Date.now(),
  rows:[[{...original,reference:randomUUID(),container:{...original.container,reference:randomUUID(),rows}}]]};
 json('app/web_page/'+name+'/'+name+'.json',form);
 json('app/web_page/.metadata/'+name+'.json',{favorite:false});
 metadata[uuid]=name;
}
json('app/web_page/.metadata/.index.json',metadata);
write('MANIFEST','# Generated with BOS\nversion=10.4.0\ntoOpen=TechStorePro-1.0.proc\n');
console.log('Generated',links.length,'flows and',Object.keys(forms).length,'forms');




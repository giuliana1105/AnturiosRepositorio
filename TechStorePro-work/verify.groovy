import java.util.zip.ZipFile
import javax.xml.XMLConstants
import javax.xml.transform.stream.StreamSource
import javax.xml.validation.SchemaFactory
import groovy.json.JsonSlurper
import groovy.util.XmlSlurper

def archive = new File(args[0])
def dir = archive.parentFile
new ZipFile(archive).withCloseable { z ->
  def prefix = 'techstorepro-final/'
  def get = { String name ->
    def entry=z.getEntry(prefix+name)
    assert entry : name
    z.getInputStream(entry).withCloseable { it.bytes }
  }
  z.entries().each { e -> if (!e.directory) z.getInputStream(e).withCloseable { assert it.bytes.length > 0 } }
  def schemas = SchemaFactory.newInstance(XMLConstants.W3C_XML_SCHEMA_NS_URI)
  ['bdm/bom.xml':'bom.xsd','app/organizations/TechStorePro.xml':'organization.xsd'].each { name, schema ->
    schemas.newSchema(new File(dir,schema)).newValidator().validate(new StreamSource(new ByteArrayInputStream(get(name))))
  }
  def parse={n -> new XmlSlurper(false,false).parse(new ByteArrayInputStream(get(n)))}
  def p=parse('app/diagrams/TechStorePro-1.0.proc')
  def all=p.depthFirst().toList()
  def byId=all.findAll{it.@'xmi:id'.text()}.groupBy{it.@'xmi:id'.text()}
  assert byId.values().every{it.size()==1}
  def nodes=all.findAll{it.name()=='elements'}
  def tasks=nodes.findAll{it.@'xmi:type'=='process:Task'}
  assert tasks.size()==8
  assert nodes.count{it.@'xmi:type'=='process:XORGateway'}==3
  for (def n : all) {
    for (def key : ['incoming','outgoing','actor','dataType','source','target','element']) {
      if (n.attributes()[key]) assert n.attributes()[key].split(' ').every{byId.containsKey(it)}
    }
  }
  def pool=nodes.find{it.@'xmi:type'=='process:Pool'}
  assert pool.connections.size()==16
  pool.connections.each { c ->
    assert byId[c.@source.text()][0].@outgoing.text().split(' ').contains(c.@'xmi:id'.text())
    assert byId[c.@target.text()][0].@incoming.text().split(' ').contains(c.@'xmi:id'.text())
  }
  def organization=parse('app/organizations/TechStorePro.xml')
  def userNames=organization.users.user.collect{it.@userName.text()} as Set
  assert userNames==['cliente','comercial','bodega'] as Set
  assert organization.memberships.membership.size()==3
  def cfg=parse('app/process_configurations/'+pool.@'xmi:id'+'.conf')
  assert cfg.actorMappings.actorMapping.collect{it.@name.text()} as Set == pool.actors.collect{it.@name.text()} as Set
  assert cfg.actorMappings.actorMapping.users.user.collect{it.text()} as Set == userNames
  def fields=parse('bdm/bom.xml').businessObjects.businessObject.fields.field
  assert fields.size()==15
  def index=new JsonSlurper().parse(get('app/web_page/.metadata/.index.json'))
  assert index.size()==9
  ([pool]+tasks).each { n ->
    def link=n.formMapping.targetForm
    def formName=link.@name.text()
    assert index[link.@content.text()]==formName
    def form=new JsonSlurper().parse(get("app/web_page/${formName}/${formName}.json"))
    assert form.uuid==link.@content.text()
    assert new JsonSlurper().parseText(form.variables.formInput.value[0]).keySet()==n.contract.inputs.collect{it.@name.text()} as Set
  }
  def groovy=new GroovyShell()
  all.findAll{it.@interpreter=='GROOVY'}.each{groovy.parse(it.@content.text())}
  all.findAll{it.name()=='constraints'}.each{groovy.parse(it.@expression.text())}
  def run={n, vars -> new GroovyShell(new Binding(vars)).evaluate(n.@content.text())}
  def newOrder={ -> run(pool.data.defaultValue,[sku:'MON-27',cantidad:2,direccion:'Test',correo:'demo@example.com']) }
  def task={label -> tasks.find{it.attributes().get("name")==label} }
  def execute={n, order, inputs ->
    n.operations.each { op ->
      def value=run(op.rightOperand,[pedido:order]+inputs)
      order."${op.operator.@expression.text()}"(value)
    }
  }
  def route={label, order ->
    def source=nodes.find{it.attributes().get("name")==label}.@'xmi:id'.text()
    def relevant=pool.connections.findAll{it.@source.text()==source}
    def selected=relevant.find{it.condition.@interpreter=='GROOVY' && run(it.condition,[pedido:order])} ?: relevant.find{it.@isDefault=='true'}
    selected.@name.text()
  }
  def pedido=newOrder()
  assert pedido.total==597.77d
  execute(task('Revisar pedido'),pedido,[decision:'CORREGIR',nota:'Cambiar destino'])
  assert route('Revisión comercial',pedido)=='Corregir'
  execute(task('Corregir pedido'),pedido,[sku:'SSD-1T',cantidad:3,direccion:'Nueva direccion'])
  assert pedido.total==308.78d
  execute(task('Revisar pedido'),pedido,[decision:'APROBAR',nota:'Revisado'])
  assert route('Revisión comercial',pedido)=='Aprobado'
  execute(task('Verificar inventario'),pedido,[disponible:false])
  assert route('¿Hay stock?',pedido)=='Sin stock'
  execute(task('Verificar inventario'),pedido,[disponible:true])
  assert route('¿Hay stock?',pedido)=='Disponible'
  execute(task('Emitir cotización'),pedido,[descuento:10])
  assert pedido.total==277.90d
  execute(task('Responder cotización'),pedido,[respuesta:'RECHAZAR'])
  assert route('¿Acepta la cotización?',pedido)=='Rechazar'
  execute(task('Responder cotización'),pedido,[respuesta:'ACEPTAR'])
  assert route('¿Acepta la cotización?',pedido)=='Aceptado'
  execute(task('Preparar pedido'),pedido,[referencia:'PACK1'])
  execute(task('Registrar despacho'),pedido,[guia:'GUIA1'])
  execute(task('Confirmar recepción'),pedido,[recepcion:'RECIBIDO'])
  assert pedido.estado=='ENTREGADO'
  def otro=newOrder()
  execute(task('Revisar pedido'),otro,[decision:'RECHAZAR',nota:'Motivo'])
  assert route('Revisión comercial',otro)=='Rechazar'
  println 'Esquemas, referencias BPMN, contratos, formularios, actores y escenarios Groovy: OK'
}
def bos=new org.bonitasoft.studio.importer.bos.model.BosArchive(archive)
def validate=bos.class.getDeclaredMethod('validate')
validate.accessible=true
def status=validate.invoke(bos)
assert status.OK : status
assert bos.getBonitaVersion()=='10.4.0'
assert bos.getRootMavenModel().artifactId=='techstorepro-final-parent'
assert bos.getMavenProject().name=='TechStorePro'
assert bos.getResourcesToOpen().contains('TechStorePro-1.0.proc')
println 'Lector BOS nativo de Studio 10.4.0: OK'




def ep=org.bonitasoft.bpm.model.expression.ExpressionPackage.eINSTANCE
def pp=org.bonitasoft.bpm.model.process.ProcessPackage.eINSTANCE
org.bonitasoft.bpm.model.process.decision.DecisionPackage.eINSTANCE
org.eclipse.gmf.runtime.notation.NotationPackage.eINSTANCE
def rs=new org.eclipse.emf.ecore.resource.impl.ResourceSetImpl()
rs.resourceFactoryRegistry.extensionToFactoryMap.put('proc',new org.bonitasoft.bpm.model.process.util.ProcessResourceFactoryImpl())
def f=new File(dir,'package/app/diagrams/TechStorePro-1.0.proc')
def resource=rs.getResource(org.eclipse.emf.common.util.URI.createFileURI(f.absolutePath),true)
assert resource.errors.empty
def operations=resource.allContents.findAll{it instanceof org.bonitasoft.bpm.model.expression.Operation}
assert operations.size()==28
operations.each { op ->
 def filter=new org.bonitasoft.studio.expression.editor.operation.OperatorViewerFilter(op)
 assert filter.select(null,null,op.operator.type)
 def validator=new org.bonitasoft.studio.expression.editor.operation.OperationReturnTypesValidator()
 assert validator.validate(op.rightOperand).OK
 def modelClass=Class.forName(op.leftOperand.returnType)
 assert modelClass.getMethod(op.operator.expression,Class.forName(op.operator.inputTypes[0]))
}
println 'Filtros de operador, tipos de retorno y firmas Java de Studio: 28/28'


def dir=new File(args[0]).parentFile
def ep=org.bonitasoft.bpm.model.expression.ExpressionPackage.eINSTANCE
def pp=org.bonitasoft.bpm.model.process.ProcessPackage.eINSTANCE
org.bonitasoft.bpm.model.process.decision.DecisionPackage.eINSTANCE
org.eclipse.gmf.runtime.notation.NotationPackage.eINSTANCE
def rs=new org.eclipse.emf.ecore.resource.impl.ResourceSetImpl()
rs.resourceFactoryRegistry.extensionToFactoryMap.put('proc',new org.bonitasoft.bpm.model.process.util.ProcessResourceFactoryImpl())
def f=new File(dir,'package/app/diagrams/TechStorePro-1.0.proc')
def resource=rs.getResource(org.eclipse.emf.common.util.URI.createFileURI(f.absolutePath),true)
assert resource.errors.empty
def operations=[]; def entries=resource.getAllContents(); while(entries.hasNext()) { def item=entries.next(); if(item.eClass().name=='Operation') operations.add(item) }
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



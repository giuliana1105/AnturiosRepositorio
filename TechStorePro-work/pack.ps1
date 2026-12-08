$ErrorActionPreference='Stop'
$dest=Join-Path $PSScriptRoot 'TechStorePro.bos'
$src=Join-Path $PSScriptRoot 'package'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$stream=[IO.File]::Open($dest,[IO.FileMode]::Create)
$zip=[IO.Compression.ZipArchive]::new($stream,[IO.Compression.ZipArchiveMode]::Create)
try {
 Get-ChildItem $src -Recurse -File -Force | ForEach-Object {
   $relative=[IO.Path]::GetRelativePath($src,$_.FullName).Replace('\','/')
   if($relative -notmatch '(^|/)(target|bin|web_widgets|web_fragments)/|(^|/)(\.flattened-pom|dependency-reduced-pom)\.xml$'){[IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$_.FullName,"techstorepro-final/$relative") | Out-Null}
 }
} finally { $zip.Dispose(); $stream.Dispose() }
$plugins='C:\BonitaStudioCommunity-2025.2-u0\plugins'
$repo="$env:USERPROFILE\.m2\repository"
$groovy='groovy','groovy-json','groovy-xml' | ForEach-Object { "$repo\org\codehaus\groovy\$_\3.0.25\$_-3.0.25.jar" }
$maven='C:\Program Files\apache-maven-3.9.16\lib\*'
$model=Join-Path $src 'bdm\model\target\classes'
$cp=(@($groovy)+@("$plugins\*",$maven,$model,"$repo\org\bonitasoft\engine\bonita-common\10.4.0\*")) -join ';'
& java '-Dfile.encoding=UTF-8' -cp $cp groovy.ui.GroovyMain (Join-Path $PSScriptRoot 'verify.groovy') $dest
exit $LASTEXITCODE





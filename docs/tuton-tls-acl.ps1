param([switch]$Rollback)
$ErrorActionPreference='Stop'
$dir='C:\laragon\etc\ssl\tuton-hris-local'
$key=Join-Path $dir 'tuton-hris.key'
$backup=Join-Path $env:LOCALAPPDATA 'TutonHris-TlsAcl-v1.json'
$sid=([Security.Principal.NTAccount]'LAPTOP-2O1GROAL\Lenovo').Translate([Security.Principal.SecurityIdentifier]).Value
if ([Security.Principal.WindowsIdentity]::GetCurrent().User.Value -ne $sid) { throw 'Jalankan sebagai akun Lenovo yang menjalankan Apache.' }
$paths=@($dir,$key)
foreach($path in $paths) {
    if ((Get-Item -LiteralPath $path).Attributes -band [IO.FileAttributes]::ReparsePoint) { throw 'Target merupakan reparse point.' }
}
$section=[Security.AccessControl.AccessControlSections]::Access
if ($Rollback) {
    foreach($entry in (Get-Content -Raw -LiteralPath $backup | ConvertFrom-Json)) {
        if ($entry.Path -cnotin $paths) { throw 'Target rollback tidak sesuai.' }
        $acl=Get-Acl -LiteralPath $entry.Path
        $acl.SetSecurityDescriptorSddlForm($entry.Sddl,$section)
        Set-Acl -LiteralPath $entry.Path -AclObject $acl
    }
    return
}
if(Test-Path -LiteralPath $backup){throw "Cadangan sudah ada: $backup. Tinjau sebelum mengulang."}
$paths | ForEach-Object { @{Path=$_;Sddl=(Get-Acl -LiteralPath $_).GetSecurityDescriptorSddlForm($section)} } | ConvertTo-Json | Set-Content -LiteralPath $backup
$allowed=@($sid,'S-1-5-18','S-1-5-32-544')
foreach($path in $paths) {
    $acl=Get-Acl -LiteralPath $path
    $acl.SetAccessRuleProtection($true,$false)
    foreach($rule in @($acl.Access)) { $acl.RemoveAccessRuleSpecific($rule) }
    $inherit=if($path -eq $dir){'ContainerInherit,ObjectInherit'}else{'None'}
    foreach($principal in $allowed) {
        $acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new([Security.Principal.SecurityIdentifier]::new($principal),'FullControl',$inherit,'None','Allow'))
    }
    Set-Acl -LiteralPath $path -AclObject $acl
    $actual=Get-Acl -LiteralPath $path
    $rules=@($actual.GetAccessRules($true,$true,[Security.Principal.SecurityIdentifier]))
    if (!$actual.AreAccessRulesProtected -or $rules.Count -ne 3 -or @($rules | Where-Object {$_.IdentityReference.Value -notin $allowed -or $_.AccessControlType -ne 'Allow' -or $_.IsInherited}).Count) {throw "ACL tidak sesuai: $path"}
    icacls.exe $path
}
$stream=[IO.File]::OpenRead($key)
$stream.Dispose()
'Key readable under Apache account. ACL verified.'

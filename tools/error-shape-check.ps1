param(
    [string]$Base = 'http://localhost:8000',
    [Parameter(Mandatory = $true)][string]$StudentToken,
    [Parameter(Mandatory = $true)][string]$AdminToken
)

$cases = @(
    @{ name = 'unknown route';         m = 'GET';    p = '/api/does-not-exist';               token = $null;          body = $null;                want = 404 },
    @{ name = 'wrong method';          m = 'DELETE'; p = '/api/health';                       token = $null;          body = $null;                want = 405 },
    @{ name = 'invalid JSON';          m = 'POST';   p = '/api/auth/login';                   token = $null;          body = '{bad json';          want = 400 },
    @{ name = 'validation error';      m = 'POST';   p = '/api/auth/login';                   token = $null;          body = '{}';                 want = 422 },
    @{ name = 'wrong credentials';     m = 'POST';   p = '/api/auth/login';                   token = $null;          body = '{"username":"nobody","password":"wrong"}'; want = 401 },
    @{ name = 'no token';              m = 'GET';    p = '/api/admin/dashboard';              token = $null;          body = $null;                want = 401 },
    @{ name = 'bad token';             m = 'GET';    p = '/api/admin/dashboard';              token = 'abc.def.ghi';  body = $null;                want = 401 },
    @{ name = 'wrong role';            m = 'GET';    p = '/api/admin/dashboard';              token = $StudentToken;  body = $null;                want = 403 },
    @{ name = 'unknown id';            m = 'GET';    p = '/api/admin/teachers/999999/schedule'; token = $AdminToken;   body = $null;                want = 404 },
    @{ name = 'non numeric id';        m = 'GET';    p = '/api/admin/classes/abc';            token = $AdminToken;    body = $null;                want = 404 },
    @{ name = 'validation on create';  m = 'POST';   p = '/api/admin/classes';                token = $AdminToken;    body = '{}';                 want = 422 },
    @{ name = 'missing import file';   m = 'POST';   p = '/api/admin/import/students';        token = $AdminToken;    body = '{}';                 want = 422 },
    @{ name = 'unknown import type';   m = 'GET';    p = '/api/admin/import/animals/template'; token = $AdminToken;   body = $null;                want = 404 }
)

$probeFile = Join-Path $env:TEMP 'error-shape-probe.json'
$failures = 0

foreach ($case in $cases) {
    $curlArgs = @('-s', '-w', "`n%{http_code}", '-X', $case.m, ($Base + $case.p))

    if ($case.token) {
        $curlArgs += @('-H', ('Authorization: Bearer ' + $case.token))
    }

    if ($case.body) {
        Set-Content -Path $probeFile -Value $case.body
        $curlArgs += @('-H', 'Content-Type: application/json', '--data-binary', ('@' + $probeFile))
    }

    $output = & curl.exe @curlArgs
    $lines = @($output)
    $code = [int]$lines[-1]
    $raw = ($lines[0..($lines.Count - 2)] -join "`n")

    $problems = @()

    if ($code -ne $case.want) {
        $problems += ('status ' + $code + ' (want ' + $case.want + ')')
    }

    try {
        $json = $raw | ConvertFrom-Json
        $names = $json.PSObject.Properties.Name

        if ($json.success -ne $false) { $problems += 'success is not false' }
        if (-not $json.message) { $problems += 'message is empty' }
        if ($names -notcontains 'errors') { $problems += 'errors key is missing' }
        if ($names -contains 'errors' -and $json.errors -is [array]) { $problems += 'errors is an array' }
    } catch {
        $problems += 'body is not valid JSON'
    }

    if ($problems.Count -eq 0) {
        Write-Host ('{0,-22} {1}  ok' -f $case.name, $code) -ForegroundColor Green
    } else {
        $failures++
        Write-Host ('{0,-22} {1}  {2}' -f $case.name, $code, ($problems -join '; ')) -ForegroundColor Red
    }
}

Remove-Item -Path $probeFile -ErrorAction SilentlyContinue

Write-Host ''
Write-Host ('Cases: {0}. Failures: {1}' -f $cases.Count, $failures)
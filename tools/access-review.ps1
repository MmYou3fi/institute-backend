param(
    [string]$Base = 'http://localhost:8000',
    [Parameter(Mandatory = $true)][string]$StudentToken,
    [Parameter(Mandatory = $true)][string]$TeacherToken,
    [Parameter(Mandatory = $true)][string]$AdminToken
)

$tokens = @{ student = $StudentToken; teacher = $TeacherToken; admin = $AdminToken }
$roles = @('none', 'student', 'teacher', 'admin')
$probeFile = Join-Path $env:TEMP 'access-review-probe.json'

# who: public | auth | student | teacher | admin
# body: optional JSON that must fail validation, so that nothing is changed
$routes = @(
    @{ m = 'GET';    p = '/api/health';                                 who = 'public' },
    @{ m = 'GET';    p = '/api/public/landing';                         who = 'public' },
    @{ m = 'POST';   p = '/api/auth/login';                             who = 'public' },
    @{ m = 'GET';    p = '/api/auth/me';                                who = 'auth' },
    @{ m = 'POST';   p = '/api/auth/change-password';                   who = 'auth' },

    @{ m = 'GET';    p = '/api/student/schedule';                       who = 'student' },

    @{ m = 'GET';    p = '/api/teacher/schedule';                       who = 'teacher' },
    @{ m = 'GET';    p = '/api/teacher/students';                       who = 'teacher' },

    @{ m = 'GET';    p = '/api/admin/dashboard';                        who = 'admin' },
    @{ m = 'GET';    p = '/api/admin/schedule';                         who = 'admin' },
    @{ m = 'PUT';    p = '/api/admin/info';                             who = 'admin'; body = '{"email":"not-an-email"}' },

    @{ m = 'GET';    p = '/api/admin/slides';                           who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/slides';                           who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/slides/999999';                    who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/slides/999999';                    who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/contents';                         who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/contents';                         who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/contents/999999';                  who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/contents/999999';                  who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/professors';                       who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/professors';                       who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/professors/999999';                who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/professors/999999';                who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/locations';                        who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/locations';                        who = 'admin' },
    @{ m = 'PUT';    p = '/api/admin/locations/999999';                 who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/locations/999999';                 who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/teachers';                         who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/teachers';                         who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/teachers/999999';                  who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/teachers/999999';                  who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/teachers/999999/reset-password';   who = 'admin' },
    @{ m = 'GET';    p = '/api/admin/teachers/999999/schedule';         who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/students';                         who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/students';                         who = 'admin' },
    @{ m = 'PUT';    p = '/api/admin/students/999999';                  who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/students/999999';                  who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/students/999999/reset-password';   who = 'admin' },
    @{ m = 'GET';    p = '/api/admin/students/999999/schedule';         who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/import/students/template';        who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/import/students';                  who = 'admin' },
    @{ m = 'GET';    p = '/api/admin/import/teachers/template';        who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/import/teachers';                  who = 'admin' },

    @{ m = 'GET';    p = '/api/admin/classes';                          who = 'admin' },
    @{ m = 'POST';   p = '/api/admin/classes';                          who = 'admin' },
    @{ m = 'GET';    p = '/api/admin/classes/999999';                   who = 'admin' },
    @{ m = 'PUT';    p = '/api/admin/classes/999999';                   who = 'admin' },
    @{ m = 'DELETE'; p = '/api/admin/classes/999999';                   who = 'admin' }
)

function Get-ExpectedResult([string]$Who, [string]$Role) {
    switch ($Who) {
        'public' { return 'allow' }
        'auth' {
            if ($Role -eq 'none') { return '401' }
            return 'allow'
        }
        default {
            if ($Role -eq 'none') { return '401' }
            if ($Role -eq $Who) { return 'allow' }
            return '403'
        }
    }
}

function Invoke-Probe($Route, [string]$Role) {
    $curlArgs = @('-s', '-o', 'NUL', '-w', '%{http_code}', '-X', $Route.m, ($Base + $Route.p))

    if ($Role -ne 'none') {
        $curlArgs += @('-H', ('Authorization: Bearer ' + $tokens[$Role]))
    }

    if ($Route.m -ne 'GET') {
        $json = '{}'
        if ($Route.body) { $json = $Route.body }

        Set-Content -Path $probeFile -Value $json
        $curlArgs += @('-H', 'Content-Type: application/json', '--data-binary', ('@' + $probeFile))
    }

    return [int](& curl.exe @curlArgs)
}

$failures = 0
$checked = 0

foreach ($route in $routes) {
    Write-Host ('{0,-7}{1,-48}' -f $route.m, $route.p) -NoNewline

    foreach ($role in $roles) {
        $code = Invoke-Probe -Route $route -Role $role
        $expected = Get-ExpectedResult -Who $route.who -Role $role
        $checked++

        if ($expected -eq 'allow') {
            $ok = ($code -ne 401) -and ($code -ne 403) -and ($code -ne 0) -and ($code -lt 500)
        } else {
            $ok = ("$code" -eq $expected)
        }

        $label = '{0}={1}' -f $role, $code

        if ($ok) {
            Write-Host (' {0,-14}' -f $label) -NoNewline -ForegroundColor Green
        } else {
            $failures++
            Write-Host (' {0,-14}' -f ($label + '!' + $expected)) -NoNewline -ForegroundColor Red
        }
    }

    Write-Host ''
}

# Bad tokens must always be rejected with 401
$badTokens = @(
    @{ name = 'tampered signature'; header = 'Authorization: Bearer ' + $AdminToken + 'x' },
    @{ name = 'garbage token';      header = 'Authorization: Bearer abc.def.ghi' },
    @{ name = 'empty bearer';       header = 'Authorization: Bearer ' },
    @{ name = 'wrong scheme';       header = 'Authorization: Token ' + $AdminToken }
)

Write-Host ''
Write-Host 'Bad tokens on /api/admin/dashboard (expected 401):'

foreach ($bad in $badTokens) {
    $code = [int](& curl.exe -s -o NUL -w '%{http_code}' ($Base + '/api/admin/dashboard') -H $bad.header)
    $checked++

    if ($code -eq 401) {
        Write-Host ('  {0,-22} {1}' -f $bad.name, $code) -ForegroundColor Green
    } else {
        $failures++
        Write-Host ('  {0,-22} {1} (want 401)' -f $bad.name, $code) -ForegroundColor Red
    }
}

# CORS preflight must be answered for every path, without a token
$code = [int](& curl.exe -s -o NUL -w '%{http_code}' -X OPTIONS ($Base + '/api/admin/dashboard'))
$checked++
Write-Host ''

if ($code -eq 204) {
    Write-Host ('OPTIONS preflight: {0}' -f $code) -ForegroundColor Green
} else {
    $failures++
    Write-Host ('OPTIONS preflight: {0} (want 204)' -f $code) -ForegroundColor Red
}

Remove-Item -Path $probeFile -ErrorAction SilentlyContinue

Write-Host ''
Write-Host ('Checked {0} requests. Failures: {1}' -f $checked, $failures)
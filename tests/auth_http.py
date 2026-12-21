"""Only runs against the isolated CI panel served on loopback."""
import http.client
import re
from urllib.parse import urlencode

cookie = ""

def request(method, path, data=None, expected=200):
    global cookie
    conn = http.client.HTTPConnection("127.0.0.1", 17809, timeout=8)
    conn.request(method, path, urlencode(data) if data else None, {
        "Content-Type": "application/x-www-form-urlencoded", "Cookie": cookie, "User-Agent": "Firefox/140.0 (Windows)", "X-Forwarded-For": "203.0.113.1"})
    response = conn.getresponse()
    assert response.status == expected, (method, path, response.status)
    header = response.getheader("Set-Cookie")
    if header:
        assert "httponly" in header.lower() and "samesite=lax" in header.lower()
        cookie = header.split(";")[0]
    body = response.read().decode()
    conn.close()
    return body

def token(page):
    return re.search(r'name="csrf" value="([0-9a-f]{64})"', page)[1]

request("GET", "/index.php", expected=303)
request("GET", "/template/define/aut_logs.php", expected=401)
request("POST", "/script/setting-form.php", {}, 401)
request("GET", "/template/tmp_users.php", expected=401)
form = token(request("GET", "/login.php"))
credentials = {"username": "demo", "password": "local-fixture-only"}
request("POST", "/login.php", credentials, 403)
credentials["csrf"] = form
error = request("POST", "/login.php", dict(credentials, password="invalid"), 401)
assert "invalid" not in error
before = cookie
request("POST", "/login.php", credentials, 303)
assert cookie and cookie != before
page = request("GET", "/index.php")
assert "settingForm" in page
request("POST", "/template/tmp_users.php", {"action":"delete","id":"1","csrf":form}, 403)
users = request("GET", "/template/tmp_users.php")
assert "demo" in users and "local-fixture-only" not in users and "$argon" not in users and "$2y$" not in users
request("GET", "/script/setting-form.php", expected=405)
request("POST", "/script/setting-form.php", {"csrf":form}, 403)
audit = request("GET", "/template/define/aut_logs.php")
assert "127.0.0.1" in audit and "203.0.113.1" not in audit
assert "Firefox · Windows" in audit and "demo" in audit
assert "Неверный логин или пароль" in audit and "Форма устарела" in audit
assert all(value not in audit for value in ["old-secret", "local-fixture-only", "invalid", form])
assert audit.count('<article') == 25
older = request("GET", "/template/define/aut_logs.php?page=2")
assert "legacy1<" in older and "old-secret" not in older and older.count('<article') == 5
errors = request("GET", "/template/define/aut_logs.php?filter=bad")
assert "demo" not in errors and errors.count('<article') == 2
request("GET", "/logout.php", expected=403)
request("POST", "/logout.php", {"csrf":form}, 403)
request("POST", "/logout.php", {"csrf":token(page)}, 303)
request("GET", "/index.php", expected=303)
print("HTTP session OK")

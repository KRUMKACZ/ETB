"""Local Encounter substitute. Uses only synthetic account data."""
from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import parse_qs
import ssl
import sys


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        form = parse_qs(self.rfile.read(int(self.headers['Content-Length'])).decode())
        mode = form['Login'][0]
        self.send_response(403 if mode == 'denied' else 302)
        self.send_header('Content-Length', '0')
        self.send_header('Location', 'https://other.invalid/' if mode == 'external' else '/')
        if mode != 'missing':
            self.send_header('Set-Cookie', 'stoken=fixture-' + mode + '; Secure; HttpOnly; Path=/')
        self.end_headers()

    def do_GET(self):
        cookie = self.headers.get('Cookie', '')
        if cookie == 'stoken=fixture-good':
            body = b'<a href="/Logout.aspx">Sign out</a>'
        elif cookie == 'stoken=fixture-unknown':
            body = b'<h1>Public page</h1>'
        else:
            body = b'<input type="password">'
        self.send_response(200)
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)


server = HTTPServer(('127.0.0.1', 18443), Handler)
context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
context.load_cert_chain(sys.argv[1], sys.argv[2])
server.socket = context.wrap_socket(server.socket, server_side=True)
server.serve_forever()

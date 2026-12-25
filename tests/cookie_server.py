"""Local Encounter substitute. Uses only synthetic account data."""
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs
import ssl
import sys


class Handler(BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'

    def do_POST(self):
        form = parse_qs(self.rfile.read(int(self.headers['Content-Length'])).decode())
        mode = form['Login'][0]
        self.send_response(403 if mode == 'denied' else 302)
        self.send_header('Content-Length', '0')
        self.send_header('Location', 'https://other.invalid/' if mode == 'external' else
                         '/Login.aspx?continue=1' if mode == 'good' else
                         '/Login.aspx?action=logout' if mode == 'logout' else '/')
        if mode not in ('missing', 'good'):
            self.send_header('Set-Cookie', 'stoken=fixture-' + mode + '; Secure; HttpOnly; Path=/')
        self.end_headers()

    def do_GET(self):
        cookie = self.headers.get('Cookie', '')
        if self.path == '/poll':
            body = f'{self.client_address[1]}|{cookie}'.encode()
            self.send_response(200)
            self.send_header('Content-Length', str(len(body)))
            self.send_header('Set-Cookie', 'extra=temporary; Secure; Path=/')
            self.end_headers()
            self.wfile.write(body)
            return
        if self.path == '/Login.aspx?continue=1':
            self.send_response(302)
            self.send_header('Location', '/')
            self.send_header('Set-Cookie', 'stoken=fixture-good; Secure; HttpOnly; Path=/')
            self.send_header('Content-Length', '0')
            self.end_headers()
            return
        if cookie == 'stoken=fixture-good':
            body = b'<input type="password"><a href="https://localhost/Login.aspx?action=logout">Account</a>'
        elif cookie == 'stoken=fixture-unknown' or not cookie:
            body = b'<h1>Public page</h1>'
        else:
            body = b'<input type="password">'
        self.send_response(200)
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)


server = ThreadingHTTPServer(('127.0.0.1', 18443), Handler)
context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
context.load_cert_chain(sys.argv[1], sys.argv[2])
server.socket = context.wrap_socket(server.socket, server_side=True)
server.serve_forever()

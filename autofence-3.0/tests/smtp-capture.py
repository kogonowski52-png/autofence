"""Loopback SMTP inbox for AutoFence browser tests."""
import argparse
import pathlib
import socketserver
import uuid


class SMTPHandler(socketserver.StreamRequestHandler):
    def respond(self, reply):
        self.wfile.write(reply + b"\r\n")

    def handle(self):
        self.request.settimeout(15)
        self.respond(b"220 localhost AutoFence test SMTP")
        while command := self.rfile.readline(4096):
            verb = command.split(maxsplit=1)[0].upper() if command.strip() else b""
            if verb in {b"EHLO", b"HELO"}:
                self.respond(b"250 localhost")
            elif verb in {b"MAIL", b"RCPT", b"RSET", b"NOOP"}:
                self.respond(b"250 OK")
            elif verb == b"DATA":
                self.respond(b"354 End data with <CRLF>.<CRLF>")
                with (self.server.inbox / (uuid.uuid4().hex + ".eml")).open("xb") as message:
                    while line := self.rfile.readline(65536):
                        if line == b".\r\n":
                            break
                        message.write(line[1:] if line.startswith(b"..") else line)
                self.respond(b"250 Captured")
            elif verb == b"QUIT":
                self.respond(b"221 Bye")
                return
            else:
                self.respond(b"502 Unsupported command")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--port", type=int, default=2526)
    parser.add_argument("--inbox", type=pathlib.Path, required=True)
    args = parser.parse_args()
    args.inbox.mkdir(mode=0o700, parents=True, exist_ok=True)
    with socketserver.ThreadingTCPServer(("127.0.0.1", args.port), SMTPHandler) as server:
        server.inbox = args.inbox
        server.serve_forever()

#!/usr/bin/env python3
"""WSL nginx + PHP-FPM server manager for Chaos Meme Clicker"""

import subprocess
import sys
import os
from pathlib import Path
from datetime import datetime

PROJECT = "chaos-meme-clicker"
PORT = 8000
PHP_VERSION = "8.5"

# Detect: Windows or WSL?
IS_WSL = os.uname().sysname == "Linux" and os.uname().release.find("microsoft") >= 0 if hasattr(os, "uname") else False

def run(cmd: str, sudo=False) -> tuple[bool, str]:
    """Run command in WSL or local"""
    full = f"sudo {cmd}" if sudo else cmd
    
    if IS_WSL:
        # Already in WSL, run directly
        r = subprocess.run(
            ["bash", "-c", full],
            capture_output=True, text=True
        )
    else:
        # Windows, use wsl
        r = subprocess.run(
            ["wsl", "bash", "-c", full],
            capture_output=True, text=True
        )
    
    out = r.stderr.strip() or r.stdout.strip()
    ok = r.returncode == 0
    if not ok and "can't" not in out.lower():
        print(f"  ❌ {cmd}: {out}")
    return ok, out

def wsl_path() -> str:
    """Convert current dir to WSL path (handles both Windows & WSL)"""
    p = Path.cwd().resolve()
    
    # WSL에서 실행 시 (/mnt/c/...)
    if p.drive == "" and str(p).startswith("/mnt/"):
        return str(p)
    
    # Windows에서 실행 시 (C:/Users/...)
    if p.drive:
        drive = p.drive[0].lower()
        return f"/{drive}{str(p.as_posix())[2:]}".replace("\\", "/")
    
    # fallback
    return str(p)

def main():
    cmd = sys.argv[1] if len(sys.argv) > 1 else "status"
    src = wsl_path()
    dst = f"/var/www/html/{PROJECT}"
    
    print(f"[{datetime.now():%H:%M:%S}] {cmd.upper()}")
    print("-" * 30)
    
    if cmd == "setup":
        print(f"📦 add PHP {PHP_VERSION} repository...")
        run("apt update", sudo=True)
        run("apt install -y software-properties-common", sudo=True)
        run("add-apt-repository -y ppa:ondrej/php", sudo=True)
        
        print("📦 install packages...")
        run("apt update", sudo=True)
        run(f"apt install -y php{PHP_VERSION}-fpm php{PHP_VERSION}-mbstring php{PHP_VERSION}-xml php{PHP_VERSION}-curl nginx", sudo=True)
        
        print("⚙️ create nginx config...")
        conf = f'''server {{
    listen {PORT};
    root {dst};
    index index.php index.html;
    location ~ \\.php$ {{
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php{PHP_VERSION}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }}
}}'''
        with open("nginx.conf", "w") as f:
            f.write(conf)
        run(f"cp nginx.conf /etc/nginx/sites-available/{PROJECT}", sudo=True)
        run(f"ln -sf /etc/nginx/sites-available/{PROJECT} /etc/nginx/sites-enabled/{PROJECT}", sudo=True)
        run("nginx -t", sudo=True)
        
        print("📂 copy project...")
        run(f"mkdir -p {dst}", sudo=True)
        run(f"cp {src}/index.php {dst}/", sudo=True)
        run(f"chown -R www-data:www-data {dst}", sudo=True)
        
        print("🚀 start services...")
        run(f"service php{PHP_VERSION}-fpm start", sudo=True)
        run("service nginx start", sudo=True)
        
        print(f"\n✅ DONE: http://localhost:{PORT}")
        print(f"   PHP {PHP_VERSION}-FPM running")
    
    elif cmd == "deploy":
        run(f"cp {src}/index.php {dst}/", sudo=True)
        run("service nginx restart", sudo=True)
        print(f"✅ http://localhost:{PORT}")
    
    elif cmd == "start":
        run(f"service php{PHP_VERSION}-fpm start", sudo=True)
        run("service nginx start", sudo=True)
        print(f"✅ http://localhost:{PORT}")
    
    elif cmd == "stop":
        run("service nginx stop", sudo=True)
        print("🛑 stopped")
    
    elif cmd == "restart":
        run("service nginx restart", sudo=True)
        print("🔄 restarted")
    
    elif cmd == "status":
        r = subprocess.run(
            ["bash", "-c", f"service --status-all 2>&1 | grep -E 'nginx|php{PHP_VERSION}'"],
            capture_output=True, text=True
        )
        print(r.stdout.strip() or "not running")

if __name__ == "__main__":
    main()
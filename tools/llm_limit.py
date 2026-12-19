#!/usr/bin/env python3
import re
from pathlib import Path
values=set()
for root in map(Path,["/var/www/html/KUZAI-CHAT","/var/www/html/KUZCHAT-LLM-DUO","/var/www/html/KUZAI"]):
    if not root.is_dir():
        continue
    for p in root.rglob("*"):
        if p.suffix not in (".php",".js") or any(x in p.parts for x in (".git","vendor","node_modules")) or p.is_symlink() or not p.is_file():
            continue
        if p.stat().st_size>2000000:
            continue
        for m in re.finditer(r"""['"]?(?:max_tokens|max_completion_tokens|n_predict)['"]?\s*(?:=>|:|=)\s*(\d{1,9})\b""",p.read_text(errors="replace")):
            values.add(int(m.group(1)))
for value in sorted(values):
    print("LIMIT_CANDIDATE="+str(value))
print("LIMIT_SCAN="+("PASS" if values else "NO_MATCH"))

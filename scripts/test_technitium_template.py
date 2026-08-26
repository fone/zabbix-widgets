#!/usr/bin/env python3
"""Validate the public Technitium template contract."""

from __future__ import annotations

from pathlib import Path
import re
import subprocess
import tempfile

import yaml

ROOT = Path(__file__).resolve().parents[1]
TEMPLATE = ROOT / "templates/technitium-dns/technitium_dns_zabbix_7.4.yaml"
REQUIRED_KEYS = {
    "technitium.lasthour.queries",
    "technitium.lasthour.serverfail",
    "technitium.lasthour.recursive",
    "technitium.lasthour.clients",
    "technitium.cached",
    "technitium.nxdomain",
    "technitium.blocked",
    "technitium.dropped",
    "technitium.version",
    "technitium.update.available",
}
REQUIRED_MACROS = {
    "{$TECHNITIUM.TOKEN}",
    "{$TECHNITIUM.SCHEME}",
    "{$TECHNITIUM.PORT}",
}


def main() -> None:
    text = TEMPLATE.read_text()
    document = yaml.safe_load(text)
    export = document["zabbix_export"]
    assert export["version"] == "7.4"
    assert len(export["templates"]) == 1

    template = export["templates"][0]
    assert template["vendor"] == {"name": "Adam Potter", "version": "1.0.0"}
    items = template["items"]
    keys = {item["key"] for item in items}
    missing = REQUIRED_KEYS - keys
    assert not missing, f"Template is missing widget item keys: {sorted(missing)}"

    macros_by_name = {macro["macro"]: macro for macro in template["macros"]}
    macros = set(macros_by_name)
    missing_macros = REQUIRED_MACROS - macros
    assert not missing_macros, f"Template is missing required macros: {sorted(missing_macros)}"
    assert macros_by_name["{$TECHNITIUM.TOKEN}"]["type"] == "SECRET_TEXT"

    assert not re.search(r"(?i)(password|secret)\s*[:=]\s*[^{$\s][^\s]+", text)

    scripts = []
    for item in items:
        for step in item.get("preprocessing", []):
            if step.get("type") == "JAVASCRIPT":
                scripts.extend(step.get("parameters", []))
    assert scripts, "No JavaScript preprocessing scripts found"
    assert all("Name: Technitium:" not in script for script in scripts)

    with tempfile.TemporaryDirectory() as tmp:
        for index, script in enumerate(scripts):
            path = Path(tmp) / f"preprocessing-{index}.js"
            path.write_text("function preprocess(value) {\n" + script + "\n}\n")
            subprocess.run(["node", "--check", str(path)], check=True)

    print("Technitium template contract checks passed")


if __name__ == "__main__":
    main()
